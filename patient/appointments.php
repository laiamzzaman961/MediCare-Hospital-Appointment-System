<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/slot_service.php';

$user = require_role(['patient']);
$pdo = db();
$patientId = (int) $user['patient']['id'];

// AJAX slot lookup
if (isset($_GET['ajax']) && $_GET['ajax'] === 'slots') {
    $docId = (int) ($_GET['doctor_id'] ?? 0);
    $date = (string) ($_GET['date'] ?? date('Y-m-d'));
    if ($docId <= 0) {
        json_response(['ok' => false, 'slots' => []]);
    }
    $slots = generate_doctor_slots($pdo, $docId, $date, null);
    json_response(['ok' => true, 'slots' => $slots]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'book') {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $date = (string) ($_POST['appointment_date'] ?? date('Y-m-d'));
        $slotComposite = (string) ($_POST['slot_choice'] ?? ''); // "floor_id|HH:MM:SS"
        $visitType = trim((string) ($_POST['visit_type'] ?? 'Consultation'));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $rescheduleId = !empty($_POST['reschedule_id']) ? (int) $_POST['reschedule_id'] : 0;

        $parts = explode('|', $slotComposite);
        if (count($parts) !== 2) {
            set_flash('error', 'Please choose an available time slot.');
            redirect('/patient/appointments.php');
        }

        try {
            if ($rescheduleId > 0) {
                $own = $pdo->prepare('SELECT id FROM appointments WHERE id = ? AND patient_id = ? LIMIT 1');
                $own->execute([$rescheduleId, $patientId]);
                if ($own->fetch()) {
                    update_appointment_status($pdo, $rescheduleId, 'Cancelled', null, null, (int) $user['id']);
                }
            }
            $result = book_appointment($pdo, [
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'floor_id' => (int) $parts[0],
                'appointment_date' => $date,
                'slot_time' => $parts[1],
                'booking_source' => 'Online',
                'visit_type' => $visitType,
                'reason' => $reason,
                'created_by' => $user['id'],
            ]);
            set_flash('success', "Appointment booked! Serial #" . str_pad((string) $result['serial_number'], 2, '0', STR_PAD_LEFT) . " at {$result['slot_label']} ({$result['room_number']}).");
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
        }
        redirect('/patient/appointments.php');
    }

    if ($action === 'cancel' && !empty($_POST['appointment_id'])) {
        $apptId = (int) $_POST['appointment_id'];
        $own = $pdo->prepare('SELECT id FROM appointments WHERE id = ? AND patient_id = ? LIMIT 1');
        $own->execute([$apptId, $patientId]);
        if ($own->fetch()) {
            update_appointment_status($pdo, $apptId, 'Cancelled', null, null, (int) $user['id']);
            set_flash('success', 'Appointment cancelled.');
        }
        redirect('/patient/appointments.php');
    }
}

$doctors = $pdo->query('
    SELECT d.id, u.full_name, d.specialization, d.consultation_fee, dept.name AS department_name
    FROM doctors d
    JOIN users u ON u.id = d.user_id
    JOIN departments dept ON dept.id = d.department_id
    WHERE u.is_active = 1
    ORDER BY u.full_name ASC
')->fetchAll();

$rescheduleId = !empty($_GET['reschedule']) ? (int) $_GET['reschedule'] : 0;

$myAppts = $pdo->prepare('
    SELECT a.*, du.full_name AS doctor_name, dept.name AS department_name, f.floor_number, r.room_number
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users du ON du.id = d.user_id
    JOIN departments dept ON dept.id = d.department_id
    JOIN floors f ON f.id = a.floor_id
    JOIN rooms r ON r.id = a.room_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.slot_time DESC
');
$myAppts->execute([$patientId]);
$appointments = $myAppts->fetchAll();

render_header($user, [
    'title' => 'My Appointments',
    'subtitle' => 'Book live schedule slots across hospital floors or manage existing bookings.',
    'active' => 'appointments',
]);
?>

<div class="grid-asymmetric-62">
  <div class="card">
    <div class="card-header"><div class="card-title">Appointment History &amp; Upcoming Visits</div></div>
    <div class="table-wrap">
      <table class="data-table zebra">
        <thead>
          <tr><th>Date &amp; Time</th><th>Serial</th><th>Doctor &amp; Dept</th><th>Floor / Room</th><th>Source</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $a): ?>
            <tr>
              <td><strong><?= e(format_date_short($a['appointment_date'])) ?></strong><br><small><?= e(format_time_12($a['slot_time'])) ?></small></td>
              <td><span class="badge badge-blue">#<?= str_pad((string) $a['serial_number'], 2, '0', STR_PAD_LEFT) ?></span></td>
              <td><strong><?= e($a['doctor_name']) ?></strong><br><small style="color:var(--color-text-secondary);"><?= e($a['department_name']) ?></small></td>
              <td>Floor <?= (int) $a['floor_number'] ?> · <?= e($a['room_number']) ?></td>
              <td><?= e($a['booking_source']) ?></td>
              <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= e($a['status']) ?></span></td>
              <td>
                <?php if ($a['status'] === 'Waiting'): ?>
                  <form method="post" onsubmit="return confirm('Cancel this appointment?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                    <button type="submit" class="btn btn-danger-outline btn-sm">Cancel</button>
                  </form>
                <?php else: ?>
                  <span style="color:var(--color-text-secondary);">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" id="book">
    <div class="card-header">
      <div class="card-title"><?= $rescheduleId > 0 ? 'Reschedule Appointment' : 'Book Online Appointment' ?></div>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="book">
      <input type="hidden" name="reschedule_id" value="<?= $rescheduleId ?>">
      <div class="form-group">
        <label for="book_doctor">Select Physician</label>
        <select id="book_doctor" name="doctor_id" class="form-control" required onchange="loadPatientSlots()">
          <?php foreach ($doctors as $doc): ?>
            <option value="<?= (int) $doc['id'] ?>"><?= e($doc['full_name']) ?> — <?= e($doc['department_name']) ?> ($<?= number_format((float) $doc['consultation_fee'], 0) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="book_date">Date</label>
          <input type="date" id="book_date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required onchange="loadPatientSlots()">
        </div>
        <div class="form-group">
          <label for="book_visit_type">Visit Type</label>
          <select id="book_visit_type" name="visit_type" class="form-control">
            <option value="Consultation">Consultation</option>
            <option value="General Checkup">General Checkup</option>
            <option value="Follow-up">Follow-up</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="book_slot">Available Schedule Slots (Floor &amp; Room)</label>
        <select id="book_slot" name="slot_choice" class="form-control" required>
          <option value="">Loading slots...</option>
        </select>
      </div>
      <div class="form-group">
        <label for="book_reason">Reason / Symptoms</label>
        <input type="text" id="book_reason" name="reason" class="form-control" placeholder="e.g., Routine checkup or follow-up">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Confirm Online Booking</button>
    </form>
  </div>
</div>

<?php render_footer(); ?>
<script>
async function loadPatientSlots() {
  const docId = document.getElementById('book_doctor').value;
  const date = document.getElementById('book_date').value;
  const sel = document.getElementById('book_slot');
  sel.innerHTML = '<option value="">Loading...</option>';
  const res = await fetch(`<?= e(url('/patient/appointments.php')) ?>?ajax=slots&doctor_id=${encodeURIComponent(docId)}&date=${encodeURIComponent(date)}`);
  const data = await res.json();
  sel.innerHTML = '';
  const openSlots = (data.slots || []).filter(s => !s.is_booked);
  if (!openSlots.length) {
    sel.innerHTML = '<option value="">No available slots on this date</option>';
    return;
  }
  openSlots.forEach(s => {
    const opt = document.createElement('option');
    opt.value = `${s.floor_id}|${s.slot_time}`;
    opt.textContent = `${s.slot_label} — Floor ${s.floor_number} (${s.room_number})`;
    sel.appendChild(opt);
  });
}
document.addEventListener('DOMContentLoaded', loadPatientSlots);
</script>
