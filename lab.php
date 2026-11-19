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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete_lab') {
    $pid = (int)($_POST['patient_id'] ?? 19);
    $pdoSync = function_exists('ihms_get_pdo') ? ihms_get_pdo() : null;
    if (function_exists('ihms_update_patient')) {
        ihms_update_patient($pdoSync, $pid, [
            'current_status' => 'Pharmacy_Pending',
            'lab_notes'      => 'mRDT Positive, CBC Normal — QC Verified',
        ]);
    } elseif (!empty($_SESSION['patients'])) {
        foreach ($_SESSION['patients'] as &$p) {
            if ((int)$p['patient_id'] === $pid) {
                $p['current_status'] = 'Pharmacy_Pending';
                break;
            }
        }
        unset($p);
    }

    $currentRole = $_SESSION['user']['role'] ?? 'admin';
    if ($currentRole === 'admin') {
        $dest = file_exists(__DIR__ . '/pharmacy.php') ? 'pharmacy.php' : (file_exists($baseDir . '/pharmacy.php') ? ($baseDir === __DIR__ ? 'pharmacy.php' : '../pharmacy.php') : 'index.php?tab=pharmacy');
        $sep = (strpos($dest, '?') !== false) ? '&' : '?';
        header("Location: {$dest}{$sep}patient_id={$pid}&msg=lab_completed");
    } else {
        header("Location: lab.php?msg=routed_to_pharmacy");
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

  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'lab_ordered'): ?>
    <div class="p-3.5 rounded-xl font-medium text-xs flex items-center gap-2 <?= $isDarkBlue ? 'bg-purple-950/80 border-purple-700 text-purple-200' : 'bg-purple-100 text-purple-900 border border-purple-300' ?>">
      <i class="fa-solid fa-flask text-purple-500"></i>
      <span>STAT laboratory orders received from physician. Please perform diagnostic panel tests.</span>
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm max-w-3xl mx-auto space-y-4 text-slate-800">
    <div class="border-b border-slate-100 pb-3 flex justify-between items-center">
      <div>
        <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-flask text-purple-600"></i> Diagnostic Pathology Laboratory
        </h2>
        <p class="text-xs text-slate-500">Specimen test orders for: <strong><?= htmlspecialchars($selectedPatient['full_name'] ?? 'Samuel Mwangi') ?></strong> (<?= htmlspecialchars($selectedPatient['opd_number'] ?? 'OPD') ?>)</p>
      </div>
      
    </div>

    <!-- Active Lab Tests Panel -->
    <div class="p-4 bg-purple-50 rounded-xl border border-purple-200 text-purple-900 text-xs space-y-3">
      <div class="flex items-center justify-between border-b border-purple-200/60 pb-2">
        <span class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-vial text-purple-600"></i> Rapid Malaria Test (mRDT):</span>
        <strong class="text-rose-600 font-mono">POSITIVE (Plasmodium falciparum)</strong>
      </div>
      <div class="flex items-center justify-between border-b border-purple-200/60 pb-2">
        <span class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-dna text-purple-600"></i> Complete Blood Count (CBC):</span>
        <strong class="text-slate-800 font-mono">Hemoglobin: 13.8 g/dL (Normal Range)</strong>
      </div>
      <div class="flex items-center justify-between text-[11px] text-purple-700">
        <span>Specimen: Venous Whole Blood (EDTA Tube)</span>
        <span class="font-bold">&check; Quality Control Verified</span>
      </div>
    </div>

    <form method="POST" action="">
      <input type="hidden" name="action" value="complete_lab">
      <input type="hidden" name="patient_id" value="<?= $activePatientId ?>">
      <button type="submit" class="w-full py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
        <i class="fa-solid fa-circle-check"></i>
        <span>Validate Lab Results</span>
      </button>
    </form>
  </div>

  <!-- Lab Specimen Queue -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm max-w-3xl mx-auto space-y-3">
    <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2 border-b pb-2">
      <i class="fa-solid fa-vial-virus text-purple-600"></i> Pathology Specimen Queue
    </h3>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <th class="p-2 font-bold">OPD #</th>
            <th class="p-2 font-bold">Patient Name</th>
            <th class="p-2 font-bold">Status</th>
            <th class="p-2 font-bold text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($_SESSION['patients'] as $lp): ?>
            <?php if (in_array($lp['current_status'], ['Lab_Pending', 'In_Consultation'])): ?>
              <tr>
                <td class="p-2 font-mono text-[#06559d]"><?= htmlspecialchars($lp['opd_number']) ?></td>
                <td class="p-2 font-bold text-slate-800"><?= htmlspecialchars($lp['full_name']) ?></td>
                <td class="p-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800"><?= htmlspecialchars($lp['current_status']) ?></span></td>
                <td class="p-2 text-right">
                  <a href="lab.php?patient_id=<?= $lp['patient_id'] ?>" class="px-2.5 py-1 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-bold text-[11px] transition">
                    Run Tests 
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
    echo "  </section></main><footer class='bg-slate-900 text-slate-400 py-3 px-5 text-center text-xs border-t border-slate-800 no-print mt-auto'>AfyaSmart IHMS &bull; Your Health, Our Priority </footer></body></html>";
}
?>
