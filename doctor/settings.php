<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['doctor']);
$pdo = db();
$doctor = $user['doctor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $bio = trim((string) ($_POST['bio'] ?? ''));
    $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone, $user['id']]);
    $pdo->prepare('UPDATE doctors SET bio = ? WHERE id = ?')->execute([$bio, $doctor['id']]);
    set_flash('success', 'Doctor profile settings updated.');
    redirect('/doctor/settings.php');
}

render_header($user, [
    'title' => 'Physician Settings',
    'subtitle' => e($doctor['department_name'] . ' · ' . $doctor['qualification']),
    'active' => 'settings',
]);
?>

<div class="card" style="max-width:680px;">
  <div class="card-header"><div class="card-title">Profile &amp; Clinical Bio</div></div>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
    <div class="form-group"><label>Clinical Bio</label><textarea name="bio" class="form-control" rows="4"><?= e($doctor['bio']) ?></textarea></div>
    <button type="submit" class="btn btn-primary">Save Settings</button>
  </form>
</div>

<?php render_footer(); ?>
