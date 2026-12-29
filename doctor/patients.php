<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['doctor']);
$pdo = db();
$doctorId = (int) $user['doctor']['id'];

$patients = $pdo->prepare('
    SELECT DISTINCT p.*, u.email
    FROM patients p
    LEFT JOIN users u ON u.id = p.user_id
    JOIN appointments a ON a.patient_id = p.id
    WHERE a.doctor_id = ?
    ORDER BY p.full_name ASC
');
$patients->execute([$doctorId]);
$patientList = $patients->fetchAll();

$selectedId = !empty($_GET['patient_id']) ? (int) $_GET['patient_id'] : (!empty($patientList) ? (int) $patientList[0]['id'] : 0);
$selected = null;
$records = [];
$rxList = [];

if ($selectedId > 0) {
    $pStmt = $pdo->prepare('SELECT p.*, u.email FROM patients p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ? LIMIT 1');
    $pStmt->execute([$selectedId]);
    $selected = $pStmt->fetch();

    $rStmt = $pdo->prepare('SELECT * FROM medical_records WHERE patient_id = ? ORDER BY record_date DESC');
    $rStmt->execute([$selectedId]);
    $records = $rStmt->fetchAll();

    $xStmt = $pdo->prepare('SELECT * FROM prescriptions WHERE patient_id = ? ORDER BY prescribed_date DESC');
    $xStmt->execute([$selectedId]);
    $rxList = $xStmt->fetchAll();
}

render_header($user, [
    'title' => 'My Patients',
    'subtitle' => 'Clinical profile, medical history, and recent prescriptions.',
    'active' => 'patients',
]);
?>

<div class="grid-split-55">
  <div class="card">
    <div class="card-header"><div class="card-title">Patient Directory (<?= count($patientList) ?>)</div></div>
    <div class="table-wrap">
      <table class="data-table zebra">
        <thead><tr><th>Code</th><th>Name</th><th>Blood</th><th>Health Score</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($patientList as $pt): ?>
            <tr>
              <td><?= e($pt['patient_code']) ?></td>
              <td><strong><?= e($pt['full_name']) ?></strong><br><small style="color:var(--color-text-secondary);"><?= e($pt['phone']) ?></small></td>
              <td><?= e($pt['blood_group']) ?></td>
              <td><span class="badge badge-success"><?= (int) $pt['health_score'] ?>%</span></td>
              <td><a href="?patient_id=<?= (int) $pt['id'] ?>" class="btn btn-outline btn-sm">Inspect</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <?php if ($selected): ?>
      <div class="card-header">
        <div>
          <div class="card-title"><?= e($selected['full_name']) ?> (<?= e($selected['patient_code']) ?>)</div>
          <small style="color:var(--color-text-secondary);">Blood Group: <?= e($selected['blood_group']) ?> &bull; Gender: <?= e($selected['gender']) ?> &bull; Phone: <?= e($selected['phone']) ?></small>
        </div>
        <a href="<?= e(url('/doctor/prescriptions.php?patient_id=' . (int) $selected['id'])) ?>" class="btn btn-primary btn-sm">+ Write Prescription</a>
      </div>

      <h4 style="margin:12px 0 6px;">Medical Records (<?= count($records) ?>)</h4>
      <?php foreach ($records as $rec): ?>
        <div style="padding:8px 0;border-bottom:var(--border-hairline);">
          <strong><?= e($rec['title']) ?></strong> <span class="badge badge-blue"><?= e($rec['record_type']) ?></span>
          <div style="font-size:0.83rem;color:var(--color-text-secondary);"><?= e(format_date_short($rec['record_date'])) ?></div>
          <p style="margin:4px 0 0;font-size:0.84rem;"><?= e($rec['clinical_notes']) ?></p>
        </div>
      <?php endforeach; ?>

      <h4 style="margin:16px 0 6px;">Prescriptions (<?= count($rxList) ?>)</h4>
      <?php foreach ($rxList as $rx): ?>
        <div style="padding:8px 0;border-bottom:var(--border-hairline);">
          <strong><?= e($rx['diagnosis']) ?></strong>
          <div style="font-size:0.82rem;color:var(--color-text-secondary);"><?= e(format_date_short($rx['prescribed_date'])) ?></div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p style="color:var(--color-text-secondary);">Select a patient to view clinical details.</p>
    <?php endif; ?>
  </div>
</div>

<?php render_footer(); ?>
