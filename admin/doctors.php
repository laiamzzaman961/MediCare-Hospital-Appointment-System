<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/slot_service.php';

$user = require_role(['admin']);
$pdo = db();

$dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_doctor') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $deptId = (int) ($_POST['department_id'] ?? 0);
        $spec = trim((string) ($_POST['specialization'] ?? ''));
        $qual = trim((string) ($_POST['qualification'] ?? 'MBBS'));
        $fee = (float) ($_POST['consultation_fee'] ?? 50);
        $phone = trim((string) ($_POST['phone'] ?? ''));

        if ($fullName === '' || $email === '' || $deptId <= 0 || $spec === '') {
            set_flash('error', 'Please complete all required doctor fields.');
        } else {
            try {
                $pdo->beginTransaction();
                $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', str_replace('Dr.', '', $fullName)), 0, 2)) ?: 'DR';
                $uStmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role, phone, avatar_initials) VALUES (?, ?, ?, "doctor", ?, ?)');
                $uStmt->execute([$fullName, $email, password_hash('password123', PASSWORD_BCRYPT), $phone, $initials]);
                $uid = (int) $pdo->lastInsertId();

                $dStmt = $pdo->prepare('INSERT INTO doctors (user_id, department_id, specialization, qualification, consultation_fee) VALUES (?, ?, ?, ?, ?)');
                $dStmt->execute([$uid, $deptId, $spec, $qual, $fee]);
                $pdo->commit();
                set_flash('success', "{$fullName} added to Doctor Management.");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('error', 'Could not add doctor: ' . $e->getMessage());
            }
        }
        redirect('/admin/doctors.php');
    }

    if ($action === 'add_schedule') {
        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $roomId = (int) ($_POST['room_id'] ?? 0);
        $dayOfWeek = (int) ($_POST['day_of_week'] ?? 0);
        $startTime = (string) ($_POST['start_time'] ?? '09:00');
        $endTime = (string) ($_POST['end_time'] ?? '12:00');
        $duration = max(10, (int) ($_POST['slot_duration_minutes'] ?? 20));

        try {
            $roomStmt = $pdo->prepare('SELECT id, floor_id, department_id FROM rooms WHERE id = ? AND is_active = 1 LIMIT 1');
            $roomStmt->execute([$roomId]);
            $room = $roomStmt->fetch();
            if (!$room || $doctorId <= 0) {
                throw new RuntimeException('Invalid doctor or consultation room.');
            }

            // Server-side Phase 1 safeguards: room-floor-department integrity + cross-floor overlap prevention
            validate_room_belongs_to_floor_dept($pdo, $roomId, (int) $room['floor_id'], (int) $room['department_id']);
            validate_doctor_schedule_no_overlap($pdo, $doctorId, $dayOfWeek, $startTime . ':00', $endTime . ':00');

            $ins = $pdo->prepare('
                INSERT INTO doctor_schedules (doctor_id, floor_id, room_id, day_of_week, start_time, end_time, slot_duration_minutes)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([$doctorId, $room['floor_id'], $roomId, $dayOfWeek, $startTime . ':00', $endTime . ':00', $duration]);
            $schedId = (int) $pdo->lastInsertId();
            audit_log($pdo, (int) $user['id'], 'CREATE_SCHEDULE', 'doctor_schedules', $schedId, [
                'doctor_id' => $doctorId,
                'floor_id' => (int) $room['floor_id'],
                'room_id' => $roomId,
                'day_of_week' => $dayOfWeek,
            ]);
            set_flash('success', 'Multi-floor schedule slot added.');
        } catch (Throwable $e) {
            set_flash('error', $e->getMessage());
        }
        redirect('/admin/doctors.php');
    }

    if ($action === 'delete_schedule' && !empty($_POST['schedule_id'])) {
        $pdo->prepare('DELETE FROM doctor_schedules WHERE id = ?')->execute([(int) $_POST['schedule_id']]);
        set_flash('success', 'Schedule entry removed.');
        redirect('/admin/doctors.php');
    }
}

$departments = $pdo->query('SELECT * FROM departments ORDER BY name ASC')->fetchAll();
$rooms = $pdo->query('
    SELECT r.*, f.floor_number, d.name AS department_name
    FROM rooms r
    JOIN floors f ON f.id = r.floor_id
    JOIN departments d ON d.id = r.department_id
    ORDER BY f.floor_number ASC, r.room_number ASC
')->fetchAll();

$doctors = $pdo->query('
    SELECT doc.*, u.full_name, u.email, u.phone, dept.name AS department_name
    FROM doctors doc
    JOIN users u ON u.id = doc.user_id
    JOIN departments dept ON dept.id = doc.department_id
    ORDER BY u.full_name ASC
')->fetchAll();

$schedules = $pdo->query('
    SELECT ds.*, u.full_name AS doctor_name, f.floor_number, r.room_number
    FROM doctor_schedules ds
    JOIN doctors doc ON doc.id = ds.doctor_id
    JOIN users u ON u.id = doc.user_id
    JOIN floors f ON f.id = ds.floor_id
    JOIN rooms r ON r.id = ds.room_id
    ORDER BY u.full_name ASC, ds.day_of_week ASC, ds.start_time ASC
')->fetchAll();

$schedByDoc = [];
foreach ($schedules as $s) {
    $schedByDoc[(int) $s['doctor_id']][] = $s;
}

render_header($user, [
    'title' => 'Doctor Management',
    'subtitle' => 'Manage physicians, departments, and multi-floor room schedules.',
    'active' => 'doctors',
    'show_search' => true,
    'search_placeholder' => 'Filter doctors...',
    'search_input_id' => 'docFilterInput',
]);
?>

<div class="card" style="margin-bottom:18px;">
  <div class="card-header">
    <div class="card-title">Active Physicians &amp; Floor Assignments</div>
    <div style="display:flex;gap:8px;">
      <button type="button" class="btn btn-outline btn-sm" onclick="MedicareUI.openModal('addScheduleModal')">+ Assign Floor Schedule</button>
      <button type="button" class="btn btn-primary btn-sm" onclick="MedicareUI.openModal('addDoctorModal')">+ Add Doctor</button>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table zebra" id="doctorsTable">
      <thead>
        <tr>
          <th>Doctor</th>
          <th>Department</th>
          <th>Specialization</th>
          <th>Fee</th>
          <th>Status</th>
          <th>Assigned Floors &amp; Rooms</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($doctors as $doc): ?>
          <?php
          $docScheds = $schedByDoc[(int) $doc['id']] ?? [];
          $floorsSeen = [];
          foreach ($docScheds as $ds) {
              $floorsSeen['F' . $ds['floor_number'] . ' (' . $ds['room_number'] . ')'] = true;
          }
          ?>
          <tr>
            <td>
              <strong><?= e($doc['full_name']) ?></strong><br>
              <span style="font-size:0.78rem;color:var(--color-text-secondary);"><?= e($doc['email']) ?></span>
            </td>
            <td><?= e($doc['department_name']) ?></td>
            <td><?= e($doc['specialization']) ?></td>
            <td>$<?= number_format((float) $doc['consultation_fee'], 2) ?></td>
            <td><span class="badge <?= status_badge_class($doc['availability_status']) ?>"><?= e($doc['availability_status']) ?></span></td>
            <td>
              <?php if ($floorsSeen): ?>
                <?php foreach (array_keys($floorsSeen) as $flTag): ?>
                  <span class="badge badge-blue" style="margin:2px;"><?= e($flTag) ?></span>
                <?php endforeach; ?>
              <?php else: ?>
                <span style="color:var(--color-text-secondary);">No schedule</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Multi-Floor Schedule Matrix</div>
  </div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead>
        <tr>
          <th>Doctor</th>
          <th>Day</th>
          <th>Floor</th>
          <th>Room</th>
          <th>Shift Window</th>
          <th>Slot Duration</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($schedules as $s): ?>
          <tr>
            <td><?= e($s['doctor_name']) ?></td>
            <td><?= e($dayNames[(int) $s['day_of_week']] ?? 'Day') ?></td>
            <td><span class="badge badge-purple">Floor <?= (int) $s['floor_number'] ?></span></td>
            <td><?= e($s['room_number']) ?></td>
            <td><?= e(format_time_12($s['start_time'])) ?> – <?= e(format_time_12($s['end_time'])) ?></td>
            <td><?= (int) $s['slot_duration_minutes'] ?> min</td>
            <td>
              <form method="post" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_schedule">
                <input type="hidden" name="schedule_id" value="<?= (int) $s['id'] ?>">
                <button type="submit" class="btn btn-danger-outline btn-sm">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-backdrop" id="addDoctorModal">
  <div class="modal-panel">
    <div class="modal-header">
      <h3>Add Physician</h3>
      <button type="button" class="modal-close" onclick="MedicareUI.closeModal('addDoctorModal')">&times;</button>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_doctor">
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="full_name" class="form-control" required placeholder="Dr. ...">
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
          <label>Department</label>
          <select name="department_id" class="form-control" required>
            <?php foreach ($departments as $dept): ?>
              <option value="<?= (int) $dept['id'] ?>"><?= e($dept['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Specialization</label>
          <input type="text" name="specialization" class="form-control" required>
        </div>
        <div class="form-group">
          <label>Qualification</label>
          <input type="text" name="qualification" class="form-control" value="MBBS, FCPS">
        </div>
        <div class="form-group">
          <label>Consultation Fee ($)</label>
          <input type="number" step="0.01" name="consultation_fee" class="form-control" value="55.00" required>
        </div>
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="text" name="phone" class="form-control">
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn btn-outline" onclick="MedicareUI.closeModal('addDoctorModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Doctor</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-backdrop" id="addScheduleModal">
  <div class="modal-panel">
    <div class="modal-header">
      <h3>Assign Doctor Floor Schedule</h3>
      <button type="button" class="modal-close" onclick="MedicareUI.closeModal('addScheduleModal')">&times;</button>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_schedule">
      <div class="form-group">
        <label>Doctor</label>
        <select name="doctor_id" class="form-control" required>
          <?php foreach ($doctors as $doc): ?>
            <option value="<?= (int) $doc['id'] ?>"><?= e($doc['full_name']) ?> (<?= e($doc['department_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Floor &amp; Consultation Room</label>
        <select name="room_id" class="form-control" required>
          <?php foreach ($rooms as $r): ?>
            <option value="<?= (int) $r['id'] ?>">Floor <?= (int) $r['floor_number'] ?> · <?= e($r['room_number']) ?> (<?= e($r['department_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label>Day of Week</label>
          <select name="day_of_week" class="form-control">
            <?php foreach ($dayNames as $idx => $dn): ?>
              <option value="<?= $idx ?>"><?= e($dn) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Slot Duration (min)</label>
          <select name="slot_duration_minutes" class="form-control">
            <option value="15">15 min</option>
            <option value="20" selected>20 min</option>
            <option value="30">30 min</option>
          </select>
        </div>
        <div class="form-group">
          <label>Start Time</label>
          <input type="time" name="start_time" class="form-control" value="09:00" required>
        </div>
        <div class="form-group">
          <label>End Time</label>
          <input type="time" name="end_time" class="form-control" value="12:00" required>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn btn-outline" onclick="MedicareUI.closeModal('addScheduleModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Assign Schedule</button>
      </div>
    </form>
  </div>
</div>

<?php render_footer(); ?>
<script>
document.getElementById('docFilterInput')?.addEventListener('input', () => {
  MedicareUI.filterTable('docFilterInput', 'doctorsTable');
});
</script>
