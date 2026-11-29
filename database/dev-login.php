<?php
// database/dev-login.php - TEMPORARY. Lets you open the admin side before signin-login-v2.php is updated.
// DELETE this file once the real login sets the role.
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/pdo.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare("SELECT user_id, full_name, email, password FROM users WHERE email = ? AND role = 'admin' AND status = 'active'");
    $st->execute([$_POST['email'] ?? '']);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']    = $u['user_id'];
        $_SESSION['user_name']  = $u['full_name'];
        $_SESSION['user_email'] = $u['email'];
        $_SESSION['role']       = 'admin';
        header('Location: ../admin/dashboard.php');
        exit;
    }
    $msg = 'Wrong email or password.';
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Dev login</title></head>
<body style="font-family:sans-serif;max-width:320px;margin:60px auto">
<h3>Admin dev login</h3><p style="color:#b00"><?= htmlspecialchars($msg) ?></p>
<form method="post">
  <p><input type="email" name="email" placeholder="Email" required style="width:100%;padding:8px"></p>
  <p><input type="password" name="password" placeholder="Password" required style="width:100%;padding:8px"></p>
  <button style="padding:8px 16px">Log in</button>
</form></body></html>
