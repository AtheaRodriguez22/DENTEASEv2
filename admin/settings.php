<?php
require_once __DIR__ . '/../includes/admin-boot.php';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'clinic') {
        $fields = ['clinic_name' => 80, 'address' => 200, 'phone' => 30, 'email' => 120, 'hours' => 200];
        $up = $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON CONFLICT (skey) DO UPDATE SET svalue = EXCLUDED.svalue');
        $bad = false;
        foreach ($fields as $key => $max) {
            $val = trim($_POST[$key] ?? '');
            if (strlen($val) > $max || ($key === 'clinic_name' && $val === '')) { $bad = true; break; }
        }
        if ($bad) {
            flash_set('error', 'Check the clinic details: the name is required and some fields are too long.');
        } elseif (trim($_POST['email'] ?? '') !== '' && !filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'The clinic email address is not valid.');
        } else {
            foreach ($fields as $key => $max) { $up->execute([$key, trim($_POST[$key] ?? '')]); }
            flash_set('success', 'Clinic details saved.');
        }

    } elseif ($action === 'password') {
        $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? ''; $conf = $_POST['confirm'] ?? '';
        $st = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
        $st->execute([$_SESSION['user_id']]);
        $hash = $st->fetchColumn();
        if (!$hash || !password_verify($cur, $hash))  { flash_set('error', 'The current password is not correct.'); }
        elseif (strlen($new) < 8)                      { flash_set('error', 'The new password must be at least 8 characters.'); }
        elseif ($new !== $conf)                        { flash_set('error', 'The new passwords do not match.'); }
        else {
            $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            session_regenerate_id(true);
            flash_set('success', 'Password changed.');
        }

    } elseif ($action === 'admin') {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
        if ($name === '' || strlen($name) > 100)             { flash_set('error', 'Enter the admin’s name.'); }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))  { flash_set('error', 'Enter a valid email address.'); }
        elseif (strlen($pass) < 8)                           { flash_set('error', 'The temporary password must be at least 8 characters.'); }
        else {
            $ex = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $ex->execute([$email]);
            if ((int)$ex->fetchColumn() > 0) { flash_set('error', 'That email is already registered.'); }
            else {
                $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'admin')")
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                flash_set('success', 'Admin account created for ' . $email . '.');
            }
        }
    }
    redirect('settings.php');
}

$pageTitle = 'Settings';
$active    = 'settings';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head"><div><h2>Settings</h2><p>Clinic details and your own account.</p></div></div>

<section class="panel">
  <div class="panel-head"><h3>Clinic information</h3></div>
  <form method="post" action="settings.php">
    <?= csrf_field() ?><input type="hidden" name="action" value="clinic">
    <div class="form-grid">
      <div class="field"><label for="clinic_name">Clinic name</label><input id="clinic_name" type="text" name="clinic_name" maxlength="80" required value="<?= e(get_setting('clinic_name', 'DentEase')) ?>"></div>
      <div class="field"><label for="phone">Phone</label><input id="phone" type="text" name="phone" maxlength="30" value="<?= e(get_setting('phone')) ?>"></div>
      <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" maxlength="120" value="<?= e(get_setting('email')) ?>"></div>
      <div class="field wide"><label for="address">Address</label><input id="address" type="text" name="address" maxlength="200" value="<?= e(get_setting('address')) ?>"></div>
      <div class="field wide"><label for="hours">Opening hours</label><input id="hours" type="text" name="hours" maxlength="200" value="<?= e(get_setting('hours')) ?>"><span class="hint">Separate each line with a comma. Example: Mon – Fri: 9:00 AM – 6:00 PM, Saturday: 9:00 AM – 2:00 PM, Sunday: Closed</span></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save clinic details</button></div>
  </form>
</section>

<div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr))">
  <section class="panel">
    <div class="panel-head"><h3>Change my password</h3></div>
    <form method="post" action="settings.php">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="form-grid">
        <div class="field wide"><label for="current">Current password</label><input id="current" type="password" name="current" autocomplete="current-password" required></div>
        <div class="field wide"><label for="new">New password (8 characters or more)</label><input id="new" type="password" name="new" minlength="8" autocomplete="new-password" required></div>
        <div class="field wide"><label for="confirm">Confirm new password</label><input id="confirm" type="password" name="confirm" minlength="8" autocomplete="new-password" required></div>
      </div>
      <div class="form-actions"><button class="btn" type="submit">Change password</button></div>
    </form>
  </section>

  <section class="panel">
    <div class="panel-head"><h3>Add admin account</h3></div>
    <form method="post" action="settings.php">
      <?= csrf_field() ?><input type="hidden" name="action" value="admin">
      <div class="form-grid">
        <div class="field wide"><label for="aname">Name</label><input id="aname" type="text" name="name" maxlength="100" required></div>
        <div class="field wide"><label for="aemail">Email</label><input id="aemail" type="email" name="email" maxlength="120" required></div>
        <div class="field wide"><label for="apass">Temporary password (8 characters or more)</label><input id="apass" type="password" name="password" minlength="8" autocomplete="new-password" required></div>
      </div>
      <div class="form-actions"><button class="btn" type="submit">Create admin</button></div>
    </form>
  </section>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
