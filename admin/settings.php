<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['hospital_name', 'hospital_tagline', 'default_slot_minutes', 'clinic_open_time', 'clinic_close_time', 'support_phone', 'support_email'] as $key) {
        if (isset($_POST[$key])) {
            $stmt = $pdo->prepare('INSERT INTO hospital_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            $stmt->execute([$key, trim((string) $_POST[$key])]);
        }
    }
    set_flash('success', 'Hospital system settings saved.');
    redirect('/admin/settings.php');
}

$rows = $pdo->query('SELECT setting_key, setting_value FROM hospital_settings')->fetchAll();
$settings = [];
foreach ($rows as $r) {
    $settings[$r['setting_key']] = $r['setting_value'];
}

render_header($user, [
    'title' => 'System Settings',
    'subtitle' => 'Configure global hospital parameters and operating hours.',
    'active' => 'settings',
]);
?>

<div class="card" style="max-width:740px;">
  <div class="card-header"><div class="card-title">Global Hospital Configuration</div></div>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label>Hospital Name</label><input type="text" name="hospital_name" class="form-control" value="<?= e($settings['hospital_name'] ?? 'MediCare+ Hospital') ?>"></div>
      <div class="form-group"><label>Tagline</label><input type="text" name="hospital_tagline" class="form-control" value="<?= e($settings['hospital_tagline'] ?? '') ?>"></div>
      <div class="form-group"><label>Default Slot Duration (min)</label><input type="number" name="default_slot_minutes" class="form-control" value="<?= e($settings['default_slot_minutes'] ?? '20') ?>"></div>
      <div class="form-group"><label>Support Phone</label><input type="text" name="support_phone" class="form-control" value="<?= e($settings['support_phone'] ?? '') ?>"></div>
      <div class="form-group"><label>Clinic Open Time</label><input type="time" name="clinic_open_time" class="form-control" value="<?= e($settings['clinic_open_time'] ?? '09:00') ?>"></div>
      <div class="form-group"><label>Clinic Close Time</label><input type="time" name="clinic_close_time" class="form-control" value="<?= e($settings['clinic_close_time'] ?? '17:00') ?>"></div>
    </div>
    <div class="form-group"><label>Support Email</label><input type="email" name="support_email" class="form-control" value="<?= e($settings['support_email'] ?? '') ?>"></div>
    <button type="submit" class="btn btn-primary">Save Configuration</button>
  </form>
</div>

<?php render_footer(); ?>
