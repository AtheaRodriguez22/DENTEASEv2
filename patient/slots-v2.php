<?php
// patient/slots-v2.php - returns the open time slots for one dentist on one date (JSON).
// The booking form calls this when the patient picks a dentist and a date.
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/remember.php";
remember_autologin();
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["state" => "login", "slots" => []]);
    exit;
}

require_once __DIR__ . "/../includes/availability.php";

$dentistId = (int) ($_GET["dentist"] ?? 0);
$date      = (string) ($_GET["date"] ?? "");

$today = date("Y-m-d");
$last  = date("Y-m-d", strtotime("+60 days"));

if ($dentistId < 1 || !valid_date($date) || $date < $today || $date > $last) {
    echo json_encode(["state" => "invalid", "slots" => []]);
    exit;
}

$st = db()->prepare("SELECT COUNT(*) FROM dentists WHERE id = ? AND is_active = 1");
$st->execute([$dentistId]);
if ((int) $st->fetchColumn() === 0) {
    echo json_encode(["state" => "invalid", "slots" => []]);
    exit;
}

$info  = day_info($dentistId, $date); // the admin's blocked-date reason is never sent to patients
$slots = [];
foreach (bookable_slots($dentistId, $date) as $t) {
    $slots[] = [
        "value" => $t,
        "label" => date("g:i A", strtotime($date . " " . $t)),
    ];
}

echo json_encode(["state" => $info["state"], "slots" => $slots]);