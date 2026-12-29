<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['doctor']);
$pdo = db();
$doctorId = (int) $user['doctor']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_record') {
    verify_csrf();
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $type = (string) ($_POST['record_type'] ?? 'Diagnosis');
    $title = trim((string) ($_POST['title'] ?? ''));
    $notes = trim((string) ($_POST['clinical_notes'] ?? ''));
    $att = trim((string) ($_POST['attachment_name'] ?? ''));

    if ($patientId > 0 && $title !== '' && $notes !== '') {
        $pdo->prepare('
            INSERT INTO medical_records (patient_id, doctor_id, record_type, title, clinical_notes, attachment_name, record_date)
            VALUES (?, ?, ?, ?, ?, ?, CURDATE())
        ')->execute([$patientId, $doctorId, $type, $title, $notes, $att ?: null]);
        $recId = (int) $pdo->lastInsertId();
        audit_log($pdo, (int) $user['id'], 'CREATE_MEDICAL_RECORD', 'medical_records', $recId, ['patient_id' => $patientId]);
        set_flash('success', 'Clinical record saved.');
    } else {
        set_flash('error', 'Please fill out all clinical record fields.');
    }
    redirect('/doctor/records.php');
}

$patients = $pdo->query('SELECT id, patient_code, full_name FROM patients ORDER BY full_name ASC')->fetchAll();
$records = $pdo->prepare('
    SELECT mr.*, p.full_name AS patient_name, p.patient_code, md.id AS document_id, md.original_filename
    FROM medical_records mr
    JOIN patients p ON p.id = mr.patient_id
    LEFT JOIN medical_documents md ON md.medical_record_id = mr.id
    WHERE mr.doctor_id = ? OR mr.doctor_id IS NULL
    ORDER BY mr.record_date DESC, mr.id DESC
');
$records->execute([$doctorId]);
$list = $records->fetchAll();

render_header($user, [
    'title' => 'Medical Records',
    'subtitle' => 'Document clinical notes, lab results, and imaging attachments.',
    'active' => 'records',
]);
?>

<div class="grid-asymmetric-62">
  <div class="card">
    <div class="card-header"><div class="card-title">Patient Clinical Records</div></div>
    <?php foreach ($list as $rec): ?>
      <div style="padding:12px 0;border-bottom:var(--border-hairline);">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <strong><?= e($rec['title']) ?></strong>
          <span class="badge badge-blue"><?= e($rec['record_type']) ?></span>
        </div>
        <div style="font-size:0.8rem;color:var(--color-text-secondary);margin:3px 0;">
          <?= e($rec['patient_name']) ?> (<?= e($rec['patient_code']) ?>) &bull; <?= e(format_date_short($rec['record_date'])) ?>
        </div>
        <p style="margin:4px 0;font-size:0.85rem;"><?= e($rec['clinical_notes']) ?></p>
        <?php if (!empty($rec['document_id'])): ?>
          <a href="<?= e(url('/download_document.php?id=' . (int) $rec['document_id'])) ?>" class="btn btn-outline btn-sm">Download <?= e($rec['original_filename']) ?></a>
        <?php elseif ($rec['attachment_name']): ?>
          <span class="badge badge-neutral">File: <?= e($rec['attachment_name']) ?></span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">Add Clinical Record</div></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_record">
      <div class="form-group">
        <label>Patient</label>
        <select name="patient_id" class="form-control" required>
          <?php foreach ($patients as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['full_name']) ?> (<?= e($p['patient_code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Record Type</label>
        <select name="record_type" class="form-control">
          <option value="Diagnosis">Diagnosis</option>
          <option value="Lab Report">Lab Report</option>
          <option value="Imaging">Imaging</option>
        </select>
      </div>
      <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" required placeholder="e.g., 12-Lead ECG Interpretation"></div>
      <div class="form-group"><label>Attachment File Reference (Optional)</label><input type="text" name="attachment_name" class="form-control" placeholder="ECG_Scan_2026.pdf"></div>
      <div class="form-group"><label>Clinical Notes</label><textarea name="clinical_notes" class="form-control" rows="4" required></textarea></div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Save Clinical Record</button>
    </form>
  </div>
</div>

<?php render_footer(); ?>
