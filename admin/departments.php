<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_floor') {
        $num = (int) ($_POST['floor_number'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));
        if ($num <= 0 || $name === '') {
            set_flash('error', 'Floor number and name are required.');
        } else {
            try {
                $pdo->prepare('INSERT INTO floors (floor_number, name, description) VALUES (?, ?, ?)')->execute([$num, $name, $desc]);
                set_flash('success', "Floor {$num} added.");
            } catch (Throwable $e) {
                set_flash('error', 'Could not add floor: ' . $e->getMessage());
            }
        }
        redirect('/admin/departments.php');
    }

    if ($action === 'add_department') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $floorId = (int) ($_POST['floor_id'] ?? 0);
        $color = trim((string) ($_POST['color_hex'] ?? '#4A90E2'));
        $desc = trim((string) ($_POST['description'] ?? ''));
        if ($name === '' || $floorId <= 0) {
            set_flash('error', 'Department name and floor are required.');
        } else {
            try {
                $pdo->prepare('INSERT INTO departments (name, floor_id, color_hex, description) VALUES (?, ?, ?, ?)')->execute([$name, $floorId, $color, $desc]);
                set_flash('success', "Department {$name} created.");
            } catch (Throwable $e) {
                set_flash('error', 'Could not add department: ' . $e->getMessage());
            }
        }
        redirect('/admin/departments.php');
    }

    if ($action === 'add_room') {
        $floorId = (int) ($_POST['floor_id'] ?? 0);
        $deptId = (int) ($_POST['department_id'] ?? 0);
        $roomNumber = trim((string) ($_POST['room_number'] ?? ''));
        $roomLabel = trim((string) ($_POST['room_label'] ?? ''));
        if ($floorId <= 0 || $deptId <= 0 || $roomNumber === '') {
            set_flash('error', 'Room number, floor, and department are required.');
        } else {
            try {
                $pdo->prepare('INSERT INTO rooms (floor_id, department_id, room_number, room_label) VALUES (?, ?, ?, ?)')->execute([$floorId, $deptId, $roomNumber, $roomLabel]);
                set_flash('success', "{$roomNumber} added.");
            } catch (Throwable $e) {
                set_flash('error', 'Could not add room: ' . $e->getMessage());
            }
        }
        redirect('/admin/departments.php');
    }
}

$floors = $pdo->query('
    SELECT f.*,
           (SELECT COUNT(*) FROM rooms r WHERE r.floor_id = f.id) AS room_count,
           (SELECT COUNT(*) FROM users u WHERE u.assigned_floor_id = f.id AND u.role = "receptionist") AS receptionist_count
    FROM floors f
    ORDER BY f.floor_number ASC
')->fetchAll();

$departments = $pdo->query('
    SELECT d.*, f.floor_number, f.name AS floor_name,
           (SELECT COUNT(*) FROM doctors doc WHERE doc.department_id = d.id) AS doctor_count
    FROM departments d
    JOIN floors f ON f.id = d.floor_id
    ORDER BY f.floor_number ASC, d.name ASC
')->fetchAll();

$rooms = $pdo->query('
    SELECT r.*, f.floor_number, d.name AS department_name
    FROM rooms r
    JOIN floors f ON f.id = r.floor_id
    JOIN departments d ON d.id = r.department_id
    ORDER BY f.floor_number ASC, r.room_number ASC
')->fetchAll();

render_header($user, [
    'title' => 'Department & Floor Management',
    'subtitle' => 'Configure hospital floors, clinical departments, and consultation rooms in MySQL.',
    'active' => 'departments',
]);
?>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Hospital Floors</div>
      <button type="button" class="btn btn-primary btn-sm" onclick="MedicareUI.openModal('addFloorModal')">+ Add Floor</button>
    </div>
    <div class="table-wrap">
      <table class="data-table zebra">
        <thead>
          <tr><th>Floor</th><th>Name</th><th>Rooms</th><th>Receptionists</th></tr>
        </thead>
        <tbody>
          <?php foreach ($floors as $f): ?>
            <tr>
              <td><span class="badge badge-purple">Floor <?= (int) $f['floor_number'] ?></span></td>
              <td><strong><?= e($f['name']) ?></strong><br><small style="color:var(--color-text-secondary);"><?= e($f['description']) ?></small></td>
              <td><?= (int) $f['room_count'] ?></td>
              <td><?= (int) $f['receptionist_count'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Clinical Departments</div>
      <button type="button" class="btn btn-primary btn-sm" onclick="MedicareUI.openModal('addDeptModal')">+ Add Department</button>
    </div>
    <div class="table-wrap">
      <table class="data-table zebra">
        <thead>
          <tr><th>Department</th><th>Primary Floor</th><th>Doctors</th></tr>
        </thead>
        <tbody>
          <?php foreach ($departments as $d): ?>
            <tr>
              <td>
                <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= e($d['color_hex']) ?>;margin-right:6px;"></span>
                <strong><?= e($d['name']) ?></strong>
              </td>
              <td>Floor <?= (int) $d['floor_number'] ?></td>
              <td><?= (int) $d['doctor_count'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Consultation Rooms</div>
    <button type="button" class="btn btn-outline btn-sm" onclick="MedicareUI.openModal('addRoomModal')">+ Add Room</button>
  </div>
  <div class="table-wrap">
    <table class="data-table zebra">
      <thead>
        <tr><th>Room Number</th><th>Label</th><th>Floor</th><th>Department</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rooms as $r): ?>
          <tr>
            <td><strong><?= e($r['room_number']) ?></strong></td>
            <td><?= e($r['room_label']) ?></td>
            <td>Floor <?= (int) $r['floor_number'] ?></td>
            <td><?= e($r['department_name']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-backdrop" id="addFloorModal">
  <div class="modal-panel">
    <div class="modal-header"><h3>Add Floor</h3><button type="button" class="modal-close" onclick="MedicareUI.closeModal('addFloorModal')">&times;</button></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_floor">
      <div class="form-group"><label>Floor Number</label><input type="number" name="floor_number" class="form-control" min="1" required></div>
      <div class="form-group"><label>Floor Name</label><input type="text" name="name" class="form-control" required placeholder="Floor 4 — Diagnostics"></div>
      <div class="form-group"><label>Description</label><input type="text" name="description" class="form-control"></div>
      <button type="submit" class="btn btn-primary">Save Floor</button>
    </form>
  </div>
</div>

<div class="modal-backdrop" id="addDeptModal">
  <div class="modal-panel">
    <div class="modal-header"><h3>Add Department</h3><button type="button" class="modal-close" onclick="MedicareUI.closeModal('addDeptModal')">&times;</button></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_department">
      <div class="form-group"><label>Department Name</label><input type="text" name="name" class="form-control" required></div>
      <div class="form-grid">
        <div class="form-group"><label>Primary Floor</label><select name="floor_id" class="form-control"><?php foreach ($floors as $f): ?><option value="<?= (int) $f['id'] ?>">Floor <?= (int) $f['floor_number'] ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Accent Color</label><input type="color" name="color_hex" class="form-control" value="#4A90E2"></div>
      </div>
      <div class="form-group"><label>Description</label><input type="text" name="description" class="form-control"></div>
      <button type="submit" class="btn btn-primary">Save Department</button>
    </form>
  </div>
</div>

<div class="modal-backdrop" id="addRoomModal">
  <div class="modal-panel">
    <div class="modal-header"><h3>Add Consultation Room</h3><button type="button" class="modal-close" onclick="MedicareUI.closeModal('addRoomModal')">&times;</button></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_room">
      <div class="form-grid">
        <div class="form-group"><label>Floor</label><select name="floor_id" class="form-control"><?php foreach ($floors as $f): ?><option value="<?= (int) $f['id'] ?>">Floor <?= (int) $f['floor_number'] ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Department</label><select name="department_id" class="form-control"><?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Room Number</label><input type="text" name="room_number" class="form-control" required placeholder="Room 304"></div>
        <div class="form-group"><label>Room Label</label><input type="text" name="room_label" class="form-control" placeholder="Consultation Suite"></div>
      </div>
      <button type="submit" class="btn btn-primary">Save Room</button>
    </form>
  </div>
</div>

<?php render_footer(); ?>
