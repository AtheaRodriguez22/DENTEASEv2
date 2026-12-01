<?php
// includes/db-v2.example.php
// Copy this file to db-v2.php and fill in your own values. db-v2.php is ignored by Git.
// Use the same values as in config.php.

$servername = "localhost";
$username   = "root";          // on hosting, the MySQL username from the control panel
$password   = "";              // on hosting, the MySQL password
$database   = "dentease_db";   // on hosting, the full database name from the control panel

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>
