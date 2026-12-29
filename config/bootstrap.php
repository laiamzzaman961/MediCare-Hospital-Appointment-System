<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

/**
 * Compute base URL path relative to web document root so the app works
 * identically under XAMPP (http://localhost/Hospital%20App%20Sys/) and php -S (http://localhost:8000/).
 */
function app_base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'])) : '';

    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $rel = trim(substr($appRoot, strlen($docRoot)), '/');
        $base = $rel === '' ? '' : '/' . $rel;
    } else {
        $base = '';
    }
    return $base;
}

function url(string $path = '/'): string
{
    $base = app_base_url();
    if ($path === '' || $path === '/') {
        return $base === '' ? '/' : $base . '/';
    }
    $clean = '/' . ltrim($path, '/');
    return $base . $clean;
}

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        if (is_ajax_request()) {
            json_response(['ok' => false, 'error' => 'Invalid CSRF token. Please refresh and try again.'], 403);
        }
        exit('Invalid CSRF token.');
    }
}

function is_ajax_request(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return stripos($accept, 'application/json') !== false || strcasecmp($xrw, 'XMLHttpRequest') === 0;
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function allowed_appointment_statuses(): array
{
    return ['Waiting', 'In Progress', 'Completed', 'Cancelled', 'No-Show'];
}

function status_badge_class(string $status): string
{
    switch ($status) {
        case 'Completed':
        case 'Paid':
        case 'Available':
        case 'Resolved':
            return 'badge-success';
        case 'In Progress':
        case 'In Visit':
            return 'badge-teal';
        case 'Waiting':
        case 'Pending':
        case 'On Break':
        case 'Open':
            return 'badge-warning';
        case 'Cancelled':
        case 'Off Duty':
        case 'Refunded':
            return 'badge-danger';
        case 'No-Show':
        default:
            return 'badge-neutral';
    }
}

function format_time_12(?string $time): string
{
    if (!$time) {
        return '--';
    }
    return date('h:i A', strtotime($time));
}

function format_date_short(?string $date): string
{
    if (!$date) {
        return '--';
    }
    return date('M d, Y', strtotime($date));
}

function audit_log(PDO $pdo, ?int $userId, string $action, string $entityType, ?int $entityId = null, array $details = []): void
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare('
            INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $userId,
            $action,
            $entityType,
            $entityId,
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            $ip,
        ]);
    } catch (Throwable $e) {
        // Non-fatal if audit insert fails outside core transaction
    }
}
