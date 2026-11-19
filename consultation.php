<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Flexible directory resolution: works in C:\xampp\htdocs\HMS\ or C:\xampp\htdocs\HMS\modules\
$baseDir = file_exists(__DIR__ . '/header.php') ? __DIR__ : (file_exists(dirname(__DIR__) . '/header.php') ? dirname(__DIR__) : __DIR__);
if (file_exists(__DIR__ . '/sync_helper.php')) {
    require_once __DIR__ . '/sync_helper.php';
} elseif (file_exists($baseDir . '/sync_helper.php')) {
    require_once $baseDir . '/sync_helper.php';
}

// Handle Form Submission BEFORE header rendering
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_consultation') {
    $pid = (int)($_POST['patient_id'] ?? 19);
    $routeTo = trim((string)($_POST['route_to'] ?? 'pharmacy'));
    $nextStatus = ($routeTo === 'lab') ? 'Lab_Pending' : 'Pharmacy_Pending';
    $targetFile = ($routeTo === 'lab') ? 'lab.php' : 'pharmacy.php';
    $targetTab = ($routeTo === 'lab') ? 'laboratory' : 'pharmacy';
    $diagnosis = trim((string)($_POST['diagnosis'] ?? ''));
    $prescription = trim((string)($_POST['prescription'] ?? ''));

    $pdoSync = function_exists('ihms_get_pdo') ? ihms_get_pdo() : null;
    if (function_exists('ihms_update_patient')) {
        ihms_update_patient($pdoSync, $pid, [
            'current_status' => $nextStatus,
            'diagnosis'      => $diagnosis,
            'prescription'   => $prescription,
        ]);
    } elseif (!empty($_SESSION['patients'])) {
        foreach ($_SESSION['patients'] as &$p) {
            if ((int)$p['patient_id'] === $pid) {
                $p['current_status'] = $nextStatus;
                $p['diagnosis']      = $diagnosis;
                $p['prescription']   = $prescription;
                break;
            }
        }
        unset($p);
    }

    $currentRole = $_SESSION['user']['role'] ?? 'admin';
    if ($currentRole === 'admin') {
        $dest = file_exists(__DIR__ . '/' . $targetFile) ? $targetFile : (file_exists($baseDir . '/' . $targetFile) ? ($baseDir === __DIR__ ? $targetFile : '../' . $targetFile) : 'index.php?tab=' . $targetTab);
        $sep = (strpos($dest, '?') !== false) ? '&' : '?';
        header("Location: {$dest}{$sep}patient_id={$pid}&msg=consult_saved");
    } else {
        $msgKey = ($routeTo === 'lab') ? 'routed_to_lab' : 'routed_to_pharmacy';
        header("Location: consultation.php?msg={$msgKey}");
    }
    exit;
}

if (file_exists($baseDir . '/header.php')) {
    require_once $baseDir . '/header.php';
} elseif (file_exists(__DIR__ . '/header.php')) {
    require_once __DIR__ . '/header.php';
}
?>

<div class="space-y-6">

  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'vitals_saved'): ?>
    <div class="p-3.5 rounded-xl font-medium text-xs flex items-center gap-2 <?= $isDarkBlue ? 'bg-emerald-950/80 border-emerald-700 text-emerald-200' : 'bg-emerald-100 text-emerald-900 border border-emerald-300' ?>">
      <i class="fa-solid fa-circle-check text-emerald-500"></i>
      <span>Vitals recorded by triage nurse. Ready for physician examination &amp; prescription.</span>
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm max-w-3xl mx-auto space-y-4 text-slate-800">
    <div class="border-b border-slate-100 pb-3 flex justify-between items-center">
      <div>
        <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-user-doctor text-blue-600"></i> Doctor Consultation Workstation
        </h2>
        <p class="text-xs text-slate-500">Examining: <strong><?= htmlspecialchars($selectedPatient['full_name'] ?? 'Samuel Mwangi') ?></strong> &bull; Scheme: <strong class="text-slate-700"><?= htmlspecialchars($selectedPatient['payment_scheme'] ?? 'Cash') ?></strong></p>
      </div>
     
    </div>

    <!-- Vitals Summary Card -->
    <div class="grid grid-cols-4 gap-2 text-center text-xs bg-slate-50 p-3 rounded-xl border border-slate-200">
      <div><span class="text-slate-400 block text-[10px]">BP</span><strong class="font-mono text-slate-800"><?= htmlspecialchars($selectedPatient['bp_reading'] ?? '120/80 mmHg') ?></strong></div>
      <div><span class="text-slate-400 block text-[10px]">Heart Rate</span><strong class="font-mono text-slate-800">76 bpm</strong></div>
      <div><span class="text-slate-400 block text-[10px]">Temp</span><strong class="font-mono text-slate-800"><?= htmlspecialchars($selectedPatient['temperature'] ?? '36.8') ?> &deg;C</strong></div>
      <div><span class="text-slate-400 block text-[10px]">SpO2</span><strong class="font-mono text-emerald-700 font-bold">98%</strong></div>
    </div>

    <form method="POST" action="" class="space-y-4 text-xs">
      <input type="hidden" name="action" value="save_consultation">
      <input type="hidden" name="patient_id" value="<?= $activePatientId ?>">

      <div>
        <label class="block font-bold text-slate-700 mb-1">Chief Clinical Complaint</label>
        <input type="text" name="chief_complaint" value="" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-blue-500">
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Clinical Diagnosis &amp; ICD Impression</label>
        <input type="text" name="diagnosis" value="" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:ring-2 focus:ring-blue-500">
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1">Prescription (Pharmacy Formulary)</label>
        <textarea name="prescription" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none font-mono"></textarea>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
        <button type="submit" name="route_to" value="lab" class="w-full py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-flask"></i>
          <span>Order STAT Lab</span>
        </button>
        <button type="submit" name="route_to" value="pharmacy" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-pills"></i>
          <span>Sign Rx </span>
        </button>
      </div>
    </form>
  </div>

  <!-- Queue In Consultation -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm max-w-3xl mx-auto space-y-3">
    <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2 border-b pb-2">
      <i class="fa-solid fa-notes-medical text-blue-600"></i> Outpatient Consultation Queue
    </h3>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <th class="p-2 font-bold">OPD #</th>
            <th class="p-2 font-bold">Patient Name</th>
            <th class="p-2 font-bold">Stage</th>
            <th class="p-2 font-bold text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($_SESSION['patients'] as $cp): ?>
            <?php if (in_array($cp['current_status'], ['Triaged', 'In_Consultation'])): ?>
              <tr>
                <td class="p-2 font-mono text-[#06559d]"><?= htmlspecialchars($cp['opd_number']) ?></td>
                <td class="p-2 font-bold text-slate-800"><?= htmlspecialchars($cp['full_name']) ?></td>
                <td class="p-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800"><?= htmlspecialchars($cp['current_status']) ?></span></td>
                <td class="p-2 text-right">
                  <a href="consultation.php?patient_id=<?= $cp['patient_id'] ?>" class="px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold text-[11px] transition">
                    Examine 
                  </a>
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php
if (file_exists($baseDir . '/footer.php')) {
    require_once $baseDir . '/footer.php';
} elseif (file_exists(__DIR__ . '/footer.php')) {
    require_once __DIR__ . '/footer.php';
} else {
    echo "  </section></main><footer class='bg-slate-900 text-slate-400 py-3 px-5 text-center text-xs border-t border-slate-800 no-print mt-auto'>AfyaSmart IHMS v2.4 &bull; Your Health, Our Priority &bull; Zetech University &bull; Sam Junior Matumbayi (DSE-02-0171/2025)</footer></body></html>";
}
?>
