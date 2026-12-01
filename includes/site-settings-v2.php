<?php
// includes/site-settings-v2.php - clinic details that the admin edits in Admin > Settings.
// Every patient page reads them here, so a change in the admin shows up on the website.
require_once __DIR__ . "/pdo.php";

function site_settings()
{
    static $s = null;
    if ($s !== null) {
        return $s;
    }
    // Shown if the settings table is empty or the database is unreachable
    $s = [
        "phone"   => "0991-278-2217",
        "email"   => "denteaseclinic@gmail.com",
        "address" => "Barangay Soro-Soro, Biñan City, Laguna",
        "hours"   => "Mon – Fri: 9:00 AM – 6:00 PM, Saturday: 9:00 AM – 2:00 PM, Sunday: Closed",
    ];
    try {
        $rows = db()->query("SELECT skey, svalue FROM settings WHERE skey IN ('phone','email','address','hours')");
        foreach ($rows as $r) {
            if (trim((string) $r["svalue"]) !== "") {
                $s[$r["skey"]] = trim($r["svalue"]);
            }
        }
    } catch (Throwable $e) {
        // keep the defaults
    }
    return $s;
}

// "Mon-Fri 9-6, Sat 9-2, Sunday closed"  ->  one line per comma
function site_hours_lines($hours)
{
    return array_values(array_filter(array_map("trim", explode(",", $hours)), "strlen"));
}
