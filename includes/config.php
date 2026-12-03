<?php
// includes/config.php - the real settings file (ignored by Git). Keep it on your computer only.
define('BASE_URL', '/DENTEASEv2');          // XAMPP: the folder name in htdocs. On hosting at the domain root, use ''
define('DB_HOST', 'localhost');
define('DB_NAME', 'dentease_db');           // on hosting this is usually prefixed, for example epiz_12345_dentease
define('DB_USER', 'root');                  // on hosting, the MySQL username from the control panel
define('DB_PASS', '');                      // XAMPP default is empty. On hosting, use the MySQL password
date_default_timezone_set('Asia/Manila');   // same clock for PHP on every host

// Forgot password. There is no mail server on XAMPP, so in demo mode the reset link is shown on the
// page instead of being emailed. Set this to false on a real host that can send mail.
define('RESET_DEMO_MODE', true);
// define('SITE_URL', 'https://yourdomain.com');   // optional: used to build the link in reset emails
