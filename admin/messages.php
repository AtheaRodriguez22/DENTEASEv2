<?php
require_once __DIR__ . '/../includes/admin-boot.php';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'unread') {
        $pdo->prepare('UPDATE contact_messages SET is_read = 0 WHERE id = ?')->execute([$id]);
        flash_set('success', 'Marked as unread.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
        flash_set('success', 'Message deleted.');
    }
    redirect('messages.php');
}

$open = (int)($_GET['open'] ?? 0);
$msg = null;
if ($open) {
    $st = $pdo->prepare('SELECT * FROM contact_messages WHERE id = ?');
    $st->execute([$open]);
    $msg = $st->fetch() ?: null;
    if ($msg && !$msg['is_read']) {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$open]);
        $msg['is_read'] = 1;
    }
}
$rows = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC')->fetchAll();

$pageTitle = 'Messages';
$active    = 'messages';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="page-head"><div><h2>Messages</h2><p>Messages sent from the Contact form on the public site.</p></div></div>

<?php if ($msg): ?>
<section class="panel">
  <div class="panel-head"><h3><?= e($msg['subject'] ?: '(No subject)') ?></h3>
    <a href="mailto:<?= e($msg['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $msg['subject'])) ?>">Reply by email</a></div>
  <div class="panel-body">
    <p class="hint">From <?= e($msg['name']) ?> (<?= e($msg['email']) ?>), <?= e(date('M j, Y g:i A', strtotime($msg['created_at']))) ?></p>
    <p><?= nl2br(e($msg['message'])) ?></p>
  </div>
</section>
<?php endif; ?>

<section class="panel">
  <?php if (!$rows): ?>
    <p class="empty">The inbox is empty.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>From</th><th>Subject</th><th>Received</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><b style="font-weight:<?= $r['is_read'] ? 400 : 600 ?>"><?= e($r['name']) ?></b><span class="sub"><?= e($r['email']) ?></span></td>
        <td><?= e($r['subject'] ?: '(No subject)') ?></td>
        <td><?= e(date('M j, g:i A', strtotime($r['created_at']))) ?></td>
        <td><?= $r['is_read'] ? '<span class="badge badge-cancelled">Read</span>' : '<span class="badge badge-pending">Unread</span>' ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-ghost" href="messages.php?open=<?= (int)$r['id'] ?>">Open</a>
          <?php if ($r['is_read']): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-ghost" name="action" value="unread" type="submit">Mark unread</button></form>
          <?php endif; ?>
          <form method="post" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-no" name="action" value="delete" type="submit">Delete</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
