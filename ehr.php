<?php
/**
 * =====================================================================
 * AFYASMART INTEGRATED HOSPITAL MANAGEMENT SYSTEM (IHMS)
 * Module: Longitudinal Patient Health Record (EHR)
 * File: ehr.php (Save to C:\xampp\htdocs\HMS\ehr.php)
 * Author: Sam Junior Matumbayi (Reg: DSE-02-0171/2025)
 * Institution: Zetech University - Department of Computer Science
 * =====================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseDir = file_exists(__DIR__ . '/header.php') ? __DIR__ : (file_exists(dirname(__DIR__) . '/header.php') ? dirname(__DIR__) : __DIR__);
require_once $baseDir . '/header.php';

$ehrSearch = trim((string)($_GET['q'] ?? ''));
$allPatients = $_SESSION['patients'] ?? [];
$filteredEhrPatients = [];

foreach ($allPatients as $pt) {
    if ($ehrSearch === '') {
        $filteredEhrPatients[] = $pt;
        continue;
    }
    $haystack = strtolower(($pt['full_name'] ?? '') . ' ' . ($pt['opd_number'] ?? '') . ' ' . ($pt['phone'] ?? '') . ' ' . ($pt['current_status'] ?? ''));
    if (strpos($haystack, strtolower($ehrSearch)) !== false) {
        $filteredEhrPatients[] = $pt;
    }
}

$ehrPatient = $selectedPatient ?? ($allPatients[0] ?? null);
$ehrPid = (int)($ehrPatient['patient_id'] ?? 0);

// Collect linked financial transactions for this patient
$patientInvoices = [];
foreach (($_SESSION['revenue_ledger'] ?? []) as $rev) {
    if ((int)($rev['patient_id'] ?? 0) === $ehrPid) {
        $patientInvoices[] = $rev;
    }
}

$statusStageOrder = [
    'Registered'       => 1,
    'Triaged'          => 2,
    'In_Consultation'  => 3,
    'Lab_Pending'      => 4,
    'Pharmacy_Pending' => 5,
    'Billing_Pending'  => 6,
    'Discharged'       => 7,
];
$curOrder = $statusStageOrder[$ehrPatient['current_status'] ?? 'Registered'] ?? 1;

$receiptUrl = file_exists(__DIR__ . '/receipt.php') ? "receipt.php?patient_id={$ehrPid}" : "index.php?tab=receipt&patient_id={$ehrPid}";
?>

<div class="space-y-6">

  <!-- Module Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b <?= $isDarkBlue ? 'border-[#1b3b6f]' : 'border-slate-200' ?>">
    <div>
      <div class="flex items-center gap-2 flex-wrap">
        <h2 class="text-xl font-extrabold <?= $isDarkBlue ? 'text-white' : 'text-slate-900' ?> tracking-tight flex items-center gap-2">
          <i class="fa-solid fa-file-medical text-emerald-500"></i>
          <span>Patient Health Records (EHR)</span>
        </h2>
        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
          Complete Medical History
        </span>
      </div>
      <p class="text-xs <?= $isDarkBlue ? 'text-slate-400' : 'text-slate-500' ?> mt-1">
        Live longitudinal timeline of registration biodata, triage vitals, doctor diagnosis, laboratory findings, pharmacy dispensations, and billing receipts.
      </p>
    </div>
    <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-[#06559d] border border-blue-200 text-xs font-bold font-mono shrink-0">
      <?= count($allPatients) ?> Total Records Synced
    </span>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">

    <!-- Left Column: Patient Directory & Live Search -->
    <div class="<?= $isDarkBlue ? 'bg-[#0c2340] border-[#1b3b6f] text-slate-200' : 'bg-white border-slate-200 text-slate-800' ?> rounded-2xl border p-4 shadow-sm space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="text-xs font-black uppercase tracking-wider <?= $isDarkBlue ? 'text-sky-300' : 'text-slate-700' ?>">
          Select Patient Record
        </h3>
        <span class="text-[10px] font-mono <?= $isDarkBlue ? 'text-slate-400' : 'text-slate-500' ?>">
          <?= count($filteredEhrPatients) ?> shown
        </span>
      </div>

      <form method="GET" action="ehr.php" class="flex gap-1.5">
        <input type="hidden" name="patient_id" value="<?= $ehrPid ?>">
        <div class="relative flex-1">
          <i class="fa-solid fa-magnifying-glass text-[11px] text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2"></i>
          <input type="text" name="q" value="<?= htmlspecialchars($ehrSearch) ?>" placeholder="Search name or OPD..." class="w-full pl-8 pr-2.5 py-1.5 rounded-xl border text-xs outline-none <?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f] text-white' : 'bg-slate-50 border-slate-200 text-slate-900' ?>">
        </div>
        <?php if ($ehrSearch !== ''): ?>
          <a href="ehr.php?patient_id=<?= $ehrPid ?>" class="px-2.5 py-1.5 rounded-xl bg-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-300">Clear</a>
        <?php endif; ?>
      </form>

      <div class="space-y-2 max-h-[520px] overflow-y-auto pr-1">
        <?php if (empty($filteredEhrPatients)): ?>
          <div class="p-4 text-center text-xs text-slate-400 border border-dashed rounded-xl border-slate-300">
            No matching patient found for "<?= htmlspecialchars($ehrSearch) ?>".
          </div>
        <?php else: ?>
          <?php foreach ($filteredEhrPatients as $pt): ?>
            <?php
              $isSel = ((int)$pt['patient_id'] === $ehrPid);
              $st = $pt['current_status'] ?? 'Registered';
            ?>
            <a href="ehr.php?patient_id=<?= (int)$pt['patient_id'] ?><?= $ehrSearch !== '' ? '&q=' . urlencode($ehrSearch) : '' ?>"
               class="block p-3 rounded-xl border text-xs transition <?= $isSel ? 'border-emerald-500 bg-emerald-50/90 text-slate-900 shadow-xs' : ($isDarkBlue ? 'border-[#1b3b6f] hover:bg-[#123158] text-slate-200' : 'border-slate-200 hover:bg-slate-50 text-slate-800') ?>">
              <div class="flex items-center justify-between gap-2">
                <span class="font-bold truncate"><?= htmlspecialchars($pt['full_name']) ?></span>
                <span class="text-[10px] px-1.5 py-0.5 rounded-full font-bold <?= $st === 'Discharged' ? 'bg-slate-200 text-slate-700' : 'bg-blue-100 text-blue-800' ?> shrink-0">
                  <?= htmlspecialchars(str_replace('_', ' ', $st)) ?>
                </span>
              </div>
              <div class="text-[11px] font-mono mt-1 flex items-center justify-between <?= $isSel ? 'text-emerald-800' : ($isDarkBlue ? 'text-slate-400' : 'text-slate-500') ?>">
                <span><?= htmlspecialchars($pt['opd_number']) ?></span>
                <span><?= htmlspecialchars($pt['gender']) ?></span>
              </div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right 3 Columns: Detailed Longitudinal Patient Health Record -->
    <div class="lg:col-span-3 space-y-5">
      <?php if ($ehrPatient): ?>
        <!-- Patient Biodata Summary Card -->
        <div class="<?= $isDarkBlue ? 'bg-[#0c2340] border-[#1b3b6f] text-slate-100' : 'bg-white border-slate-200 text-slate-800' ?> rounded-2xl border p-6 shadow-sm space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b <?= $isDarkBlue ? 'border-[#1b3b6f]' : 'border-slate-100' ?>">
            <div class="flex items-center gap-3.5">
              <div class="h-12 w-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-black text-lg shadow-sm shrink-0">
                <?= htmlspecialchars(strtoupper(substr($ehrPatient['full_name'] ?? 'PT', 0, 2))) ?>
              </div>
              <div>
                <h3 class="text-lg font-extrabold <?= $isDarkBlue ? 'text-white' : 'text-slate-900' ?>">
                  <?= htmlspecialchars($ehrPatient['full_name']) ?>
                </h3>
                <div class="text-xs flex flex-wrap items-center gap-2 mt-0.5 <?= $isDarkBlue ? 'text-slate-300' : 'text-slate-500' ?>">
                  <span class="font-mono font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                    <?= htmlspecialchars($ehrPatient['opd_number']) ?>
                  </span>
                  <span>&bull;</span>
                  <span><?= htmlspecialchars($ehrPatient['gender'] ?? 'Male') ?></span>
                  <span>&bull;</span>
                  <span><?= htmlspecialchars($ehrPatient['phone'] ?? '+254 700 000 000') ?></span>
                </div>
              </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
              <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-blue-100 text-[#06559d]">
                Stage: <?= htmlspecialchars(str_replace('_', ' ', $ehrPatient['current_status'] ?? 'Registered')) ?>
              </span>
              <?php if ($currentUser['role'] === 'admin' || in_array('receipt.php', $allowedPagesForUser)): ?>
                <a href="<?= $receiptUrl ?>" class="px-3.5 py-1.5 rounded-xl bg-[#06559d] hover:bg-[#05437d] text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                  <i class="fa-solid fa-receipt"></i>
                  <span>Official Receipt</span>
                </a>
              <?php endif; ?>
            </div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="<?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200/80' ?> p-3 rounded-xl border">
              <span class="text-[10px] font-bold uppercase text-slate-400 block">OPD Number</span>
              <strong class="font-mono text-emerald-600"><?= htmlspecialchars($ehrPatient['opd_number']) ?></strong>
            </div>
            <div class="<?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200/80' ?> p-3 rounded-xl border">
              <span class="text-[10px] font-bold uppercase text-slate-400 block">Blood Pressure</span>
              <strong><?= htmlspecialchars(!empty($ehrPatient['bp_reading']) ? $ehrPatient['bp_reading'] : 'Pending Triage') ?></strong>
            </div>
            <div class="<?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200/80' ?> p-3 rounded-xl border">
              <span class="text-[10px] font-bold uppercase text-slate-400 block">Temperature</span>
              <strong><?= htmlspecialchars(!empty($ehrPatient['temperature']) ? $ehrPatient['temperature'] . ' °C' : 'Pending Triage') ?></strong>
            </div>
            <div class="<?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200/80' ?> p-3 rounded-xl border">
              <span class="text-[10px] font-bold uppercase text-slate-400 block">Payment Scheme</span>
              <strong><?= htmlspecialchars($ehrPatient['payment_scheme'] ?? 'Cash') ?></strong>
            </div>
          </div>
        </div>

        <!-- Longitudinal Clinical Encounter Timeline -->
        <div class="<?= $isDarkBlue ? 'bg-[#0c2340] border-[#1b3b6f] text-slate-100' : 'bg-white border-slate-200 text-slate-800' ?> rounded-2xl border p-6 shadow-sm space-y-5">
          <div class="flex items-center justify-between border-b <?= $isDarkBlue ? 'border-[#1b3b6f]' : 'border-slate-100' ?> pb-3">
            <h4 class="text-sm font-extrabold flex items-center gap-2">
              <i class="fa-solid fa-clock-rotate-left text-emerald-500"></i>
              <span>Clinical Encounters &amp; Treatment Timeline</span>
            </h4>
            <span class="text-[11px] font-mono text-emerald-600 font-bold">MySQL Real-Time Chart</span>
          </div>

          <div class="space-y-4 text-xs">
            <!-- 1. Registration -->
            <div class="p-4 rounded-xl border <?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200' ?> flex items-start justify-between gap-3">
              <div>
                <div class="font-bold text-blue-600 flex items-center gap-1.5">
                  <i class="fa-solid fa-user-check"></i>
                  <span>Reception &amp; Registration Intake</span>
                </div>
                <p class="mt-1 <?= $isDarkBlue ? 'text-slate-300' : 'text-slate-600' ?>">
                  Registered under <strong><?= htmlspecialchars($ehrPatient['payment_scheme'] ?? 'Cash') ?></strong> scheme &bull; OPD Chart ID <span class="font-mono font-bold"><?= htmlspecialchars($ehrPatient['opd_number']) ?></span>.
                </p>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0">Completed</span>
            </div>

            <!-- 2. Triage Vitals -->
            <div class="p-4 rounded-xl border <?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200' ?> flex items-start justify-between gap-3">
              <div>
                <div class="font-bold text-rose-600 flex items-center gap-1.5">
                  <i class="fa-solid fa-heart-pulse"></i>
                  <span>Triage Nursing &amp; Bio-Signals</span>
                </div>
                <div class="mt-1.5 flex flex-wrap gap-4">
                  <span>BP Reading: <strong><?= htmlspecialchars(!empty($ehrPatient['bp_reading']) ? $ehrPatient['bp_reading'] : 'Not yet recorded') ?></strong></span>
                  <span>Temperature: <strong><?= htmlspecialchars(!empty($ehrPatient['temperature']) ? $ehrPatient['temperature'] . ' °C' : 'Not yet recorded') ?></strong></span>
                </div>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $curOrder >= 2 || !empty($ehrPatient['bp_reading']) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?> shrink-0">
                <?= $curOrder >= 2 || !empty($ehrPatient['bp_reading']) ? 'Recorded' : 'Awaiting Triage' ?>
              </span>
            </div>

            <!-- 3. Doctor Consultation -->
            <div class="p-4 rounded-xl border <?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200' ?> flex items-start justify-between gap-3">
              <div class="space-y-1.5 flex-1">
                <div class="font-bold text-indigo-600 flex items-center gap-1.5">
                  <i class="fa-solid fa-user-doctor"></i>
                  <span>Doctor Consultation &amp; Diagnosis</span>
                </div>
                <div>
                  <span class="text-[10px] uppercase font-bold text-slate-400 block">Clinical Diagnosis</span>
                  <p class="font-semibold <?= $isDarkBlue ? 'text-white' : 'text-slate-900' ?>">
                    <?= htmlspecialchars(!empty($ehrPatient['diagnosis']) ? $ehrPatient['diagnosis'] : 'Pending Medical Officer review') ?>
                  </p>
                </div>
                <div>
                  <span class="text-[10px] uppercase font-bold text-slate-400 block">Treatment Plan / Prescription</span>
                  <p class="<?= $isDarkBlue ? 'text-slate-300' : 'text-slate-700' ?>">
                    <?= htmlspecialchars(!empty($ehrPatient['prescription']) ? $ehrPatient['prescription'] : 'No active prescription recorded yet') ?>
                  </p>
                </div>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($ehrPatient['diagnosis']) || $curOrder >= 4 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?> shrink-0">
                <?= !empty($ehrPatient['diagnosis']) || $curOrder >= 4 ? 'Consulted' : 'Pending Doctor' ?>
              </span>
            </div>

            <!-- 4. Diagnostic Laboratory -->
            <div class="p-4 rounded-xl border <?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200' ?> flex items-start justify-between gap-3">
              <div>
                <div class="font-bold text-purple-600 flex items-center gap-1.5">
                  <i class="fa-solid fa-flask-vial"></i>
                  <span>Diagnostic Pathology Laboratory</span>
                </div>
                <p class="mt-1 <?= $isDarkBlue ? 'text-slate-300' : 'text-slate-700' ?>">
                  <?= htmlspecialchars(!empty($ehrPatient['lab_notes']) ? $ehrPatient['lab_notes'] : ($curOrder === 4 ? 'Sample queued in Laboratory for analysis' : 'No pathology specimen flagged')) ?>
                </p>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($ehrPatient['lab_notes']) ? 'bg-emerald-100 text-emerald-800' : ($curOrder === 4 ? 'bg-purple-100 text-purple-800' : 'bg-slate-200 text-slate-700') ?> shrink-0">
                <?= !empty($ehrPatient['lab_notes']) ? 'Verified' : ($curOrder === 4 ? 'In Lab Queue' : 'N/A / Pending') ?>
              </span>
            </div>

            <!-- 5. Pharmacy Dispensary -->
            <div class="p-4 rounded-xl border <?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200' ?> flex items-start justify-between gap-3">
              <div>
                <div class="font-bold text-amber-600 flex items-center gap-1.5">
                  <i class="fa-solid fa-capsules"></i>
                  <span>Pharmacy Dispensary &amp; Medications</span>
                </div>
                <p class="mt-1 <?= $isDarkBlue ? 'text-slate-300' : 'text-slate-700' ?>">
                  Prescription: <strong><?= htmlspecialchars(!empty($ehrPatient['prescription']) ? $ehrPatient['prescription'] : 'Awaiting clinician order') ?></strong>
                </p>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $curOrder >= 6 ? 'bg-emerald-100 text-emerald-800' : ($curOrder === 5 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') ?> shrink-0">
                <?= $curOrder >= 6 ? 'Dispensed' : ($curOrder === 5 ? 'Ready at Pharmacy' : 'Pending') ?>
              </span>
            </div>

            <!-- 6. Billing & Revenue Settlement -->
            <div class="p-4 rounded-xl border <?= $isDarkBlue ? 'bg-[#07162c] border-[#1b3b6f]' : 'bg-slate-50 border-slate-200' ?> space-y-2">
              <div class="flex items-center justify-between">
                <div class="font-bold text-teal-600 flex items-center gap-1.5">
                  <i class="fa-solid fa-file-invoice-dollar"></i>
                  <span>Billing Settlement &amp; Receipts</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $curOrder >= 7 || !empty($patientInvoices) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                  <?= $curOrder >= 7 || !empty($patientInvoices) ? 'Settled & Discharged' : ($curOrder === 6 ? 'At Cashier Desk' : 'Pending Settlement') ?>
                </span>
              </div>

              <?php if (!empty($patientInvoices)): ?>
                <div class="overflow-x-auto pt-1">
                  <table class="w-full text-left border-collapse text-[11px]">
                    <thead>
                      <tr class="border-b <?= $isDarkBlue ? 'border-[#1b3b6f] text-slate-400' : 'border-slate-200 text-slate-500' ?>">
                        <th class="py-1.5 pr-3">Receipt #</th>
                        <th class="py-1.5 pr-3">Payment Mode</th>
                        <th class="py-1.5 pr-3">Amount (KES)</th>
                        <th class="py-1.5">Settled At</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y <?= $isDarkBlue ? 'divide-[#1b3b6f]' : 'divide-slate-200' ?> font-mono">
                      <?php foreach ($patientInvoices as $inv): ?>
                        <tr>
                          <td class="py-1.5 pr-3 font-bold text-emerald-600"><?= htmlspecialchars($inv['receipt_no'] ?? 'REC-000') ?></td>
                          <td class="py-1.5 pr-3"><?= htmlspecialchars($inv['payment_mode'] ?? 'Cash') ?></td>
                          <td class="py-1.5 pr-3 font-bold">KES <?= number_format((float)($inv['amount'] ?? 0), 2) ?></td>
                          <td class="py-1.5"><?= htmlspecialchars($inv['settled_at'] ?? '--') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <p class="text-[11px] <?= $isDarkBlue ? 'text-slate-400' : 'text-slate-500' ?>">
                  No settled POS receipts posted yet for this visit.
                </p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400 text-xs">
          Select a patient from the directory to view their complete Patient Health Record.
        </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<?php require_once $baseDir . '/footer.php'; ?>
