<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['doctor']);
$pdo = db();
$doctor = $user['doctor'];
$doctorId = (int) $doctor['id'];
$dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_availability') {
    verify_csrf();
    $status = (string) ($_POST['availability_status'] ?? 'Available');
    if (in_array($status, ['Available', 'In Visit', 'On Break', 'Off Duty'], true)) {
        $pdo->prepare('UPDATE doctors SET availability_status = ? WHERE id = ?')->execute([$status, $doctorId]);
        set_flash('success', "Shift availability changed to {$status}.");
    }
    redirect('/doctor/availability.php');
}

$schedStmt = $pdo->prepare('
    SELECT ds.*, f.floor_number, f.name AS floor_name, r.room_number
    FROM doctor_schedules ds
    JOIN floors f ON f.id = ds.floor_id
    JOIN rooms r ON r.id = ds.room_id
    WHERE ds.doctor_id = ?
    ORDER BY ds.day_of_week ASC, ds.start_time ASC
');
$schedStmt->execute([$doctorId]);
$schedules = $schedStmt->fetchAll();

render_header($user, [
    'title' => 'Availability & Multi-Floor Schedule',
    'subtitle' => 'Toggle live consultation availability and review your floor assignments.',
    'active' => 'availability',
]);
?>

<div class="card" style="margin-bottom:18px;">
  <div class="card-header"><div class="card-title">Live Shift Availability</div></div>
  <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="set_availability">
    <?php foreach (['Available' => 'btn-success', 'In Visit' => 'btn-teal', 'On Break' => 'btn-outline', 'Off Duty' => 'btn-danger-outline'] as $st => $cls): ?>
      <button type="submit" name="availability_status" value="<?= e($st) ?>" class="btn <?= $doctor['availability_status'] === $st ? $cls : 'btn-outline' ?>">
        <?= e($st) ?> <?= $doctor['availability_status'] === $st ? '(Active)' : '' ?>
      </button>
    <?php endforeach; ?>
  </form>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Assigned Multi-Floor Consultation Hours</div></div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead><tr><th>Day</th><th>Floor</th><th>Room</th><th>Hours</th><th>Slot Duration</th></tr></thead>
      <tbody>
        <?php foreach ($schedules as $s): ?>
          <tr>
            <td><strong><?= e($dayNames[(int) $s['day_of_week']] ?? 'Day') ?></strong></td>
            <td><span class="badge badge-purple">Floor <?= (int) $s['floor_number'] ?></span></td>
            <td><?= e($s['room_number']) ?></td>
            <td><?= e(format_time_12($s['start_time'])) ?> – <?= e(format_time_12($s['end_time'])) ?></td>
            <td><?= (int) $s['slot_duration_minutes'] ?> min</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_footer(); ?>
