<?php
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/remember.php";
remember_autologin();
require_once __DIR__ . "/../includes/visits.php";

header("Cache-Control: no-store, no-cache, must-revalidate");
$isLoggedIn = isset($_SESSION["user_id"]);
$userFirstName = $isLoggedIn ? explode(" ", $_SESSION["user_name"] ?? "")[0] : "";

require_once __DIR__ . "/../includes/db-v2.php";
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/helpers.php";
require_once __DIR__ . "/../includes/site-settings-v2.php";

// Services and dentists come from the admin side. Each dentist lists the service ids they offer.
$services = $conn->query("SELECT id, name FROM services WHERE is_active = 1 ORDER BY category, name")->fetch_all(MYSQLI_ASSOC);
$dentistRows = $conn->query(
    "SELECT d.id, d.name, GROUP_CONCAT(ds.service_id) AS svc
     FROM dentists d LEFT JOIN dentist_services ds ON ds.dentist_id = d.id
     WHERE d.is_active = 1 GROUP BY d.id, d.name ORDER BY d.name"
)->fetch_all(MYSQLI_ASSOC);

$site          = site_settings();
$presetService = (int) ($_GET["service"] ?? 0);        // "Book this service" on the Services page
$msgFlash      = flash_get();                          // result of the message form below
$msgOld        = $_SESSION["msg_old"] ?? [];
unset($_SESSION["msg_old"]);

// What the patient typed last time, if the booking was sent back
$old   = $_SESSION["booking_data"] ?? [];
$error = $_SESSION["booking_error"] ?? "";
unset($_SESSION["booking_error"]);

function old($key, $fallback = "")
{
    global $old;
    return htmlspecialchars((string) ($old[$key] ?? $fallback), ENT_QUOTES, "UTF-8");
}

function picked($key, $value)
{
    global $old;
    return (string) ($old[$key] ?? "") === (string) $value ? "selected" : "";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DentEase | Contact & Info</title>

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
    <span class="de-hero-eyebrow">Book & connect</span>
    <h1>Book your appointment, or reach the clinic directly.</h1>
    <p class="lead" style="max-width:60ch;">Fill out the form below to request a visit, or use the contact details to reach us by phone or email.</p>
  </div>
</header>

<main class="de-main">
  <div class="container-narrow">

    <div class="panel">
      <div class="section-head" style="margin-bottom:1.6rem;">
        <span class="kicker">Appointment request</span>
        <h2>Book your appointment now</h2>
      </div>

      <?php if ($isLoggedIn): ?>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form id="patientForm" method="POST" action="process-v2.php">
        <?php echo csrf_field(); ?>
        <h4 style="font-size:1.1rem;">Personal Details</h4>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Full Name</label>
            <input type="text" name="txtFullName" class="form-control required" placeholder="Enter full name" value="<?php echo old('txtFullName'); ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="txtDOB" class="form-control required" value="<?php echo old('txtDOB'); ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Gender</label>
            <select name="ddlGender" class="form-select required" required>
              <option value="">Select</option>
              <option <?php echo picked('ddlGender', 'Male'); ?>>Male</option>
              <option <?php echo picked('ddlGender', 'Female'); ?>>Female</option>
              <option <?php echo picked('ddlGender', 'Other'); ?>>Other</option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="txtPhone" id="txtPhone" class="form-control required" placeholder="09XXXXXXXXX"
                   inputmode="numeric" maxlength="11" minlength="11" pattern="09[0-9]{9}"
                   title="Enter Phone Number"
                   value="<?php echo old('txtPhone'); ?>" required>
            <div class="form-text">Philippines +63</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email Address</label>
            <input type="email" name="txtEmail" class="form-control required" placeholder="Enter email"
              value="<?php echo old('txtEmail', $_SESSION['user_email'] ?? ''); ?>" required>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Address</label>
          <textarea name="taAddress" class="form-control required" rows="2" placeholder="Enter address" required><?php echo old('taAddress'); ?></textarea>
        </div>

        <h4 style="font-size:1.1rem;">Appointment Details</h4>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label" for="ddlService">Service</label>
            <select name="ddlService" id="ddlService" class="form-select required" required>
              <option value="">Select a service</option>
              <?php foreach ($services as $s): ?>
                <option value="<?php echo (int) $s['id']; ?>" <?php echo picked('ddlService', $s['id']) ?: ((!isset($old['ddlService']) && $presetService === (int) $s['id']) ? 'selected' : ''); ?>><?php echo htmlspecialchars($s['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="txtDentist">Dentist</label>
            <select name="txtDentist" id="txtDentist" class="form-select required" required>
              <option value="">Select a service first</option>
              <?php foreach ($dentistRows as $d): ?>
                <option value="<?php echo (int) $d['id']; ?>" data-services="<?php echo htmlspecialchars((string) $d['svc']); ?>" <?php echo picked('txtDentist', $d['id']); ?>><?php echo htmlspecialchars($d['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label" for="txtApptDate">Preferred Date</label>
            <input type="date" name="txtApptDate" id="txtApptDate" class="form-control required"
                   min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+60 days')); ?>"
                   value="<?php echo old('txtApptDate'); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="ddlApptTime">Available Time</label>
            <select name="ddlApptTime" id="ddlApptTime" class="form-select required" data-selected="<?php echo old('ddlApptTime'); ?>" required>
              <option value="">Choose a service, dentist, and date first</option>
            </select>
            <div class="form-text" id="slotHint"></div>
          </div>
        </div>

        <h4 style="font-size:1.1rem;">Medical & Dental History</h4>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Current Medical Conditions</label>
            <textarea name="taMedicalConditions" class="form-control" rows="2" placeholder="e.g., diabetes, hypertension"><?php echo old('taMedicalConditions'); ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Allergies</label>
            <textarea name="taAllergies" class="form-control" rows="2" placeholder="e.g., medications, anesthesia"><?php echo old('taAllergies'); ?></textarea>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Current Medications</label>
            <textarea name="taMedications" class="form-control" rows="2" placeholder="List medications"><?php echo old('taMedications'); ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Past Dental Treatments or Surgeries</label>
            <textarea name="taPastTreatments" class="form-control" rows="2" placeholder="Describe past treatments"><?php echo old('taPastTreatments'); ?></textarea>
          </div>
        </div>

        <div class="text-center mt-4">
          <button type="submit" name="btnSubmit" class="btn-navy">Submit Information</button>
        </div>
      </form>

      <?php else: ?>
        <p>Please <a href="signin-login-v2.php">log in or sign up</a> to book an appointment.</p>
      <?php endif; ?>
    </div>

    <div class="panel" id="message">
      <div class="section-head" style="margin-bottom:1.2rem;">
        <span class="kicker">Questions?</span>
        <h2>Send the clinic a message</h2>
      </div>

      <?php if ($msgFlash): ?>
        <div class="alert alert-<?php echo $msgFlash["type"] === "success" ? "success" : "danger"; ?>" role="status"><?php echo htmlspecialchars($msgFlash["msg"]); ?></div>
      <?php endif; ?>

      <form method="POST" action="process-message-v2.php">
        <?php echo csrf_field(); ?>
        <div class="hp-field" aria-hidden="true">
          <label>Leave this empty <input type="text" name="txtWebsite" tabindex="-1" autocomplete="off"></label>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label" for="txtMsgName">Your Name</label>
            <input type="text" id="txtMsgName" name="txtMsgName" class="form-control" maxlength="100" required
              value="<?php echo htmlspecialchars((string) ($msgOld["txtMsgName"] ?? ($isLoggedIn ? $_SESSION["user_name"] : ""))); ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="txtMsgEmail">Email Address</label>
            <input type="email" id="txtMsgEmail" name="txtMsgEmail" class="form-control" maxlength="120" required
              value="<?php echo htmlspecialchars((string) ($msgOld["txtMsgEmail"] ?? ($isLoggedIn ? ($_SESSION["user_email"] ?? "") : ""))); ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="txtMsgSubject">Subject (optional)</label>
          <input type="text" id="txtMsgSubject" name="txtMsgSubject" class="form-control" maxlength="150"
            value="<?php echo htmlspecialchars((string) ($msgOld["txtMsgSubject"] ?? "")); ?>">
        </div>
        <div class="mb-3">
          <label class="form-label" for="taMsg">Message</label>
          <textarea id="taMsg" name="taMsg" class="form-control" rows="4" minlength="10" maxlength="2000" required placeholder="Ask about HMOs, hours, or a treatment"><?php echo htmlspecialchars((string) ($msgOld["taMsg"] ?? "")); ?></textarea>
        </div>
        <button type="submit" class="btn-navy">Send message</button>
      </form>
    </div>

    <div class="panel">
      <div class="section-head" style="margin-bottom:1.2rem;">
        <span class="kicker">Reach us directly</span>
        <h2>Contact Information</h2>
      </div>
      <div class="split" style="gap:1.6rem;">
        <div>
          <h4 style="font-size:1.05rem;">Clinic Contact</h4>
          <ul class="info-list">
            <li><span class="ico">🦷</span> General Dentistry | Orthodontics</li>
            <li><span class="ico">📞</span> <?php echo htmlspecialchars($site["phone"]); ?></li>
            <li><span class="ico">📍</span> <?php echo htmlspecialchars($site["address"]); ?></li>
            <li><span class="ico">🕒</span> 3 mins walk from Biñan–Carmona Arc</li>
          </ul>
        </div>
        <div>
          <h4 style="font-size:1.05rem;">Contact</h4>
          <ul class="info-list">
            <li><span class="ico">🎓</span> DentEase Admin</li>
            <li><span class="ico">📧</span> <a href="mailto:<?php echo htmlspecialchars($site["email"]); ?>"><?php echo htmlspecialchars($site["email"]); ?></a></li>
            <li><span class="ico">🏫</span> Biñan, Laguna</li>
          </ul>
        </div>
      </div>
    </div>

  </div>
</main>

<?php include __DIR__ . "/../includes/footer-v2.php"; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/script-v2.js"></script>
<script>
(function () {
  var phone = document.getElementById("txtPhone");
  if (!phone) return;

  function check() {
    var v = phone.value;
    if (v.length > 0 && v.indexOf("09") !== 0 && v.length >= 2) {
      phone.setCustomValidity("Mobile number must start with 09.");
    } else if (v.length > 0 && v.length < 11) {
      phone.setCustomValidity("Mobile number must be exactly 11 digits.");
    } else {
      phone.setCustomValidity("");
    }
  }

  phone.addEventListener("input", function () {
    phone.value = phone.value.replace(/\D/g, "").slice(0, 11);
    check();
  });
  check();
})();
</script>
<?php include __DIR__ . "/../includes/notify-v2.php"; ?>
</body>
</html>