<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_name("dentease_v2");
session_start();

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

// Return false on database errors so the checks below can show a message
mysqli_report(MYSQLI_REPORT_OFF);

require_once __DIR__ . "/../includes/db-v2.php";

$userId = (int) $_SESSION["user_id"];

$fullName          = trim($_POST["txtFullName"] ?? "");
$dob               = $_POST["txtDOB"] ?? "";
$gender            = $_POST["ddlGender"] ?? "";
$phone             = trim($_POST["txtPhone"] ?? "");
$email             = trim($_POST["txtEmail"] ?? "");
$address           = trim($_POST["taAddress"] ?? "");
$preferredDateTime = $_POST["txtPreferredDateTime"] ?? "";
$reason            = $_POST["ddlReason"] ?? "";
$dentist           = trim($_POST["txtDentist"] ?? "");
$medicalConditions = trim($_POST["taMedicalConditions"] ?? "");
$allergies         = trim($_POST["taAllergies"] ?? "");
$medications       = trim($_POST["taMedications"] ?? "");
$pastTreatments    = trim($_POST["taPastTreatments"] ?? "");

// Sends the patient back to the form with their typed answers kept
function showMessage($title, $message)
{
    $_SESSION["booking_data"]  = $_POST;
    $_SESSION["booking_error"] = $title . ": " . $message;
    header("Location: contact-info-v2.php");
    exit;
}

// ---------------------------------------------------------------- validation
$missing = [];
if ($fullName === "")          $missing[] = "Full Name";
if ($dob === "")               $missing[] = "Date of Birth";
if ($gender === "")            $missing[] = "Gender";
if ($phone === "")             $missing[] = "Phone Number";
if ($email === "")             $missing[] = "Email Address";
if ($address === "")           $missing[] = "Address";
if ($preferredDateTime === "") $missing[] = "Preferred Date & Time";
if ($reason === "")            $missing[] = "Reason for Visit";

if (!empty($missing)) {
    showMessage("Missing required fields", "Please fill out: " . implode(", ", $missing));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    showMessage("Invalid email", "Please enter a valid email address.");
}

$timestamp = strtotime($preferredDateTime);
if ($timestamp === false) {
    showMessage("Invalid date", "Please choose a valid date and time.");
}

$apptDate = date("Y-m-d", $timestamp);
$apptTime = date("H:i:s", $timestamp);

// ---------------------------------------------------------------- dentist check
$dentistId = null;
$adminNotes = null;

if ($dentist !== "") {
    $chosen = (int) $dentist;
    $find = $conn->prepare("SELECT id FROM dentists WHERE id = ? AND is_active = 1");
    if ($find === false) {
        showMessage("Database error", $conn->error);
    }
    $find->bind_param("i", $chosen);
    $find->execute();
    $find->bind_result($foundId);
    if ($find->fetch()) {
        $dentistId = $foundId;
    }
    $find->close();
}

// ---------------------------------------------------------------- save appointment
$stmt = $conn->prepare(
    "INSERT INTO appointments
        (user_id, full_name, date_of_birth, gender, phone, email, address,
         dentist_id, appt_date, appt_time, reason,
         medical_conditions, allergies, medications, past_treatments, admin_notes)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);

if ($stmt === false) {
    showMessage("Database error", $conn->error);
}

$stmt->bind_param(
    "issssssissssssss",
    $userId, $fullName, $dob, $gender, $phone, $email, $address,
    $dentistId, $apptDate, $apptTime, $reason,
    $medicalConditions, $allergies, $medications, $pastTreatments, $adminNotes
);

if (!$stmt->execute()) {
    showMessage("Something went wrong", $stmt->error);
}

$stmt->close();
$conn->close();

// Saved successfully, so the kept answers are no longer needed
unset($_SESSION["booking_data"], $_SESSION["booking_error"]);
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
      <li><span class="ico">🦷</span> <?php echo htmlspecialchars($reason); ?></li>
      <li><span class="ico">📞</span> <?php echo htmlspecialchars($phone); ?></li>
      <li><span class="ico">📧</span> <?php echo htmlspecialchars($email); ?></li>
    </ul>

    <div class="d-flex gap-3 justify-content-center mt-4 flex-wrap">
      <a href="index.php" class="btn-navy">Back to Home</a>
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
