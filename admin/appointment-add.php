<?php
// admin/appointment-add.php - walk-in and phone bookings (saved as Confirmed).
require_once __DIR__ . '/../includes/admin-boot.php';
require_once __DIR__ . '/includes/appt-lib.php';
$pdo = db();

$services = $pdo->query('SELECT id, name FROM services WHERE is_active = 1 ORDER BY name')->fetchAll();
$dentists = $pdo->query('SELECT id, name FROM dentists WHERE is_active = 1 ORDER BY name')->fetchAll();

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$src    = $isPost ? $_POST : $_GET;                 // the form re-submits itself with GET to refresh the open slots

$name    = trim($src['name'] ?? '');
$phone   = trim($src['phone'] ?? '');
$email   = trim($src['email'] ?? '');
$service = (int)($src['service'] ?? 0);
$dentist = (int)($src['dentist'] ?? ($dentists[0]['id'] ?? 0));
$date    = $src['date'] ?? date('Y-m-d');
$time    = $src['time'] ?? '';
if (!valid_date($date)) { $date = date('Y-m-d'); }

$serviceIds = array_map('intval', array_column($services, 'id'));
$dentistIds = array_map('intval', array_column($dentists, 'id'));
$slots = ($dentist && in_array($dentist, $dentistIds, true)) ? free_slots($dentist, $date) : [];
$info  = $dentist ? day_info($dentist, $date) : ['state' => 'off'];

if ($isPost) {
    csrf_check();
    $errors = [];
    if ($name === '' || strlen($name) > 100)                          { $errors[] = 'Enter the patient’s name.'; }
    if (!preg_match('/^09[0-9]{9}$/', $phone))                        { $errors[] = 'Enter a valid 11-digit mobile number starting with 09.'; }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))  { $errors[] = 'The email address is not valid.'; }
    if (!in_array($service, $serviceIds, true))                       { $errors[] = 'Choose a service.'; }
    if (!in_array($dentist, $dentistIds, true))                       { $errors[] = 'Choose a dentist.'; }
    if ($date < date('Y-m-d'))                                        { $errors[] = 'The date cannot be in the past.'; }
    if (!in_array($time, $slots, true))                               { $errors[] = 'Pick an open time slot.'; }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $pdo->query('SELECT id FROM dentists WHERE id = ' . (int)$dentist . ' FOR UPDATE');   // serialize bookings per dentist
            if (!in_array($time, free_slots($dentist, $date), true)) {
                $pdo->rollBack();
                $errors[] = 'That slot was just taken. Pick another.';
            } else {
                $pdo->prepare('INSERT INTO appointments (full_name, phone, email, service_id, dentist_id, appt_date, appt_time, status)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$name, $phone, $email !== '' ? $email : null, $service, $dentist, $date, $time . ':00', 'confirmed']);
                $newId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note) VALUES (?, ?, NULL, ?, ?)')
                    ->execute([$newId, $_SESSION['user_id'], 'confirmed', 'Walk-in created by admin']);
                $pdo->commit();
                flash_set('success', 'Walk-in saved as Confirmed (appointment #' . $newId . ').');
                redirect('appointments.php?view=' . $newId);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $errors[] = 'Could not save the appointment. Try again.';
        }
    }
    if ($errors) { flash_set('error', implode(' ', $errors)); }
}

$pageTitle = 'Add walk-in';
$active    = 'appointments';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head"><div><h2>Add walk-in</h2><p>For patients who call or visit. Saved as Confirmed. Only free slots are listed.</p></div></div>

<section class="panel">
  <form method="get" action="appointment-add.php">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="name">Patient name</label><input id="name" type="text" name="name" maxlength="100" value="<?= e($name) ?>" required></div>
      <div class="field"><label for="phone">Phone</label><input id="phone" type="tel" name="phone" placeholder="09XXXXXXXXX" inputmode="numeric" maxlength="11" minlength="11" pattern="09[0-9]{9}" title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09171234567)" value="<?= e($phone) ?>" required></div>
      <div class="field"><label for="email">Email (optional)</label><input id="email" type="email" name="email" maxlength="120" value="<?= e($email) ?>"></div>
      <div class="field"><label for="service">Service</label>
        <select id="service" name="service" required><option value="">Choose a service</option>
          <?php foreach ($services as $s): ?><option value="<?= (int)$s['id'] ?>"<?= $service === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="dentist">Dentist</label>
        <select id="dentist" name="dentist" onchange="this.form.submit()">
          <?php foreach ($dentists as $d): ?><option value="<?= (int)$d['id'] ?>"<?= $dentist === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="date">Date</label>
        <input id="date" type="date" name="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($date) ?>" onchange="this.form.submit()"></div>
      <div class="field wide"><label for="time">Open slot</label>
        <?php if ($slots): ?>
          <select id="time" name="time" required>
            <?php foreach ($slots as $t): ?><option value="<?= e($t) ?>"<?= $time === $t ? ' selected' : '' ?>><?= e(fmt_time($t)) ?></option><?php endforeach; ?>
          </select>
        <?php else: ?>
          <p class="hint"><?php
            if (!$dentist)                         echo 'Add an active dentist first.';
            elseif ($info['state'] === 'off')      echo 'This dentist does not work on that day. Pick another date or dentist.';
            elseif ($info['state'] === 'blocked')  echo 'This date is blocked (' . e($info['reason'] ?? '') . '). Pick another date.';
            else                                   echo 'Every slot is taken on that day. Pick another date.';
          ?></p>
        <?php endif; ?>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit" formmethod="post" <?= $slots ? '' : 'disabled' ?>>Save walk-in</button>
      <a class="btn btn-ghost" href="appointments.php">Cancel</a>
    </div>
  </form>
</section>

<script>
(function () {
  var phone = document.getElementById('phone');
  if (!phone) return;
  function check() {
    var v = phone.value;
    if (v.length >= 2 && v.indexOf('09') !== 0) {
      phone.setCustomValidity('Mobile number must start with 09.');
    } else if (v.length > 0 && v.length < 11) {
      phone.setCustomValidity('Mobile number must be exactly 11 digits.');
    } else {
      phone.setCustomValidity('');
    }
  }
  phone.addEventListener('input', function () {
    phone.value = phone.value.replace(/\D/g, '').slice(0, 11);
    check();
  });
  check();
})();
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>