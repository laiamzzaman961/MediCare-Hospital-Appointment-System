<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['patient']);
$pdo = db();
$patientId = (int) $user['patient']['id'];

$rxStmt = $pdo->prepare('
    SELECT pr.*, du.full_name AS doctor_name, dept.name AS department_name
    FROM prescriptions pr
    JOIN doctors d ON d.id = pr.doctor_id
    JOIN users du ON du.id = d.user_id
    JOIN departments dept ON dept.id = d.department_id
    WHERE pr.patient_id = ?
    ORDER BY pr.prescribed_date DESC
');
$rxStmt->execute([$patientId]);
$prescriptions = $rxStmt->fetchAll();

$itemsByRx = [];
if ($prescriptions) {
    $ids = array_column($prescriptions, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $itStmt = $pdo->prepare("SELECT * FROM prescription_items WHERE prescription_id IN ({$in})");
    $itStmt->execute($ids);
    foreach ($itStmt->fetchAll() as $it) {
        $itemsByRx[(int) $it['prescription_id']][] = $it;
    }
}

render_header($user, [
    'title' => 'Prescriptions',
    'subtitle' => 'View and print your active and historical medication prescriptions.',
    'active' => 'prescriptions',
]);
?>

<?php foreach ($prescriptions as $rx): ?>
  <div class="card" style="margin-bottom:16px;">
    <div class="card-header">
      <div>
        <div class="card-title"><?= e($rx['diagnosis']) ?></div>
        <div style="font-size:0.82rem;color:var(--color-text-secondary);">
          Prescribed by <?= e($rx['doctor_name']) ?> (<?= e($rx['department_name']) ?>) · <?= e(format_date_short($rx['prescribed_date'])) ?>
        </div>
      </div>
      <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Download / Print</button>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Notes</th></tr></thead>
        <tbody>
          <?php foreach ($itemsByRx[(int) $rx['id']] ?? [] as $item): ?>
            <tr>
              <td><strong><?= e($item['medication_name']) ?></strong></td>
              <td><?= e($item['dosage']) ?></td>
              <td><?= e($item['frequency']) ?></td>
              <td><?= e($item['duration']) ?></td>
              <td><?= e($item['notes'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($rx['instructions']): ?>
      <p style="margin:12px 0 0;font-size:0.86rem;color:var(--color-text-secondary);"><strong>Instructions:</strong> <?= e($rx['instructions']) ?></p>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<?php if (!$prescriptions): ?>
  <div class="card"><p style="color:var(--color-text-secondary);">No prescriptions issued yet.</p></div>
<?php endif; ?>

<?php render_footer(); ?>
