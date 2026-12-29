<?php
declare(strict_types=1);

/**
 * Shared Soft UI Evolution Layout Renderer
 */

function nav_icon_svg(string $name): string
{
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'doctor' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/><path d="M12 14v4m-2-2h4"/></svg>',
        'building' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01"/></svg>',
        'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
        'queue' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/></svg>',
        'records' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h4"/></svg>',
        'rx' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6l3 7-6 11-6-11z"/><path d="M7 10h10"/></svg>',
        'payment' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>',
        'reports' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        'bell' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
        'support' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>',
        'profile' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/></svg>',
    ];
    return $icons[$name] ?? $icons['dashboard'];
}

function get_role_nav_items(string $role): array
{
    switch ($role) {
        case 'admin':
            return [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/admin/dashboard.php', 'icon' => 'dashboard'],
                ['key' => 'users', 'label' => 'User Management', 'href' => '/admin/users.php', 'icon' => 'users'],
                ['key' => 'doctors', 'label' => 'Doctor Management', 'href' => '/admin/doctors.php', 'icon' => 'doctor'],
                ['key' => 'departments', 'label' => 'Department Management', 'href' => '/admin/departments.php', 'icon' => 'building'],
                ['key' => 'reports', 'label' => 'Reports', 'href' => '/admin/reports.php', 'icon' => 'reports'],
                ['key' => 'settings', 'label' => 'System Settings', 'href' => '/admin/settings.php', 'icon' => 'settings'],
            ];
        case 'receptionist':
            return [
                ['key' => 'dashboard', 'label' => 'Floor Overview', 'href' => '/receptionist/dashboard.php', 'icon' => 'dashboard'],
                ['key' => 'switcher', 'label' => 'Doctor Switcher', 'href' => '/receptionist/dashboard.php#doctorSwitcher', 'icon' => 'doctor'],
                ['key' => 'queue', 'label' => 'Serial Queue', 'href' => '/receptionist/queue.php', 'icon' => 'queue'],
                ['key' => 'walkin', 'label' => 'Walk-In Register', 'href' => '/receptionist/walkin.php', 'icon' => 'users'],
                ['key' => 'payments', 'label' => 'Payments', 'href' => '/receptionist/payments.php', 'icon' => 'payment'],
                ['key' => 'reports', 'label' => 'Daily Reports', 'href' => '/receptionist/reports.php', 'icon' => 'reports'],
            ];
        case 'doctor':
            return [
                ['key' => 'dashboard', 'label' => 'Doctor Dashboard', 'href' => '/doctor/dashboard.php', 'icon' => 'dashboard'],
                ['key' => 'appointments', 'label' => 'Appointments', 'href' => '/doctor/appointments.php', 'icon' => 'calendar'],
                ['key' => 'patients', 'label' => 'Patients', 'href' => '/doctor/patients.php', 'icon' => 'users'],
                ['key' => 'records', 'label' => 'Medical Records', 'href' => '/doctor/records.php', 'icon' => 'records'],
                ['key' => 'prescriptions', 'label' => 'Prescriptions', 'href' => '/doctor/prescriptions.php', 'icon' => 'rx'],
                ['key' => 'availability', 'label' => 'Availability', 'href' => '/doctor/availability.php', 'icon' => 'clock'],
                ['key' => 'settings', 'label' => 'Settings', 'href' => '/doctor/settings.php', 'icon' => 'settings'],
                ['key' => 'support', 'label' => 'Support', 'href' => '/doctor/support.php', 'icon' => 'support'],
            ];
        case 'patient':
        default:
            return [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/patient/dashboard.php', 'icon' => 'dashboard'],
                ['key' => 'appointments', 'label' => 'My Appointments', 'href' => '/patient/appointments.php', 'icon' => 'calendar'],
                ['key' => 'records', 'label' => 'Medical History', 'href' => '/patient/medical_history.php', 'icon' => 'records'],
                ['key' => 'prescriptions', 'label' => 'Prescriptions', 'href' => '/patient/prescriptions.php', 'icon' => 'rx'],
                ['key' => 'payments', 'label' => 'Payment History', 'href' => '/patient/payments.php', 'icon' => 'payment'],
                ['key' => 'profile', 'label' => 'My Profile', 'href' => '/patient/profile.php', 'icon' => 'profile'],
                ['key' => 'notifications', 'label' => 'Notifications', 'href' => '/patient/notifications.php', 'icon' => 'bell'],
                ['key' => 'support', 'label' => 'Support', 'href' => '/patient/support.php', 'icon' => 'support'],
            ];
    }
}

function render_header(array $user, array $opts = []): void
{
    $pageTitle = $opts['title'] ?? 'Dashboard';
    $subtitle = $opts['subtitle'] ?? '';
    $activeNav = $opts['active'] ?? 'dashboard';
    $showSearch = $opts['show_search'] ?? false;
    $searchPlaceholder = $opts['search_placeholder'] ?? 'Search...';
    $searchInputId = $opts['search_input_id'] ?? 'globalSearch';
    $headerExtraHtml = $opts['header_extra'] ?? '';

    $pdo = db();
    $unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $unreadStmt->execute([$user['id']]);
    $unreadCount = (int) $unreadStmt->fetchColumn();

    $navItems = get_role_nav_items($user['role']);
    $roleLabel = ucfirst($user['role']);
    if ($user['role'] === 'receptionist' && !empty($user['assigned_floor_number'])) {
        $roleLabel = 'Receptionist · Floor ' . (int) $user['assigned_floor_number'];
    }
    $initials = $user['avatar_initials'] ?: strtoupper(substr($user['full_name'], 0, 2));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> · MediCare+ Hospital</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('/assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="appSidebar" aria-label="Primary navigation">
    <div class="sidebar-top">
      <div class="brand-lockup">
        <span class="brand-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
            <path d="M12 21s-7-4.35-9.5-8.4C.6 9.5 2.2 5.2 6.1 4.4c2.3-.5 4.4.5 5.9 2.2 1.5-1.7 3.6-2.7 5.9-2.2 3.9.8 5.5 5.1 3.6 8.2C19 16.65 12 21 12 21z" fill="#4A90E2"/>
            <path d="M12 8.5v5M9.5 11h5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </span>
        <div>
          <div class="brand-title">MediCare+</div>
          <div class="brand-subtitle">Hospital</div>
        </div>
      </div>

      <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
          <a href="<?= e(url($item['href'])) ?>" class="nav-item <?= $activeNav === $item['key'] ? 'active' : '' ?>">
            <?= nav_icon_svg($item['icon']) ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>

    <div class="sidebar-footer">
      <img src="<?= e(url('/assets/img/hospital-building.svg')) ?>" alt="MediCare+ Hospital Building" class="sidebar-building">
      <div class="sidebar-tagline">Better Care.<br>Healthier Tomorrow.</div>
      <a href="<?= e(url('/logout.php')) ?>" class="logout-link">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        <span>Logout</span>
      </a>
    </div>
  </aside>

  <main class="main-area">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-toggle" aria-label="Toggle navigation" onclick="MedicareUI.toggleSidebar()">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div>
          <?php if (!($opts['hide_topbar_title'] ?? false)): ?>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <?php if ($subtitle !== ''): ?>
              <p class="page-subtitle"><?= e($subtitle) ?></p>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="topbar-right">
        <?php if ($showSearch): ?>
          <div class="search-pill">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" id="<?= e($searchInputId) ?>" placeholder="<?= e($searchPlaceholder) ?>" aria-label="<?= e($searchPlaceholder) ?>">
          </div>
        <?php endif; ?>

        <?= $headerExtraHtml ?>

        <a href="<?= e(url($user['role'] === 'patient' ? '/patient/notifications.php' : '#')) ?>" class="icon-btn" aria-label="Notifications" title="Notifications">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <?php if ($unreadCount > 0): ?>
            <span class="notif-count"><?= $unreadCount ?></span>
          <?php endif; ?>
        </a>

        <div class="user-chip">
          <span class="avatar-circle"><?= e($initials) ?></span>
          <div class="user-meta">
            <div class="user-name"><?= e($user['full_name']) ?></div>
            <div class="user-role"><?= e($roleLabel) ?></div>
          </div>
        </div>
      </div>
    </header>

    <?php foreach (get_flashes() as $flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success') ?>">
        <?= e($flash['message']) ?>
      </div>
    <?php endforeach; ?>
    <?php
}

function render_footer(): void
{
    ?>
  </main>
</div>
<script src="<?= e(url('/assets/js/charts.js')) ?>"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
