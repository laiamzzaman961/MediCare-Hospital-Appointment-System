<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['patient']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($subject !== '' && $message !== '') {
        $pdo->prepare('INSERT INTO support_tickets (user_id, subject, message) VALUES (?, ?, ?)')->execute([$user['id'], $subject, $message]);
        set_flash('success', 'Support request submitted. Our helpdesk will respond shortly.');
    }
    redirect('/patient/support.php');
}

$tickets = $pdo->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC');
$tickets->execute([$user['id']]);
$list = $tickets->fetchAll();

render_header($user, [
    'title' => 'Patient Support',
    'subtitle' => '24/7 hospital helpdesk for scheduling and billing questions.',
    'active' => 'support',
]);
?>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><div class="card-title">Submit a Request</div></div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group"><label>Subject</label><input type="text" name="subject" class="form-control" required placeholder="e.g., Rescheduling assistance"></div>
      <div class="form-group"><label>Message</label><textarea name="message" class="form-control" rows="4" required></textarea></div>
      <button type="submit" class="btn btn-primary">Send Message</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">My Support Tickets</div></div>
    <?php foreach ($list as $t): ?>
      <div style="padding:10px 0;border-bottom:var(--border-hairline);">
        <div style="display:flex;justify-content:space-between;">
          <strong><?= e($t['subject']) ?></strong>
          <span class="badge <?= status_badge_class($t['status']) ?>"><?= e($t['status']) ?></span>
        </div>
        <p style="margin:4px 0 0;font-size:0.84rem;color:var(--color-text-secondary);"><?= e($t['message']) ?></p>
      </div>
    <?php endforeach; ?>
    <?php if (!$list): ?>
      <p style="color:var(--color-text-secondary);">No support requests submitted yet.</p>
    <?php endif; ?>
  </div>
</div>

<?php render_footer(); ?>
