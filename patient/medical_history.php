<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['patient']);
$pdo = db();
$patientId = (int) $user['patient']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_record') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $notes = trim((string) ($_POST['clinical_notes'] ?? ''));

    if ($title === '' || $notes === '') {
        set_flash('error', 'Title and document summary are required.');
        redirect('/patient/medical_history.php');
    }

    if (empty($_FILES['document_file']) || $_FILES['document_file']['error'] === UPLOAD_ERR_NO_FILE) {
        set_flash('error', 'Please attach a PDF, JPG, or PNG medical document.');
        redirect('/patient/medical_history.php');
    }

    $file = $_FILES['document_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash('error', 'File upload failed with error code ' . (int) $file['error'] . '.');
        redirect('/patient/medical_history.php');
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB limit
    if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
        set_flash('error', 'Document must be between 1 byte and 5 MB.');
        redirect('/patient/medical_history.php');
    }

    $allowedMimes = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string) $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$detectedMime])) {
        set_flash('error', 'Unsupported file type. Only PDF, JPG, and PNG files are allowed.');
        redirect('/patient/medical_history.php');
    }

    $ext = $allowedMimes[$detectedMime];
    $originalName = basename((string) $file['name']);
    $storedName = 'doc_' . $patientId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $uploadDir = dirname(__DIR__) . '/uploads/medical_documents';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0750, true);
    }
    $destPath = $uploadDir . '/' . $storedName;
    $relativePath = 'uploads/medical_documents/' . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        set_flash('error', 'Could not store uploaded document securely.');
        redirect('/patient/medical_history.php');
    }

    $sha256 = (string) hash_file('sha256', $destPath);

    try {
        $pdo->beginTransaction();
        $recStmt = $pdo->prepare('
            INSERT INTO medical_records (patient_id, record_type, title, clinical_notes, attachment_name, record_date)
            VALUES (?, "Uploaded Document", ?, ?, ?, CURDATE())
        ');
        $recStmt->execute([$patientId, $title, $notes, $originalName]);
        $recordId = (int) $pdo->lastInsertId();

        $docStmt = $pdo->prepare('
            INSERT INTO medical_documents (
                patient_id, uploaded_by_user_id, medical_record_id,
                original_filename, stored_filename, mime_type,
                file_size_bytes, sha256_hash, storage_path
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $docStmt->execute([
            $patientId,
            (int) $user['id'],
            $recordId,
            $originalName,
            $storedName,
            $detectedMime,
            (int) $file['size'],
            $sha256,
            $relativePath,
        ]);
        $docId = (int) $pdo->lastInsertId();

        audit_log($pdo, (int) $user['id'], 'UPLOAD_MEDICAL_DOCUMENT', 'medical_documents', $docId, [
            'record_id' => $recordId,
            'mime_type' => $detectedMime,
            'size' => (int) $file['size'],
        ]);
        $pdo->commit();
        set_flash('success', 'Medical document uploaded securely.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        @unlink($destPath);
        set_flash('error', 'Could not save document metadata: ' . $e->getMessage());
    }
    redirect('/patient/medical_history.php');
}

$records = $pdo->prepare('
    SELECT mr.*, du.full_name AS doctor_name,
           md.id AS document_id, md.original_filename, md.file_size_bytes, md.mime_type
    FROM medical_records mr
    LEFT JOIN doctors d ON d.id = mr.doctor_id
    LEFT JOIN users du ON du.id = d.user_id
    LEFT JOIN medical_documents md ON md.medical_record_id = mr.id
    WHERE mr.patient_id = ?
    ORDER BY mr.record_date DESC, mr.id DESC
');
$records->execute([$patientId]);
$list = $records->fetchAll();

render_header($user, [
    'title' => 'Medical History',
    'subtitle' => 'Review clinical diagnoses, lab results, and securely uploaded documents.',
    'active' => 'records',
]);
?>

<div class="grid-asymmetric-62">
  <div class="card">
    <div class="card-header"><div class="card-title">Clinical Records (<?= count($list) ?>)</div></div>
    <?php foreach ($list as $rec): ?>
      <div style="padding:14px 0;border-bottom:var(--border-hairline);">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
          <strong><?= e($rec['title']) ?></strong>
          <span class="badge badge-blue"><?= e($rec['record_type']) ?></span>
        </div>
        <div style="font-size:0.8rem;color:var(--color-text-secondary);margin:4px 0;">
          <?= e(format_date_short($rec['record_date'])) ?> <?= $rec['doctor_name'] ? '· ' . e($rec['doctor_name']) : '· Patient Upload' ?>
        </div>
        <p style="margin:6px 0 6px;font-size:0.88rem;"><?= e($rec['clinical_notes']) ?></p>
        <?php if (!empty($rec['document_id'])): ?>
          <a href="<?= e(url('/download_document.php?id=' . (int) $rec['document_id'])) ?>" class="btn btn-outline btn-sm">
            Download <?= e($rec['original_filename']) ?> (<?= number_format((int) $rec['file_size_bytes'] / 1024, 1) ?> KB)
          </a>
        <?php elseif ($rec['attachment_name']): ?>
          <span class="badge badge-neutral">Attachment: <?= e($rec['attachment_name']) ?></span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">Upload Medical Document</div></div>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload_record">
      <div class="form-group">
        <label>Document Title</label>
        <input type="text" name="title" class="form-control" required placeholder="e.g., External Lab Report">
      </div>
      <div class="form-group">
        <label>Attach File (PDF, JPG, or PNG · Max 5 MB)</label>
        <input type="file" name="document_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
      </div>
      <div class="form-group">
        <label>Summary Notes</label>
        <textarea name="clinical_notes" class="form-control" rows="4" required placeholder="Key findings or notes for your physician..."></textarea>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Upload Record</button>
    </form>
  </div>
</div>

<?php render_footer(); ?>
