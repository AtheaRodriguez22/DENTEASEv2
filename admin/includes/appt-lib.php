<?php
// admin/includes/appt-lib.php - status and approval helpers for the appointment pages.
// The slot logic (day_info, free_slots, valid_date) now lives in includes/availability.php,
// so the patient side and the admin side always agree on what is free.
require_once __DIR__ . '/../../includes/availability.php';

/**
 * Why a PENDING appointment cannot be approved right now, or null when it is safe to approve.
 * Checks the dentist's schedule, blocked dates, the slot grid, and slots already confirmed for someone else.
 */
function approval_problem(array $a): ?string
{
    if (!$a['dentist_id']) {
        return 'It has no dentist, so availability cannot be checked. Reject it and ask the patient to book again.';
    }
    $dentist = (int)$a['dentist_id'];
    $date    = $a['appt_date'];
    $time    = substr($a['appt_time'], 0, 5);

    $info = day_info($dentist, $date);
    if ($info['state'] === 'off') {
        return 'The dentist does not work on ' . fmt_date($date) . '.';
    }
    if ($info['state'] === 'blocked') {
        return 'The dentist is blocked on ' . fmt_date($date) . ' (' . $info['reason'] . ').';
    }
    $grid = array_column($info['slots'], 'time');
    if (!in_array($time, $grid, true)) {
        return fmt_time($time) . ' is not one of the dentist\'s slot times.';
    }

    $st = db()->prepare("SELECT appointment_id FROM appointments
                         WHERE dentist_id = ? AND appt_date = ? AND appt_time = ?
                           AND status IN ('confirmed','completed') AND appointment_id <> ? LIMIT 1");
    $st->execute([$dentist, $date, $a['appt_time'], $a['appointment_id']]);
    $other = $st->fetchColumn();
    if ($other) {
        return 'Appointment #' . (int)$other . ' is already confirmed for that dentist and time.';
    }
    return null;
}

/** Changes a status and writes the history row. Returns false when the appointment does not exist. */
function change_status(int $id, string $to, string $note = ''): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT status FROM appointments WHERE appointment_id = ? FOR UPDATE');
        $st->execute([$id]);
        $old = $st->fetchColumn();
        if ($old === false) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('UPDATE appointments SET status = ?, reject_reason = ? WHERE appointment_id = ?')
            ->execute([$to, $to === 'rejected' ? $note : null, $id]);
        $pdo->prepare('INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note) VALUES (?, ?, ?, ?, ?)')
            ->execute([$id, $_SESSION['user_id'] ?? null, $old, $to, $note !== '' ? $note : null]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

const SELECT_APPT = 'SELECT a.appointment_id AS id, a.full_name, a.phone, a.email, a.status, a.appt_date, a.appt_time,
        a.created_at, s.name AS service, d.name AS dentist
    FROM appointments a
    LEFT JOIN services s ON s.id = a.service_id
    LEFT JOIN dentists d ON d.id = a.dentist_id';
