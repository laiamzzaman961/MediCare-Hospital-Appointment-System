<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['doctor']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($subject !== '' && $message !== '') {
        $pdo->prepare('INSERT INTO support_tickets (user_id, subject, message) VALUES (?, ?, ?)')->execute([$user['id'], $subject, $message]);
        set_flash('success', 'Support ticket logged for IT / Operations.');
    }
    redirect('/doctor/support.php');
}

$tickets = $pdo->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC');
$tickets->execute([$user['id']]);
$list = $tickets->fetchAll();

render_header($user, [
    'title' => 'Physician Support',
    'subtitle' => 'Report schedule conflicts or technical issues.',
    'active' => 'support',
]);
?>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><div class="card-title">New Support Ticket</div></div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group"><label>Subject</label><input type="text" name="subject" class="form-control" required></div>
      <div class="form-group"><label>Details</label><textarea name="message" class="form-control" rows="4" required></textarea></div>
      <button type="submit" class="btn btn-primary">Submit Ticket</button>
    </form>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title">Recent Tickets</div></div>
    <?php foreach ($list as $t): ?>
      <div style="padding:10px 0;border-bottom:var(--border-hairline);">
        <strong><?= e($t['subject']) ?></strong> <span class="badge <?= status_badge_class($t['status']) ?>"><?= e($t['status']) ?></span>
        <p style="margin:4px 0 0;font-size:0.84rem;color:var(--color-text-secondary);"><?= e($t['message']) ?></p>
      </div>
    <?php endforeach; ?>
    <?php if (!$list): ?><p style="color:var(--color-text-secondary);">No open tickets.</p><?php endif; ?>
  </div>
</div>

<?php render_footer(); ?>
