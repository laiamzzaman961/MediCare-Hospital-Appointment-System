<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $role = (string) ($_POST['role'] ?? 'patient');
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? 'password123');
        $assignedFloor = !empty($_POST['assigned_floor_id']) ? (int) $_POST['assigned_floor_id'] : null;

        if ($fullName === '' || $email === '') {
            set_flash('error', 'Full name and email are required.');
        } elseif ($role === 'receptionist' && !$assignedFloor) {
            set_flash('error', 'Receptionist accounts must have an assigned floor.');
        } else {
            try {
                $pdo->beginTransaction();
                $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $fullName), 0, 2)) ?: 'US';
                $stmt = $pdo->prepare('
                    INSERT INTO users (full_name, email, password_hash, role, phone, assigned_floor_id, avatar_initials)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $fullName,
                    $email,
                    password_hash($password ?: 'password123', PASSWORD_BCRYPT),
                    $role,
                    $phone,
                    $role === 'receptionist' ? $assignedFloor : null,
                    $initials,
                ]);
                $newUserId = (int) $pdo->lastInsertId();

                if ($role === 'patient') {
                    $code = 'PT-' . date('Y') . '-' . str_pad((string) ($newUserId + 500), 4, '0', STR_PAD_LEFT);
                    $pdo->prepare('INSERT INTO patients (user_id, patient_code, full_name, phone) VALUES (?, ?, ?, ?)')->execute([$newUserId, $code, $fullName, $phone]);
                }
                audit_log($pdo, (int) $user['id'], 'CREATE_USER', 'users', $newUserId, ['role' => $role, 'assigned_floor_id' => $role === 'receptionist' ? $assignedFloor : null]);
                $pdo->commit();
                set_flash('success', "User {$fullName} created successfully.");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                set_flash('error', 'Could not create user: ' . $e->getMessage());
            }
        }
        redirect('/admin/users.php');
    }

    if ($action === 'update_floor' && !empty($_POST['user_id'])) {
        $uid = (int) $_POST['user_id'];
        $floorId = !empty($_POST['assigned_floor_id']) ? (int) $_POST['assigned_floor_id'] : null;
        $pdo->prepare('UPDATE users SET assigned_floor_id = ? WHERE id = ? AND role = "receptionist"')->execute([$floorId, $uid]);
        audit_log($pdo, (int) $user['id'], 'UPDATE_RECEPTIONIST_FLOOR', 'users', $uid, ['assigned_floor_id' => $floorId]);
        set_flash('success', 'Receptionist floor assignment updated.');
        redirect('/admin/users.php');
    }

    if ($action === 'toggle_active' && !empty($_POST['user_id'])) {
        $uid = (int) $_POST['user_id'];
        if ($uid === (int) $user['id']) {
            set_flash('error', 'You cannot deactivate your own admin account.');
        } else {
            $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$uid]);
            set_flash('success', 'User status updated.');
        }
        redirect('/admin/users.php');
    }
}

$floors = $pdo->query('SELECT * FROM floors ORDER BY floor_number ASC')->fetchAll();
$usersList = $pdo->query('
    SELECT u.*, f.floor_number, f.name AS floor_name
    FROM users u
    LEFT JOIN floors f ON f.id = u.assigned_floor_id
    ORDER BY FIELD(u.role, "admin", "receptionist", "doctor", "patient"), u.full_name ASC
')->fetchAll();

render_header($user, [
    'title' => 'User Management',
    'subtitle' => 'Manage system users, roles, and receptionist floor assignments.',
    'active' => 'users',
    'show_search' => true,
    'search_placeholder' => 'Filter users by name, email, role...',
    'search_input_id' => 'userFilterInput',
]);
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">Registered Accounts (<?= count($usersList) ?>)</div>
    <button type="button" class="btn btn-primary btn-sm" onclick="MedicareUI.openModal('addUserModal')">+ Add User</button>
  </div>

  <div class="table-wrap">
    <table class="data-table zebra" id="usersTable">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Assigned Floor</th>
          <th>Phone</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usersList as $row): ?>
          <tr>
            <td><strong><?= e($row['full_name']) ?></strong></td>
            <td><?= e($row['email']) ?></td>
            <td><span class="badge badge-blue"><?= e(ucfirst($row['role'])) ?></span></td>
            <td>
              <?php if ($row['role'] === 'receptionist'): ?>
                <form method="post" style="display:flex;gap:6px;align-items:center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_floor">
                  <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                  <select name="assigned_floor_id" class="form-control" style="min-height:32px;padding:4px 8px;width:auto;" onchange="this.form.submit()">
                    <?php foreach ($floors as $fl): ?>
                      <option value="<?= (int) $fl['id'] ?>" <?= (int) $row['assigned_floor_id'] === (int) $fl['id'] ? 'selected' : '' ?>>
                        Floor <?= (int) $fl['floor_number'] ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </form>
              <?php else: ?>
                <span style="color:var(--color-text-secondary);">—</span>
              <?php endif; ?>
            </td>
            <td><?= e($row['phone'] ?: '—') ?></td>
            <td>
              <span class="badge <?= $row['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                <?= $row['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <?php if ((int) $row['id'] !== (int) $user['id']): ?>
                <form method="post" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_active">
                  <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                  <button type="submit" class="btn btn-outline btn-sm">
                    <?= $row['is_active'] ? 'Deactivate' : 'Activate' ?>
                  </button>
                </form>
              <?php else: ?>
                <span class="badge badge-neutral">Current</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-backdrop" id="addUserModal">
  <div class="modal-panel">
    <div class="modal-header">
      <h3>Create System User</h3>
      <button type="button" class="modal-close" onclick="MedicareUI.closeModal('addUserModal')">&times;</button>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_user">
      <div class="form-grid">
        <div class="form-group">
          <label for="u_name">Full Name</label>
          <input type="text" id="u_name" name="full_name" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="u_email">Email</label>
          <input type="email" id="u_email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="u_role">Role</label>
          <select id="u_role" name="role" class="form-control" onchange="document.getElementById('floorSelectWrap').style.display = this.value === 'receptionist' ? 'flex' : 'none';">
            <option value="patient">Patient</option>
            <option value="receptionist">Receptionist</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label for="u_phone">Phone</label>
          <input type="text" id="u_phone" name="phone" class="form-control" placeholder="01711-000000">
        </div>
      </div>
      <div class="form-group" id="floorSelectWrap" style="display:none;">
        <label for="u_floor">Assigned Floor (Required for Receptionist)</label>
        <select id="u_floor" name="assigned_floor_id" class="form-control">
          <?php foreach ($floors as $fl): ?>
            <option value="<?= (int) $fl['id'] ?>">Floor <?= (int) $fl['floor_number'] ?> — <?= e($fl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="u_pass">Initial Password</label>
        <input type="text" id="u_pass" name="password" class="form-control" value="password123" required>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px;">
        <button type="button" class="btn btn-outline" onclick="MedicareUI.closeModal('addUserModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Create User</button>
      </div>
    </form>
  </div>
</div>

<?php render_footer(); ?>
<script>
document.getElementById('userFilterInput')?.addEventListener('input', () => {
  MedicareUI.filterTable('userFilterInput', 'usersTable');
});
</script>
