<?php
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/remember.php";
remember_autologin();
require_once __DIR__ . "/../includes/visits.php";
header("Cache-Control: no-store, no-cache, must-revalidate");

if (!isset($_SESSION["user_id"])) {
    header("Location: signin-login-v2.php");
    exit;
}
if (($_SESSION["role"] ?? "") === "admin") {
    header("Location: ../admin/dashboard.php");      // admins have no patient appointments
    exit;
}

require_once __DIR__ . "/../includes/helpers.php";
require_once __DIR__ . "/../includes/pdo.php";

$isLoggedIn    = true;
$userFirstName = explode(" ", $_SESSION["user_name"])[0];
$userId        = (int) $_SESSION["user_id"];
$pdo           = db();
$now           = date("Y-m-d H:i:s");
$flash         = flash_get();

$tabs = ["upcoming" => "Upcoming", "past" => "Past", "closed" => "Cancelled or rejected"];
$tab  = $_GET["tab"] ?? "upcoming";
if (!isset($tabs[$tab])) {
    $tab = "upcoming";
}

// How many appointments in each tab (this patient only)
$st = $pdo->prepare(
    "SELECT
        COALESCE(SUM(status IN ('pending','confirmed') AND TIMESTAMP(appt_date, appt_time) >= ?), 0) AS upcoming,
        COALESCE(SUM(status IN ('completed','no_show')
                     OR (status IN ('pending','confirmed') AND TIMESTAMP(appt_date, appt_time) < ?)), 0) AS past,
        COALESCE(SUM(status IN ('cancelled','rejected')), 0) AS closed
     FROM appointments WHERE user_id = ?"
);
$st->execute([$now, $now, $userId]);
$counts = $st->fetch();

// The list for the chosen tab
if ($tab === "upcoming") {
    $cond = "a.status IN ('pending','confirmed') AND TIMESTAMP(a.appt_date, a.appt_time) >= ?";
    $args = [$userId, $now];
    $order = "a.appt_date ASC, a.appt_time ASC";
} elseif ($tab === "past") {
    $cond = "(a.status IN ('completed','no_show') OR (a.status IN ('pending','confirmed') AND TIMESTAMP(a.appt_date, a.appt_time) < ?))";
    $args = [$userId, $now];
    $order = "a.appt_date DESC, a.appt_time DESC";
} else {
    $cond = "a.status IN ('cancelled','rejected')";
    $args = [$userId];
    $order = "a.appt_date DESC, a.appt_time DESC";
}
$st = $pdo->prepare(
    "SELECT a.appointment_id, a.appt_date, a.appt_time, a.status, a.reject_reason,
            s.name AS service, d.name AS dentist
     FROM appointments a
     LEFT JOIN services s ON s.id = a.service_id
     LEFT JOIN dentists d ON d.id = a.dentist_id
     WHERE a.user_id = ? AND $cond
     ORDER BY $order"
);
$st->execute($args);
$rows = $st->fetchAll();

$labels = ["pending" => "Pending", "confirmed" => "Confirmed", "completed" => "Completed",
           "cancelled" => "Cancelled", "rejected" => "Rejected", "no_show" => "No-show"];
$emptyText = [
    "upcoming" => "You have no upcoming appointments.",
    "past"     => "No past appointments yet.",
    "closed"   => "Nothing has been cancelled or rejected.",
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DentEase | My Appointments</title>

<link rel="icon" href="assets/denteaselogo.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles-v2.css">
</head>
<body>


<nav class="de-navbar navbar navbar-expand-lg">
  <div class="container-narrow d-flex align-items-center justify-content-between">
    <a class="navbar-brand" href="index.php">
      <img src="assets/denteaselogo.png" alt="DentEase logo">
      DentEase
    </a>
    <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#deNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse flex-grow-0 d-lg-flex" id="deNav">
      <ul class="navbar-nav flex-row gap-1 me-4">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="services-v2.php">Services</a></li>
        <li class="nav-item"><a class="nav-link" href="about-v2.php">About</a></li>
        <li class="nav-item"><a class="nav-link" href="contact-info-v2.php">Contact & Info</a></li>
        <?php if ($isLoggedIn): ?><li class="nav-item"><a class="nav-link" href="my-appointments-v2.php">My Appointments</a></li><?php endif; ?>
      </ul>
    </div>
    <div class="auth-area" id="authArea">
      <?php if ($isLoggedIn): ?>
        <span class="user-chip">Hi, <strong><?php echo htmlspecialchars($userFirstName); ?></strong></span>
        <a href="logout-v2.php" class="btn-cta-ghost">Log Out</a>
      <?php else: ?>
        <a href="signin-login-v2.php" class="btn-cta">Log In / Sign Up</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<header class="de-hero">
  <div class="container-narrow hero-sm">
    <span class="de-hero-eyebrow">Your visits</span>
    <h1>My appointments</h1>
    <p class="lead" style="max-width:60ch;">Track the status of every request, and cancel a visit you can no longer make.</p>
    <?php if (!empty($_COOKIE["visit_count"])): ?>
      <p style="margin:.4rem 0 0; opacity:.8; font-size:.92rem;">
        You have visited DentEase <?php echo (int) $_COOKIE["visit_count"]; ?> time<?php echo (int) $_COOKIE["visit_count"] === 1 ? "" : "s"; ?><?php echo !empty($_SESSION["last_visit"]) ? ". Last visit: " . e(date("M j, Y g:i A", strtotime($_SESSION["last_visit"]))) : ""; ?>.
      </p>
    <?php endif; ?>
  </div>
</header>

<main class="de-main">
  <div class="container-narrow">

    <?php if ($flash): ?>
      <div class="alert alert-<?php echo $flash["type"] === "success" ? "success" : "danger"; ?>" role="status"><?php echo e($flash["msg"]); ?></div>
    <?php endif; ?>

    <nav class="appt-tabs" aria-label="Appointment lists">
      <?php foreach ($tabs as $key => $label): ?>
        <a href="my-appointments-v2.php?tab=<?php echo $key; ?>" class="<?php echo $tab === $key ? "is-on" : ""; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ""; ?>><?php echo e($label); ?><span class="n"><?php echo (int) $counts[$key]; ?></span></a>
      <?php endforeach; ?>
    </nav>

    <?php if (!$rows): ?>
      <div class="panel text-center">
        <p style="margin:0 0 1rem;"><?php echo e($emptyText[$tab]); ?></p>
        <a href="contact-info-v2.php" class="btn-navy">Book an appointment</a>
      </div>
    <?php else: ?>
      <?php foreach ($rows as $r): ?>
        <?php
          $when      = strtotime($r["appt_date"] . " " . $r["appt_time"]);
          $canCancel = in_array($r["status"], ["pending", "confirmed"], true) && $when > time();
        ?>
        <article class="appt-row">
          <div class="appt-when">
            <strong><?php echo e(date("D, M j, Y", $when)); ?></strong>
            <span><?php echo e(date("g:i A", $when)); ?></span>
          </div>
          <div class="appt-what">
            <strong><?php echo e($r["service"] ?: "Dental visit"); ?></strong>
            <span><?php echo $r["dentist"] ? "with " . e($r["dentist"]) : "Dentist to be assigned"; ?></span>
            <?php if ($r["status"] === "pending"): ?>
              <span class="appt-note-soft">Waiting for the clinic to confirm.</span>
            <?php elseif ($r["status"] === "rejected" && $r["reject_reason"]): ?>
              <span class="appt-note">Reason: <?php echo e($r["reject_reason"]); ?></span>
            <?php endif; ?>
          </div>
          <div class="appt-status"><span class="status-badge status-<?php echo e($r["status"]); ?>"><?php echo e($labels[$r["status"]] ?? $r["status"]); ?></span></div>
          <div class="appt-actions">
            <?php if ($canCancel): ?>
              <form method="post" action="cancel-appointment-v2.php" onsubmit="return confirm('Cancel this appointment? This frees the slot for other patients.');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $r["appointment_id"]; ?>">
                <button type="submit" class="btn-navy-outline btn-appt">Cancel</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>

  </div>
</main>

<?php include __DIR__ . "/../includes/footer-v2.php"; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/script-v2.js"></script>
<?php include __DIR__ . "/../includes/notify-v2.php"; ?>
</body>
</html>