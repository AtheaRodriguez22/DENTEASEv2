<?php
require_once __DIR__ . '/../includes/admin-boot.php';
$pdo = db();

$tab = ($_GET['tab'] ?? $_POST['tab'] ?? 'sp') === 'hmo' ? 'hmo' : 'sp';
$table = $tab === 'hmo' ? 'hmos' : 'specializations';
$label = $tab === 'hmo' ? 'HMO' : 'specialization';
$back  = 'lookups.php?tab=' . $tab;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');                 // HMO only: shown on the Services page

    try {
        if ($action === 'add' || $action === 'rename') {
            if ($name === '' || strlen($name) > 80) { flash_set('error', 'Enter a name (up to 80 characters).'); redirect($back); }
            if (strlen($desc) > 300) { flash_set('error', 'The description is limited to 300 characters.'); redirect($back); }
            $descValue = $desc !== '' ? $desc : null;
            $err = null;
            $logo = $tab === 'hmo' ? upload_image('logo', 'hmos', $err) : null;
            if ($err) { flash_set('error', $err); redirect($back); }

            if ($action === 'add') {
                if ($tab === 'hmo') { $pdo->prepare('INSERT INTO hmos (name, logo, description) VALUES (?, ?, ?)')->execute([$name, $logo, $descValue]); }
                else                { $pdo->prepare('INSERT INTO specializations (name) VALUES (?)')->execute([$name]); }
                flash_set('success', ucfirst($label) . ' added.');
            } else {
                if ($tab === 'hmo') {
                    $oldLogo = null;
                    if ($logo) {                               // a new logo replaces the old one
                        $q = $pdo->prepare('SELECT logo FROM hmos WHERE id = ?');
                        $q->execute([$id]);
                        $oldLogo = $q->fetchColumn() ?: null;
                    }
                    $pdo->prepare('UPDATE hmos SET name = ?, description = ?' . ($logo ? ', logo = ?' : '') . ' WHERE id = ?')->execute($logo ? [$name, $descValue, $logo, $id] : [$name, $descValue, $id]);
                    delete_upload($oldLogo);
                } else {
                    $pdo->prepare('UPDATE specializations SET name = ? WHERE id = ?')->execute([$name, $id]);
                }
                flash_set('success', ucfirst($label) . ' updated.');
            }
        } elseif ($action === 'delete') {
            $use = $tab === 'hmo'
                ? 'SELECT COUNT(*) FROM dentist_hmos WHERE hmo_id = ?'
                : 'SELECT COUNT(*) FROM dentists WHERE specialization_id = ?';
            $n = $pdo->prepare($use);
            $n->execute([$id]);
            if ((int)$n->fetchColumn() > 0) {
                flash_set('error', 'Cannot delete: a dentist still uses this ' . $label . '.');
            } else {
                $oldLogo = null;
                if ($tab === 'hmo') {
                    $q = $pdo->prepare('SELECT logo FROM hmos WHERE id = ?');
                    $q->execute([$id]);
                    $oldLogo = $q->fetchColumn() ?: null;
                }
                $pdo->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
                delete_upload($oldLogo);
                flash_set('success', ucfirst($label) . ' deleted.');
            }
        }
    } catch (PDOException $e) {
        delete_upload(isset($logo) ? $logo : null);            // a logo uploaded for a save that failed
        flash_set('error', $e->getCode() === '23000' ? 'That ' . $label . ' already exists.' : 'Could not save. Try again.');
    }
    redirect($back);
}

$list = $pdo->query("SELECT * FROM $table ORDER BY name")->fetchAll();
$editId = (int)($_GET['edit'] ?? 0);

$pageTitle = 'Lookups';
$active    = 'lookups';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head"><div><h2>Lookups</h2><p>Reference lists used by the dentist form and the public site. A name that is in use cannot be deleted.</p></div></div>

<section class="panel">
  <nav class="tabs" aria-label="Lookup lists">
    <a href="lookups.php?tab=sp" class="<?= $tab === 'sp' ? 'is-on' : '' ?>">Specializations</a>
    <a href="lookups.php?tab=hmo" class="<?= $tab === 'hmo' ? 'is-on' : '' ?>">HMOs</a>
  </nav>

  <form class="filters" method="post" action="lookups.php" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><input type="hidden" name="action" value="add">
    <div class="field"><label for="name">New <?= e($label) ?></label><input id="name" type="text" name="name" maxlength="80" required></div>
    <?php if ($tab === 'hmo'): ?>
      <div class="field"><label for="logo">Logo (optional)</label><input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp"></div>
      <div class="field" style="flex:1; min-width:260px"><label for="description">Short description (shown on the Services page)</label>
        <textarea id="description" name="description" rows="2" maxlength="300" placeholder="Example: Accepted for cleanings and check-ups. Bring your HMO card and a valid ID."></textarea></div>
    <?php endif; ?>
    <div class="field" style="justify-content:flex-end"><button class="btn" type="submit">Add <?= e($label) ?></button></div>
  </form>

  <?php if (!$list): ?>
    <p class="empty">Nothing here yet.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><?php if ($tab === 'hmo'): ?><th>Logo</th><th>Description</th><?php endif; ?><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <?php if ($editId === (int)$r['id']): ?>
      <tr><td colspan="<?= $tab === 'hmo' ? 4 : 2 ?>">
        <form class="inline" method="post" action="lookups.php" enctype="multipart/form-data">
          <?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <div class="field"><label for="rn">Name</label><input id="rn" type="text" name="name" maxlength="80" required value="<?= e($r['name']) ?>"></div>
          <?php if ($tab === 'hmo'): ?><div class="field"><label for="rl">New logo (optional)</label><input id="rl" type="file" name="logo" accept="image/jpeg,image/png,image/webp"></div>
          <div class="field" style="flex:1; min-width:260px"><label for="rd">Short description</label><textarea id="rd" name="description" rows="2" maxlength="300"><?= e($r['description'] ?? '') ?></textarea></div><?php endif; ?>
          <button class="btn btn-sm" type="submit">Save</button><a class="btn btn-sm btn-ghost" href="<?= e($back) ?>">Cancel</a>
        </form></td></tr>
      <?php else: ?>
      <tr>
        <td><?= e($r['name']) ?></td>
        <?php if ($tab === 'hmo'): ?><td><?= $r['logo'] ? '<img class="thumb" src="' . e(BASE_URL) . '/uploads/' . e($r['logo']) . '" alt="">' : '-' ?></td>
        <td style="white-space:normal; max-width:420px"><?= e(($r['description'] ?? '') !== '' ? $r['description'] : '-') ?></td><?php endif; ?>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-ghost" href="<?= e($back) ?>&amp;edit=<?= (int)$r['id'] ?>"><?= $tab === 'hmo' ? 'Edit' : 'Rename' ?></a>
          <form method="post" data-confirm="Delete <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-no" name="action" value="delete" type="submit">Delete</button></form>
        </div></td>
      </tr>
      <?php endif; ?>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
