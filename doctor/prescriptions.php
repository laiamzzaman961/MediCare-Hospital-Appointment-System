<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['doctor']);
$pdo = db();
$doctorId = (int) $user['doctor']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_rx') {
    verify_csrf();
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $diagnosis = trim((string) ($_POST['diagnosis'] ?? ''));
    $instructions = trim((string) ($_POST['instructions'] ?? ''));
    $meds = $_POST['med_name'] ?? [];
    $dosages = $_POST['med_dosage'] ?? [];
    $freqs = $_POST['med_freq'] ?? [];
    $durs = $_POST['med_dur'] ?? [];

    if ($patientId <= 0 || $diagnosis === '' || empty($meds)) {
        set_flash('error', 'Patient, diagnosis, and at least one medication are required.');
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO prescriptions (patient_id, doctor_id, diagnosis, instructions, prescribed_date) VALUES (?, ?, ?, ?, CURDATE())')
                ->execute([$patientId, $doctorId, $diagnosis, $instructions]);
            $rxId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare('INSERT INTO prescription_items (prescription_id, medication_name, dosage, frequency, duration) VALUES (?, ?, ?, ?, ?)');
            foreach ($meds as $idx => $medName) {
                $name = trim((string) $medName);
                if ($name === '') continue;
                $itemStmt->execute([
                    $rxId,
                    $name,
                    trim((string) ($dosages[$idx] ?? '500 mg')),
                    trim((string) ($freqs[$idx] ?? 'Once daily')),
                    trim((string) ($durs[$idx] ?? '7 days')),
                ]);
            }
            audit_log($pdo, (int) $user['id'], 'CREATE_PRESCRIPTION', 'prescriptions', $rxId, ['patient_id' => $patientId]);
            $pdo->commit();
            set_flash('success', 'Prescription issued successfully.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', $e->getMessage());
        }
    }
    redirect('/doctor/prescriptions.php');
}

$patients = $pdo->query('SELECT id, patient_code, full_name FROM patients ORDER BY full_name ASC')->fetchAll();
$preselectPatient = !empty($_GET['patient_id']) ? (int) $_GET['patient_id'] : 0;

$rxStmt = $pdo->prepare('
    SELECT pr.*, p.full_name AS patient_name, p.patient_code
    FROM prescriptions pr
    JOIN patients p ON p.id = pr.patient_id
    WHERE pr.doctor_id = ?
    ORDER BY pr.prescribed_date DESC, pr.id DESC
');
$rxStmt->execute([$doctorId]);
$rxList = $rxStmt->fetchAll();

render_header($user, [
    'title' => 'Prescription Builder',
    'subtitle' => 'Build structured medication prescriptions with quick formulary search.',
    'active' => 'prescriptions',
]);
?>

<div class="grid-asymmetric-62">
  <div class="card">
    <div class="card-header"><div class="card-title">New Prescription</div></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_rx">
      <div class="form-grid">
        <div class="form-group">
          <label>Patient</label>
          <select name="patient_id" class="form-control" required>
            <?php foreach ($patients as $p): ?>
              <option value="<?= (int) $p['id'] ?>" <?= $preselectPatient === (int) $p['id'] ? 'selected' : '' ?>>
                <?= e($p['full_name']) ?> (<?= e($p['patient_code']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Diagnosis</label>
          <input type="text" name="diagnosis" class="form-control" required placeholder="e.g., Stage 1 Hypertension">
        </div>
      </div>

      <div class="form-group">
        <label>Quick Medication Search (Click to add)</label>
        <input type="text" id="medSearchInput" class="form-control" placeholder="Search formulary (e.g., Paracetamol, Atorvastatin, Metformin)...">
        <div id="medSuggestions" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;"></div>
      </div>

      <div id="medRows">
        <div class="form-grid" style="grid-template-columns:1.5fr 1fr 1fr 1fr;gap:8px;margin-bottom:8px;">
          <input type="text" name="med_name[]" class="form-control" placeholder="Medication" required>
          <input type="text" name="med_dosage[]" class="form-control" placeholder="Dosage (e.g. 500mg)" required>
          <input type="text" name="med_freq[]" class="form-control" placeholder="Frequency" required>
          <input type="text" name="med_dur[]" class="form-control" placeholder="Duration" required>
        </div>
      </div>
      <button type="button" class="btn btn-outline btn-sm" onclick="addMedRow('', '', '', '')" style="margin-bottom:12px;">+ Add Medication Row</button>

      <div class="form-group">
        <label>Instructions</label>
        <textarea name="instructions" class="form-control" rows="2" placeholder="Take after meals. Follow up in 2 weeks."></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Issue Prescription</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">Issued Prescriptions</div></div>
    <?php foreach ($rxList as $rx): ?>
      <div style="padding:10px 0;border-bottom:var(--border-hairline);">
        <strong><?= e($rx['patient_name']) ?></strong> <small>(<?= e($rx['patient_code']) ?>)</small>
        <div style="font-size:0.86rem;color:#1B315E;font-weight:600;margin-top:2px;"><?= e($rx['diagnosis']) ?></div>
        <div style="font-size:0.78rem;color:var(--color-text-secondary);"><?= e(format_date_short($rx['prescribed_date'])) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php render_footer(); ?>
<script>
const FORMULARY = [
  { name: 'Paracetamol', dosage: '500 mg', freq: 'Every 8 hours PRN', dur: '5 days' },
  { name: 'Atorvastatin', dosage: '20 mg', freq: 'Once daily at night', dur: '30 days' },
  { name: 'Amlodipine', dosage: '5 mg', freq: 'Once daily', dur: '30 days' },
  { name: 'Metformin', dosage: '500 mg', freq: 'Twice daily with meals', dur: '30 days' },
  { name: 'Omeprazole', dosage: '20 mg', freq: 'Before breakfast', dur: '14 days' },
  { name: 'Fexofenadine', dosage: '120 mg', freq: 'Once daily', dur: '10 days' },
  { name: 'Cholecalciferol (Vitamin D3)', dosage: '2000 IU', freq: 'Once daily', dur: '30 days' }
];

function addMedRow(name, dosage, freq, dur) {
  const wrap = document.getElementById('medRows');
  const row = document.createElement('div');
  row.className = 'form-grid';
  row.style.cssText = 'grid-template-columns:1.5fr 1fr 1fr 1fr;gap:8px;margin-bottom:8px;';
  row.innerHTML = `
    <input type="text" name="med_name[]" class="form-control" placeholder="Medication" value="${name}" required>
    <input type="text" name="med_dosage[]" class="form-control" placeholder="Dosage" value="${dosage}" required>
    <input type="text" name="med_freq[]" class="form-control" placeholder="Frequency" value="${freq}" required>
    <input type="text" name="med_dur[]" class="form-control" placeholder="Duration" value="${dur}" required>
  `;
  wrap.appendChild(row);
}

function renderMedChips(filter = '') {
  const box = document.getElementById('medSuggestions');
  box.innerHTML = '';
  FORMULARY.filter(m => m.name.toLowerCase().includes(filter.toLowerCase())).forEach(m => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-outline btn-sm';
    btn.textContent = `+ ${m.name} ${m.dosage}`;
    btn.onclick = () => {
      const firstEmpty = document.querySelector('#medRows input[name="med_name[]"]');
      if (firstEmpty && !firstEmpty.value) {
        const parent = firstEmpty.parentElement;
        parent.querySelector('input[name="med_name[]"]').value = m.name;
        parent.querySelector('input[name="med_dosage[]"]').value = m.dosage;
        parent.querySelector('input[name="med_freq[]"]').value = m.freq;
        parent.querySelector('input[name="med_dur[]"]').value = m.dur;
      } else {
        addMedRow(m.name, m.dosage, m.freq, m.dur);
      }
    };
    box.appendChild(btn);
  });
}

document.getElementById('medSearchInput')?.addEventListener('input', (e) => renderMedChips(e.target.value));
document.addEventListener('DOMContentLoaded', () => renderMedChips());
</script>
