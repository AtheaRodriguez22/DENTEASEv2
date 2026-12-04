<?php
// patient/process-message-v2.php - saves a message from the Contact page for the admin's Messages inbox.
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/remember.php";
remember_autologin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: contact-info-v2.php");
    exit;
}

require_once __DIR__ . "/../includes/helpers.php";
require_once __DIR__ . "/../includes/pdo.php";

function bounce($type, $msg, $keep = true)
{
    flash_set($type, $msg);
    if ($keep) {
        $_SESSION["msg_old"] = $_POST;           // so the visitor does not have to retype everything
    }
    header("Location: contact-info-v2.php#message");
    exit;
}

if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
    bounce("error", "Your session expired. Please send the message again.");
}

// A hidden field that people never see. Bots fill it in, so we quietly drop those.
if (!empty($_POST["txtWebsite"])) {
    bounce("success", "Thank you. Your message was sent.", false);
}

// At most 5 messages per hour, and 15 seconds apart, per browser session
$now   = time();
$times = array_filter($_SESSION["msg_times"] ?? [], function ($t) use ($now) { return $t > $now - 3600; });
if (count($times) >= 5) {
    bounce("error", "You have sent several messages already. Please try again later.");
}
if ($times && $now - max($times) < 15) {
    bounce("error", "Please wait a few seconds before sending another message.");
}

$name    = trim($_POST["txtMsgName"] ?? "");
$email   = trim($_POST["txtMsgEmail"] ?? "");
$subject = trim($_POST["txtMsgSubject"] ?? "");
$message = trim($_POST["taMsg"] ?? "");

if ($name === "" || $email === "" || $message === "") {
    bounce("error", "Please fill in your name, email, and message.");
}
if (strlen($name) > 100 || strlen($email) > 120 || strlen($subject) > 150) {
    bounce("error", "Your name, email, or subject is too long.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    bounce("error", "Please enter a valid email address.");
}
if (strlen($message) < 10 || strlen($message) > 2000) {
    bounce("error", "Your message must be between 10 and 2000 characters.");
}

try {
    db()->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)")
        ->execute([$name, $email, $subject !== "" ? $subject : null, $message]);
} catch (Throwable $e) {
    bounce("error", "We could not send your message. Please try again.");
}

$times[] = $now;
$_SESSION["msg_times"] = array_values($times);
unset($_SESSION["msg_old"]);
bounce("success", "Thank you. Your message was sent, and the clinic will reply by email.", false);
