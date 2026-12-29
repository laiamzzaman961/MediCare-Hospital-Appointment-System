<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/slot_service.php';

$user = require_role(['doctor']);
$pdo = db();
$doctor = $user['doctor'];
$doctorId = (int) $doctor['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'set_availability') {
        $status = (string) ($_POST['availability_status'] ?? 'Available');
        if (in_array($status, ['Available', 'In Visit', 'On Break', 'Off Duty'], true)) {
            $pdo->prepare('UPDATE doctors SET availability_status = ? WHERE id = ?')->execute([$status, $doctorId]);
            set_flash('success', "Availability status updated to {$status}.");
        }
        redirect('/doctor/dashboard.php');
    }
    if ($action === 'update_appt_status') {
        $apptId = (int) ($_POST['appointment_id'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');
        try {
            update_appointment_status($pdo, $apptId, $newStatus, null, $doctorId, (int) $user['id']);
            set_flash('success', "Appointment updated to {$newStatus}.");
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
        }
        redirect('/doctor/dashboard.php');
    }
}

$todayStmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status <> "Cancelled"');
$todayStmt->execute([$doctorId]);
$todayCount = (int) $todayStmt->fetchColumn();

$myPatientsStmt = $pdo->prepare('SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?');
$myPatientsStmt->execute([$doctorId]);
$myPatientsCount = (int) $myPatientsStmt->fetchColumn();

$completedStmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status = "Completed"');
$completedStmt->execute([$doctorId]);
$completedToday = (int) $completedStmt->fetchColumn();

$viewParam = (string) ($_GET['view'] ?? 'week');
$viewMode = in_array($viewParam, ['week', 'day', 'month'], true) ? $viewParam : 'week';
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

$calStmt = $pdo->prepare('
    SELECT a.*, p.full_name AS patient_name, p.patient_code, f.floor_number, r.room_number
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN floors f ON f.id = a.floor_id
    JOIN rooms r ON r.id = a.room_id
    WHERE a.doctor_id = ?
      AND a.status <> "Cancelled"
      AND a.appointment_date BETWEEN ? AND ?
    ORDER BY a.appointment_date ASC, a.slot_time ASC
');
$calStmt->execute([
    $doctorId,
    $viewMode === 'day' ? date('Y-m-d') : ($viewMode === 'month' ? date('Y-m-01') : $weekStart),
    $viewMode === 'day' ? date('Y-m-d') : ($viewMode === 'month' ? date('Y-m-t') : $weekEnd),
]);
$calAppts = $calStmt->fetchAll();

$byDate = [];
foreach ($calAppts as $ca) {
    $byDate[$ca['appointment_date']][] = $ca;
}

// Next patient (today In Progress or earliest Waiting)
$nextStmt = $pdo->prepare('
    SELECT a.*, p.full_name AS patient_name, p.patient_code, f.floor_number, r.room_number
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN floors f ON f.id = a.floor_id
    JOIN rooms r ON r.id = a.room_id
    WHERE a.doctor_id = ?
      AND a.appointment_date = CURDATE()
      AND a.status IN ("In Progress", "Waiting")
    ORDER BY FIELD(a.status, "In Progress", "Waiting"), a.serial_number ASC
    LIMIT 1
');
$nextStmt->execute([$doctorId]);
$nextPatient = $nextStmt->fetch();

$remStmt = $pdo->prepare('SELECT * FROM clinical_reminders WHERE doctor_id = ? AND is_completed = 0 ORDER BY id ASC LIMIT 3');
$remStmt->execute([$doctorId]);
$reminders = $remStmt->fetchAll();

$recentStmt = $pdo->prepare('
    SELECT a.patient_id, p.full_name AS patient_name, MAX(a.appointment_date) AS last_visit,
           SUBSTRING_INDEX(GROUP_CONCAT(a.status ORDER BY a.appointment_date DESC, a.id DESC), ",", 1) AS latest_status
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    WHERE a.doctor_id = ?
    GROUP BY a.patient_id, p.full_name
    ORDER BY last_visit DESC
    LIMIT 5
');
$recentStmt->execute([$doctorId]);
$recentPatients = $recentStmt->fetchAll();

// Patient mix stats
$mixStmt = $pdo->prepare('
    SELECT
      SUM(visit_type = "Consultation") AS consults,
      SUM(visit_type = "Follow-up") AS followups,
      SUM(booking_source = "Walk-in") AS walkins
    FROM appointments
    WHERE doctor_id = ?
');
$mixStmt->execute([$doctorId]);
$mix = $mixStmt->fetch() ?: ['consults' => 1, 'followups' => 1, 'walkins' => 1];
$mixTotal = max(1, (int) $mix['consults'] + (int) $mix['followups'] + (int) $mix['walkins']);

$availToggleHtml = '<form method="post" style="display:flex;align-items:center;gap:8px;">'
    . csrf_field()
    . '<input type="hidden" name="action" value="set_availability">'
    . '<select name="availability_status" class="form-control" style="min-height:36px;padding:4px 10px;width:auto;font-weight:600;" onchange="this.form.submit()" aria-label="Availability status">';
foreach (['Available', 'In Visit', 'On Break', 'Off Duty'] as $st) {
    $sel = $doctor['availability_status'] === $st ? 'selected' : '';
    $availToggleHtml .= '<option value="' . e($st) . '" ' . $sel . '>' . e($st) . '</option>';
}
$availToggleHtml .= '</select></form>';

render_header($user, [
    'title' => 'Good Morning, ' . $user['full_name'],
    'subtitle' => "Here's your clinical overview for today.",
    'active' => 'dashboard',
    'header_extra' => $availToggleHtml,
]);
?>

<section class="grid-4">
  <div class="card kpi-card">
    <span class="kpi-icon blue"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">Today's Appointments</div>
      <div class="kpi-value-row"><span class="kpi-value"><?= $todayCount ?></span></div>
    </div>
    <div id="docSpark1"></div>
  </div>

  <div class="card kpi-card">
    <span class="kpi-icon blue"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">My Patients</div>
      <div class="kpi-value-row"><span class="kpi-value"><?= $myPatientsCount ?></span><span class="kpi-delta up">&uarr; 8%</span></div>
    </div>
    <div id="docSpark2"></div>
  </div>

  <div class="card kpi-card">
    <span class="kpi-icon green"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">Completed Today</div>
      <div class="kpi-value-row"><span class="kpi-value"><?= $completedToday ?></span><span class="kpi-delta up">&uarr; 5%</span></div>
    </div>
    <div id="docSpark3"></div>
  </div>

  <div class="card kpi-card">
    <span class="kpi-icon teal"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">Average Consultation</div>
      <div class="kpi-value-row"><span class="kpi-value">18 min</span><span class="kpi-delta down">&darr; 12%</span></div>
    </div>
    <div id="docSpark4"></div>
  </div>
</section>

<section class="grid-asymmetric-68">
  <div style="display:flex;flex-direction:column;gap:18px;">
    <div class="card">
      <div class="card-header" style="flex-wrap:wrap;">
        <div class="card-title">My Appointments</div>
        <span style="font-size:0.84rem;color:var(--color-text-secondary);font-weight:600;">
          <?= e(date('M d', strtotime($weekStart))) ?> – <?= e(date('M d, Y', strtotime($weekEnd))) ?>
        </span>
        <div class="segmented">
          <a href="?view=week" class="<?= $viewMode === 'week' ? 'active' : '' ?>">Week</a>
          <a href="?view=day" class="<?= $viewMode === 'day' ? 'active' : '' ?>">Day</a>
          <a href="?view=month" class="<?= $viewMode === 'month' ? 'active' : '' ?>">Month</a>
        </div>
      </div>

      <?php if ($viewMode === 'week'): ?>
        <div class="table-wrap">
          <table class="week-calendar">
            <thead>
              <tr>
                <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime($weekStart . " +{$i} days")); ?>
                  <th class="<?= $d === date('Y-m-d') ? 'today-col' : '' ?>">
                    <?= e(date('D', strtotime($d))) ?><br><small><?= e(date('M d', strtotime($d))) ?></small>
                  </th>
                <?php endfor; ?>
              </tr>
            </thead>
            <tbody>
              <tr>
                <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime($weekStart . " +{$i} days")); ?>
                  <td style="min-height:140px;">
                    <?php foreach ($byDate[$d] ?? [] as $ap): ?>
                      <div class="cal-chip <?= $ap['booking_source'] === 'Walk-in' ? 'walkin' : '' ?>">
                        <strong>#<?= str_pad((string) $ap['serial_number'], 2, '0', STR_PAD_LEFT) ?> · <?= e(format_time_12($ap['slot_time'])) ?></strong><br>
                        <?= e($ap['patient_name']) ?><br>
                        <small style="color:var(--color-text-secondary);">F<?= (int) $ap['floor_number'] ?> <?= e($ap['room_number']) ?> · <?= e($ap['visit_type']) ?></small>
                      </div>
                    <?php endforeach; ?>
                  </td>
                <?php endfor; ?>
              </tr>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table zebra">
            <thead><tr><th>Date &amp; Time</th><th>Serial</th><th>Patient</th><th>Floor / Room</th><th>Type</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($calAppts as $ap): ?>
                <tr>
                  <td><?= e(format_date_short($ap['appointment_date'])) ?> · <?= e(format_time_12($ap['slot_time'])) ?></td>
                  <td>#<?= str_pad((string) $ap['serial_number'], 2, '0', STR_PAD_LEFT) ?></td>
                  <td><strong><?= e($ap['patient_name']) ?></strong></td>
                  <td>Floor <?= (int) $ap['floor_number'] ?> · <?= e($ap['room_number']) ?></td>
                  <td><?= e($ap['visit_type']) ?></td>
                  <td><span class="badge <?= status_badge_class($ap['status']) ?>"><?= e($ap['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="grid-doctor-sub">
      <div class="card">
        <div class="card-header"><div class="card-title">Patient Statistics</div></div>
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
          <div id="doctorPatientDonut"></div>
          <div style="flex:1;display:flex;flex-direction:column;gap:8px;font-size:0.84rem;">
            <div style="display:flex;justify-content:space-between;"><span><span style="color:#4A90E2;">&bull;</span> Consultations</span><strong><?= round(((int) $mix['consults'] / $mixTotal) * 100) ?>%</strong></div>
            <div style="display:flex;justify-content:space-between;"><span><span style="color:#28A745;">&bull;</span> Follow-ups</span><strong><?= round(((int) $mix['followups'] / $mixTotal) * 100) ?>%</strong></div>
            <div style="display:flex;justify-content:space-between;"><span><span style="color:#FFC107;">&bull;</span> Walk-ins</span><strong><?= round(((int) $mix['walkins'] / $mixTotal) * 100) ?>%</strong></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <div class="card-title">Recent Patients</div>
          <a href="<?= e(url('/doctor/patients.php')) ?>" class="card-link">View All &rarr;</a>
        </div>
        <div class="table-wrap">
          <table class="data-table compact-table">
            <thead><tr><th>Patient Name</th><th>Last Visit</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($recentPatients as $rp): ?>
                <tr>
                  <td><strong><?= e($rp['patient_name']) ?></strong></td>
                  <td style="white-space:nowrap;"><?= e(format_date_short($rp['last_visit'])) ?></td>
                  <td><span class="badge <?= status_badge_class($rp['latest_status']) ?>"><?= e($rp['latest_status']) ?></span></td>
                  <td style="white-space:nowrap;"><a href="<?= e(url('/doctor/patients.php?patient_id=' . (int) $rp['patient_id'])) ?>" class="btn btn-outline btn-sm">View</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:18px;">
    <div class="card">
      <div class="card-header"><div class="card-title">Next Patient</div></div>
      <?php if ($nextPatient): ?>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
          <span class="avatar-circle" style="width:48px;height:48px;font-size:1rem;">
            <?= e(strtoupper(substr($nextPatient['patient_name'], 0, 2))) ?>
          </span>
          <div>
            <div style="font-weight:700;font-size:1.02rem;color:#1B315E;"><?= e($nextPatient['patient_name']) ?></div>
            <div style="font-size:0.8rem;color:var(--color-text-secondary);">Patient ID: <?= e($nextPatient['patient_code']) ?></div>
          </div>
        </div>
        <div style="font-size:0.84rem;color:var(--color-text-primary);display:flex;flex-direction:column;gap:4px;margin-bottom:14px;">
          <div><strong>Slot:</strong> <?= e(format_time_12($nextPatient['slot_time'])) ?> (Serial #<?= str_pad((string) $nextPatient['serial_number'], 2, '0', STR_PAD_LEFT) ?>)</div>
          <div><strong>Location:</strong> Floor <?= (int) $nextPatient['floor_number'] ?> &bull; <?= e($nextPatient['room_number']) ?></div>
          <div><strong>Reason:</strong> <?= e($nextPatient['visit_type']) ?></div>
        </div>
        <a href="<?= e(url('/doctor/patients.php?patient_id=' . (int) $nextPatient['patient_id'])) ?>" class="btn btn-primary" style="width:100%;margin-bottom:8px;">View Patient Details &rarr;</a>
        <form method="post" style="display:flex;gap:8px;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_appt_status">
          <input type="hidden" name="appointment_id" value="<?= (int) $nextPatient['id'] ?>">
          <?php if ($nextPatient['status'] === 'Waiting'): ?>
            <button type="submit" name="status" value="In Progress" class="btn btn-teal btn-sm" style="flex:1;">Start Consultation</button>
          <?php else: ?>
            <button type="submit" name="status" value="Completed" class="btn btn-success btn-sm" style="flex:1;">Mark Completed</button>
          <?php endif; ?>
        </form>
      <?php else: ?>
        <p style="color:var(--color-text-secondary);margin:0;">No waiting patients remaining today.</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title">Clinical Reminders</div>
        <a href="<?= e(url('/doctor/records.php')) ?>" class="card-link">View All &rarr;</a>
      </div>
      <?php foreach ($reminders as $rem): ?>
        <div style="padding:8px 0;border-bottom:var(--border-hairline);display:flex;align-items:flex-start;gap:10px;">
          <span class="badge <?= $rem['severity'] === 'green' ? 'badge-success' : 'badge-warning' ?>">&bull;</span>
          <div>
            <div style="font-size:0.86rem;font-weight:600;"><?= e($rem['title']) ?></div>
            <div style="font-size:0.76rem;color:var(--color-text-secondary);"><?= e($rem['due_label']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-header"><div class="card-title">Quick Actions</div></div>
      <div class="quick-tiles-4" style="grid-template-columns:repeat(2,minmax(0,1fr));">
        <a href="<?= e(url('/doctor/availability.php')) ?>" class="quick-tile"><span>Manage Schedule</span></a>
        <a href="<?= e(url('/doctor/prescriptions.php')) ?>" class="quick-tile"><span>Write Prescription</span></a>
        <a href="<?= e(url('/doctor/records.php')) ?>" class="quick-tile"><span>View Records</span></a>
        <a href="<?= e(url('/doctor/appointments.php')) ?>" class="quick-tile"><span>View Queue</span></a>
      </div>
    </div>
  </div>
</section>

<?php render_footer(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  MedicareCharts.renderSparkline('docSpark1', [5, 7, 6, 9, 8, <?= max(1, $todayCount) ?>], '#4A90E2');
  MedicareCharts.renderSparkline('docSpark2', [14, 16, 15, 18, 20, <?= max(1, $myPatientsCount) ?>], '#4A90E2');
  MedicareCharts.renderSparkline('docSpark3', [3, 5, 4, 6, 7, <?= max(1, $completedToday) ?>], '#28A745');
  MedicareCharts.renderSparkline('docSpark4', [22, 21, 20, 19, 18, 18], '#1D9E75');

  MedicareCharts.renderDonutChart('doctorPatientDonut', [
    { value: <?= max(1, (int) $mix['consults']) ?>, color: '#4A90E2' },
    { value: <?= max(1, (int) $mix['followups']) ?>, color: '#28A745' },
    { value: <?= max(1, (int) $mix['walkins']) ?>, color: '#FFC107' }
  ], <?= (int) ($mix['consults'] + $mix['followups'] + $mix['walkins']) ?>, 'Total');
});
</script>
