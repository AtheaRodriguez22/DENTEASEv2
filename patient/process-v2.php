<?php
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/remember.php";
remember_autologin();

header("Cache-Control: no-store, no-cache, must-revalidate");

// Protect appointment processing: logged-in users only
if (!isset($_SESSION["user_id"])) {
    header("Location: signin-login-v2.php");
    exit;
}

// Only accept real form submissions
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: contact-info-v2.php");
    exit;
}

require_once __DIR__ . "/../includes/helpers.php";
require_once __DIR__ . "/../includes/availability.php";

// Sends the patient back to the form with their typed answers kept
function showMessage($title, $message)
{
    $_SESSION["booking_data"]  = $_POST;
    $_SESSION["booking_error"] = $title . ": " . $message;
    header("Location: contact-info-v2.php");
    exit;
}

// ---------------------------------------------------------------- who may book
if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
    showMessage("Session expired", "Please submit the form again.");
}
if (($_SESSION["role"] ?? "") === "admin") {
    showMessage("Admin account", "Admins book patients through Add walk-in in the admin panel.");
}

$userId = (int) $_SESSION["user_id"];

$fullName          = trim($_POST["txtFullName"] ?? "");
$dob               = $_POST["txtDOB"] ?? "";
$gender            = $_POST["ddlGender"] ?? "";
$phone             = trim($_POST["txtPhone"] ?? "");
if (!preg_match('/^09\d{9}$/', $phone)) {
    $_SESSION["booking_error"] = "Please enter a valid 11-digit mobile number starting with 09.";
    $_SESSION["booking_data"]  = $_POST;
    header("Location: contact-info-v2.php");
    exit;
}
$email             = trim($_POST["txtEmail"] ?? "");
$address           = trim($_POST["taAddress"] ?? "");
$serviceId         = (int) ($_POST["ddlService"] ?? 0);
$dentistId         = (int) ($_POST["txtDentist"] ?? 0);
$apptDate          = $_POST["txtApptDate"] ?? "";
$apptTime          = $_POST["ddlApptTime"] ?? "";
$medicalConditions = trim($_POST["taMedicalConditions"] ?? "");
$allergies         = trim($_POST["taAllergies"] ?? "");
$medications       = trim($_POST["taMedications"] ?? "");
$pastTreatments    = trim($_POST["taPastTreatments"] ?? "");

// ---------------------------------------------------------------- required fields
$missing = [];
if ($fullName === "")   $missing[] = "Full Name";
if ($dob === "")        $missing[] = "Date of Birth";
if ($gender === "")     $missing[] = "Gender";
if ($phone === "")      $missing[] = "Phone Number";
if ($email === "")      $missing[] = "Email Address";
if ($address === "")    $missing[] = "Address";
if ($serviceId < 1)     $missing[] = "Service";
if ($dentistId < 1)     $missing[] = "Dentist";
if ($apptDate === "")   $missing[] = "Preferred Date";
if ($apptTime === "")   $missing[] = "Available Time";

if (!empty($missing)) {
    showMessage("Missing required fields", "Please fill out: " . implode(", ", $missing));
}

// ---------------------------------------------------------------- field rules
if (strlen($fullName) > 100 || strlen($email) > 120 || strlen($address) > 255) {
    showMessage("Entry too long", "Please shorten your name, email, or address.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    showMessage("Invalid email", "Please enter a valid email address.");
}
if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
    showMessage("Invalid phone number", "Use 7 to 20 digits, spaces, +, -, or parentheses.");
}
if (!valid_date($dob) || $dob > date("Y-m-d")) {
    showMessage("Invalid date of birth", "Please enter a valid date of birth.");
}
foreach ([$medicalConditions, $allergies, $medications, $pastTreatments] as $note) {
    if (strlen($note) > 1000) {
        showMessage("Entry too long", "Medical history fields are limited to 1000 characters each.");
    }
}

// ---------------------------------------------------------------- date and time rules
$today = date("Y-m-d");
if (!valid_date($apptDate) || $apptDate < $today || $apptDate > date("Y-m-d", strtotime("+60 days"))) {
    showMessage("Invalid date", "Choose a date from today up to 60 days ahead.");
}
if (!preg_match('/^\d{2}:\d{2}$/', $apptTime)) {
    showMessage("Invalid time", "Please pick a time from the list.");
}

// ---------------------------------------------------------------- service and dentist must exist and match
$pdo = db();

$st = $pdo->prepare("SELECT name FROM services WHERE id = ? AND is_active = 1");
$st->execute([$serviceId]);
$serviceName = $st->fetchColumn();
if ($serviceName === false) {
    showMessage("Service not available", "Please choose a service from the list.");
}

$st = $pdo->prepare("SELECT name FROM dentists WHERE id = ? AND is_active = 1");
$st->execute([$dentistId]);
$dentistName = $st->fetchColumn();
if ($dentistName === false) {
    showMessage("Dentist not available", "Please choose a dentist from the list.");
}

if (!dentist_offers($dentistId, $serviceId)) {
    showMessage("Dentist does not offer this service", "Please choose another dentist or service.");
}

// ---------------------------------------------------------------- re-check the slot and save, in one locked step
$apptDateTime = strtotime($apptDate . " " . $apptTime);
$nullable = function ($v) { return $v !== "" ? $v : null; };

try {
    $pdo->beginTransaction();
    $pdo->query("SELECT id FROM dentists WHERE id = " . $dentistId . " FOR UPDATE")->fetchAll();   // two patients cannot take the same slot

    if (!in_array($apptTime, bookable_slots($dentistId, $apptDate), true)) {
        $pdo->rollBack();
        showMessage("That time is no longer available", "Please pick another time. Someone may have just booked it.");
    }

    // The stored procedure re-validates date, blocked days, working hours and double-booking, then inserts.
    // The last NULL is its OUT parameter (the new appointment id). The insert trigger writes the history row.
    db_set_actor($pdo, $userId);
    $stmt = $pdo->prepare("CALL sp_book_appointment(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NULL)");
    $stmt->execute([
        $userId, $fullName, $dob, $gender, $phone, $email, $address,
        $serviceId, $dentistId, $apptDate, $apptTime . ":00", $serviceName,
        $nullable($medicalConditions), $nullable($allergies), $nullable($medications), $nullable($pastTreatments),
    ]);
    $stmt->closeCursor();
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Postgres SQLSTATE P0001 = one of the RAISE EXCEPTION messages from sp_book_appointment
    if (db_is_booking_rule_error($e)) {
        showMessage("Booking unavailable", db_exception_message($e));
    }
    showMessage("Something went wrong", "We could not save your request. Please try again.");
}

// Saved successfully, so the kept answers are no longer needed
unset($_SESSION["booking_data"], $_SESSION["booking_error"]);
$reason = $serviceName;
$timestamp = $apptDateTime;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DentEase | Appointment Received</title>
<link rel="icon" href="assets/denteaselogo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles-v2.css">
</head>
<body>

<main class="logout-shell">
  <div class="logout-card" style="max-width:520px;">
    <div class="logout-icon">✓</div>
    <h2 style="font-size:1.4rem;">Appointment request received</h2>
    <p>Thank you, <strong><?php echo htmlspecialchars($fullName); ?></strong>. We've recorded your request — the clinic will reach out to confirm your slot.</p>

    <ul class="info-list text-start mt-3">
      <li><span class="ico">🗓️</span> <?php echo htmlspecialchars(date("F j, Y g:i A", $timestamp)); ?></li>
      <li><span class="ico">🦷</span> <?php echo htmlspecialchars($serviceName . " with " . $dentistName); ?></li>
      <li><span class="ico">📞</span> <?php echo htmlspecialchars($phone); ?></li>
      <li><span class="ico">📧</span> <?php echo htmlspecialchars($email); ?></li>
    </ul>

    <div class="d-flex gap-3 justify-content-center mt-4 flex-wrap">
      <a href="my-appointments-v2.php" class="btn-navy">View my appointments</a>
      <a href="index.php" class="btn-navy-outline">Back to Home</a>
    </div>
  </div>
</main>

<footer class="de-footer text-center" style="margin-top:0;">
  <div class="container-narrow">
    <div class="de-footer-bottom text-center" style="border-top:none; margin-top:0; padding-top:0;">
      <span>© 2026 DentEase. Final Project Database Administration & Web Development, Group 6 &mdash; PUP Bi&ntilde;an.</span>
      <span>Made by BSIT students · Polytechnic University of the Philippines</span>
    </div>
  </div>
</footer>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/script-v2.js"></script>
</body>
</html>
