<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/slot_service.php';

$user = require_role(['doctor']);
$pdo = db();
$doctorId = (int) $user['doctor']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    verify_csrf();
    try {
        update_appointment_status($pdo, (int) $_POST['appointment_id'], (string) $_POST['status'], null, $doctorId, (int) $user['id']);
        set_flash('success', 'Appointment status updated.');
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }
    redirect('/doctor/appointments.php');
}

$stmt = $pdo->prepare('
    SELECT a.*, p.full_name AS patient_name, p.patient_code, f.floor_number, r.room_number
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN floors f ON f.id = a.floor_id
    JOIN rooms r ON r.id = a.room_id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_date DESC, a.serial_number ASC
');
$stmt->execute([$doctorId]);
$list = $stmt->fetchAll();

render_header($user, [
    'title' => 'Appointments Queue',
    'subtitle' => 'Manage your consultations across all assigned hospital floors.',
    'active' => 'appointments',
]);
?>

<div class="card">
  <div class="card-header"><div class="card-title">All Scheduled &amp; Walk-In Visits</div></div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead>
        <tr><th>Date &amp; Slot</th><th>Serial</th><th>Patient</th><th>Floor / Room</th><th>Source</th><th>Status</th><th>Update</th></tr>
      </thead>
      <tbody>
        <?php foreach ($list as $a): ?>
          <tr>
            <td><strong><?= e(format_date_short($a['appointment_date'])) ?></strong><br><small><?= e(format_time_12($a['slot_time'])) ?></small></td>
            <td><span class="badge badge-blue">#<?= str_pad((string) $a['serial_number'], 2, '0', STR_PAD_LEFT) ?></span></td>
            <td><strong><?= e($a['patient_name']) ?></strong><br><small style="color:var(--color-text-secondary);"><?= e($a['patient_code']) ?></small></td>
            <td>Floor <?= (int) $a['floor_number'] ?> · <?= e($a['room_number']) ?></td>
            <td><?= e($a['booking_source']) ?></td>
            <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= e($a['status']) ?></span></td>
            <td>
              <form method="post" style="display:flex;gap:6px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                <select name="status" class="form-control" style="min-height:32px;padding:4px 8px;width:auto;" onchange="this.form.submit()">
                  <?php foreach (allowed_appointment_statuses() as $st): ?>
                    <option value="<?= e($st) ?>" <?= $a['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_footer(); ?>
