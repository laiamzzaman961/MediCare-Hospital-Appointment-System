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

if (isset($_GET['ajax']) && $_GET['ajax'] === 'slots') {
    $docId = (int) ($_GET['doctor_id'] ?? 0);
    $date = (string) ($_GET['date'] ?? date('Y-m-d'));
    $slots = $docId > 0 ? generate_doctor_slots($pdo, $docId, $date, $floorId) : [];
    json_response(['ok' => true, 'slots' => $slots]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $doctorId = (int) ($_POST['doctor_id'] ?? 0);
    $date = (string) ($_POST['appointment_date'] ?? date('Y-m-d'));
    $slotTime = trim((string) ($_POST['slot_time'] ?? ''));
    $visitType = trim((string) ($_POST['visit_type'] ?? 'Consultation'));
    $reason = trim((string) ($_POST['reason'] ?? 'Walk-in visit'));
    $patientMode = (string) ($_POST['patient_mode'] ?? 'existing');
    $patientId = (int) ($_POST['existing_patient_id'] ?? 0);

    try {
        if ($patientMode === 'new') {
            $fullName = trim((string) ($_POST['new_patient_name'] ?? ''));
            $phone = trim((string) ($_POST['new_patient_phone'] ?? ''));
            if ($fullName === '' || $phone === '') {
                throw new RuntimeException('Name and phone are required for new walk-in patients.');
            }
            // Walk-in patients do not require login accounts (user_id = NULL)
            $pCode = 'PT-' . date('Y') . '-' . random_int(5000, 9999) . '-' . random_int(10, 99);
            $pdo->prepare('INSERT INTO patients (user_id, patient_code, full_name, phone) VALUES (NULL, ?, ?, ?)')
                ->execute([$pCode, $fullName, $phone]);
            $patientId = (int) $pdo->lastInsertId();
            audit_log($pdo, (int) $user['id'], 'REGISTER_WALKIN_PATIENT', 'patients', $patientId, [
                'patient_code' => $pCode,
                'floor_id' => $floorId,
            ]);
        }

        $res = book_appointment($pdo, [
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'floor_id' => $floorId,
            'appointment_date' => $date,
            'slot_time' => $slotTime,
            'booking_source' => 'Walk-in',
            'visit_type' => $visitType,
            'reason' => $reason,
            'created_by' => $user['id'],
        ]);
        $serialPad = str_pad((string) $res['serial_number'], 2, '0', STR_PAD_LEFT);
        set_flash('success', "Issued Serial Token #{$serialPad} for {$res['slot_label']} in {$res['room_number']}.");
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }
    redirect('/receptionist/walkin.php');
}

$docs = $pdo->prepare('
    SELECT DISTINCT d.id, u.full_name, dept.name AS department_name
    FROM doctor_schedules ds
    JOIN doctors d ON d.id = ds.doctor_id
    JOIN users u ON u.id = d.user_id
    JOIN departments dept ON dept.id = d.department_id
    WHERE ds.floor_id = ? AND ds.is_active = 1 AND u.is_active = 1
    ORDER BY u.full_name ASC
');
$docs->execute([$floorId]);
$floorDoctors = $docs->fetchAll();
$patients = $pdo->query('SELECT id, patient_code, full_name, phone FROM patients ORDER BY full_name ASC')->fetchAll();

render_header($user, [
    'title' => 'Walk-In Register & Token Desk',
    'subtitle' => 'Floor ' . (int) $floor['floor_number'] . ' · Issue sequential walk-in tokens coordinated with online bookings.',
    'active' => 'walkin',
]);
?>

<div class="card" style="max-width:760px;">
  <div class="card-header">
    <div class="card-title">Register Walk-In Patient (Floor <?= (int) $floor['floor_number'] ?>)</div>
    <span class="badge badge-teal">Floor Locked</span>
  </div>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group">
        <label>Floor <?= (int) $floor['floor_number'] ?> Doctor</label>
        <select name="doctor_id" id="wDoc" class="form-control" required onchange="loadWalkinSlots()">
          <?php foreach ($floorDoctors as $fd): ?>
            <option value="<?= (int) $fd['id'] ?>"><?= e($fd['full_name']) ?> (<?= e($fd['department_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Date</label>
        <input type="date" name="appointment_date" id="wDate" class="form-control" value="<?= date('Y-m-d') ?>" required onchange="loadWalkinSlots()">
      </div>
    </div>

    <div class="form-group">
      <label>Available Time Slot on Floor <?= (int) $floor['floor_number'] ?></label>
      <select name="slot_time" id="wSlot" class="form-control" required>
        <option value="">Loading slots...</option>
      </select>
    </div>

    <div class="form-group">
      <label>Patient Record</label>
      <div style="display:flex;gap:14px;">
        <label><input type="radio" name="patient_mode" value="existing" checked onchange="toggleWMode('existing')"> Existing Patient</label>
        <label><input type="radio" name="patient_mode" value="new" onchange="toggleWMode('new')"> New Walk-In Patient</label>
      </div>
    </div>

    <div id="wExisting" class="form-group">
      <label>Select Patient</label>
      <select name="existing_patient_id" class="form-control">
        <?php foreach ($patients as $p): ?>
          <option value="<?= (int) $p['id'] ?>"><?= e($p['full_name']) ?> (<?= e($p['patient_code']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>

    <div id="wNew" style="display:none;" class="form-grid">
      <div class="form-group"><label>Full Name</label><input type="text" name="new_patient_name" class="form-control"></div>
      <div class="form-group"><label>Phone</label><input type="text" name="new_patient_phone" class="form-control"></div>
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
      <div class="form-group"><label>Reason</label><input type="text" name="reason" class="form-control" value="Walk-in visit"></div>
    </div>

    <button type="submit" class="btn btn-teal">Generate Serial Token</button>
  </form>
</div>

<?php render_footer(); ?>
<script>
function toggleWMode(m) {
  document.getElementById('wExisting').style.display = m === 'existing' ? 'flex' : 'none';
  document.getElementById('wNew').style.display = m === 'new' ? 'grid' : 'none';
}
async function loadWalkinSlots() {
  const docId = document.getElementById('wDoc').value;
  const date = document.getElementById('wDate').value;
  const sel = document.getElementById('wSlot');
  const res = await fetch(`<?= e(url('/receptionist/walkin.php')) ?>?ajax=slots&doctor_id=${encodeURIComponent(docId)}&date=${encodeURIComponent(date)}`);
  const data = await res.json();
  sel.innerHTML = '';
  const open = (data.slots || []).filter(s => !s.is_booked);
  if (!open.length) {
    sel.innerHTML = '<option value="">No open slots on this floor for selected date</option>';
    return;
  }
  open.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.slot_time;
    opt.textContent = `${s.slot_label} — ${s.room_number}`;
    sel.appendChild(opt);
  });
}
document.addEventListener('DOMContentLoaded', loadWalkinSlots);
</script>
