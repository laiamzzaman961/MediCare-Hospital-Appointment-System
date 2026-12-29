<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/slot_service.php';

$ctx = require_receptionist_floor();
$user = $ctx['user'];
$floor = $ctx['floor'];
$floorId = (int) $floor['id'];
$pdo = db();

$selectedDate = !empty($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])
    ? $_GET['date']
    : date('Y-m-d');

// Handle POST actions strictly scoped to $floorId
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $redirectDoc = !empty($_POST['redirect_doctor_id']) ? (int) $_POST['redirect_doctor_id'] : 0;
    $redirQuery = '?date=' . urlencode($selectedDate) . ($redirectDoc > 0 ? '&doctor_id=' . $redirectDoc : '');

    if ($action === 'update_status') {
        $apptId = (int) ($_POST['appointment_id'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');
        try {
            update_appointment_status($pdo, $apptId, $newStatus, $floorId, null, (int) $user['id']);
            set_flash('success', "Serial queue status updated to {$newStatus}.");
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
        }
        redirect('/receptionist/dashboard.php' . $redirQuery);
    }

    if ($action === 'register_walkin') {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $slotTime = trim((string) ($_POST['slot_time'] ?? ''));
        $visitType = trim((string) ($_POST['visit_type'] ?? 'Consultation'));
        $reason = trim((string) ($_POST['reason'] ?? 'Walk-in visit'));
        $patientMode = (string) ($_POST['patient_mode'] ?? 'existing');
        $existingPatientId = (int) ($_POST['existing_patient_id'] ?? 0);

        try {
            $patientId = $existingPatientId;
            if ($patientMode === 'new') {
                $fullName = trim((string) ($_POST['new_patient_name'] ?? ''));
                $phone = trim((string) ($_POST['new_patient_phone'] ?? ''));
                $gender = (string) ($_POST['new_patient_gender'] ?? 'Female');
                if ($fullName === '' || $phone === '') {
                    throw new RuntimeException('Patient full name and phone number are required for new walk-in registration.');
                }
                // Walk-in patients do NOT require a login account (user_id = NULL); phone may be shared
                $pCode = 'PT-' . date('Y') . '-' . random_int(5000, 9999) . '-' . random_int(10, 99);
                $pStmt = $pdo->prepare('
                    INSERT INTO patients (user_id, patient_code, full_name, phone, gender)
                    VALUES (NULL, ?, ?, ?, ?)
                ');
                $pStmt->execute([$pCode, $fullName, $phone, in_array($gender, ['Female', 'Male', 'Other'], true) ? $gender : 'Female']);
                $patientId = (int) $pdo->lastInsertId();
                audit_log($pdo, (int) $user['id'], 'REGISTER_WALKIN_PATIENT', 'patients', $patientId, [
                    'patient_code' => $pCode,
                    'floor_id' => $floorId,
                ]);
            }

            if ($slotTime === '') {
                // Pick first open slot on this floor for this doctor
                $slots = generate_doctor_slots($pdo, $doctorId, $selectedDate, $floorId);
                foreach ($slots as $s) {
                    if (!$s['is_booked']) {
                        $slotTime = $s['slot_time'];
                        break;
                    }
                }
            }
            if ($slotTime === '') {
                throw new RuntimeException('No open time slots remaining for this doctor on this floor today.');
            }

            $booked = book_appointment($pdo, [
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'floor_id' => $floorId, // Authoritative session/DB floor!
                'appointment_date' => $selectedDate,
                'slot_time' => $slotTime,
                'booking_source' => 'Walk-in',
                'visit_type' => $visitType,
                'reason' => $reason,
                'created_by' => $user['id'],
            ]);

            $serialPad = str_pad((string) $booked['serial_number'], 2, '0', STR_PAD_LEFT);
            set_flash('success', "Walk-in token #{$serialPad} issued for {$booked['slot_label']} in {$booked['room_number']} (Floor {$floor['floor_number']}).");
            redirect('/receptionist/dashboard.php?date=' . urlencode($selectedDate) . '&doctor_id=' . $doctorId);
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('/receptionist/dashboard.php' . $redirQuery);
        }
    }
}

// 1. Floor-wide persistent KPIs (ALWAYS computed for the entire assigned floor regardless of selected doctor)
$kpiStmt = $pdo->prepare('
    SELECT
      COUNT(*) AS total_floor,
      SUM(status = "Waiting") AS waiting_floor,
      SUM(status = "In Progress") AS in_progress_floor,
      SUM(booking_source = "Walk-in" AND status <> "Cancelled") AS walkins_floor
    FROM appointments
    WHERE floor_id = ? AND appointment_date = ?
');
$kpiStmt->execute([$floorId, $selectedDate]);
$floorKpi = $kpiStmt->fetch() ?: ['total_floor' => 0, 'waiting_floor' => 0, 'in_progress_floor' => 0, 'walkins_floor' => 0];

$payStmt = $pdo->prepare('
    SELECT COALESCE(SUM(p.amount), 0)
    FROM payments p
    JOIN appointments a ON a.id = p.appointment_id
    WHERE a.floor_id = ? AND DATE(p.paid_at) = ? AND p.payment_status = "Paid"
');
$payStmt->execute([$floorId, $selectedDate]);
$floorPaymentsToday = (float) $payStmt->fetchColumn();

// 2. Doctors scheduled on THIS floor for $selectedDate
$dayOfWeek = (int) date('w', strtotime($selectedDate));
$docStmt = $pdo->prepare('
    SELECT d.id, u.full_name, dept.name AS department_name, d.specialization,
           d.availability_status, r.room_number,
           MIN(ds.start_time) AS shift_start, MAX(ds.end_time) AS shift_end,
           (SELECT COUNT(*) FROM appointments a
            WHERE a.doctor_id = d.id AND a.floor_id = ? AND a.appointment_date = ? AND a.status IN ("Waiting", "In Progress")) AS active_queue_count
    FROM doctor_schedules ds
    JOIN doctors d ON d.id = ds.doctor_id
    JOIN users u ON u.id = d.user_id
    JOIN departments dept ON dept.id = d.department_id
    JOIN rooms r ON r.id = ds.room_id
    WHERE ds.floor_id = ? AND ds.day_of_week = ? AND ds.is_active = 1 AND u.is_active = 1
    GROUP BY d.id, u.full_name, dept.name, d.specialization, d.availability_status, r.room_number
    ORDER BY u.full_name ASC
');
$docStmt->execute([$floorId, $selectedDate, $floorId, $dayOfWeek]);
$floorDoctors = $docStmt->fetchAll();

// Selected doctor filter (0 means first scheduled doctor for Slot Matrix, or explicit doctor_id)
$requestedDoctorId = isset($_GET['doctor_id']) ? (int) $_GET['doctor_id'] : 0;
$selectedDoctor = null;
foreach ($floorDoctors as $fd) {
    if ((int) $fd['id'] === $requestedDoctorId) {
        $selectedDoctor = $fd;
        break;
    }
}
if (!$selectedDoctor && !empty($floorDoctors)) {
    $selectedDoctor = $floorDoctors[0];
}
$selectedDoctorId = $selectedDoctor ? (int) $selectedDoctor['id'] : 0;

// 3. Generate real DB time slots for selected doctor on THIS floor
$slots = $selectedDoctorId > 0 ? generate_doctor_slots($pdo, $selectedDoctorId, $selectedDate, $floorId) : [];

// 4. Live Serial Queue filtered by selected doctor (on this floor)
$queueSql = '
    SELECT a.*, p.full_name AS patient_name, p.phone AS patient_phone, p.patient_code,
           du.full_name AS doctor_name, r.room_number
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    JOIN rooms r ON r.id = a.room_id
    WHERE a.floor_id = ?
      AND a.appointment_date = ?
';
$queueParams = [$floorId, $selectedDate];
if ($selectedDoctorId > 0) {
    $queueSql .= ' AND a.doctor_id = ?';
    $queueParams[] = $selectedDoctorId;
}
$queueSql .= ' ORDER BY FIELD(a.status, "In Progress", "Waiting", "Completed", "No-Show", "Cancelled"), a.serial_number ASC';
$qStmt = $pdo->prepare($queueSql);
$qStmt->execute($queueParams);
$serialQueue = $qStmt->fetchAll();

// Patient list for quick walk-in selector (includes walk-in patients with user_id IS NULL)
$allPatients = $pdo->query('SELECT id, patient_code, full_name, phone FROM patients ORDER BY full_name ASC')->fetchAll();

render_header($user, [
    'title' => 'Floor Overview & Queue Desk',
    'subtitle' => 'Live multi-doctor time slots, online booking coordination, and sequential serial queue.',
    'active' => 'dashboard',
    'show_search' => true,
    'search_placeholder' => 'Filter patient or serial...',
    'search_input_id' => 'queueSearchInput',
]);
?>

<!-- Authoritative Floor Banner (Derived Strictly from Authenticated Receptionist Account) -->
<section class="floor-banner">
  <div>
    <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.06em;opacity:0.8;">Assigned Reception Workspace</div>
    <div class="floor-banner-title"><?= e($floor['name']) ?></div>
    <div style="font-size:0.82rem;opacity:0.85;"><?= e($floor['description']) ?></div>
  </div>
  <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
    <form method="get" style="display:flex;align-items:center;gap:8px;">
      <?php if ($selectedDoctorId > 0): ?><input type="hidden" name="doctor_id" value="<?= $selectedDoctorId ?>"><?php endif; ?>
      <input type="date" name="date" value="<?= e($selectedDate) ?>" class="form-control" style="min-height:36px;padding:4px 10px;width:auto;" onchange="this.form.submit()">
    </form>
    <span class="floor-lock-pill">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Floor <?= (int) $floor['floor_number'] ?> Locked
    </span>
    <button type="button" class="btn btn-teal btn-sm" onclick="openWalkInModal('')">+ Walk-In Token</button>
  </div>
</section>

<!-- Floor-Wide Statistics (Always visible regardless of selected doctor) -->
<section class="grid-4">
  <div class="card kpi-card">
    <span class="kpi-icon blue"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">Floor Appointments (All Doctors)</div>
      <div class="kpi-value-row"><span class="kpi-value"><?= (int) $floorKpi['total_floor'] ?></span></div>
    </div>
  </div>
  <div class="card kpi-card">
    <span class="kpi-icon amber"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">Waiting on Floor <?= (int) $floor['floor_number'] ?></div>
      <div class="kpi-value-row"><span class="kpi-value"><?= (int) $floorKpi['waiting_floor'] ?></span></div>
    </div>
  </div>
  <div class="card kpi-card">
    <span class="kpi-icon teal"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">In Progress / Walk-Ins</div>
      <div class="kpi-value-row">
        <span class="kpi-value"><?= (int) $floorKpi['in_progress_floor'] ?></span>
        <span class="kpi-delta down"><?= (int) $floorKpi['walkins_floor'] ?> Walk-ins</span>
      </div>
    </div>
  </div>
  <div class="card kpi-card">
    <span class="kpi-icon green"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
    <div class="kpi-body">
      <div class="kpi-label">Floor Payments Today</div>
      <div class="kpi-value-row"><span class="kpi-value">$<?= number_format($floorPaymentsToday, 2) ?></span></div>
    </div>
  </div>
</section>

<!-- Top Doctor / Department Switcher Bar -->
<section id="doctorSwitcher">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
    <strong style="font-size:0.9rem;color:#1B315E;">Doctors Scheduled on Floor <?= (int) $floor['floor_number'] ?> (<?= e(format_date_short($selectedDate)) ?>)</strong>
    <span style="font-size:0.78rem;color:var(--color-text-secondary);">Select a doctor to filter time slots &amp; serial queue</span>
  </div>

  <div class="doctor-switcher-bar">
    <?php foreach ($floorDoctors as $fd): $isActive = $selectedDoctorId === (int) $fd['id']; ?>
      <a href="?date=<?= urlencode($selectedDate) ?>&doctor_id=<?= (int) $fd['id'] ?>" class="doctor-pill-card <?= $isActive ? 'active' : '' ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
          <strong style="color:#1B315E;font-size:0.92rem;"><?= e($fd['full_name']) ?></strong>
          <span class="badge <?= status_badge_class($fd['availability_status']) ?>"><?= e($fd['availability_status']) ?></span>
        </div>
        <div style="font-size:0.78rem;color:var(--color-text-secondary);">
          <?= e($fd['department_name']) ?> &bull; <?= e($fd['room_number']) ?>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:0.76rem;color:var(--color-text-primary);margin-top:2px;">
          <span><?= e(format_time_12($fd['shift_start'])) ?> – <?= e(format_time_12($fd['shift_end'])) ?></span>
          <strong style="color:var(--color-teal);"><?= (int) $fd['active_queue_count'] ?> in queue</strong>
        </div>
      </a>
    <?php endforeach; ?>
    <?php if (!$floorDoctors): ?>
      <div class="card" style="width:100%;">No doctors are scheduled on Floor <?= (int) $floor['floor_number'] ?> for <?= e(format_date_short($selectedDate)) ?>.</div>
    <?php endif; ?>
  </div>
</section>

<!-- Split-View Workspace: Left Time-Slot Matrix | Right Live Patient Serial Queue -->
<section class="grid-split-55">
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">
          Time-Slot Matrix <?= $selectedDoctor ? '— ' . e($selectedDoctor['full_name']) : '' ?>
        </div>
        <small style="color:var(--color-text-secondary);">
          Generated from database schedule &bull; Coordinated with online bookings
        </small>
      </div>
      <?php if ($selectedDoctor): ?>
        <span class="badge badge-blue"><?= e($selectedDoctor['room_number']) ?></span>
      <?php endif; ?>
    </div>

    <div class="slot-grid">
      <?php foreach ($slots as $slot): ?>
        <?php $ap = $slot['appointment']; ?>
        <div class="slot-cell <?= $slot['is_booked'] ? 'booked' : 'available' ?>">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:0.86rem;color:#1B315E;"><?= e($slot['slot_label']) ?></strong>
            <?php if ($ap): ?>
              <span class="badge <?= status_badge_class($ap['status']) ?>">#<?= str_pad((string) $ap['serial_number'], 2, '0', STR_PAD_LEFT) ?></span>
            <?php else: ?>
              <span class="badge badge-teal">Open</span>
            <?php endif; ?>
          </div>

          <?php if ($ap): ?>
            <div style="font-size:0.8rem;font-weight:600;"><?= e($ap['patient_name']) ?></div>
            <div style="font-size:0.74rem;color:var(--color-text-secondary);"><?= e($ap['booking_source']) ?> &bull; <?= e($ap['status']) ?></div>
          <?php else: ?>
            <div style="font-size:0.75rem;color:var(--color-text-secondary);"><?= e($slot['room_number']) ?></div>
            <button type="button" class="btn btn-teal btn-sm" style="margin-top:4px;" onclick="openWalkInModal('<?= e($slot['slot_time']) ?>')">
              + Assign Walk-In
            </button>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$slots): ?>
        <p style="color:var(--color-text-secondary);grid-column:1/-1;">No schedule slots available on this floor for the selected doctor/date.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Live Patient Serial Queue</div>
        <small style="color:var(--color-text-secondary);">Unique daily doctor serial numbers across all floors</small>
      </div>
      <button type="button" class="btn btn-primary btn-sm" onclick="openWalkInModal('')">+ Instant Walk-In</button>
    </div>

    <div id="serialQueueList">
      <?php foreach ($serialQueue as $q): ?>
        <div class="queue-item <?= $q['status'] === 'In Progress' ? 'in-progress' : '' ?>" data-search="<?= e(strtolower($q['patient_name'] . ' ' . $q['patient_code'] . ' #' . $q['serial_number'])) ?>">
          <div style="display:flex;align-items:center;gap:12px;min-width:0;">
            <span class="queue-serial">#<?= str_pad((string) $q['serial_number'], 2, '0', STR_PAD_LEFT) ?></span>
            <div style="min-width:0;">
              <div style="font-weight:700;color:#1B315E;font-size:0.92rem;"><?= e($q['patient_name']) ?></div>
              <div style="font-size:0.77rem;color:var(--color-text-secondary);">
                <?= e(format_time_12($q['slot_time'])) ?> &bull; <?= e($q['room_number']) ?> &bull; <?= e($q['booking_source']) ?>
              </div>
              <div style="margin-top:4px;">
                <span class="badge <?= status_badge_class($q['status']) ?>"><?= e($q['status']) ?></span>
              </div>
            </div>
          </div>

          <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="appointment_id" value="<?= (int) $q['id'] ?>">
            <input type="hidden" name="redirect_doctor_id" value="<?= $selectedDoctorId ?>">
            <select name="status" class="form-control" style="min-height:32px;padding:4px 8px;width:auto;font-size:0.78rem;" onchange="this.form.submit()" aria-label="Change appointment status">
              <?php foreach (allowed_appointment_statuses() as $st): ?>
                <option value="<?= e($st) ?>" <?= $q['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
      <?php endforeach; ?>
      <?php if (!$serialQueue): ?>
        <p style="color:var(--color-text-secondary);">No patients in the serial queue for this doctor on Floor <?= (int) $floor['floor_number'] ?>.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Walk-In Registration & One-Click Serial Token Generator Modal -->
<div class="modal-backdrop" id="walkInModal">
  <div class="modal-panel">
    <div class="modal-header">
      <h3>Walk-In Registration &amp; Serial Token</h3>
      <button type="button" class="modal-close" onclick="MedicareUI.closeModal('walkInModal')">&times;</button>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="register_walkin">
      <input type="hidden" name="redirect_doctor_id" value="<?= $selectedDoctorId ?>">

      <div class="form-grid">
        <div class="form-group">
          <label>Floor <?= (int) $floor['floor_number'] ?> Doctor</label>
          <select name="doctor_id" id="walkinDoctorSelect" class="form-control" required>
            <?php foreach ($floorDoctors as $fd): ?>
              <option value="<?= (int) $fd['id'] ?>" <?= $selectedDoctorId === (int) $fd['id'] ? 'selected' : '' ?>>
                <?= e($fd['full_name']) ?> (<?= e($fd['room_number']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Time Slot (Optional)</label>
          <select name="slot_time" id="walkinSlotSelect" class="form-control">
            <option value="">Auto-assign next open slot</option>
            <?php foreach ($slots as $s): if (!$s['is_booked']): ?>
              <option value="<?= e($s['slot_time']) ?>"><?= e($s['slot_label']) ?> (<?= e($s['room_number']) ?>)</option>
            <?php endif; endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label>Patient Type</label>
        <div style="display:flex;gap:14px;">
          <label style="font-weight:500;"><input type="radio" name="patient_mode" value="existing" checked onchange="togglePatientMode('existing')"> Existing Patient</label>
          <label style="font-weight:500;"><input type="radio" name="patient_mode" value="new" onchange="togglePatientMode('new')"> New Walk-In Patient</label>
        </div>
      </div>

      <div id="existingPatientBox" class="form-group">
        <label>Select Existing Patient</label>
        <select name="existing_patient_id" class="form-control">
          <?php foreach ($allPatients as $pt): ?>
            <option value="<?= (int) $pt['id'] ?>"><?= e($pt['full_name']) ?> (<?= e($pt['patient_code']) ?> · <?= e($pt['phone']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div id="newPatientBox" style="display:none;">
        <div class="form-grid">
          <div class="form-group"><label>Patient Full Name</label><input type="text" name="new_patient_name" class="form-control" placeholder="Full Name"></div>
          <div class="form-group"><label>Phone Number</label><input type="text" name="new_patient_phone" class="form-control" placeholder="017XX-XXXXXX"></div>
        </div>
        <div class="form-group">
          <label>Gender</label>
          <select name="new_patient_gender" class="form-control">
            <option value="Female">Female</option>
            <option value="Male">Male</option>
            <option value="Other">Other</option>
          </select>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label>Visit Type</label>
          <select name="visit_type" class="form-control">
            <option value="Consultation">Consultation</option>
            <option value="Follow-up">Follow-up</option>
            <option value="General Checkup">General Checkup</option>
          </select>
        </div>
        <div class="form-group">
          <label>Chief Complaint / Reason</label>
          <input type="text" name="reason" class="form-control" placeholder="Walk-in consultation">
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px;">
        <button type="button" class="btn btn-outline" onclick="MedicareUI.closeModal('walkInModal')">Cancel</button>
        <button type="submit" class="btn btn-teal">Generate Serial Token</button>
      </div>
    </form>
  </div>
</div>

<?php render_footer(); ?>
<script>
function openWalkInModal(slotTime) {
  const sel = document.getElementById('walkinSlotSelect');
  if (sel && slotTime) {
    sel.value = slotTime;
  } else if (sel) {
    sel.value = '';
  }
  MedicareUI.openModal('walkInModal');
}

function togglePatientMode(mode) {
  document.getElementById('existingPatientBox').style.display = mode === 'existing' ? 'flex' : 'none';
  document.getElementById('newPatientBox').style.display = mode === 'new' ? 'block' : 'none';
}

document.getElementById('queueSearchInput')?.addEventListener('input', (e) => {
  const q = e.target.value.trim().toLowerCase();
  document.querySelectorAll('#serialQueueList .queue-item').forEach((item) => {
    const hay = item.getAttribute('data-search') || '';
    item.style.display = hay.includes(q) ? 'flex' : 'none';
  });
});
</script>
