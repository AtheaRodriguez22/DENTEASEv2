<?php
// includes/availability.php - ONE place that decides which time slots are free.
// Used by the patient booking form, the patient save handler, and every admin page that books or approves.
require_once __DIR__ . '/pdo.php';

const BLOCKING_STATUSES = "'pending','confirmed','completed'";   // statuses that hold a slot

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

/**
 * One dentist, one date. Returns:
 *   ['state' => 'off' | 'blocked' | 'open', 'reason' => ..., 'slots' => [ ['time','state','appt'], ... ]]
 * Slot state is 'free' or 'booked'. A slot is held by any pending, confirmed, or completed appointment.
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

/** What a PATIENT may book: free slots, and for today only times that have not passed. */
function bookable_slots(int $dentistId, string $date): array
{
    $times = free_slots($dentistId, $date);
    if ($date === date('Y-m-d')) {
        $now = date('H:i');
        $times = array_values(array_filter($times, function ($t) use ($now) { return $t > $now; }));
    }
    return $times;
}

/** Does this dentist offer this service? (the "Services offered" boxes on the admin Dentists page) */
function dentist_offers(int $dentistId, int $serviceId): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM dentist_services WHERE dentist_id = ? AND service_id = ?');
    $st->execute([$dentistId, $serviceId]);
    return (int)$st->fetchColumn() > 0;
}
