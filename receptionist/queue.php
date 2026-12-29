<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/slot_service.php';

$ctx = require_receptionist_floor();
$user = $ctx['user'];
$floor = $ctx['floor'];
$floorId = (int) $floor['id'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    verify_csrf();
    try {
        update_appointment_status($pdo, (int) $_POST['appointment_id'], (string) $_POST['status'], $floorId, null, (int) $user['id']);
        set_flash('success', 'Queue status updated.');
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }
    redirect('/receptionist/queue.php');
}

$filterDoc = !empty($_GET['doctor_id']) ? (int) $_GET['doctor_id'] : 0;
$docs = $pdo->prepare('
    SELECT DISTINCT d.id, u.full_name
    FROM doctor_schedules ds
    JOIN doctors d ON d.id = ds.doctor_id
    JOIN users u ON u.id = d.user_id
    WHERE ds.floor_id = ?
    ORDER BY u.full_name ASC
');
$docs->execute([$floorId]);
$floorDocs = $docs->fetchAll();

$sql = '
    SELECT a.*, p.full_name AS patient_name, p.patient_code, du.full_name AS doctor_name, r.room_number
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    JOIN rooms r ON r.id = a.room_id
    WHERE a.floor_id = ? AND a.appointment_date = CURDATE()
';
$params = [$floorId];
if ($filterDoc > 0) {
    $sql .= ' AND a.doctor_id = ?';
    $params[] = $filterDoc;
}
$sql .= ' ORDER BY FIELD(a.status, "In Progress", "Waiting", "Completed", "No-Show", "Cancelled"), a.serial_number ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$queue = $stmt->fetchAll();

render_header($user, [
    'title' => 'Floor ' . (int) $floor['floor_number'] . ' Serial Queue',
    'subtitle' => e($floor['name']) . ' · Today\'s active patient flow',
    'active' => 'queue',
]);
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">Live Floor Queue (<?= count($queue) ?>)</div>
    <form method="get" style="display:flex;gap:8px;align-items:center;">
      <select name="doctor_id" class="form-control" style="min-height:36px;padding:4px 10px;width:auto;" onchange="this.form.submit()">
        <option value="0">All Floor <?= (int) $floor['floor_number'] ?> Doctors</option>
        <?php foreach ($floorDocs as $fd): ?>
          <option value="<?= (int) $fd['id'] ?>" <?= $filterDoc === (int) $fd['id'] ? 'selected' : '' ?>><?= e($fd['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead><tr><th>Serial</th><th>Time</th><th>Patient</th><th>Doctor &amp; Room</th><th>Source</th><th>Status</th><th>Update</th></tr></thead>
      <tbody>
        <?php foreach ($queue as $q): ?>
          <tr>
            <td><span class="badge badge-blue">#<?= str_pad((string) $q['serial_number'], 2, '0', STR_PAD_LEFT) ?></span></td>
            <td><?= e(format_time_12($q['slot_time'])) ?></td>
            <td><strong><?= e($q['patient_name']) ?></strong><br><small style="color:var(--color-text-secondary);"><?= e($q['patient_code']) ?></small></td>
            <td><?= e($q['doctor_name']) ?><br><small style="color:var(--color-text-secondary);"><?= e($q['room_number']) ?></small></td>
            <td><?= e($q['booking_source']) ?></td>
            <td><span class="badge <?= status_badge_class($q['status']) ?>"><?= e($q['status']) ?></span></td>
            <td>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="appointment_id" value="<?= (int) $q['id'] ?>">
                <select name="status" class="form-control" style="min-height:32px;padding:4px 8px;width:auto;" onchange="this.form.submit()">
                  <?php foreach (allowed_appointment_statuses() as $st): ?>
                    <option value="<?= e($st) ?>" <?= $q['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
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
