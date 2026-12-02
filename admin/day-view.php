<?php
require_once __DIR__ . '/../includes/admin-boot.php';
require_once __DIR__ . '/includes/appt-lib.php';
$pdo = db();

$dentists = $pdo->query('SELECT id, name FROM dentists ORDER BY name')->fetchAll();
$did  = (int)($_GET['dentist'] ?? ($dentists[0]['id'] ?? 0));
$date = $_GET['date'] ?? date('Y-m-d');
if (!valid_date($date)) { $date = date('Y-m-d'); }

$dname = '';
foreach ($dentists as $d) { if ((int)$d['id'] === $did) { $dname = $d['name']; } }
$info = $did ? day_info($did, $date) : ['state' => 'off', 'slots' => []];

$pageTitle = "Dentist's day";
$active    = 'day';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head">
  <div><h2>Dentist's day</h2><p>Free, booked, and blocked slots for one dentist on one date.</p></div>
  <div class="actions"><button class="btn btn-ghost" type="button" onclick="window.print()">Print this day</button></div>
</div>

<section class="panel">
  <form class="filters" method="get" action="day-view.php">
    <div class="field"><label for="dentist">Dentist</label>
      <select id="dentist" name="dentist" onchange="this.form.submit()">
        <?php foreach ($dentists as $d): ?><option value="<?= (int)$d['id'] ?>"<?= $did === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="date">Date</label><input id="date" type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()"></div>
  </form>

  <?php if (!$did): ?>
    <p class="empty">Add a dentist first.</p>
  <?php elseif ($info['state'] === 'off'): ?>
    <p class="empty"><?= e($dname) ?> does not work on <?= e(date('l', strtotime($date))) ?>. Change the working days in Schedules.</p>
  <?php elseif ($info['state'] === 'blocked'): ?>
    <p class="empty"><?= e($dname) ?> is blocked on <?= e(fmt_date($date)) ?> (<?= e($info['reason']) ?>).</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Time</th><th>Status</th><th>Patient and service</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($info['slots'] as $s): ?>
      <tr>
        <td><?= e(fmt_time($s['time'])) ?></td>
        <?php if ($s['state'] === 'free'): ?>
          <td><span class="badge badge-confirmed">Free</span></td><td></td>
          <td><?php if ($date >= date('Y-m-d')): ?>
            <a class="btn btn-sm" href="appointment-add.php?dentist=<?= $did ?>&amp;date=<?= e($date) ?>&amp;time=<?= e($s['time']) ?>">Book walk-in</a>
          <?php endif; ?></td>
        <?php else: ?>
          <td><?= badge($s['appt']['status']) ?></td>
          <td><?= e($s['appt']['full_name']) ?><span class="sub"><?= e($s['appt']['service'] ?: '-') ?></span></td>
          <td><a class="btn btn-sm btn-ghost" href="appointments.php?view=<?= (int)$s['appt']['appointment_id'] ?>">View</a></td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
