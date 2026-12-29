<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="medicare_appointments_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Time', 'Serial', 'Patient', 'Doctor', 'Floor', 'Room', 'Source', 'Status']);
    $rows = $pdo->query('
        SELECT a.appointment_date, a.slot_time, a.serial_number, p.full_name AS patient_name,
               du.full_name AS doctor_name, f.floor_number, r.room_number, a.booking_source, a.status
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        JOIN doctors d ON d.id = a.doctor_id
        JOIN users du ON du.id = d.user_id
        JOIN floors f ON f.id = a.floor_id
        JOIN rooms r ON r.id = a.room_id
        ORDER BY a.appointment_date DESC, a.serial_number ASC
    ')->fetchAll();
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$floorStats = $pdo->query('
    SELECT f.floor_number, f.name,
           COUNT(a.id) AS total_appts,
           SUM(a.status = "Completed") AS completed_appts,
           SUM(a.status = "Waiting") AS waiting_appts,
           SUM(a.booking_source = "Walk-in") AS walkin_appts
    FROM floors f
    LEFT JOIN appointments a ON a.floor_id = f.id
    GROUP BY f.id, f.floor_number, f.name
    ORDER BY f.floor_number ASC
')->fetchAll();

$statusBreakdown = $pdo->query('SELECT status, COUNT(*) AS total FROM appointments GROUP BY status')->fetchAll();
$auditRows = $pdo->query('
    SELECT al.*, u.full_name AS actor_name
    FROM audit_logs al
    LEFT JOIN users u ON u.id = al.user_id
    ORDER BY al.id DESC
    LIMIT 15
')->fetchAll();

render_header($user, [
    'title' => 'Executive Reports',
    'subtitle' => 'Hospital-wide operational metrics, floor utilization, and exportable logs.',
    'active' => 'reports',
]);
?>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Floor Utilization Summary</div>
      <a href="<?= e(url('/admin/reports.php?export=csv')) ?>" class="btn btn-outline btn-sm">Export CSV</a>
    </div>
    <div class="table-wrap">
      <table class="data-table zebra">
        <thead>
          <tr><th>Floor</th><th>Total</th><th>Completed</th><th>Waiting</th><th>Walk-ins</th></tr>
        </thead>
        <tbody>
          <?php foreach ($floorStats as $fs): ?>
            <tr>
              <td><strong>Floor <?= (int) $fs['floor_number'] ?></strong><br><small style="color:var(--color-text-secondary);"><?= e($fs['name']) ?></small></td>
              <td><?= (int) $fs['total_appts'] ?></td>
              <td><?= (int) $fs['completed_appts'] ?></td>
              <td><?= (int) $fs['waiting_appts'] ?></td>
              <td><?= (int) $fs['walkin_appts'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Appointment Status Distribution</div>
    </div>
    <div class="table-wrap">
      <table class="data-table zebra">
        <thead><tr><th>Canonical Status</th><th>Count</th></tr></thead>
        <tbody>
          <?php foreach ($statusBreakdown as $sb): ?>
            <tr>
              <td><span class="badge <?= status_badge_class($sb['status']) ?>"><?= e($sb['status']) ?></span></td>
              <td><strong><?= (int) $sb['total'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Recent Audit Logs</div></div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
      <tbody>
        <?php foreach ($auditRows as $al): ?>
          <tr>
            <td style="white-space:nowrap;"><?= e(date('M d, H:i', strtotime($al['created_at']))) ?></td>
            <td><?= e($al['actor_name'] ?: 'System') ?></td>
            <td><span class="badge badge-blue"><?= e($al['action']) ?></span></td>
            <td><?= e($al['entity_type']) ?> <?= $al['entity_id'] ? '#' . (int) $al['entity_id'] : '' ?></td>
            <td><small style="color:var(--color-text-secondary);"><?= e($al['details'] ?: '—') ?></small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_footer(); ?>
