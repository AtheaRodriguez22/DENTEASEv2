<?php
// admin/appointment-action.php - every status change goes through here (POST only).
require_once __DIR__ . '/../includes/admin-boot.php';
require_once __DIR__ . '/includes/appt-lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('appointments.php');
}
csrf_check();

$pdo    = db();
$id     = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$from   = $_POST['from'] ?? 'view';
$back   = $from === 'dashboard' ? 'dashboard.php' : ($from === 'list' ? 'appointments.php' : 'appointments.php?view=' . $id);

$st = $pdo->prepare('SELECT * FROM appointments WHERE appointment_id = ?');
$st->execute([$id]);
$a = $st->fetch();
if (!$a) {
    flash_set('error', 'That appointment no longer exists.');
    redirect('appointments.php');
}
$status = $a['status'];

switch ($action) {
    case 'approve':
        if ($status !== 'pending') { flash_set('error', 'Only pending requests can be approved.'); break; }
        $problem = approval_problem($a);
        if ($problem) { flash_set('error', 'Cannot approve #' . $id . ': ' . $problem . ' Reschedule it or reject it.'); break; }
        change_status($id, 'confirmed');
        flash_set('success', 'Appointment #' . $id . ' approved.');
        break;

    case 'reject':
        $reason = trim($_POST['reason'] ?? '');
        if ($status !== 'pending') { flash_set('error', 'Only pending requests can be rejected.'); break; }
        if ($reason === '' || strlen($reason) > 255) { flash_set('error', 'Enter a reason (up to 255 characters).'); break; }
        change_status($id, 'rejected', $reason);
        flash_set('success', 'Appointment #' . $id . ' rejected.');
        break;

    case 'complete':
    case 'no_show':
        if ($status !== 'confirmed') { flash_set('error', 'Only confirmed appointments can be marked completed or no-show.'); break; }
        change_status($id, $action === 'complete' ? 'completed' : 'no_show');
        flash_set('success', 'Appointment #' . $id . ' updated.');
        break;

    case 'reschedule':
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '';
        if (!in_array($status, ['pending', 'confirmed'], true)) { flash_set('error', 'Only pending or confirmed appointments can be rescheduled.'); break; }
        if (!$a['dentist_id']) { flash_set('error', 'This appointment has no dentist assigned.'); break; }
        if (!valid_date($date) || $date < date('Y-m-d')) { flash_set('error', 'Pick a valid date that is not in the past.'); break; }
        if (!in_array($time, free_slots((int)$a['dentist_id'], $date, $id), true)) { flash_set('error', 'That slot is no longer available.'); break; }
        // 'moved' makes the patient's popup say so on their next page view (only for confirmed visits that belong to an account)
        // The trigger trg_appointments_after_update writes the "Rescheduled to ..." history row.
        $pdo->beginTransaction();
        try {
            db_set_actor($pdo, (int)$_SESSION['user_id']);
            $pdo->prepare("UPDATE appointments SET appt_date = ?, appt_time = ?,
                           patient_seen_status = CASE WHEN status = 'confirmed' AND user_id IS NOT NULL THEN 'moved' ELSE patient_seen_status END
                           WHERE appointment_id = ?")->execute([$date, $time . ':00', $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash_set('error', 'Could not reschedule the appointment. Try again.');
            break;
        }
        flash_set('success', 'Appointment #' . $id . ' moved to ' . fmt_date($date) . ', ' . fmt_time($time) . '.');
        break;

    case 'notes':
        $notes = trim($_POST['notes'] ?? '');
        if (strlen($notes) > 2000) { flash_set('error', 'Notes are limited to 2000 characters.'); break; }
        $pdo->prepare('UPDATE appointments SET admin_notes = ? WHERE appointment_id = ?')->execute([$notes !== '' ? $notes : null, $id]);
        flash_set('success', 'Notes saved.');
        break;

    case 'delete':
        if ($a['user_id'] && in_array($status, ['pending', 'confirmed'], true)) {
            flash_set('error', 'An active patient appointment cannot be deleted, because the patient would never be told. Reject it, or let the patient cancel.');
            break;
        }
        $pdo->prepare('DELETE FROM appointments WHERE appointment_id = ?')->execute([$id]);
        flash_set('success', 'Appointment #' . $id . ' deleted.');
        $back = 'appointments.php';
        break;

    default:
        flash_set('error', 'Unknown action.');
}
redirect($back);
