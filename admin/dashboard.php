<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

$totalPatients = (int) $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
$totalAppointments = (int) $pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
$totalRevenue = (float) $pdo->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = "Paid"')->fetchColumn();
$activeDoctors = (int) $pdo->query('SELECT COUNT(*) FROM doctors d JOIN users u ON u.id = d.user_id WHERE u.is_active = 1')->fetchColumn();

// Monthly appointment counts from DB (current year + recent months)
$monthlyRows = $pdo->query('
    SELECT MONTH(appointment_date) AS m, COUNT(*) AS cnt
    FROM appointments
    GROUP BY MONTH(appointment_date)
')->fetchAll();
$byMonth = array_fill(1, 12, 0);
foreach ($monthlyRows as $r) {
    $byMonth[(int) $r['m']] = (int) $r['cnt'];
}
$monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$monthValues = array_values($byMonth);

// Department breakdown for Donut chart
$deptRows = $pdo->query('
    SELECT dept.name, dept.color_hex, COUNT(a.id) AS total_appts
    FROM departments dept
    LEFT JOIN doctors d ON d.department_id = dept.id
    LEFT JOIN appointments a ON a.doctor_id = d.id
    GROUP BY dept.id, dept.name, dept.color_hex
    ORDER BY total_appts DESC
')->fetchAll();

$deptSum = array_sum(array_column($deptRows, 'total_appts'));
$donutSegments = [];
foreach ($deptRows as $dr) {
    $pct = $deptSum > 0 ? round(((int) $dr['total_appts'] / $deptSum) * 100) : 0;
    $donutSegments[] = [
        'label' => $dr['name'],
        'value' => max(1, (int) $dr['total_appts']),
        'actual' => (int) $dr['total_appts'],
        'pct' => $pct,
        'color' => $dr['color_hex'] ?: '#4A90E2',
    ];
}

render_header($user, [
    'title' => 'Admin Dashboard',
    'subtitle' => 'Overview of hospital operations.',
    'active' => 'dashboard',
    'show_search' => true,
    'search_placeholder' => 'Search hospital operations...',
]);
?>

<section class="grid-4">
  <div class="card kpi-card">
    <span class="kpi-icon blue">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </span>
    <div class="kpi-body">
      <div class="kpi-label">Total Patients</div>
      <div class="kpi-value-row"><span class="kpi-value"><?= number_format($totalPatients) ?></span></div>
    </div>
  </div>

  <div class="card kpi-card">
    <span class="kpi-icon blue">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    </span>
    <div class="kpi-body">
      <div class="kpi-label">Total Appointments</div>
      <div class="kpi-value-row"><span class="kpi-value"><?= number_format($totalAppointments) ?></span></div>
    </div>
  </div>

  <div class="card kpi-card">
    <span class="kpi-icon green">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
    </span>
    <div class="kpi-body">
      <div class="kpi-label">Total Revenue</div>
      <div class="kpi-value-row"><span class="kpi-value">$<?= number_format($totalRevenue, 2) ?></span></div>
    </div>
  </div>

  <div class="card kpi-card">
    <span class="kpi-icon purple">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg>
    </span>
    <div class="kpi-body">
      <div class="kpi-label">Active Doctors</div>
      <div class="kpi-value-row"><span class="kpi-value"><?= number_format($activeDoctors) ?></span></div>
    </div>
  </div>
</section>

<section class="grid-asymmetric-62">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Appointment Trends</div>
      <a href="<?= e(url('/admin/reports.php')) ?>" class="card-link">View Report &rarr;</a>
    </div>
    <div id="adminTrendsChart"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Department Overview</div>
      <a href="<?= e(url('/admin/departments.php')) ?>" class="card-link">View Details &rarr;</a>
    </div>
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;justify-content:center;padding-top:6px;">
      <div id="adminDeptDonut"></div>
      <div style="flex:1;min-width:155px;display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($donutSegments as $seg): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;font-size:0.86rem;">
            <span style="display:flex;align-items:center;gap:8px;">
              <span style="width:10px;height:10px;border-radius:50%;background:<?= e($seg['color']) ?>;display:inline-block;"></span>
              <?= e($seg['label']) ?>
            </span>
            <strong><?= (int) $seg['pct'] ?>%</strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="card">
  <div class="card-header">
    <div class="card-title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--color-primary)" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
      Quick Management
    </div>
  </div>
  <div class="quick-tiles-4">
    <a href="<?= e(url('/admin/doctors.php')) ?>" class="quick-tile quick-tile-horizontal">
      <span class="kpi-icon blue" style="width:36px;height:36px;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg></span>
      <span>Add Doctor</span>
    </a>
    <a href="<?= e(url('/admin/departments.php')) ?>" class="quick-tile quick-tile-horizontal">
      <span class="kpi-icon blue" style="width:36px;height:36px;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M12 9v6M9 12h6"/></svg></span>
      <span>Add Department</span>
    </a>
    <a href="<?= e(url('/admin/reports.php')) ?>" class="quick-tile quick-tile-horizontal">
      <span class="kpi-icon blue" style="width:36px;height:36px;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg></span>
      <span>View Reports</span>
    </a>
    <a href="<?= e(url('/admin/settings.php')) ?>" class="quick-tile quick-tile-horizontal">
      <span class="kpi-icon blue" style="width:36px;height:36px;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.93 4.93l2.12 2.12M16.95 16.95l2.12 2.12M2 12h3M19 12h3"/></svg></span>
      <span>System Settings</span>
    </a>
  </div>
</section>

<?php render_footer(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  MedicareCharts.renderLineChart(
    'adminTrendsChart',
    <?= json_encode($monthLabels) ?>,
    <?= json_encode($monthValues) ?>,
    { color: '#2F80ED' }
  );
  MedicareCharts.renderDonutChart(
    'adminDeptDonut',
    <?= json_encode($donutSegments) ?>,
    <?= json_encode(number_format($totalAppointments)) ?>,
    'Total'
  );
});
</script>
