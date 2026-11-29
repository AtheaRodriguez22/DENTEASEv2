<?php
// admin/includes/appt-lib.php - availability and status helpers shared by the appointment pages.

const BLOCKING_STATUSES = "'pending','confirmed','completed'";

/**
 * One dentist, one date. Returns:
 *   ['state' => 'off' | 'blocked' | 'open', 'reason' => ..., 'slots' => [ ['time','state','appt'], ... ]]
 * Slot state is 'free' or 'booked'. A slot is taken by any pending, confirmed, or completed appointment.
 */
function day_info(int $dentistId, string $date, ?int $ignoreId = null): array
{
    $pdo = db();
    $dow = (int)date('N', strtotime($date));            // 1 = Monday ... 7 = Sunday

    $st = $pdo->prepare('SELECT start_time, end_time, slot_minutes FROM schedules WHERE dentist_id = ? AND day_of_week = ?');
    $st->execute([$dentistId, $dow]);
    $sch = $st->fetch();
    if (!$sch) {
        return ['state' => 'off', 'slots' => []];
    }

    $st = $pdo->prepare('SELECT reason FROM blocked_dates WHERE dentist_id = ? AND blocked_date = ?');
    $st->execute([$dentistId, $date]);
    $block = $st->fetch();
    if ($block) {
        return ['state' => 'blocked', 'reason' => $block['reason'], 'slots' => []];
    }

    $sql = "SELECT a.appointment_id, a.full_name, a.status, TIME_FORMAT(a.appt_time, '%H:%i') AS t, s.name AS service
            FROM appointments a LEFT JOIN services s ON s.id = a.service_id
            WHERE a.dentist_id = ? AND a.appt_date = ? AND a.status IN (" . BLOCKING_STATUSES . ')';
    $args = [$dentistId, $date];
    if ($ignoreId) {
        $sql .= ' AND a.appointment_id <> ?';
        $args[] = $ignoreId;
    }
    $st = $pdo->prepare($sql);
    $st->execute($args);
    $booked = [];
    foreach ($st->fetchAll() as $r) {
        $booked[$r['t']] = $r;
    }

    $slots = [];
    $t    = strtotime($date . ' ' . $sch['start_time']);
    $end  = strtotime($date . ' ' . $sch['end_time']);
    $step = max(10, (int)$sch['slot_minutes']) * 60;
    for (; $t + $step <= $end; $t += $step) {
        $hm = date('H:i', $t);
        $slots[] = [
            'time'  => $hm,
            'state' => isset($booked[$hm]) ? 'booked' : 'free',
            'appt'  => isset($booked[$hm]) ? $booked[$hm] : null,
        ];
    }
    return ['state' => 'open', 'slots' => $slots];
}

/** Only the free times, e.g. ['09:00', '09:30']. */
function free_slots(int $dentistId, string $date, ?int $ignoreId = null): array
{
    $out = [];
    foreach (day_info($dentistId, $date, $ignoreId)['slots'] as $s) {
        if ($s['state'] === 'free') {
            $out[] = $s['time'];
        }
    }
    return $out;
}

function valid_date(string $d): bool
{
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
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
