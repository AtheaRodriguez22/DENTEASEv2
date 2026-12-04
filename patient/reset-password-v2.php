<?php
// patient/reset-password-v2.php - step 2: the link from the email. Sets a new password.
session_name("dentease_v2");
session_start();
require_once __DIR__ . "/../includes/pdo.php";

$token = (string) ($_GET["token"] ?? $_POST["token"] ?? "");
$hash  = hash("sha256", $token);
$error = "";
$valid = false;
$row   = null;

try {
    $st = db()->prepare("SELECT id, user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()");
    $st->execute([$hash]);
    $row   = $st->fetch();
    $valid = (bool) $row;
} catch (Throwable $e) {
    $error = "Password reset is not set up yet. Run database/auth-update.sql first.";
}

if ($valid && $_SERVER["REQUEST_METHOD"] === "POST") {
    $pw  = (string) ($_POST["password"] ?? "");
    $pw2 = (string) ($_POST["password2"] ?? "");
    if (strlen($pw) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($pw !== $pw2) {
        $error = "The two passwords do not match.";
    } else {
        $pdo = db();
        $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $row["user_id"]]);
        $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$row["user_id"]]);
        $pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ?")->execute([$row["user_id"]]);   // sign out "remembered" devices
        header("Location: signin-login-v2.php?reset=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DentEase | Reset Password</title>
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
        <h2 style="font-size:1.4rem;">Choose a new password</h2>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 mb-3"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <?php if ($valid): ?>
        <form method="POST" action="reset-password-v2.php">
          <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
          <div class="mb-3">
            <label class="form-label">New password</label>
            <input type="password" name="password" class="form-control" minlength="6" placeholder="At least 6 characters" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm new password</label>
            <input type="password" name="password2" class="form-control" minlength="6" required>
          </div>
          <button type="submit" class="btn-navy w-100">Change password</button>
        </form>
      <?php elseif (!$error): ?>
        <div class="alert alert-danger py-2 mb-3">This reset link is invalid or has expired.</div>
        <a href="forgot-password-v2.php" class="btn-navy w-100 d-block text-center">Request a new link</a>
      <?php endif; ?>

      <p class="text-center mt-3 mb-0" style="font-size:.9rem;"><a href="signin-login-v2.php">&larr; Back to log in</a></p>
    </div>
  </div>
</main>
</body>
</html>
