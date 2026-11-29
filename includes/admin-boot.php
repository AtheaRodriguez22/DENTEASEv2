<?php
// includes/admin-boot.php - first line of every admin page.
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/theme.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/pdo.php';
require_admin();
