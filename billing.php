<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseDir = file_exists(__DIR__ . '/header.php') ? __DIR__ : (file_exists(dirname(__DIR__) . '/header.php') ? dirname(__DIR__) : __DIR__);
if (file_exists(__DIR__ . '/sync_helper.php')) {
    require_once __DIR__ . '/sync_helper.php';
} elseif (file_exists($baseDir . '/sync_helper.php')) {
    require_once $baseDir . '/sync_helper.php';
}

// Handle Form Submission BEFORE header rendering
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'settle_bill') {
    $pid = (int)($_POST['patient_id'] ?? 19);
    $patName = 'Walk-in Patient';
    $pdoSync = function_exists('ihms_get_pdo') ? ihms_get_pdo() : null;

    if (function_exists('ihms_load_live_state')) {
        ihms_load_live_state($pdoSync);
    }

    if (!empty($_SESSION['patients'])) {
        foreach ($_SESSION['patients'] as &$p) {
            if ((int)$p['patient_id'] === $pid) {
                $p['current_status'] = 'Discharged';
                $patName = $p['full_name'];
                break;
            }
        }
        unset($p);
    }

    if (function_exists('ihms_update_patient')) {
        ihms_update_patient($pdoSync, $pid, ['current_status' => 'Discharged']);
    }

    $consultFee = (float)($_SESSION['facility_settings']['consultation_fee'] ?? 500.00);
    $amountPaid = $consultFee + 2750.00;

    if (function_exists('ihms_add_revenue')) {
        ihms_add_revenue($pdoSync, $pid, $patName, $amountPaid, 'M-Pesa STK');
    } else {
        if (!isset($_SESSION['revenue_ledger'])) {
            $_SESSION['revenue_ledger'] = [];
        }
        $_SESSION['revenue_ledger'][] = [
            'receipt_no'   => 'REC-' . rand(71970, 79999),
            'patient_id'   => $pid,
            'patient_name' => $patName,
            'amount'       => $amountPaid,
            'payment_mode' => 'M-Pesa STK',
            'settled_at'   => date('H:i:s')
        ];
    }

    $receiptDest = file_exists(__DIR__ . '/receipt.php') ? 'receipt.php' : (file_exists($baseDir . '/receipt.php') ? ($baseDir === __DIR__ ? 'receipt.php' : '../receipt.php') : (file_exists(__DIR__ . '/modules/receipt.php') ? 'modules/receipt.php' : 'index.php?tab=receipt'));
    $sep = (strpos($receiptDest, '?') !== false) ? '&' : '?';
    header("Location: {$receiptDest}{$sep}patient_id={$pid}&msg=paid");
    exit;
}

require_once $baseDir . '/header.php';

$consultationFee = (float)($_SESSION['facility_settings']['consultation_fee'] ?? 500.00);
$diagnosticFee = 1200.00;
$pharmacyFee = 1550.00;
$totalDue = $consultationFee + $diagnosticFee + $pharmacyFee;
?>

<div class="space-y-6">

  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'dispensed'): ?>
    <div class="p-3.5 rounded-xl font-medium text-xs flex items-center gap-2 <?= $isDarkBlue ? 'bg-teal-950/80 border-teal-700 text-teal-200' : 'bg-teal-100 text-teal-900 border border-teal-300' ?>">
      <i class="fa-solid fa-receipt text-teal-600"></i>
      <span>Prescription dispensed. Total invoice computed. Settle via M-Pesa or Cash below.</span>
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm max-w-3xl mx-auto space-y-4 text-slate-800">
    <div class="border-b border-slate-100 pb-3 flex justify-between items-center">
      <div>
        <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-receipt text-teal-600"></i> Cashier Billing Desk &amp; Revenue POS
        </h2>
        <p class="text-xs text-slate-500">Patient: <strong><?= htmlspecialchars($selectedPatient['full_name'] ?? 'Samuel Mwangi') ?></strong> (<?= htmlspecialchars($selectedPatient['opd_number'] ?? 'OPD') ?>)</p>
      </div>
     
    </div>

    <!-- Itemized Fee Schedule -->
    <div class="space-y-2 text-xs">
      <div class="flex justify-between py-1 border-b">
        <span>General Consultation Fee (Outpatient Services)</span>
        <span class="font-mono font-bold">KES <?= number_format($consultationFee, 2) ?></span>
      </div>
      <div class="flex justify-between py-1 border-b">
        <span>Diagnostic Lab Tests (mRDT Malaria + CBC)</span>
        <span class="font-mono font-bold">KES <?= number_format($diagnosticFee, 2) ?></span>
      </div>
      <div class="flex justify-between py-1 border-b">
        <span>Pharmacy Formulary Medication (Coartem + Paracetamol + ORS)</span>
        <span class="font-mono font-bold">KES <?= number_format($pharmacyFee, 2) ?></span>
      </div>
      <div class="flex justify-between py-2 text-base font-black text-slate-900 bg-slate-50 px-3 rounded-xl border border-slate-200">
        <span>Total Settled Amount:</span>
        <span class="font-mono text-emerald-700">KES <?= number_format($totalDue, 2) ?></span>
      </div>
    </div>

    <form method="POST" action="billing.php" class="space-y-3">
      <input type="hidden" name="action" value="settle_bill">
      <input type="hidden" name="patient_id" value="<?= $activePatientId ?>">

      <div class="p-3 bg-teal-50 rounded-xl border border-teal-200 text-teal-900 text-xs flex items-center justify-between">
        <div class="flex items-center gap-2">
          <i class="fa-solid fa-mobile-screen-button text-teal-600 text-base"></i>
          <div>
            <strong class="block">Instant Payment Mode: M-Pesa STK Push</strong>
            <span class="text-[11px] text-teal-700">Till / Paybill: <strong>247247</strong> &bull; Acc: <?= htmlspecialchars($selectedPatient['opd_number'] ?? 'OPD') ?></span>
          </div>
        </div>
        <span class="px-2.5 py-1 bg-emerald-600 text-white rounded-lg font-bold text-[10px] uppercase font-mono">&check; Ready</span>
      </div>

      <button type="submit" class="w-full py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
        <i class="fa-solid fa-credit-card"></i>
        <span>Process M-Pesa / Cash Payment </span>
      </button>
    </form>
  </div>

  <!-- Live Patients Awaiting Billing Settlement -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm max-w-3xl mx-auto space-y-3">
    <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2 border-b pb-2">
      <i class="fa-solid fa-file-invoice-dollar text-teal-600"></i> Patients Awaiting Billing Settlement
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
          <?php $hasBillQueue = false; foreach ($_SESSION['patients'] ?? [] as $bp): ?>
            <?php if (($bp['current_status'] ?? '') === 'Billing_Pending'): $hasBillQueue = true; ?>
              <tr class="<?= ((int)$bp['patient_id'] === (int)$activePatientId) ? 'bg-teal-50/80 font-semibold' : '' ?>">
                <td class="p-2 font-mono text-[#06559d]"><?= htmlspecialchars($bp['opd_number']) ?></td>
                <td class="p-2 font-bold text-slate-800"><?= htmlspecialchars($bp['full_name']) ?></td>
                <td class="p-2 text-slate-600"><?= htmlspecialchars($bp['payment_scheme']) ?></td>
                <td class="p-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800"><?= htmlspecialchars($bp['current_status']) ?></span></td>
                <td class="p-2 text-right">
                  <a href="billing.php?patient_id=<?= $bp['patient_id'] ?>" class="px-2.5 py-1 bg-teal-600 hover:bg-teal-700 text-white rounded-lg font-bold text-[11px] transition">
                    Collect Payment 
                  </a>
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php if (!$hasBillQueue): ?>
            <tr><td colspan="5" class="p-3 text-center text-slate-400">No pending patient bills at the moment.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Revenue Invoices Table -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm max-w-3xl mx-auto space-y-3">
    <div class="flex items-center justify-between border-b pb-2">
      <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-money-check-dollar text-teal-600"></i> Settled Revenue Receipts Ledger
      </h3>
      <span class="text-[11px] font-mono text-emerald-700 font-bold">
        Daily Total: KES <?= number_format(array_sum(array_column($_SESSION['revenue_ledger'] ?? [], 'amount')), 2) ?>
      </span>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
            <th class="p-2 font-bold">Receipt #</th>
            <th class="p-2 font-bold">Patient Name</th>
            <th class="p-2 font-bold">Payment Mode</th>
            <th class="p-2 font-bold">Time</th>
            <th class="p-2 font-bold text-right">Amount</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
          <?php foreach ($_SESSION['revenue_ledger'] ?? [] as $rev): ?>
            <tr>
              <td class="p-2 text-[#06559d] font-bold"><?= htmlspecialchars($rev['receipt_no']) ?></td>
              <td class="p-2 font-sans font-bold text-slate-800"><?= htmlspecialchars($rev['patient_name']) ?></td>
              <td class="p-2 text-slate-600 font-sans"><?= htmlspecialchars($rev['payment_mode']) ?></td>
              <td class="p-2 text-slate-500"><?= htmlspecialchars($rev['settled_at'] ?? 'Today') ?></td>
              <td class="p-2 text-right text-emerald-700 font-bold">KES <?= number_format($rev['amount'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php require_once $baseDir . '/footer.php'; ?>
