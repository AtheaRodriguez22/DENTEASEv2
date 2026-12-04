<?php
// patient/cancel-appointment-v2.php - a patient cancels THEIR OWN future appointment (POST only).
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/remember.php";
remember_autologin();

if (!isset($_SESSION["user_id"])) {
    header("Location: signin-login-v2.php");
    exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my-appointments-v2.php");
    exit;
}

require_once __DIR__ . "/../includes/helpers.php";
require_once __DIR__ . "/../includes/pdo.php";

function back($type, $msg)
{
    flash_set($type, $msg);
    header("Location: my-appointments-v2.php");
    exit;
}

if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
    back("error", "Your session expired. Please try again.");
}

$userId = (int) $_SESSION["user_id"];
$id     = (int) ($_POST["id"] ?? 0);
$pdo    = db();

try {
    $pdo->beginTransaction();

    // user_id = ? means a patient can never touch someone else's appointment by editing the form
    $st = $pdo->prepare("SELECT status, appt_date, appt_time FROM appointments WHERE appointment_id = ? AND user_id = ? FOR UPDATE");
    $st->execute([$id, $userId]);
    $a = $st->fetch();

    if (!$a) {
        $pdo->rollBack();
        back("error", "That appointment was not found.");
    }
    if (!in_array($a["status"], ["pending", "confirmed"], true)) {
        $pdo->rollBack();
        back("error", "This appointment can no longer be cancelled.");
    }
    if (strtotime($a["appt_date"] . " " . $a["appt_time"]) <= time()) {
        $pdo->rollBack();
        back("error", "This appointment time has already passed.");
    }

    $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ? AND user_id = ?")->execute([$id, $userId]);
    $pdo->prepare("INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note) VALUES (?, ?, ?, 'cancelled', 'Cancelled by patient')")
        ->execute([$id, $userId, $a["status"]]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    back("error", "We could not cancel the appointment. Please try again.");
}

back("success", "Your appointment was cancelled.");
