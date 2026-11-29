<?php
require_once __DIR__ . '/../includes/admin-boot.php';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE services SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash_set('success', 'Service status updated.');

    } elseif ($action === 'delete') {
        $n = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE service_id = ?');
        $n->execute([$id]);
        if ((int)$n->fetchColumn() > 0) {
            flash_set('error', 'Cannot delete: appointments use this service. Deactivate instead.');
        } else {
            $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
            flash_set('success', 'Service deleted.');
        }

    } elseif ($action === 'save') {
        $name  = trim($_POST['name'] ?? '');
        $cat   = trim($_POST['category'] ?? '') ?: 'General';
        $desc  = trim($_POST['description'] ?? '');
        $price = $_POST['price'] ?? '';
        $dur   = (int)($_POST['duration_min'] ?? 30);
        $active = isset($_POST['is_active']) ? 1 : 0;
        $back = $id ? 'services.php?edit=' . $id : 'services.php?add=1';

        if ($name === '' || strlen($name) > 100)          { flash_set('error', 'Enter the service name (up to 100 characters).'); redirect($back); }
        if (strlen($cat) > 60)                             { flash_set('error', 'The category is limited to 60 characters.'); redirect($back); }
        if (!is_numeric($price) || $price < 0)             { flash_set('error', 'Enter a price of 0 or more.'); redirect($back); }
        if ($dur < 10 || $dur > 480)                       { flash_set('error', 'The duration must be between 10 and 480 minutes.'); redirect($back); }

        if ($id) {
            $pdo->prepare('UPDATE services SET category = ?, name = ?, description = ?, price = ?, duration_min = ?, is_active = ? WHERE id = ?')
                ->execute([$cat, $name, $desc !== '' ? $desc : null, $price, $dur, $active, $id]);
        } else {
            $pdo->prepare('INSERT INTO services (category, name, description, price, duration_min, is_active) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$cat, $name, $desc !== '' ? $desc : null, $price, $dur, $active]);
        }
        flash_set('success', 'Service saved.');
    }
    redirect('services.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$showForm = isset($_GET['add']) || $edit;
$list = $pdo->query('SELECT * FROM services ORDER BY category, name')->fetchAll();

$pageTitle = 'Services';
$active    = 'services';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head">
  <div><h2>Services</h2><p>Services shown on the Services page and in the booking form.</p></div>
  <div class="actions"><a class="btn" href="services.php?add=1"><?= icon('plus') ?>Add service</a></div>
</div>

<?php if ($showForm): ?>
<section class="panel">
  <div class="panel-head"><h3><?= $edit ? 'Edit ' . e($edit['name']) : 'Add service' ?></h3><a href="services.php">Cancel</a></div>
  <form method="post" action="services.php">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-grid">
      <div class="field"><label for="name">Name</label><input id="name" type="text" name="name" maxlength="100" required value="<?= e($edit['name'] ?? '') ?>"></div>
      <div class="field"><label for="cat">Category</label><input id="cat" type="text" name="category" maxlength="60" placeholder="Preventive" value="<?= e($edit['category'] ?? '') ?>"></div>
      <div class="field"><label for="price">Price (PHP)</label><input id="price" type="number" name="price" min="0" step="0.01" required value="<?= e($edit['price'] ?? '') ?>"></div>
      <div class="field"><label for="dur">Duration (minutes)</label><input id="dur" type="number" name="duration_min" min="10" max="480" required value="<?= e($edit['duration_min'] ?? 30) ?>"></div>
      <div class="field wide"><label for="desc">Description</label><textarea id="desc" name="description"><?= e($edit['description'] ?? '') ?></textarea></div>
      <div class="field wide"><div class="check-list"><label><input type="checkbox" name="is_active" value="1"<?= !$edit || $edit['is_active'] ? ' checked' : '' ?>>Active (shown on the website and in booking)</label></div></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save service</button><a class="btn btn-ghost" href="services.php">Cancel</a></div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <?php if (!$list): ?>
    <p class="empty">No services yet. Use "Add service" to create the first one.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Service</th><th>Category</th><th>Price</th><th>Duration</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $s): ?>
      <tr>
        <td><?= e($s['name']) ?></td><td><?= e($s['category']) ?></td>
        <td>PHP <?= e(number_format((float)$s['price'], 2)) ?></td><td><?= (int)$s['duration_min'] ?> min</td>
        <td><?= $s['is_active'] ? '<span class="badge badge-confirmed">Active</span>' : '<span class="badge badge-cancelled">Inactive</span>' ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-ghost" href="services.php?edit=<?= (int)$s['id'] ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-sm btn-ghost" name="action" value="toggle" type="submit"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
          <form method="post" data-confirm="Delete <?= e($s['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-sm btn-no" name="action" value="delete" type="submit">Delete</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
