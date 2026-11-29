<?php
// database/create-admin.php - run ONCE in the browser, then DELETE this file.
// URL: http://localhost/DentEaseWebsite/database/create-admin.php
require_once __DIR__ . '/../includes/pdo.php';

$email = 'admin@dentease.com';
$pass  = 'Admin@12345';          // demo password: write it in your documentation, change it after the demo

$pdo = db();
$st = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
$st->execute([$email]);

if ($st->fetch()) {
    $pdo->prepare("UPDATE users SET role = 'admin', status = 'active' WHERE email = ?")->execute([$email]);
    echo 'Admin account already existed. Role set to admin.';
} else {
    $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'admin')")
        ->execute(['Clinic Admin', $email, password_hash($pass, PASSWORD_DEFAULT)]);
    echo 'Admin created. Email: ' . htmlspecialchars($email) . ' / Password: ' . htmlspecialchars($pass);
}
echo '<br><strong>Now delete database/create-admin.php.</strong>';
