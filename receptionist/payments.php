<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$ctx = require_receptionist_floor();
$user = $ctx['user'];
$floor = $ctx['floor'];
$floorId = (int) $floor['id'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'collect_payment') {
    verify_csrf();
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $method = (string) ($_POST['payment_method'] ?? 'Cash');
    if (!in_array($method, ['Cash', 'Card', 'Mobile Banking', 'Online'], true)) {
        $method = 'Cash';
    }

    // Settle existing Pending payment strictly scoped to this receptionist's floor
    $stmt = $pdo->prepare('
        SELECT pay.id, pay.appointment_id, pay.amount
        FROM payments pay
        JOIN appointments a ON a.id = pay.appointment_id
        WHERE pay.id = ? AND a.floor_id = ? AND pay.payment_status = "Pending"
        LIMIT 1
    ');
    $stmt->execute([$paymentId, $floorId]);
    $payRow = $stmt->fetch();

    if ($payRow) {
        $receipt = 'RCP-' . date('Ymd') . '-' . str_pad((string) $payRow['id'], 4, '0', STR_PAD_LEFT);
        $pdo->prepare('
            UPDATE payments
            SET collected_by = ?, payment_method = ?, payment_status = "Paid", receipt_number = ?, paid_at = NOW()
            WHERE id = ? AND payment_status = "Pending"
        ')->execute([$user['id'], $method, $receipt, $payRow['id']]);
        audit_log($pdo, (int) $user['id'], 'COLLECT_PAYMENT', 'payments', (int) $payRow['id'], [
            'floor_id' => $floorId,
            'appointment_id' => (int) $payRow['appointment_id'],
            'amount' => (float) $payRow['amount'],
            'method' => $method,
            'receipt' => $receipt,
        ]);
        set_flash('success', "Collected payment. Receipt #{$receipt}");
    } else {
        set_flash('error', 'Pending payment not found on your assigned floor or already collected.');
    }
    redirect('/receptionist/payments.php');
}

$dueStmt = $pdo->prepare('
    SELECT pay.id AS payment_id, pay.amount, pay.receipt_number,
           a.serial_number, a.appointment_date, a.slot_time,
           pt.full_name AS patient_name, du.full_name AS doctor_name
    FROM payments pay
    JOIN appointments a ON a.id = pay.appointment_id
    JOIN patients pt ON pt.id = pay.patient_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    WHERE a.floor_id = ? AND a.status <> "Cancelled" AND pay.payment_status = "Pending"
    ORDER BY a.appointment_date DESC, a.serial_number ASC
');
$dueStmt->execute([$floorId]);
$dueList = $dueStmt->fetchAll();

$paidStmt = $pdo->prepare('
    SELECT pay.*, pt.full_name AS patient_name, a.serial_number
    FROM payments pay
    JOIN appointments a ON a.id = pay.appointment_id
    JOIN patients pt ON pt.id = pay.patient_id
    WHERE a.floor_id = ? AND pay.payment_status <> "Pending"
    ORDER BY pay.paid_at DESC, pay.created_at DESC
    LIMIT 20
');
$paidStmt->execute([$floorId]);
$paidList = $paidStmt->fetchAll();

render_header($user, [
    'title' => 'Floor ' . (int) $floor['floor_number'] . ' Payments',
    'subtitle' => 'Settle pending consultation invoices for Floor ' . (int) $floor['floor_number'] . ' visits.',
    'active' => 'payments',
]);
?>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><div class="card-title">Pending Floor Collections (<?= count($dueList) ?>)</div></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Serial</th><th>Patient</th><th>Doctor</th><th>Fee</th><th>Collect</th></tr></thead>
        <tbody>
          <?php foreach ($dueList as $d): ?>
            <tr>
              <td>#<?= str_pad((string) $d['serial_number'], 2, '0', STR_PAD_LEFT) ?></td>
              <td><strong><?= e($d['patient_name']) ?></strong><br><small><?= e(format_date_short($d['appointment_date'])) ?></small></td>
              <td><?= e($d['doctor_name']) ?></td>
              <td><strong>$<?= number_format((float) $d['amount'], 2) ?></strong></td>
              <td>
                <form method="post" style="display:flex;gap:6px;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="collect_payment">
                  <input type="hidden" name="payment_id" value="<?= (int) $d['payment_id'] ?>">
                  <select name="payment_method" class="form-control" style="min-height:32px;padding:4px 8px;width:auto;">
                    <option value="Cash">Cash</option>
                    <option value="Card">Card</option>
                    <option value="Mobile Banking">Mobile Banking</option>
                  </select>
                  <button type="submit" class="btn btn-teal btn-sm">Collect</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$dueList): ?>
            <tr><td colspan="5" style="color:var(--color-text-secondary);">No pending invoices on Floor <?= (int) $floor['floor_number'] ?>.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">Recent Floor Receipts</div></div>
    <div class="table-wrap">
      <table class="data-table zebra">
        <thead><tr><th>Receipt</th><th>Patient</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($paidList as $p): ?>
            <tr>
              <td><strong><?= e($p['receipt_number']) ?></strong></td>
              <td><?= e($p['patient_name']) ?> (#<?= str_pad((string) $p['serial_number'], 2, '0', STR_PAD_LEFT) ?>)</td>
              <td><?= e($p['payment_method']) ?></td>
              <td>$<?= number_format((float) $p['amount'], 2) ?></td>
              <td><span class="badge <?= status_badge_class($p['payment_status']) ?>"><?= e($p['payment_status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php render_footer(); ?>
