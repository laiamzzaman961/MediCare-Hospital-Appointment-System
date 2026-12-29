<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_role(['patient', 'doctor', 'admin']);
$pdo = db();

$docId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($docId <= 0) {
    http_response_code(400);
    exit('Invalid document ID.');
}

$stmt = $pdo->prepare('SELECT * FROM medical_documents WHERE id = ? LIMIT 1');
$stmt->execute([$docId]);
$doc = $stmt->fetch();
if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}

// Enforce ownership & role authorization
if ($user['role'] === 'patient') {
    $patientId = (int) ($user['patient']['id'] ?? 0);
    if ((int) $doc['patient_id'] !== $patientId) {
        http_response_code(403);
        exit('Forbidden: you do not own this document.');
    }
}

$baseDir = realpath(__DIR__ . '/uploads/medical_documents');
$targetPath = realpath(__DIR__ . '/' . ltrim((string) $doc['storage_path'], '/\\'));
if (!$baseDir || !$targetPath || strpos($targetPath, $baseDir) !== 0 || !is_file($targetPath)) {
    http_response_code(404);
    exit('Document file is not available on disk.');
}

audit_log($pdo, (int) $user['id'], 'DOWNLOAD_DOCUMENT', 'medical_documents', $docId);

$safeDownloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $doc['original_filename']);
header('Content-Type: ' . $doc['mime_type']);
header('Content-Length: ' . filesize($targetPath));
header('Content-Disposition: attachment; filename="' . $safeDownloadName . '"');
header('X-Content-Type-Options: nosniff');
readfile($targetPath);
exit;
