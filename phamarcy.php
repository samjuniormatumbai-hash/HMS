<?php
/**
 * =====================================================================
 * AFYASMART INTEGRATED HOSPITAL MANAGEMENT SYSTEM (IHMS)
 * Module 6: Pharmacy Dispensary & Formulary Stock
 * File: pharmacy.php (Save to C:\xampp\htdocs\HMS\pharmacy.php)
 * Author: Sam Junior Matumbayi (Reg: DSE-02-0171/2025)
 * Institution: Zetech University - Department of Computer Science
 * =====================================================================
 */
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'dispense_medication') {
    $pid = (int)($_POST['patient_id'] ?? 19);
    $pdoSync = function_exists('ihms_get_pdo') ? ihms_get_pdo() : null;

    if (function_exists('ihms_update_patient')) {
        ihms_update_patient($pdoSync, $pid, ['current_status' => 'Billing_Pending']);
    } elseif (!empty($_SESSION['patients'])) {
        foreach ($_SESSION['patients'] as &$p) {
            if ((int)$p['patient_id'] === $pid) {
                $p['current_status'] = 'Billing_Pending';
                break;
            }
        }
        unset($p);
    }

    if (function_exists('ihms_deduct_pharmacy_stock')) {
        ihms_deduct_pharmacy_stock($pdoSync, 2);
    } elseif (!empty($_SESSION['pharmacy_inventory'])) {
        foreach ($_SESSION['pharmacy_inventory'] as &$med) {
            if ($med['stock_qty'] > 5) {
                $med['stock_qty'] -= 2;
            }
        }
        unset($med);
    }

    $currentRole = $_SESSION['user']['role'] ?? 'admin';
    if ($currentRole === 'admin') {
        $dest = file_exists(__DIR__ . '/billing.php') ? 'billing.php' : (file_exists($baseDir . '/billing.php') ? ($baseDir === __DIR__ ? 'billing.php' : '../billing.php') : 'index.php?tab=billing');
        $sep = (strpos($dest, '?') !== false) ? '&' : '?';
        header("Location: {$dest}{$sep}patient_id={$pid}&msg=dispensed");
    } else {
        header("Location: pharmacy.php?msg=routed_to_billing");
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

  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'lab_completed'): ?>
    <div class="p-3.5 rounded-xl font-medium text-xs flex items-center gap-2 <?= $isDarkBlue ? 'bg-amber-950/80 border-amber-700 text-amber-200' : 'bg-amber-100 text-amber-900 border border-amber-300' ?>">
      <i class="fa-solid fa-check-double text-amber-600"></i>
      <span>Lab results validated (Positive mRDT Malaria). Dispense Artemether/Lumefantrine &amp; analgesics below.</span>
    </div>
  <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'consult_saved'): ?>
    <div class="p-3.5 rounded-xl font-medium text-xs flex items-center gap-2 <?= $isDarkBlue ? 'bg-blue-950/80 border-blue-700 text-blue-200' : 'bg-blue-100 text-blue-900 border border-blue-300' ?>">
      <i class="fa-solid fa-prescription text-blue-600"></i>
      <span>Prescription signed by medical officer. Ready for dispensation.</span>
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm max-w-3xl mx-auto space-y-4 text-slate-800">
    <div class="border-b border-slate-100 pb-3 flex justify-between items-center">
      <div>
        <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-pills text-amber-600"></i> Pharmacy Dispensary &amp; Stock Verification
        </h2>
        <p class="text-xs text-slate-500">Dispensing for: <strong><?= htmlspecialchars($selectedPatient['full_name'] ?? 'Samuel Mwangi') ?></strong> (<?= htmlspecialchars($selectedPatient['opd_number'] ?? 'OPD') ?>)</p>
      </div>
      <span class="px-2.5 py-1 bg-amber-100 text-amber-800 rounded-full text-xs font-bold font-mono">Module 6</span>
    </div>

    <form method="POST" action="" class="space-y-4 text-xs">
      <input type="hidden" name="action" value="dispense_medication">
      <input type="hidden" name="patient_id" value="<?= $activePatientId ?>">

      <div class="p-3.5 bg-amber-50 rounded-xl border border-amber-200 text-amber-900 space-y-1">
        <strong class="block text-sm font-bold flex items-center gap-1.5"><i class="fa-solid fa-capsules"></i> Prescribed Medication:</strong>
        <p class="font-mono text-xs"><?= !empty($selectedPatient['prescription']) ? htmlspecialchars($selectedPatient['prescription']) : 'Coartem 20/120mg (Qty: 24 tabs) &bull; Paracetamol 500mg (Qty: 20 tabs) &bull; ORS Sachet (Qty: 2)' ?></p>
      </div>

      <button type="submit" class="w-full py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
        <i class="fa-solid fa-check"></i>
        <span>Confirm Dispense</span>
      </button>
    </form>
  </div>

  <!-- Live Patients Awaiting Pharmacy Queue -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm max-w-3xl mx-auto space-y-3">
    <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2 border-b pb-2">
      <i class="fa-solid fa-prescription-bottle-medical text-amber-600"></i> Patients Awaiting Pharmacy Dispensary
    </h3>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <th class="p-2 font-bold">OPD #</th>
            <th class="p-2 font-bold">Patient Name</th>
            <th class="p-2 font-bold">Scheme</th>
            <th class="p-2 font-bold">Stage</th>
            <th class="p-2 font-bold text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php $hasPharmQueue = false; foreach ($_SESSION['patients'] ?? [] as $phpat): ?>
            <?php if (($phpat['current_status'] ?? '') === 'Pharmacy_Pending'): $hasPharmQueue = true; ?>
              <tr class="<?= ((int)$phpat['patient_id'] === (int)$activePatientId) ? 'bg-amber-50/80 font-semibold' : '' ?>">
                <td class="p-2 font-mono text-[#06559d]"><?= htmlspecialchars($phpat['opd_number']) ?></td>
                <td class="p-2 font-bold text-slate-800"><?= htmlspecialchars($phpat['full_name']) ?></td>
                <td class="p-2 text-slate-600"><?= htmlspecialchars($phpat['payment_scheme']) ?></td>
                <td class="p-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800"><?= htmlspecialchars($phpat['current_status']) ?></span></td>
                <td class="p-2 text-right">
                  <a href="pharmacy.php?patient_id=<?= $phpat['patient_id'] ?>" class="px-2.5 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-bold text-[11px] transition">
                    Select &amp; Dispense 
                  </a>
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php if (!$hasPharmQueue): ?>
            <tr><td colspan="5" class="p-3 text-center text-slate-400">No patients currently waiting at Pharmacy.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Real-Time Formulary Stock Inventory Table -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm max-w-3xl mx-auto space-y-3">
    <div class="flex items-center justify-between border-b pb-2">
      <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-boxes-stacked text-amber-600"></i> Active Hospital Drug Formulary &amp; Live Stock
      </h3>
      <span class="text-[11px] font-mono text-slate-500">Auto-decrements on dispense</span>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <th class="p-2 font-bold">Code</th>
            <th class="p-2 font-bold">Drug Item</th>
            <th class="p-2 font-bold">Category</th>
            <th class="p-2 font-bold">Unit Price</th>
            <th class="p-2 font-bold text-right">Available Stock</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
          <?php foreach ($_SESSION['pharmacy_inventory'] ?? [] as $inv): ?>
            <tr>
              <td class="p-2 text-slate-500"><?= htmlspecialchars($inv['item_code']) ?></td>
              <td class="p-2 font-bold text-slate-800 font-sans"><?= htmlspecialchars($inv['item_name']) ?></td>
              <td class="p-2 text-slate-600 font-sans"><?= htmlspecialchars($inv['category']) ?></td>
              <td class="p-2 text-slate-700">KES <?= number_format($inv['unit_price'], 2) ?></td>
              <td class="p-2 text-right">
                <span class="px-2 py-0.5 rounded-full font-bold <?= $inv['stock_qty'] > 50 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                  <?= $inv['stock_qty'] ?> units
                </span>
              </td>
            </tr>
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
