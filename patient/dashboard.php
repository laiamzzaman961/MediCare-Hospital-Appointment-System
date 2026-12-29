<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/slot_service.php';

$user = require_role(['patient']);
$pdo = db();
$patient = $user['patient'];
$patientId = (int) $patient['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_appt') {
    verify_csrf();
    $apptId = (int) ($_POST['appointment_id'] ?? 0);
    $ownStmt = $pdo->prepare('SELECT id FROM appointments WHERE id = ? AND patient_id = ? LIMIT 1');
    $ownStmt->execute([$apptId, $patientId]);
    if ($ownStmt->fetch()) {
        update_appointment_status($pdo, $apptId, 'Cancelled', null, null, (int) $user['id']);
        set_flash('success', 'Your appointment has been cancelled.');
    } else {
        set_flash('error', 'Appointment not found.');
    }
    redirect('/patient/dashboard.php');
}

// Next upcoming appointment
$upStmt = $pdo->prepare('
    SELECT a.*, du.full_name AS doctor_name, dept.name AS department_name,
           r.room_number, f.floor_number
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    JOIN departments dept ON dept.id = d.department_id
    JOIN rooms r ON r.id = a.room_id
    JOIN floors f ON f.id = a.floor_id
    WHERE a.patient_id = ?
      AND a.appointment_date >= CURDATE()
      AND a.status IN ("Waiting", "In Progress")
    ORDER BY a.appointment_date ASC, a.slot_time ASC
    LIMIT 1
');
$upStmt->execute([$patientId]);
$upcoming = $upStmt->fetch();

$totalVisitsStmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = "Completed"');
$totalVisitsStmt->execute([$patientId]);
$totalVisits = (int) $totalVisitsStmt->fetchColumn();

$recCountStmt = $pdo->prepare('SELECT COUNT(*) FROM medical_records WHERE patient_id = ?');
$recCountStmt->execute([$patientId]);
$recordsCount = (int) $recCountStmt->fetchColumn();

$pendingPayStmt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE patient_id = ? AND payment_status = "Pending"');
$pendingPayStmt->execute([$patientId]);
$pendingPayCount = (int) $pendingPayStmt->fetchColumn();

$notifStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 3');
$notifStmt->execute([$user['id']]);
$notifications = $notifStmt->fetchAll();

$histStmt = $pdo->prepare('
    SELECT a.*, du.full_name AS doctor_name, dept.name AS department_name
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    JOIN departments dept ON dept.id = d.department_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.slot_time DESC
    LIMIT 4
');
$histStmt->execute([$patientId]);
$history = $histStmt->fetchAll();

$firstName = explode(' ', $user['full_name'])[0];

render_header($user, [
    'title' => 'Patient Dashboard',
    'active' => 'dashboard',
    'hide_topbar_title' => true,
    'show_search' => true,
    'search_placeholder' => 'Search doctors, departments...',
    'search_input_id' => 'patientSearchInput',
]);
?>

<section class="grid-asymmetric-68">
  <div class="card hero-banner">
    <div>
      <h2>Welcome back, <span class="accent-name"><?= e($firstName) ?>!</span></h2>
      <p class="page-subtitle" style="margin-top:6px;">Your health is our priority. Stay healthy and schedule your next visit.</p>
    </div>
    <svg width="72" height="52" viewBox="0 0 72 52" fill="none" aria-hidden="true" style="opacity:0.25;flex-shrink:0;">
      <path d="M4 28h14l7-16 9 28 8-19 5 7h21" stroke="#4A90E2" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
  </div>

  <div class="card health-tip-card" style="display:flex;align-items:flex-start;gap:12px;">
    <span class="kpi-icon amber" style="width:40px;height:40px;border-radius:50%;">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.3h6c0-1 .4-1.8 1-2.3A7 7 0 0 0 12 2z"/></svg>
    </span>
    <div>
      <strong style="font-size:0.95rem;color:#1B315E;">Health Tip</strong>
      <p style="margin:4px 0 0;font-size:0.84rem;color:var(--color-text-secondary);">Drink plenty of water and maintain a balanced diet.</p>
    </div>
  </div>
</section>

<section class="grid-2">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Upcoming Appointment</div>
      <a href="<?= e(url('/patient/appointments.php')) ?>" class="card-link">View All &rarr;</a>
    </div>
    <?php if ($upcoming): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:16px;">
          <div style="width:66px;padding:10px 6px;border-radius:10px;background:#EAF2FC;text-align:center;">
            <div style="font-size:0.72rem;font-weight:700;color:var(--color-primary);text-transform:uppercase;"><?= e(date('M', strtotime($upcoming['appointment_date']))) ?></div>
            <div style="font-size:1.5rem;font-weight:700;color:#1B315E;line-height:1.1;"><?= e(date('d', strtotime($upcoming['appointment_date']))) ?></div>
            <div style="font-size:0.75rem;color:var(--color-text-secondary);"><?= e(date('D', strtotime($upcoming['appointment_date']))) ?></div>
          </div>
          <div>
            <div style="font-size:1.05rem;font-weight:700;color:#1B315E;"><?= e($upcoming['doctor_name']) ?></div>
            <div style="font-size:0.86rem;color:var(--color-text-secondary);"><?= e($upcoming['department_name']) ?></div>
            <div style="font-size:0.83rem;color:var(--color-text-primary);margin-top:4px;">
              <?= e($upcoming['room_number']) ?> (Floor <?= (int) $upcoming['floor_number'] ?>) &bull; <?= e(format_time_12($upcoming['slot_time'])) ?> &bull; Serial #<?= str_pad((string) $upcoming['serial_number'], 2, '0', STR_PAD_LEFT) ?>
            </div>
            <div style="margin-top:6px;">
              <span class="badge <?= status_badge_class($upcoming['status']) ?>"><?= e($upcoming['status']) ?></span>
              <span class="badge badge-blue"><?= e($upcoming['booking_source']) ?></span>
            </div>
          </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;min-width:130px;">
          <a href="<?= e(url('/patient/appointments.php?reschedule=' . (int) $upcoming['id'])) ?>" class="btn btn-primary btn-sm">Reschedule</a>
          <form method="post" onsubmit="return confirm('Cancel this upcoming appointment?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel_appt">
            <input type="hidden" name="appointment_id" value="<?= (int) $upcoming['id'] ?>">
            <button type="submit" class="btn btn-outline btn-sm" style="width:100%;">Cancel</button>
          </form>
        </div>
      </div>
    <?php else: ?>
      <p style="color:var(--color-text-secondary);margin:8px 0 12px;">No upcoming appointments scheduled.</p>
      <a href="<?= e(url('/patient/appointments.php')) ?>" class="btn btn-primary btn-sm">Book New Appointment</a>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Quick Actions</div>
    </div>
    <div class="quick-tiles-4">
      <a href="<?= e(url('/patient/appointments.php#book')) ?>" class="quick-tile">
        <span class="kpi-icon blue" style="width:40px;height:40px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M12 10v6M9 13h6"/></svg></span>
        <span>Book Appointment</span>
      </a>
      <a href="<?= e(url('/patient/medical_history.php')) ?>" class="quick-tile">
        <span class="kpi-icon green" style="width:40px;height:40px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M12 18v-6M9 15l3-3 3 3"/></svg></span>
        <span>Upload Medical Records</span>
      </a>
      <a href="<?= e(url('/patient/payments.php')) ?>" class="quick-tile">
        <span class="kpi-icon amber" style="width:40px;height:40px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></span>
        <span>Make Payment</span>
      </a>
      <a href="<?= e(url('/patient/prescriptions.php')) ?>" class="quick-tile">
        <span class="kpi-icon purple" style="width:40px;height:40px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M12 11v6M9 14l3 3 3-3"/></svg></span>
        <span>Download Prescription</span>
      </a>
    </div>
  </div>
</section>

<section class="grid-2">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Your Health Summary</div>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
      <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;flex:1;">
        <div>
          <div style="font-size:0.78rem;color:var(--color-text-secondary);">Total Visits</div>
          <div style="font-size:1.5rem;font-weight:700;margin-top:4px;"><?= $totalVisits ?></div>
          <div style="font-size:0.76rem;color:var(--color-success);font-weight:600;">Active Care</div>
        </div>
        <div>
          <div style="font-size:0.78rem;color:var(--color-text-secondary);">Medical Records</div>
          <div style="font-size:1.5rem;font-weight:700;margin-top:4px;"><?= $recordsCount ?></div>
          <a href="<?= e(url('/patient/medical_history.php')) ?>" style="font-size:0.76rem;font-weight:600;">View Details &rarr;</a>
        </div>
        <div>
          <div style="font-size:0.78rem;color:var(--color-text-secondary);">Payment Status</div>
          <div style="font-size:1.05rem;font-weight:700;margin-top:6px;color:<?= $pendingPayCount > 0 ? '#B7791F' : 'var(--color-success)' ?>;">
            <?= $pendingPayCount > 0 ? $pendingPayCount . ' Pending' : 'Up to Date' ?>
          </div>
        </div>
      </div>
      <div style="text-align:center;">
        <div id="patientHealthGauge"></div>
        <div style="font-size:0.78rem;color:var(--color-text-secondary);font-weight:600;">Health Score</div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Notifications</div>
      <a href="<?= e(url('/patient/notifications.php')) ?>" class="card-link">View All &rarr;</a>
    </div>
    <?php foreach ($notifications as $n): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:var(--border-hairline);">
        <span style="font-size:0.85rem;"><?= e($n['message']) ?></span>
        <span style="font-size:0.75rem;color:var(--color-text-secondary);white-space:nowrap;"><?= e(date('M d', strtotime($n['created_at']))) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="grid-asymmetric-62" style="align-items:start;">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Appointment History</div>
      <a href="<?= e(url('/patient/appointments.php')) ?>" class="card-link">View All &rarr;</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Date</th><th>Doctor</th><th>Department</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($history as $h): ?>
            <tr>
              <td style="white-space:nowrap;"><?= e(format_date_short($h['appointment_date'])) ?></td>
              <td><strong><?= e($h['doctor_name']) ?></strong></td>
              <td><?= e($h['department_name']) ?></td>
              <td><span class="badge <?= status_badge_class($h['status']) ?>"><?= e($h['status']) ?></span></td>
              <td style="white-space:nowrap;"><a href="<?= e(url('/patient/appointments.php')) ?>" style="font-weight:600;font-size:0.8rem;white-space:nowrap;">View Details &rarr;</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" style="background:linear-gradient(135deg,#F0F6FE 0%,#FFFFFF 100%);display:flex;flex-direction:column;justify-content:center;gap:12px;">
    <div style="display:flex;align-items:center;gap:12px;">
      <span class="kpi-icon blue">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
      </span>
      <div>
        <h3 style="font-size:1.35rem;color:#1B315E;">Need Help?</h3>
        <p class="page-subtitle">Our support team is here for you 24/7.</p>
      </div>
    </div>
    <div>
      <a href="<?= e(url('/patient/support.php')) ?>" class="btn btn-primary">Contact Support &rarr;</a>
    </div>
  </div>
</section>

<?php render_footer(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  MedicareCharts.renderHealthGauge('patientHealthGauge', <?= (int) $patient['health_score'] ?>);
});
</script>
