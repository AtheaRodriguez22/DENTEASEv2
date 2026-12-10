<?php
require_once __DIR__ . '/../includes/admin-boot.php';
require_once __DIR__ . '/includes/appt-lib.php';
$pdo = db();

$dentists = $pdo->query('SELECT id, name FROM dentists ORDER BY name')->fetchAll();
$did = (int)($_POST['dentist_id'] ?? $_GET['dentist'] ?? ($dentists[0]['id'] ?? 0));
$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $back = 'schedules.php?dentist=' . $did;

    $ok = $pdo->prepare('SELECT COUNT(*) FROM dentists WHERE id = ?');
    $ok->execute([$did]);
    if (!(int)$ok->fetchColumn()) { flash_set('error', 'Choose a dentist.'); redirect('schedules.php'); }

    if ($action === 'hours') {
        $rows = []; $errors = [];
        foreach ($days as $n => $label) {
            if (empty($_POST['work'][$n])) { continue; }
            $start = $_POST['start'][$n] ?? ''; $end = $_POST['end'][$n] ?? ''; $slot = (int)($_POST['slot'][$n] ?? 30);
            if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) { $errors[] = "$label: enter both times."; continue; }
            if ($end <= $start)                    { $errors[] = "$label: the end time must be after the start time."; continue; }
            if (!in_array($slot, [15, 30, 45, 60], true)) { $errors[] = "$label: choose a slot length."; continue; }
            $rows[] = [$did, $n, $start, $end, $slot];
        }
        if ($errors) { flash_set('error', implode(' ', $errors)); redirect($back); }
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM schedules WHERE dentist_id = ?')->execute([$did]);
        $ins = $pdo->prepare('INSERT INTO schedules (dentist_id, day_of_week, start_time, end_time, slot_minutes) VALUES (?, ?, ?, ?, ?)');
        foreach ($rows as $r) { $ins->execute($r); }
        $pdo->commit();
        flash_set('success', 'Working hours saved.');

    } elseif ($action === 'block') {
        $date = $_POST['blocked_date'] ?? '';
        $reason = trim($_POST['reason'] ?? '') ?: 'Blocked';
        if (!valid_date($date) || $date < date('Y-m-d')) { flash_set('error', 'Pick a valid date that is not in the past.'); redirect($back); }
        if (strlen($reason) > 150) { flash_set('error', 'The reason is limited to 150 characters.'); redirect($back); }
        $pdo->prepare('INSERT INTO blocked_dates (dentist_id, blocked_date, reason) VALUES (?, ?, ?)
                       ON CONFLICT (dentist_id, blocked_date) DO UPDATE SET reason = EXCLUDED.reason')->execute([$did, $date, $reason]);
        flash_set('success', fmt_date($date) . ' is now blocked. Its slots are closed.');

    } elseif ($action === 'unblock') {
        $pdo->prepare('DELETE FROM blocked_dates WHERE id = ? AND dentist_id = ?')->execute([(int)($_POST['id'] ?? 0), $did]);
        flash_set('success', 'Block removed.');
    }
    redirect($back);
}

$sched = [];
$blocks = [];
if ($did) {
    $st = $pdo->prepare("SELECT day_of_week, to_char(start_time, 'HH24:MI') AS s, to_char(end_time, 'HH24:MI') AS e, slot_minutes FROM schedules WHERE dentist_id = ?");
    $st->execute([$did]);
    foreach ($st->fetchAll() as $r) { $sched[(int)$r['day_of_week']] = $r; }
    $st = $pdo->prepare('SELECT id, blocked_date, reason FROM blocked_dates WHERE dentist_id = ? ORDER BY blocked_date');
    $st->execute([$did]);
    $blocks = $st->fetchAll();
}

$pageTitle = 'Schedules';
$active    = 'schedules';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head"><div><h2>Schedules</h2><p>Working hours and blocked dates decide which slots patients and walk-ins can book.</p></div></div>

<?php if (!$dentists): ?>
  <section class="panel"><p class="empty">Add a dentist first.</p></section>
<?php else: ?>
<section class="panel">
  <form class="filters" method="get" action="schedules.php">
    <div class="field"><label for="dentist">Dentist</label>
      <select id="dentist" name="dentist" onchange="this.form.submit()">
        <?php foreach ($dentists as $d): ?><option value="<?= (int)$d['id'] ?>"<?= $did === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
      </select></div>
  </form>

  <form method="post" action="schedules.php">
    <?= csrf_field() ?><input type="hidden" name="action" value="hours"><input type="hidden" name="dentist_id" value="<?= $did ?>">
    <div class="day-grid">
      <span class="h">Day</span><span class="h">Works</span><span class="h">Start</span><span class="h">End</span><span class="h col-slot">Slot length</span>
      <?php foreach ($days as $n => $label): $r = $sched[$n] ?? null; ?>
        <span><?= e($label) ?></span>
        <input type="checkbox" name="work[<?= $n ?>]" value="1" aria-label="<?= e($label) ?> is a working day"<?= $r ? ' checked' : '' ?>>
        <input type="time" name="start[<?= $n ?>]" value="<?= e($r['s'] ?? '09:00') ?>" aria-label="<?= e($label) ?> start time">
        <input type="time" name="end[<?= $n ?>]" value="<?= e($r['e'] ?? '17:00') ?>" aria-label="<?= e($label) ?> end time">
        <select name="slot[<?= $n ?>]" aria-label="<?= e($label) ?> slot length">
          <?php foreach ([15, 30, 45, 60] as $m): ?><option value="<?= $m ?>"<?= (int)($r['slot_minutes'] ?? 30) === $m ? ' selected' : '' ?>><?= $m ?> minutes</option><?php endforeach; ?>
        </select>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save working hours</button></div>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><h3>Blocked dates</h3></div>
  <form class="filters" method="post" action="schedules.php">
    <?= csrf_field() ?><input type="hidden" name="action" value="block"><input type="hidden" name="dentist_id" value="<?= $did ?>">
    <div class="field"><label for="bd">Date</label><input id="bd" type="date" name="blocked_date" min="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="field"><label for="br">Reason</label><input id="br" type="text" name="reason" maxlength="150" placeholder="Leave, holiday"></div>
    <div class="field" style="justify-content:flex-end"><button class="btn" type="submit">Block date</button></div>
  </form>
  <?php if (!$blocks): ?>
    <p class="empty">No blocked dates for this dentist.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Reason</th><th></th></tr></thead>
    <tbody><?php foreach ($blocks as $b): ?>
      <tr><td><?= e(fmt_date($b['blocked_date'])) ?></td><td><?= e($b['reason']) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unblock"><input type="hidden" name="dentist_id" value="<?= $did ?>"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
          <button class="btn btn-sm btn-ghost" type="submit">Remove</button></form></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
