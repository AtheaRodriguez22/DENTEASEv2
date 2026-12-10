<?php
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/remember.php";
remember_autologin();
require_once __DIR__ . "/../includes/visits.php";

header("Cache-Control: no-store, no-cache, must-revalidate");
$isLoggedIn = isset($_SESSION["user_id"]);
$userFirstName = $isLoggedIn ? explode(" ", $_SESSION["user_name"])[0] : "";
require_once __DIR__ . "/../includes/pdo.php";
require_once __DIR__ . "/../includes/helpers.php";

// Services and HMOs are managed by the admin (Clinic setup > Services, Lookups > HMOs)
$services = [];
$hmos     = [];
try {
    $pdoSvc   = db();
    $services = $pdoSvc->query("SELECT id, category, name, description, price, duration_min FROM services WHERE is_active = 1 ORDER BY category, name")->fetchAll();
} catch (Throwable $e) {
    // the page shows its "no services yet" message
}

// Every HMO the admin has added shows here. If the description column has not been added yet, the page still works.
try {
    $hmos = db()->query("SELECT name, logo, description FROM hmos ORDER BY name")->fetchAll();
} catch (Throwable $e) {
    try {
        $hmos = db()->query("SELECT name, logo, NULL AS description FROM hmos ORDER BY name")->fetchAll();
    } catch (Throwable $e2) {
        $hmos = [];
    }
}

// HMO pictures: a logo uploaded in Admin > Lookups > HMOs wins; otherwise the original photo in patient/assets
$staticLogos = [
    "maxicare" => "assets/DENTEASE__1_-hmoremovebg.png",
    "icare"    => "assets/DENTEASE__2_-hmoremovebg.png",
    "etiqa"    => "assets/DENTEASE__3_-hmoremovebg.png",
];
foreach ($hmos as $i => $h) {
    $key = strtolower(trim($h["name"]));
    $hmos[$i]["src"] = !empty($h["logo"]) ? upload_url($h["logo"], "../") : ($staticLogos[$key] ?? "");
}

$byCategory = [];
foreach ($services as $svc) {
    $byCategory[$svc["category"]][] = $svc;
}
$preferred = ["Preventive", "Restorative", "Cosmetic", "Orthodontics", "Surgery"];
$ordered   = [];
foreach ($preferred as $p) {
    if (isset($byCategory[$p])) { $ordered[$p] = $byCategory[$p]; unset($byCategory[$p]); }
}
ksort($byCategory);
$ordered = $ordered + $byCategory;

$intro = [
    "Preventive"   => ["Preventive & general care", "Keeping small problems from becoming big ones"],
    "Restorative"  => ["Restorative treatments", "Repairing and replacing damaged teeth"],
    "Cosmetic"     => ["Cosmetic dentistry", "For a brighter, more confident smile"],
    "Orthodontics" => ["Orthodontics", "Straighter teeth and a better bite"],
    "Surgery"      => ["Oral surgery", "For more advanced procedures"],
];
$u = "?auto=format&fit=crop&w=700&q=80";
$photos = [
    "Preventive"   => ["photo-1606811856475-5e6fcdc6e509", "photo-1606811971618-4486d14f3f99", "photo-1588776814546-1ffcf47267a5"],
    "Restorative"  => ["photo-1598256989800-fe5f95da9787", "photo-1593022356769-11f762e25ed9", "photo-1667133295315-820bb6481730"],
    "Cosmetic"     => ["photo-1677026010083-78ec7f1b84ed", "photo-1489278353717-f64c6ee8a4d2"],
    "Orthodontics" => ["photo-1564420228450-d9a5bc8d6565"],
    "Surgery"      => ["photo-1588776814546-daab30f310ce", "photo-1600170311833-c2cf5280ce49"],
];
$fallbackPhotos = ["photo-1629909613654-28e377c37b09"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DentEase | Services</title>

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
    <span class="de-hero-eyebrow">What we offer</span>
    <h1>Dental services, organized by what you actually need done.</h1>
    <p class="lead" style="max-width:60ch;">From routine cleanings to oral surgery, browse every service category our partner clinics provide.</p>
  </div>
</header>

<main class="de-main">
  <div class="container-narrow">

    <?php if (!$ordered): ?>
      <div class="panel text-center">
        <p style="margin:0;">Our service list is being updated. Please check back soon.</p>
      </div>
    <?php endif; ?>

    <?php $first = true; foreach ($ordered as $category => $items): ?>
      <?php $head = $intro[$category] ?? [$category, "Our " . strtolower($category) . " services"]; ?>
      <div class="section-head"<?php echo $first ? "" : ' style="margin-top:3.2rem;"'; ?>>
        <span class="kicker"><?php echo htmlspecialchars($head[0]); ?></span>
        <h2><?php echo htmlspecialchars($head[1]); ?></h2>
      </div>
      <div class="card-grid">
        <?php foreach ($items as $n => $svc): ?>
          <?php
            $set   = $photos[$category] ?? $fallbackPhotos;
            $photo = "https://images.unsplash.com/" . $set[$n % count($set)] . $u;
            $price = (float) $svc["price"];
          ?>
          <div class="feature-card">
            <div class="thumb"><img src="<?php echo htmlspecialchars($photo); ?>" alt="<?php echo htmlspecialchars($svc["name"]); ?>" loading="lazy"></div>
            <div class="body">
              <span class="category-tag"><?php echo htmlspecialchars($category); ?></span>
              <h4><?php echo htmlspecialchars($svc["name"]); ?></h4>
              <?php if (!empty($svc["description"])): ?>
                <p style="font-size:.94rem;"><?php echo htmlspecialchars($svc["description"]); ?></p>
              <?php endif; ?>
              <div class="svc-meta">
                <span class="svc-price"><?php echo $price > 0 ? "₱" . number_format($price, floor($price) == $price ? 0 : 2) : "Price on request"; ?></span>
                <span><?php echo (int) $svc["duration_min"]; ?> min</span>
              </div>
              <a class="svc-book" href="contact-info-v2.php?service=<?php echo (int) $svc["id"]; ?>">Book this service</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php $first = false; ?>
    <?php endforeach; ?>

    <?php if ($hmos): ?>
    <div class="hmo-strip">
      <h5>ACCREDITED HMOs</h5>
      <p class="hmo-hint">Select an HMO to see details.</p>
      <div class="hmo-logos">
        <?php foreach ($hmos as $h): ?>
          <button type="button" class="hmo-logo-btn" data-bs-toggle="modal" data-bs-target="#hmoViewer"
                  data-src="<?php echo htmlspecialchars($h["src"]); ?>"
                  data-name="<?php echo htmlspecialchars($h["name"]); ?>"
                  data-desc="<?php echo htmlspecialchars((string) ($h["description"] ?? "")); ?>"
                  aria-label="About <?php echo htmlspecialchars($h["name"]); ?>">
            <?php if ($h["src"] !== ""): ?>
              <img src="<?php echo htmlspecialchars($h["src"]); ?>" alt="<?php echo htmlspecialchars($h["name"]); ?>">
            <?php else: ?>
              <span class="hmo-chip"><?php echo htmlspecialchars($h["name"]); ?></span>
            <?php endif; ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</main>

<?php if ($hmos): ?>
<div class="modal fade" id="hmoViewer" tabindex="-1" aria-labelledby="hmoViewerTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="hmoViewerTitle">Accredited HMO</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img id="hmoViewerImg" class="hmo-viewer-img" src="" alt="" hidden>
        <p id="hmoViewerDesc" class="hmo-viewer-desc"></p>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . "/../includes/footer-v2.php"; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($hmos): ?>
<script>
// Selecting an HMO opens its logo and a short description
document.addEventListener("DOMContentLoaded", function () {
  var viewer = document.getElementById("hmoViewer");
  if (!viewer) { return; }
  var img   = document.getElementById("hmoViewerImg");
  var title = document.getElementById("hmoViewerTitle");
  var desc  = document.getElementById("hmoViewerDesc");

  viewer.addEventListener("show.bs.modal", function (event) {
    var button = event.relatedTarget;
    if (!button) { return; }
    var name = button.getAttribute("data-name") || "Accredited HMO";
    var src  = button.getAttribute("data-src");

    title.textContent = name;
    if (src) {
      img.src = src;
      img.alt = name + " logo";
      img.hidden = false;
    } else {
      img.removeAttribute("src");
      img.hidden = true;
    }
    desc.textContent = button.getAttribute("data-desc") || "Ask the clinic about coverage and requirements for this HMO.";
  });
  viewer.addEventListener("hidden.bs.modal", function () { img.removeAttribute("src"); });
});
</script>
<?php endif; ?>
<script src="js/script-v2.js"></script>
<?php include __DIR__ . "/../includes/notify-v2.php"; ?>
</body>
</html>

