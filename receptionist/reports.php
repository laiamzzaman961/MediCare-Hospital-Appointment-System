<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$ctx = require_receptionist_floor();
$user = $ctx['user'];
$floor = $ctx['floor'];
$floorId = (int) $floor['id'];
$pdo = db();

$docBreakdown = $pdo->prepare('
    SELECT du.full_name AS doctor_name,
           COUNT(a.id) AS total_visits,
           SUM(a.booking_source = "Online") AS online_cnt,
           SUM(a.booking_source = "Walk-in") AS walkin_cnt,
           SUM(a.status = "Completed") AS completed_cnt,
           SUM(a.status = "Waiting") AS waiting_cnt
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    WHERE a.floor_id = ? AND a.appointment_date = CURDATE()
    GROUP BY d.id, du.full_name
');
$docBreakdown->execute([$floorId]);
$rows = $docBreakdown->fetchAll();

render_header($user, [
    'title' => 'Floor ' . (int) $floor['floor_number'] . ' Daily Reports',
    'subtitle' => 'Today\'s floor throughput across online and walk-in patients.',
    'active' => 'reports',
]);
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">Daily Doctor Throughput — <?= e($floor['name']) ?></div>
    <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Print Daily Summary</button>
  </div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead><tr><th>Doctor</th><th>Total Visits</th><th>Online</th><th>Walk-In</th><th>Completed</th><th>Waiting</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><strong><?= e($r['doctor_name']) ?></strong></td>
            <td><?= (int) $r['total_visits'] ?></td>
            <td><?= (int) $r['online_cnt'] ?></td>
            <td><?= (int) $r['walkin_cnt'] ?></td>
            <td><?= (int) $r['completed_cnt'] ?></td>
            <td><?= (int) $r['waiting_cnt'] ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="6" style="color:var(--color-text-secondary);">No appointments recorded today on this floor.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_footer(); ?>
