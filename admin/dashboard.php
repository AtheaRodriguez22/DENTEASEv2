<?php
require_once __DIR__ . '/../includes/admin-boot.php';
require_once __DIR__ . '/includes/appt-lib.php';
$pdo = db();

$one = function (string $sql) use ($pdo): int {
    return (int)$pdo->query($sql)->fetchColumn();
};

$stats = [
    ['label' => "Today's appointments", 'value' => $one("SELECT COUNT(*) FROM appointments WHERE appt_date = CURRENT_DATE AND status IN (" . BLOCKING_STATUSES . ")"), 'attention' => false],
    ['label' => 'Pending requests',     'value' => $one("SELECT COUNT(*) FROM appointments WHERE status = 'pending'"), 'attention' => true],
    ['label' => 'Active dentists',      'value' => $one('SELECT COUNT(*) FROM dentists WHERE is_active = 1'), 'attention' => false],
    ['label' => 'Services',             'value' => $one('SELECT COUNT(*) FROM services WHERE is_active = 1'), 'attention' => false],
    ['label' => 'Total visits',         'value' => $one('SELECT COALESCE(SUM(visits), 0) FROM site_visits'), 'attention' => false],
    ['label' => 'Visits today',         'value' => $one('SELECT COALESCE(SUM(visits), 0) FROM site_visits WHERE visit_date = CURRENT_DATE'), 'attention' => false],
];

$pending = $pdo->query(SELECT_APPT . " WHERE a.status = 'pending' ORDER BY a.created_at DESC LIMIT 5")->fetchAll();
$today   = $pdo->query(SELECT_APPT . " WHERE a.appt_date = CURRENT_DATE AND a.status IN ('confirmed','completed') ORDER BY a.appt_time")->fetchAll();

// Appointments per month, last 6 months
$rows = $pdo->query("SELECT to_char(appt_date, 'YYYY-MM') AS ym, COUNT(*) AS c FROM appointments
                     WHERE appt_date >= (date_trunc('month', CURRENT_DATE) - INTERVAL '5 months')::date
                       AND status NOT IN ('cancelled','rejected') GROUP BY 1")->fetchAll(PDO::FETCH_KEY_PAIR);
$monthly = [];
for ($i = 5; $i >= 0; $i--) {
    $t = strtotime("first day of -$i month");
    $monthly[date('M', $t)] = (int)($rows[date('Y-m', $t)] ?? 0);
}
$maxMonth = max(1, max($monthly));

$pageTitle = 'Dashboard';
$active    = 'dashboard';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head">
  <div>
    <h2>Good day, <?= e($_SESSION['user_name'] ?? 'Admin') ?></h2>
    <p><?= e(date('l, F j, Y')) ?>.
       <?= $stats[1]['value'] ? (int)$stats[1]['value'] . ' requests are waiting for a decision.' : 'No requests are waiting.' ?></p>
  </div>
  <div class="actions">
    <a class="btn" href="appointment-add.php"><?= icon('plus') ?>Add walk-in</a>
    <a class="btn btn-ghost" href="dentists.php?add=1"><?= icon('plus') ?>Add dentist</a>
  </div>
</div>

<section class="strip" aria-label="Clinic summary">
  <?php foreach ($stats as $s): ?>
    <div class="strip-cell<?= $s['attention'] && $s['value'] ? ' is-attention' : '' ?>">
      <div class="strip-label"><?= e($s['label']) ?></div>
      <div class="strip-num"><?= number_format($s['value']) ?></div>
    </div>
  <?php endforeach; ?>
</section>

<div class="grid-2">
  <section class="panel" aria-labelledby="pendingTitle">
    <div class="panel-head"><h3 id="pendingTitle">Pending requests</h3><a href="appointments.php?status=pending">View all</a></div>
    <?php if (!$pending): ?>
      <p class="empty">No pending requests. New bookings will appear here.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Patient</th><th>Service</th><th>Requested for</th><th>Decision</th></tr></thead>
      <tbody>
      <?php foreach ($pending as $p): ?>
        <tr>
          <td><?= e($p['full_name']) ?><span class="sub"><?= e($p['email'] ?: $p['phone']) ?></span></td>
          <td><?= e($p['service'] ?: '-') ?><span class="sub"><?= e($p['dentist'] ?: 'No dentist set') ?></span></td>
          <td><?= e(fmt_date($p['appt_date'])) ?><span class="sub"><?= e(fmt_time($p['appt_time'])) ?></span></td>
          <td><div class="row-actions">
            <form method="post" action="appointment-action.php">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="from" value="dashboard">
              <button class="btn btn-sm btn-ok" name="action" value="approve" type="submit">Approve</button>
            </form>
            <a class="btn btn-sm btn-no" href="appointments.php?view=<?= (int)$p['id'] ?>">Reject</a>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="todayTitle">
    <div class="panel-head"><h3 id="todayTitle">Today's schedule</h3><a href="day-view.php">Dentist's day</a></div>
    <?php if (!$today): ?>
      <p class="empty">No confirmed appointments today.</p>
    <?php else: ?>
    <ul class="timeline">
      <?php foreach ($today as $t): ?>
        <li><time><?= e(date('g:i', strtotime($t['appt_time']))) ?></time>
          <div><?= e($t['full_name']) ?> <?= badge($t['status']) ?>
            <div class="sub"><?= e($t['service'] ?: '-') ?> with <?= e($t['dentist'] ?: '-') ?></div></div></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>

<section class="panel" aria-labelledby="chartTitle">
  <div class="panel-head"><h3 id="chartTitle">Appointments per month</h3></div>
  <div class="panel-body">
    <figure style="margin:0" role="img"
            aria-label="Appointments per month: <?= e(implode(', ', array_map(function ($m, $v) { return "$m $v"; }, array_keys($monthly), $monthly))) ?>">
      <div class="bars">
        <?php foreach ($monthly as $m => $v): ?>
          <div class="bar"><span class="bar-val"><?= (int)$v ?></span><div class="bar-fill" style="height: <?= round($v / $maxMonth * 100) ?>%"></div></div>
        <?php endforeach; ?>
      </div>
      <div class="bar-labels"><?php foreach (array_keys($monthly) as $m): ?><span><?= e($m) ?></span><?php endforeach; ?></div>
    </figure>
  </div>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
