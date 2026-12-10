<?php
require_once __DIR__ . '/../includes/admin-boot.php';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE dentists SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash_set('success', 'Dentist status updated.');

    } elseif ($action === 'delete') {
        $n = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE dentist_id = ?');
        $n->execute([$id]);
        if ((int)$n->fetchColumn() > 0) {
            flash_set('error', 'Cannot delete: this dentist has appointment records. Deactivate instead.');
        } else {
            $p = $pdo->prepare('SELECT photo FROM dentists WHERE id = ?');
            $p->execute([$id]);
            $oldPhoto = $p->fetchColumn();
            $pdo->prepare('DELETE FROM dentists WHERE id = ?')->execute([$id]);
            delete_upload($oldPhoto ?: null);                  // the photo file goes with the dentist
            flash_set('success', 'Dentist deleted.');
        }

    } elseif ($action === 'save') {
        $name   = trim($_POST['name'] ?? '');
        $spec   = (int)($_POST['specialization_id'] ?? 0) ?: null;
        $bio    = trim($_POST['bio'] ?? '');
        $active = isset($_POST['is_active']) ? 1 : 0;
        $back   = $id ? 'dentists.php?edit=' . $id : 'dentists.php?add=1';

        if ($name === '' || strlen($name) > 100) { flash_set('error', 'Enter the dentist’s name (up to 100 characters).'); redirect($back); }
        if (strlen($bio) > 1000)                 { flash_set('error', 'The bio is limited to 1000 characters.'); redirect($back); }
        $err = null;
        $photo = upload_image('photo', 'dentists', $err);
        if ($err) { flash_set('error', $err); redirect($back); }

        $hmos = array_map('intval', $_POST['hmos'] ?? []);
        $svcs = array_map('intval', $_POST['services'] ?? []);

        $oldPhoto = null;
        if ($id && $photo) {                                   // a new photo replaces the old one
            $p = $pdo->prepare('SELECT photo FROM dentists WHERE id = ?');
            $p->execute([$id]);
            $oldPhoto = $p->fetchColumn() ?: null;
        }

        $pdo->beginTransaction();
        try {
            if ($id) {
                $sql  = 'UPDATE dentists SET name = ?, specialization_id = ?, bio = ?, is_active = ?' . ($photo ? ', photo = ?' : '') . ' WHERE id = ?';
                $args = [$name, $spec, $bio !== '' ? $bio : null, $active];
                if ($photo) { $args[] = $photo; }
                $args[] = $id;
                $pdo->prepare($sql)->execute($args);
            } else {
                $newD = $pdo->prepare('INSERT INTO dentists (name, specialization_id, bio, photo, is_active) VALUES (?, ?, ?, ?, ?) RETURNING id');
                $newD->execute([$name, $spec, $bio !== '' ? $bio : null, $photo, $active]);
                $id = (int)$newD->fetchColumn();
                $ins = $pdo->prepare('INSERT INTO schedules (dentist_id, day_of_week, start_time, end_time, slot_minutes) VALUES (?, ?, ?, ?, ?)');
                for ($day = 1; $day <= 5; $day++) { $ins->execute([$id, $day, '09:00', '17:00', 30]); }   // default Mon-Fri
            }
            $pdo->prepare('DELETE FROM dentist_hmos WHERE dentist_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM dentist_services WHERE dentist_id = ?')->execute([$id]);
            $h = $pdo->prepare('INSERT INTO dentist_hmos (dentist_id, hmo_id) SELECT CAST(? AS INTEGER), id FROM hmos WHERE id = ?');
            foreach ($hmos as $x) { $h->execute([$id, $x]); }
            $s = $pdo->prepare('INSERT INTO dentist_services (dentist_id, service_id) SELECT CAST(? AS INTEGER), id FROM services WHERE id = ?');
            foreach ($svcs as $x) { $s->execute([$id, $x]); }
            $pdo->commit();
            delete_upload($oldPhoto);
            flash_set('success', 'Dentist saved.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            delete_upload($photo);                             // do not keep a photo for a save that failed
            flash_set('error', 'Could not save the dentist. Try again.');
            redirect($back);
        }
    }
    redirect('dentists.php');
}

$specs    = $pdo->query('SELECT id, name FROM specializations ORDER BY name')->fetchAll();
$allHmos  = $pdo->query('SELECT id, name FROM hmos ORDER BY name')->fetchAll();
$allSvcs  = $pdo->query('SELECT id, name FROM services WHERE is_active = 1 ORDER BY name')->fetchAll();

$edit = null; $myHmos = []; $mySvcs = [];
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM dentists WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
    if ($edit) {
        $x = $pdo->prepare('SELECT hmo_id FROM dentist_hmos WHERE dentist_id = ?');     $x->execute([$edit['id']]); $myHmos = $x->fetchAll(PDO::FETCH_COLUMN);
        $x = $pdo->prepare('SELECT service_id FROM dentist_services WHERE dentist_id = ?'); $x->execute([$edit['id']]); $mySvcs = $x->fetchAll(PDO::FETCH_COLUMN);
    }
}
$showForm = isset($_GET['add']) || $edit;

$list = $pdo->query("SELECT d.*, sp.name AS spec,
          (SELECT string_agg(h.name, ', ' ORDER BY h.name) FROM dentist_hmos dh JOIN hmos h ON h.id = dh.hmo_id WHERE dh.dentist_id = d.id) AS hmos
        FROM dentists d LEFT JOIN specializations sp ON sp.id = d.specialization_id ORDER BY d.name")->fetchAll();

$pageTitle = 'Dentists';
$active    = 'dentists';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head">
  <div><h2>Dentists</h2><p>Dentists shown on the public site and in the booking form.</p></div>
  <div class="actions"><a class="btn" href="dentists.php?add=1"><?= icon('plus') ?>Add dentist</a></div>
</div>

<?php if ($showForm): ?>
<section class="panel">
  <div class="panel-head"><h3><?= $edit ? 'Edit ' . e($edit['name']) : 'Add dentist' ?></h3><a href="dentists.php">Cancel</a></div>
  <form method="post" action="dentists.php" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-grid">
      <div class="field"><label for="name">Name</label><input id="name" type="text" name="name" maxlength="100" required value="<?= e($edit['name'] ?? '') ?>"></div>
      <div class="field"><label for="spec">Specialization</label>
        <select id="spec" name="specialization_id"><option value="">None</option>
          <?php foreach ($specs as $s): ?><option value="<?= (int)$s['id'] ?>"<?= (int)($edit['specialization_id'] ?? 0) === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="photo">Photo (JPG, PNG, WEBP, up to 2 MB)</label><input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
      <div class="field wide"><label for="bio">Bio</label><textarea id="bio" name="bio" maxlength="1000"><?= e($edit['bio'] ?? '') ?></textarea></div>
      <div class="field wide"><label>HMOs accepted</label>
        <div class="check-list"><?php foreach ($allHmos as $h): ?>
          <label><input type="checkbox" name="hmos[]" value="<?= (int)$h['id'] ?>"<?= in_array($h['id'], $myHmos) ? ' checked' : '' ?>><?= e($h['name']) ?></label>
        <?php endforeach; ?><?php if (!$allHmos): ?><span class="hint">Add HMOs in Lookups first.</span><?php endif; ?></div></div>
      <div class="field wide"><label>Services offered</label>
        <div class="check-list"><?php foreach ($allSvcs as $s): ?>
          <label><input type="checkbox" name="services[]" value="<?= (int)$s['id'] ?>"<?= in_array($s['id'], $mySvcs) ? ' checked' : '' ?>><?= e($s['name']) ?></label>
        <?php endforeach; ?></div></div>
      <div class="field wide"><label><span class="check-list"><span><input type="checkbox" name="is_active" value="1"<?= !$edit || $edit['is_active'] ? ' checked' : '' ?>> Active (shown on the website and in booking)</span></span></label></div>
    </div>
    <?php if (!$edit): ?><p class="hint" style="padding:0 18px">New dentists get a default Monday to Friday, 9:00 AM to 5:00 PM schedule. Change it in Schedules.</p><?php endif; ?>
    <div class="form-actions"><button class="btn" type="submit">Save dentist</button><a class="btn btn-ghost" href="dentists.php">Cancel</a></div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <?php if (!$list): ?>
    <p class="empty">No dentists yet. Use "Add dentist" to create the first one.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Dentist</th><th>Specialization</th><th>HMOs</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $d): ?>
      <tr>
        <td>
          <?php if ($d['photo']): ?><img class="thumb" src="<?= e(upload_url($d['photo'])) ?>" alt="">
          <?php else: ?><span class="thumb" aria-hidden="true"><?= e(strtoupper(substr(preg_replace('/^Dr\.?\s*/i', '', $d['name']), 0, 1))) ?></span><?php endif; ?>
          <?= e($d['name']) ?></td>
        <td><?= e($d['spec'] ?: '-') ?></td>
        <td><?= e($d['hmos'] ?: '-') ?></td>
        <td><?= $d['is_active'] ? '<span class="badge badge-confirmed">Active</span>' : '<span class="badge badge-cancelled">Inactive</span>' ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-ghost" href="dentists.php?edit=<?= (int)$d['id'] ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
            <button class="btn btn-sm btn-ghost" name="action" value="toggle" type="submit"><?= $d['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
          <form method="post" data-confirm="Delete <?= e($d['name']) ?>? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
            <button class="btn btn-sm btn-no" name="action" value="delete" type="submit">Delete</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
