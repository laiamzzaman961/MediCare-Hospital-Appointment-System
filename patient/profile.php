<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['patient']);
$pdo = db();
$patient = $user['patient'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $emergency = trim((string) ($_POST['emergency_contact'] ?? ''));

    $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone, $user['id']]);
    $pdo->prepare('UPDATE patients SET address = ?, emergency_contact = ? WHERE id = ?')->execute([$address, $emergency, $patient['id']]);
    set_flash('success', 'Your profile details were updated.');
    redirect('/patient/profile.php');
}

render_header($user, [
    'title' => 'My Profile',
    'subtitle' => 'Patient ID: ' . $patient['patient_code'],
    'active' => 'profile',
]);
?>

<div class="card" style="max-width:720px;">
  <div class="card-header"><div class="card-title">Personal &amp; Emergency Details</div></div>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label>Full Name</label><input type="text" class="form-control" value="<?= e($user['full_name']) ?>" disabled></div>
      <div class="form-group"><label>Patient Code</label><input type="text" class="form-control" value="<?= e($patient['patient_code']) ?>" disabled></div>
      <div class="form-group"><label>Blood Group</label><input type="text" class="form-control" value="<?= e($patient['blood_group']) ?>" disabled></div>
      <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
    </div>
    <div class="form-group"><label>Address</label><input type="text" name="address" class="form-control" value="<?= e($patient['address']) ?>"></div>
    <div class="form-group"><label>Emergency Contact</label><input type="text" name="emergency_contact" class="form-control" value="<?= e($patient['emergency_contact']) ?>"></div>
    <button type="submit" class="btn btn-primary">Save Changes</button>
  </form>
</div>

<?php render_footer(); ?>
