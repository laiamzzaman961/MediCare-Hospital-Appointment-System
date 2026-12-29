<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['patient']);
$pdo = db();
$patientId = (int) $user['patient']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay_now') {
    verify_csrf();
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $method = (string) ($_POST['payment_method'] ?? 'Online');
    if (!in_array($method, ['Online', 'Card', 'Mobile Banking'], true)) {
        $method = 'Online';
    }

    // Update existing Pending payment record (never insert duplicate payment rows)
    $stmt = $pdo->prepare('
        SELECT id, appointment_id, amount, receipt_number
        FROM payments
        WHERE id = ? AND patient_id = ? AND payment_status = "Pending"
        LIMIT 1
    ');
    $stmt->execute([$paymentId, $patientId]);
    $row = $stmt->fetch();
    if ($row) {
        $receipt = 'RCP-' . date('Ymd') . '-' . str_pad((string) $row['id'], 4, '0', STR_PAD_LEFT);
        $pdo->prepare('
            UPDATE payments
            SET payment_status = "Paid", payment_method = ?, receipt_number = ?, paid_at = NOW()
            WHERE id = ? AND payment_status = "Pending"
        ')->execute([$method, $receipt, $row['id']]);
        audit_log($pdo, (int) $user['id'], 'SETTLE_PAYMENT', 'payments', (int) $row['id'], [
            'appointment_id' => (int) $row['appointment_id'],
            'amount' => (float) $row['amount'],
            'method' => $method,
            'receipt' => $receipt,
        ]);
        set_flash('success', "Online payment completed! Receipt #{$receipt}");
    } else {
        set_flash('error', 'Pending payment record not found or already settled.');
    }
    redirect('/patient/payments.php');
}

$payments = $pdo->prepare('
    SELECT p.*, a.appointment_date, du.full_name AS doctor_name
    FROM payments p
    JOIN appointments a ON a.id = p.appointment_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    WHERE p.patient_id = ? AND p.payment_status <> "Pending"
    ORDER BY p.paid_at DESC, p.created_at DESC
');
$payments->execute([$patientId]);
$payList = $payments->fetchAll();

$pendingStmt = $pdo->prepare('
    SELECT p.id AS payment_id, p.amount, p.receipt_number, a.appointment_date, a.slot_time, du.full_name AS doctor_name
    FROM payments p
    JOIN appointments a ON a.id = p.appointment_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    WHERE p.patient_id = ? AND p.payment_status = "Pending" AND a.status <> "Cancelled"
    ORDER BY a.appointment_date ASC, a.slot_time ASC
');
$pendingStmt->execute([$patientId]);
$pendingList = $pendingStmt->fetchAll();

render_header($user, [
    'title' => 'Payment History',
    'subtitle' => 'Pay consultation fees and review verified billing receipts.',
    'active' => 'payments',
]);
?>

<?php if ($pendingList): ?>
  <div class="card" style="margin-bottom:18px;">
    <div class="card-header"><div class="card-title">Due Consultation Payments (<?= count($pendingList) ?>)</div></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Invoice #</th><th>Date</th><th>Doctor</th><th>Fee</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($pendingList as $u): ?>
            <tr>
              <td><?= e($u['receipt_number']) ?></td>
              <td><?= e(format_date_short($u['appointment_date'])) ?> (<?= e(format_time_12($u['slot_time'])) ?>)</td>
              <td><?= e($u['doctor_name']) ?></td>
              <td><strong>$<?= number_format((float) $u['amount'], 2) ?></strong></td>
              <td>
                <form method="post" style="display:flex;gap:8px;align-items:center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="pay_now">
                  <input type="hidden" name="payment_id" value="<?= (int) $u['payment_id'] ?>">
                  <select name="payment_method" class="form-control" style="min-height:32px;padding:4px 8px;width:auto;">
                    <option value="Online">Online</option>
                    <option value="Card">Card</option>
                    <option value="Mobile Banking">Mobile Banking</option>
                  </select>
                  <button type="submit" class="btn btn-primary btn-sm">Pay Now</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><div class="card-title">Completed Receipts</div></div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead><tr><th>Receipt #</th><th>Doctor</th><th>Visit Date</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($payList as $pay): ?>
          <tr>
            <td><strong><?= e($pay['receipt_number']) ?></strong></td>
            <td><?= e($pay['doctor_name']) ?></td>
            <td><?= e(format_date_short($pay['appointment_date'])) ?></td>
            <td><?= e($pay['payment_method']) ?></td>
            <td><strong>$<?= number_format((float) $pay['amount'], 2) ?></strong></td>
            <td><span class="badge <?= status_badge_class($pay['payment_status']) ?>"><?= e($pay['payment_status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_footer(); ?>
