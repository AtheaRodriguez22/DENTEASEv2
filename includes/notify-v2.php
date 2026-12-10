<?php
// includes/notify-v2.php - popup for newly approved, rejected, or moved appointments.
// Include just before </body> on patient pages, after the Bootstrap script.
if (!isset($_SESSION["user_id"])) {
    return;
}

require_once __DIR__ . "/pdo.php";

$notifyUser = (int) $_SESSION["user_id"];
$notices    = [];

try {
    $pdoN = db();
    $find = $pdoN->prepare(
        "SELECT appointment_id, appt_date, appt_time, status, reject_reason, patient_seen_status
         FROM appointments
         WHERE user_id = ?
           AND status IN ('confirmed', 'rejected')
           AND (patient_seen_status IS NULL OR patient_seen_status <> status)
         ORDER BY appt_date, appt_time"
    );
    $find->execute([$notifyUser]);
    foreach ($find->fetchAll() as $r) {
        $notices[] = ["id" => $r["appointment_id"], "date" => $r["appt_date"], "time" => $r["appt_time"], "status" => $r["status"],
                      "reason" => $r["reject_reason"], "seen" => $r["patient_seen_status"]];
    }

    // Remember what has been shown so the same popup does not appear again
    if ($notices) {
        $mark = $pdoN->prepare("UPDATE appointments SET patient_seen_status = ? WHERE appointment_id = ? AND user_id = ?");
        foreach ($notices as $n) {
            $mark->execute([$n["status"], $n["id"], $notifyUser]);
        }
    }
} catch (Throwable $e) {
    echo "<!-- Notification query failed -->";
    return;
}

if (!$notices) {
    return;
}
?>
<div class="modal fade" id="apptNotice" tabindex="-1" aria-labelledby="apptNoticeTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="apptNoticeTitle">Appointment update</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php foreach ($notices as $n): ?>
          <?php
            $moved    = $n["seen"] === "moved";            // the admin changed the date or time of a confirmed visit
            $approved = $n["status"] === "confirmed";
            $when     = date("F j, Y g:i A", strtotime($n["date"] . " " . $n["time"]));
          ?>
          <div class="alert <?php echo $moved ? "alert-warning" : ($approved ? "alert-success" : "alert-danger"); ?>">
            <?php if ($moved): ?>
              Your appointment was <strong>moved</strong> to <strong><?php echo htmlspecialchars($when); ?></strong>.
              If that time does not work, you can cancel it in My Appointments.
            <?php else: ?>
              Your appointment on <strong><?php echo htmlspecialchars($when); ?></strong>
              was <strong><?php echo $approved ? "approved" : "rejected"; ?></strong>.
              <?php if (!$approved && $n["reason"]): ?>
                <br>Reason: <?php echo htmlspecialchars($n["reason"]); ?>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="modal-footer">
        <a href="my-appointments-v2.php" class="btn-navy-outline">View my appointments</a>
        <button type="button" class="btn-navy" data-bs-dismiss="modal">OK</button>
      </div>
    </div>
  </div>
</div>
<script>
  new bootstrap.Modal(document.getElementById('apptNotice')).show();
</script>
