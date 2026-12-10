<?php
require_once __DIR__ . '/../includes/admin-boot.php';
require_once __DIR__ . '/includes/appt-lib.php';
$pdo = db();

$statuses = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed',
             'cancelled' => 'Cancelled', 'rejected' => 'Rejected', 'no_show' => 'No-show'];

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-t');
$fd   = (int)($_GET['dentist'] ?? 0);
$fv   = (int)($_GET['service'] ?? 0);
$fs   = $_GET['status'] ?? '';

$where = []; $args = [];
if (valid_date($from))     { $where[] = 'a.appt_date >= ?'; $args[] = $from; }
if (valid_date($to))       { $where[] = 'a.appt_date <= ?'; $args[] = $to; }
if ($fd)                   { $where[] = 'a.dentist_id = ?'; $args[] = $fd; }
if ($fv)                   { $where[] = 'a.service_id = ?'; $args[] = $fv; }
if (isset($statuses[$fs])) { $where[] = 'a.status = ?';     $args[] = $fs; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

/* ---------- CSV export (before any HTML) ---------- */
if (($_GET['export'] ?? '') === 'csv') {
    $st = $pdo->prepare(SELECT_APPT . " $w ORDER BY a.appt_date, a.appt_time");
    $st->execute($args);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dentease-appointments-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Patient', 'Phone', 'Service', 'Dentist', 'Date', 'Time', 'Status']);
    $safe = function ($v) { $v = (string)$v; return $v !== '' && strpos('=+-@', $v[0]) !== false ? "'" . $v : $v; };   // stops spreadsheet formula injection
    foreach ($st->fetchAll() as $r) {
        fputcsv($out, [$r['id'], $safe($r['full_name']), $safe($r['phone']), $safe($r['service']), $safe($r['dentist']),
                       $r['appt_date'], $r['appt_time'], $r['status']]);
    }
    fclose($out);
    exit;
}

$sum = $pdo->prepare("SELECT COUNT(*) AS total,
        COUNT(*) FILTER (WHERE a.status = 'completed') AS completed,
        COUNT(*) FILTER (WHERE a.status IN ('cancelled','rejected')) AS dropped,
        COUNT(*) FILTER (WHERE a.status = 'no_show') AS noshow
    FROM appointments a $w");
$sum->execute($args);
$t = $sum->fetch();
$total = (int)$t['total'];
$noRate = $total ? round(((int)$t['noshow']) / $total * 100) : 0;

$group = function (string $col, string $join, string $alias) use ($pdo, $w, $args) {
    $st = $pdo->prepare("SELECT COALESCE($col, 'Not set') AS label, COUNT(*) AS total,
            COUNT(*) FILTER (WHERE a.status = 'completed') AS completed, COUNT(*) FILTER (WHERE a.status = 'pending') AS pending
        FROM appointments a $join $w GROUP BY 1 ORDER BY total DESC");
    $st->execute($args);
    return $st->fetchAll();
};
$byDentist = $group('d.name', 'LEFT JOIN dentists d ON d.id = a.dentist_id', 'd');
$byService = $group('s.name', 'LEFT JOIN services s ON s.id = a.service_id', 's');

$st = $pdo->prepare("SELECT to_char(a.appt_date, 'Mon YYYY') AS label, COUNT(*) AS total,
        COUNT(*) FILTER (WHERE a.status = 'completed') AS completed, COUNT(*) FILTER (WHERE a.status = 'pending') AS pending
    FROM appointments a $w GROUP BY to_char(a.appt_date, 'YYYY-MM'), 1 ORDER BY to_char(a.appt_date, 'YYYY-MM')");
$st->execute($args);
$byMonth = $st->fetchAll();

$dentists = $pdo->query('SELECT id, name FROM dentists ORDER BY name')->fetchAll();
$services = $pdo->query('SELECT id, name FROM services ORDER BY name')->fetchAll();
$csvLink  = 'reports.php?' . http_build_query(array_merge($_GET, ['export' => 'csv']));

$pageTitle = 'Reports';
$active    = 'reports';
require_once __DIR__ . '/includes/admin-header.php';

function report_table(string $title, string $first, array $rows): void { ?>
  <section class="panel">
    <div class="panel-head"><h3><?= e($title) ?></h3></div>
    <?php if (!$rows): ?><p class="empty">No data for these filters.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th><?= e($first) ?></th><th>Total</th><th>Completed</th><th>Pending</th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['label']) ?></td><td><?= (int)$r['total'] ?></td><td><?= (int)$r['completed'] ?></td><td><?= (int)$r['pending'] ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
  </section>
<?php } ?>

<div class="page-head">
  <div><h2>Reports</h2><p>Built live from every appointment, including walk-ins and status changes.</p></div>
  <div class="actions">
    <a class="btn btn-ghost" href="<?= e($csvLink) ?>">Export CSV</a>
    <button class="btn btn-ghost" type="button" onclick="window.print()">Print</button>
  </div>
</div>

<section class="panel">
  <form class="filters" method="get" action="reports.php">
    <div class="field"><label for="from">From</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label for="to">To</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field"><label for="dentist">Dentist</label>
      <select id="dentist" name="dentist"><option value="">All dentists</option>
        <?php foreach ($dentists as $d): ?><option value="<?= (int)$d['id'] ?>"<?= $fd === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="service">Service</label>
      <select id="service" name="service"><option value="">All services</option>
        <?php foreach ($services as $s): ?><option value="<?= (int)$s['id'] ?>"<?= $fv === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status"><option value="">All statuses</option>
        <?php foreach ($statuses as $k => $v): ?><option value="<?= e($k) ?>"<?= $fs === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field" style="justify-content:flex-end"><button class="btn" type="submit">Apply filters</button></div>
  </form>
</section>

<section class="strip" aria-label="Report summary">
  <div class="strip-cell"><div class="strip-label">Total appointments</div><div class="strip-num"><?= $total ?></div></div>
  <div class="strip-cell"><div class="strip-label">Completed</div><div class="strip-num"><?= (int)$t['completed'] ?></div></div>
  <div class="strip-cell"><div class="strip-label">Cancelled or rejected</div><div class="strip-num"><?= (int)$t['dropped'] ?></div></div>
  <div class="strip-cell"><div class="strip-label">No-show rate</div><div class="strip-num"><?= $noRate ?>%</div></div>
</section>

<?php report_table('By dentist', 'Dentist', $byDentist); ?>
<?php report_table('By service', 'Service', $byService); ?>
<?php report_table('By month', 'Month', $byMonth); ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
