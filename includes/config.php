<?php
// includes/config.example.php
// Copy this file to config.php and fill in your own values. config.php is ignored by Git.
define('BASE_URL', '/DENTEASEv2');          // XAMPP: the folder name in htdocs. On hosting at the domain root, use ''
define('DB_HOST', 'localhost');
define('DB_NAME', 'dentease_db');           // on hosting this is usually prefixed, for example epiz_12345_dentease
define('DB_USER', 'root');                  // on hosting, the MySQL username from the control panel
define('DB_PASS', '');                      // XAMPP default is empty. On hosting, use the MySQL password
date_default_timezone_set('Asia/Manila');   // same clock for PHP on every host
