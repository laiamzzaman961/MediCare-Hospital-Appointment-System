<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$existing = current_user();
if ($existing) {
    redirect(role_home_url($existing['role']));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $user = login_attempt($email, $password);
        if ($user) {
            redirect(role_home_url($user['role']));
        }
        $error = 'Invalid email or password, or account is inactive.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In · MediCare+ Hospital</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('/assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body>
<div class="login-page">
  <section class="login-hero">
    <div>
      <div class="brand-lockup" style="padding-left:0;">
        <span class="brand-icon" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
            <path d="M12 21s-7-4.35-9.5-8.4C.6 9.5 2.2 5.2 6.1 4.4c2.3-.5 4.4.5 5.9 2.2 1.5-1.7 3.6-2.7 5.9-2.2 3.9.8 5.5 5.1 3.6 8.2C19 16.65 12 21 12 21z" fill="#4A90E2"/>
            <path d="M12 8.5v5M9.5 11h5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </span>
        <div>
          <div class="brand-title" style="font-size:1.45rem;">MediCare+ Hospital</div>
          <div class="brand-subtitle">Hospital Appointment &amp; Floor Operations System</div>
        </div>
      </div>

      <h1 style="color:#fff;font-size:2.7rem;line-height:1.15;margin-top:36px;">
        Better Care.<br>Healthier Tomorrow.
      </h1>
      <p style="color:rgba(255,255,255,0.84);max-width:460px;margin-top:16px;font-size:0.98rem;">
        Unified role-based portal connecting hospital administration, floor-wise reception desks, physician schedules, and patient care.
      </p>
    </div>

    <div>
      <img src="<?= e(url('/assets/img/hospital-building.svg')) ?>" alt="MediCare+ Hospital" style="max-width:340px;border-radius:12px;box-shadow:0 12px 30px rgba(0,0,0,0.22);">
    </div>
  </section>

  <section class="login-form-wrap">
    <div class="card login-card">
      <h2 style="font-size:1.95rem;color:#1B315E;">Welcome Back</h2>
      <p class="page-subtitle" style="margin-bottom:20px;">Sign in to access your role-specific MediCare+ workspace.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('/index.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" class="form-control" required placeholder="name@medicare.local" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control" required placeholder="Enter password">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:6px;">Sign In</button>
      </form>

      <div style="margin-top:22px;padding-top:16px;border-top:0.5px solid var(--color-border);">
        <div style="font-size:0.78rem;font-weight:600;color:var(--color-text-secondary);text-transform:uppercase;letter-spacing:0.04em;">
          Demo Accounts (Password: <code>password123</code>)
        </div>
        <div class="demo-accounts-grid">
          <button type="button" class="demo-btn" onclick="fillDemo('admin@medicare.local')">
            <strong>Admin Console</strong><br><span style="color:#6C757D;">admin@medicare.local</span>
          </button>
          <button type="button" class="demo-btn" onclick="fillDemo('patient@medicare.local')">
            <strong>Patient (Ayesha)</strong><br><span style="color:#6C757D;">patient@medicare.local</span>
          </button>
          <button type="button" class="demo-btn" onclick="fillDemo('doctor@medicare.local')">
            <strong>Doctor (Dr. Ahmed)</strong><br><span style="color:#6C757D;">doctor@medicare.local</span>
          </button>
          <button type="button" class="demo-btn" onclick="fillDemo('reception1@medicare.local')">
            <strong>Reception · Floor 1</strong><br><span style="color:#6C757D;">reception1@medicare.local</span>
          </button>
          <button type="button" class="demo-btn" onclick="fillDemo('reception2@medicare.local')">
            <strong>Reception · Floor 2</strong><br><span style="color:#6C757D;">reception2@medicare.local</span>
          </button>
          <button type="button" class="demo-btn" onclick="fillDemo('reception3@medicare.local')">
            <strong>Reception · Floor 3</strong><br><span style="color:#6C757D;">reception3@medicare.local</span>
          </button>
        </div>
      </div>
    </div>
  </section>
</div>
<script>
function fillDemo(email) {
  document.getElementById('email').value = email;
  document.getElementById('password').value = 'password123';
}
</script>
</body>
</html>
