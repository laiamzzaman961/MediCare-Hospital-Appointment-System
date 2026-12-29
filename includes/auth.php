<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

function role_home_url(string $role): string
{
    switch ($role) {
        case 'admin':
            return '/admin/dashboard.php';
        case 'receptionist':
            return '/receptionist/dashboard.php';
        case 'doctor':
            return '/doctor/dashboard.php';
        case 'patient':
        default:
            return '/patient/dashboard.php';
    }
}

function login_attempt(string $email, string $password): ?array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['assigned_floor_id'] = $user['assigned_floor_id'] !== null ? (int) $user['assigned_floor_id'] : null;

    return current_user(true);
}

function current_user(bool $forceRefresh = false): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if ($cached !== null && !$forceRefresh) {
        return $cached;
    }

    $pdo = db();
    $stmt = $pdo->prepare('
        SELECT u.id, u.full_name, u.email, u.role, u.phone, u.assigned_floor_id, u.avatar_initials, u.is_active,
               f.floor_number AS assigned_floor_number, f.name AS assigned_floor_name
        FROM users u
        LEFT JOIN floors f ON f.id = u.assigned_floor_id
        WHERE u.id = ? AND u.is_active = 1
        LIMIT 1
    ');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION = [];
        return null;
    }

    // Keep session synchronized with authoritative DB role & floor assignment
    $_SESSION['role'] = $user['role'];
    $_SESSION['assigned_floor_id'] = $user['assigned_floor_id'] !== null ? (int) $user['assigned_floor_id'] : null;

    if ($user['role'] === 'doctor') {
        $dStmt = $pdo->prepare('SELECT d.*, dept.name AS department_name FROM doctors d JOIN departments dept ON dept.id = d.department_id WHERE d.user_id = ? LIMIT 1');
        $dStmt->execute([$user['id']]);
        $user['doctor'] = $dStmt->fetch() ?: null;
    } elseif ($user['role'] === 'patient') {
        $pStmt = $pdo->prepare('SELECT * FROM patients WHERE user_id = ? LIMIT 1');
        $pStmt->execute([$user['id']]);
        $user['patient'] = $pStmt->fetch() ?: null;
    }

    $cached = $user;
    return $cached;
}

function require_role(array $allowedRoles): array
{
    $user = current_user();
    if (!$user) {
        if (is_ajax_request()) {
            json_response(['ok' => false, 'error' => 'Authentication required.'], 401);
        }
        redirect('/index.php');
    }

    if (!in_array($user['role'], $allowedRoles, true)) {
        if (is_ajax_request()) {
            json_response(['ok' => false, 'error' => 'Forbidden for your role.'], 403);
        }
        http_response_code(403);
        set_flash('error', 'Access denied for your account role.');
        redirect(role_home_url($user['role']));
    }

    return $user;
}

/**
 * Derive receptionist floor strictly from authenticated DB user record.
 * Never allows overriding floor via query string or form input.
 */
function require_receptionist_floor(): array
{
    $user = require_role(['receptionist']);
    if (empty($user['assigned_floor_id'])) {
        http_response_code(403);
        exit('Your receptionist account does not have an assigned floor. Please contact the Admin.');
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM floors WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([(int) $user['assigned_floor_id']]);
    $floor = $stmt->fetch();

    if (!$floor) {
        http_response_code(403);
        exit('Assigned floor is inactive or missing.');
    }

    return ['user' => $user, 'floor' => $floor];
}
