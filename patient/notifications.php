<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['patient']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all') {
    verify_csrf();
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
    set_flash('success', 'All notifications marked as read.');
    redirect('/patient/notifications.php');
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$list = $stmt->fetchAll();

render_header($user, [
    'title' => 'Notifications',
    'subtitle' => 'Updates regarding your appointments, prescriptions, and payments.',
    'active' => 'notifications',
]);
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">All Notifications</div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all">
      <button type="submit" class="btn btn-outline btn-sm">Mark All Read</button>
    </form>
  </div>
  <?php foreach ($list as $n): ?>
    <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:var(--border-hairline);">
      <div>
        <strong><?= e($n['title']) ?></strong> <?php if (!$n['is_read']): ?><span class="badge badge-blue">New</span><?php endif; ?>
        <div style="font-size:0.86rem;color:var(--color-text-secondary);margin-top:2px;"><?= e($n['message']) ?></div>
      </div>
      <span style="font-size:0.78rem;color:var(--color-text-secondary);"><?= e(format_date_short($n['created_at'])) ?></span>
    </div>
  <?php endforeach; ?>
</div>

<?php render_footer(); ?>
