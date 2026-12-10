<?php
require_once __DIR__ . '/../includes/admin-boot.php';
require_once __DIR__ . '/includes/appt-lib.php';
$pdo = db();

$statuses = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed',
             'cancelled' => 'Cancelled', 'rejected' => 'Rejected', 'no_show' => 'No-show'];

/* ---------- filters ---------- */
$q    = trim($_GET['q'] ?? '');
$fs   = $_GET['status'] ?? '';
$fd   = (int)($_GET['dentist'] ?? 0);
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

$where = []; $args = [];
if ($q !== '')                { $where[] = '(a.full_name ILIKE ? OR a.email ILIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if (isset($statuses[$fs]))    { $where[] = 'a.status = ?'; $args[] = $fs; }
if ($fd)                      { $where[] = 'a.dentist_id = ?'; $args[] = $fd; }
if (valid_date($from))        { $where[] = 'a.appt_date >= ?'; $args[] = $from; }
if (valid_date($to))          { $where[] = 'a.appt_date <= ?'; $args[] = $to; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$per = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$cnt = $pdo->prepare("SELECT COUNT(*) FROM appointments a $w");
$cnt->execute($args);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page  = min($page, $pages);
$off   = ($page - 1) * $per;

$st = $pdo->prepare(SELECT_APPT . " $w ORDER BY a.appt_date DESC, a.appt_time DESC LIMIT $per OFFSET $off");
$st->execute($args);
$rows = $st->fetchAll();
$dentists = $pdo->query('SELECT id, name FROM dentists ORDER BY name')->fetchAll();

function qs(array $extra = []): string
{
    $p = array_merge($_GET, $extra);
    foreach ($p as $k => $v) { if ($v === '' || $v === null) { unset($p[$k]); } }
    return $p ? '?' . http_build_query($p) : '?';
}

/* ---------- detail view ---------- */
$view = (int)($_GET['view'] ?? 0);
$a = null; $rdate = ''; $rslots = [];
if ($view) {
    $d = $pdo->prepare('SELECT a.*, s.name AS service, d.name AS dentist FROM appointments a
                        LEFT JOIN services s ON s.id = a.service_id LEFT JOIN dentists d ON d.id = a.dentist_id
                        WHERE a.appointment_id = ?');
    $d->execute([$view]);
    $a = $d->fetch() ?: null;
    $rdate = $_GET['rdate'] ?? '';
    if ($a && $a['dentist_id'] && valid_date($rdate) && $rdate >= date('Y-m-d')) {
        $rslots = free_slots((int)$a['dentist_id'], $rdate, $view);
    }
}

$pageTitle = 'Appointments';
$active    = 'appointments';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head">
  <div><h2>Appointments</h2><p>Review requests, update their status, and book walk-ins.</p></div>
  <div class="actions"><a class="btn" href="appointment-add.php"><?= icon('plus') ?>Add walk-in</a></div>
</div>

<?php if ($view && !$a): ?>
  <div class="flash flash-error">Appointment #<?= (int)$view ?> was not found.</div>
<?php endif; ?>

<?php if ($a): ?>
<section class="panel" aria-labelledby="detailTitle">
  <div class="panel-head">
    <h3 id="detailTitle">Appointment #<?= (int)$a['appointment_id'] ?> <?= badge($a['status']) ?></h3>
    <a href="appointments.php">Back to list</a>
  </div>
  <dl class="detail">
    <div><dt>Patient</dt><dd><?= e($a['full_name']) ?></dd></div>
    <div><dt>Phone</dt><dd><?= e($a['phone']) ?></dd></div>
    <div><dt>Email</dt><dd><?= e($a['email'] ?: '-') ?></dd></div>
    <div><dt>Service</dt><dd><?= e($a['service'] ?: '-') ?></dd></div>
    <div><dt>Dentist</dt><dd><?= e($a['dentist'] ?: 'Not assigned') ?></dd></div>
    <div><dt>Date and time</dt><dd><?= e(fmt_date($a['appt_date'])) ?>, <?= e(fmt_time($a['appt_time'])) ?></dd></div>
    <div><dt>Date of birth</dt><dd><?= e(fmt_date($a['date_of_birth'])) ?></dd></div>
    <div><dt>Gender</dt><dd><?= e($a['gender'] ?: '-') ?></dd></div>
    <div><dt>Address</dt><dd><?= e($a['address'] ?: '-') ?></dd></div>
    <div class="wide"><dt>Reason for visit</dt><dd><?= nl2br(e($a['reason'] ?: '-')) ?></dd></div>
    <div><dt>Medical conditions</dt><dd><?= nl2br(e($a['medical_conditions'] ?: '-')) ?></dd></div>
    <div><dt>Allergies</dt><dd><?= nl2br(e($a['allergies'] ?: '-')) ?></dd></div>
    <div><dt>Medications</dt><dd><?= nl2br(e($a['medications'] ?: '-')) ?></dd></div>
    <div><dt>Past dental treatments</dt><dd><?= nl2br(e($a['past_treatments'] ?: '-')) ?></dd></div>
    <?php if ($a['status'] === 'rejected'): ?>
      <div class="wide"><dt>Rejection reason</dt><dd><?= e($a['reject_reason'] ?: '-') ?></dd></div>
    <?php endif; ?>
  </dl>

  <div class="form-grid">
    <?php if ($a['status'] === 'pending'): ?>
      <form method="post" action="appointment-action.php" class="inline">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['appointment_id'] ?>">
        <button class="btn btn-ok" name="action" value="approve" type="submit">Approve request</button>
      </form>
      <form method="post" action="appointment-action.php" class="wide">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['appointment_id'] ?>">
        <div class="field"><label for="reason">Reject with a reason</label>
          <input id="reason" type="text" name="reason" maxlength="255" required placeholder="Example: dentist is unavailable"></div>
        <p><button class="btn btn-no" name="action" value="reject" type="submit">Reject request</button></p>
      </form>
    <?php endif; ?>

    <?php if ($a['status'] === 'confirmed'): ?>
      <form method="post" action="appointment-action.php" class="inline">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['appointment_id'] ?>">
        <button class="btn btn-ok" name="action" value="complete" type="submit">Mark completed</button>
        <button class="btn btn-ghost" name="action" value="no_show" type="submit">Mark no-show</button>
      </form>
    <?php endif; ?>

    <?php if (in_array($a['status'], ['pending', 'confirmed'], true) && $a['dentist_id']): ?>
      <div class="wide">
        <form method="get" class="inline">
          <input type="hidden" name="view" value="<?= (int)$a['appointment_id'] ?>">
          <div class="field"><label for="rdate">Reschedule: new date</label>
            <input id="rdate" type="date" name="rdate" min="<?= e(date('Y-m-d')) ?>" value="<?= e($rdate) ?>" required></div>
          <button class="btn btn-ghost" type="submit">Show open slots</button>
        </form>
        <?php if ($rdate && !$rslots): ?>
          <p class="hint">No open slots on <?= e(fmt_date($rdate)) ?> for <?= e($a['dentist']) ?>.</p>
        <?php elseif ($rslots): ?>
          <form method="post" action="appointment-action.php" class="inline" style="margin-top:10px">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['appointment_id'] ?>"><input type="hidden" name="date" value="<?= e($rdate) ?>">
            <div class="field"><label for="rtime">Open slots on <?= e(fmt_date($rdate)) ?></label>
              <select id="rtime" name="time"><?php foreach ($rslots as $t): ?><option value="<?= e($t) ?>"><?= e(fmt_time($t)) ?></option><?php endforeach; ?></select></div>
            <button class="btn" name="action" value="reschedule" type="submit">Move appointment</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="appointment-action.php" class="wide">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['appointment_id'] ?>">
      <div class="field"><label for="notes">Admin notes</label><textarea id="notes" name="notes" maxlength="2000"><?= e($a['admin_notes'] ?? '') ?></textarea></div>
      <p><button class="btn btn-ghost" name="action" value="notes" type="submit">Save notes</button></p>
    </form>

    <form method="post" action="appointment-action.php" data-confirm="Delete appointment #<?= (int)$a['appointment_id'] ?>? This cannot be undone.">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['appointment_id'] ?>">
      <button class="btn btn-no" name="action" value="delete" type="submit">Delete appointment</button>
    </form>
  </div>
</section>
<?php endif; ?>

<section class="panel">
  <form class="filters" method="get" action="appointments.php">
    <div class="field"><label for="q">Search patient</label><input id="q" type="search" name="q" placeholder="Name or email" value="<?= e($q) ?>"></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status"><option value="">All statuses</option>
        <?php foreach ($statuses as $k => $v): ?><option value="<?= e($k) ?>"<?= $fs === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="dentist">Dentist</label>
      <select id="dentist" name="dentist"><option value="">All dentists</option>
        <?php foreach ($dentists as $d): ?><option value="<?= (int)$d['id'] ?>"<?= $fd === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="from">From</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label for="to">To</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field" style="justify-content:flex-end"><button class="btn" type="submit">Apply filters</button></div>
  </form>

  <?php if (!$rows): ?>
    <p class="empty">No appointments match these filters. Clear a filter to see more.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>Patient</th><th>Service</th><th>Date and time</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>#<?= (int)$r['id'] ?></td>
        <td><?= e($r['full_name']) ?><span class="sub"><?= e($r['phone']) ?></span></td>
        <td><?= e($r['service'] ?: '-') ?><span class="sub"><?= e($r['dentist'] ?: 'No dentist') ?></span></td>
        <td><?= e(fmt_date($r['appt_date'])) ?><span class="sub"><?= e(fmt_time($r['appt_time'])) ?></span></td>
        <td><?= badge($r['status']) ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-ghost" href="appointments.php?view=<?= (int)$r['id'] ?>">View</a>
          <?php if ($r['status'] === 'pending'): ?>
            <form method="post" action="appointment-action.php">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="from" value="list">
              <button class="btn btn-sm btn-ok" name="action" value="approve" type="submit">Approve</button>
            </form>
          <?php endif; ?>
          <form method="post" action="appointment-action.php" data-confirm="Delete appointment #<?= (int)$r['id'] ?>? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="from" value="list">
            <button class="btn btn-sm btn-no" name="action" value="delete" type="submit">Delete</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>

  <div class="pager">
    <span>Showing <?= $total ? $off + 1 : 0 ?> to <?= min($off + $per, $total) ?> of <?= $total ?></span>
    <span>
      <?php if ($page > 1): ?><a class="btn btn-sm btn-ghost" href="<?= e(qs(['page' => $page - 1, 'view' => null, 'rdate' => null])) ?>">Previous</a><?php endif; ?>
      <?php if ($page < $pages): ?><a class="btn btn-sm btn-ghost" href="<?= e(qs(['page' => $page + 1, 'view' => null, 'rdate' => null])) ?>">Next</a><?php endif; ?>
    </span>
  </div>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
