<?php
// patient/forgot-password-v2.php - step 1: ask for the account email and create a reset link.
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/pdo.php";

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$sent      = false;
$demoLink  = "";
$error     = "";
$emailVal  = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $emailVal = trim($_POST["email"] ?? "");
    if (!filter_var($emailVal, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            $st = db()->prepare("SELECT user_id, full_name FROM users WHERE email = ? AND status <> 'disabled'");
            $st->execute([$emailVal]);
            $user = $st->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                db()->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user["user_id"]]);
                db()->prepare(
                    "INSERT INTO password_resets (user_id, token_hash, expires_at)
                     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))"
                )->execute([$user["user_id"], hash("sha256", $token)]);

                $base = defined("SITE_URL") ? SITE_URL
                      : ((!empty($_SERVER["HTTPS"]) ? "https" : "http") . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost"));
                $link = rtrim($base, "/") . BASE_URL . "/patient/reset-password-v2.php?token=" . $token;

                $demo = defined("RESET_DEMO_MODE") ? (bool) RESET_DEMO_MODE : null;   // null = not set in config.php

                if ($demo !== true) {
                    $body = "Hello " . $user["full_name"] . ",\r\n\r\n"
                          . "Use this link to choose a new DentEase password (valid for 1 hour):\r\n" . $link . "\r\n\r\n"
                          . "If you did not ask for this, you can ignore this email.";
                    $mailed = @mail($emailVal, "DentEase password reset", $body, "From: no-reply@dentease.local");
                    if (!$mailed && $demo === null) {
                        $demo = true;       // no mail server and no setting: show the link instead
                    }
                }
                if ($demo === true) {
                    $demoLink = $link;      // demo mode: show the link on the page
                }
            }
            $sent = true;    // same answer whether or not the email exists
        } catch (Throwable $e) {
            $error = "Password reset is not set up yet. Run database/auth-update.sql first.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DentEase | Forgot Password</title>
<link rel="icon" href="assets/denteaselogo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles-v2.css?v=<?php echo @filemtime(__DIR__ . '/css/styles-v2.css'); ?>">
<style>html,body{min-height:100%;} body{background:var(--navy-800);}</style>
</head>
<body>
<main class="auth-shell">
  <div class="container-narrow" style="width:100%;">
    <div class="auth-card">
      <div class="text-center mb-4">
        <img src="assets/denteaselogo.png" alt="DentEase logo" style="height:76px; margin:0 auto 10px;">
        <h2 style="font-size:1.4rem;">Forgot your password?</h2>
        <p style="font-size:.92rem; margin:0;">Enter your email and we'll give you a link to choose a new one.</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 mb-3"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <?php if ($sent): ?>
        <div class="alert alert-success py-2 mb-3">
          If that email belongs to an account, a reset link has been sent. It is valid for 1 hour.
        </div>
        <?php if ($demoLink): ?>
          <div class="alert alert-warning py-2 mb-3" style="font-size:.88rem; word-break:break-all;">
            <strong>Demo mode:</strong> no mail server, so here is your link:<br>
            <a href="<?php echo htmlspecialchars($demoLink); ?>"><?php echo htmlspecialchars($demoLink); ?></a>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <form method="POST" action="forgot-password-v2.php">
          <div class="mb-3">
            <label class="form-label">Email address</label>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required
              value="<?php echo htmlspecialchars($emailVal); ?>">
          </div>
          <button type="submit" class="btn-navy w-100">Send reset link</button>
        </form>
      <?php endif; ?>

      <p class="text-center mt-3 mb-0" style="font-size:.9rem;"><a href="signin-login-v2.php">&larr; Back to log in</a></p>
    </div>
  </div>
</main>
</body>
</html>
