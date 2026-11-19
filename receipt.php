<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseDir = file_exists(__DIR__ . '/header.php') ? __DIR__ : (file_exists(dirname(__DIR__) . '/header.php') ? dirname(__DIR__) : __DIR__);
require_once $baseDir . '/header.php';

$consultationFee = (float)($_SESSION['facility_settings']['consultation_fee'] ?? 500.00);
$diagnosticFee = 1200.00;
$pharmacyFee = 1550.00;
$totalPaid = $consultationFee + 2750.00;
$receiptNo = 'REC-' . rand(71900, 79999);
?>

<div class="space-y-6">

  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'paid'): ?>
    <div class="no-print p-3.5 rounded-xl font-medium text-xs flex items-center gap-2 <?= $isDarkBlue ? 'bg-emerald-950/80 border-emerald-700 text-emerald-200' : 'bg-emerald-100 text-emerald-900 border border-emerald-300' ?>">
      <i class="fa-solid fa-circle-check text-emerald-500"></i>
      <span>Payment settled via M-Pesa STK. Official medical receipt generated below.</span>
    </div>
  <?php endif; ?>

  <!-- OFFICIAL RECEIPT (Thermal 80mm & A4 Optimized) -->
  <div class="max-w-md mx-auto bg-white p-6 rounded-2xl border border-slate-200 shadow-md text-xs space-y-3 text-slate-800" id="printableReceipt">
    
    <div class="text-center border-b border-dashed border-slate-400 pb-3">
      <h3 class="font-black text-base uppercase text-slate-900"><?= htmlspecialchars($_SESSION['facility_settings']['hospital_name']) ?></h3>
      <?php if (!empty($_SESSION['facility_settings']['moh_code'])): ?>
        <p class="text-[10px] text-slate-500 font-mono">MOH Code: <?= htmlspecialchars($_SESSION['facility_settings']['moh_code']) ?></p>
      <?php endif; ?>
      <div class="mt-1 font-mono text-[10px] bg-slate-100 p-1 rounded font-bold text-slate-800">OFFICIAL MEDICAL RECEIPT #<?= $receiptNo ?></div>
    </div>

    <div class="space-y-1">
      <div class="flex justify-between">
        <span>Patient:</span>
        <strong class="text-slate-900"><?= htmlspecialchars($selectedPatient['full_name'] ?? 'Samuel Mwangi') ?></strong>
      </div>
      <div class="flex justify-between">
        <span>OPD Number:</span>
        <span class="font-mono"><?= htmlspecialchars($selectedPatient['opd_number'] ?? 'OPD-2025-019') ?></span>
      </div>
      <div class="flex justify-between">
        <span>Payment Scheme:</span>
        <span class="font-bold text-slate-700"><?= htmlspecialchars($selectedPatient['payment_scheme'] ?? 'Cash') ?></span>
      </div>
      <div class="flex justify-between">
        <span>Payment Mode:</span>
        <span class="font-bold text-emerald-700 font-mono">M-Pesa STK (Settled)</span>
      </div>
    </div>

    <div class="border-t border-b border-dashed border-slate-300 py-2 space-y-1 font-mono">
      <div class="flex justify-between">
        <span>General Consultation:</span>
        <span>KES <?= number_format($consultationFee, 2) ?></span>
      </div>
      <div class="flex justify-between">
        <span>Diagnostics &amp; Meds:</span>
        <span>KES 2,750.00</span>
      </div>
      <div class="flex justify-between font-black text-sm pt-1 border-t text-slate-900">
        <span>TOTAL PAID:</span>
        <span>KES <?= number_format($totalPaid, 2) ?></span>
      </div>
    </div>

    <div class="text-center pt-1 text-[10px] text-slate-400">
      <p class="font-bold text-emerald-700">&check; PAID &amp; CLEARED</p>
      <p>AfyaSmart IHMS </p>
    </div>

    <!-- Print & Navigation Action Bar -->
    <div class="no-print pt-3 flex flex-wrap gap-2">
      <button type="button" onclick="printReceipt()" class="flex-1 min-w-[130px] py-2.5 bg-[#06559d] hover:bg-[#05437d] text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer">
        <i class="fa-solid fa-print"></i>
        <span>Print Receipt</span>
      </button>
      <?php if (file_exists(__DIR__ . '/receipt_print.php')): ?>
        <a href="receipt_print.php?patient_id=<?= $activePatientId ?>" target="_blank" class="py-2.5 px-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center gap-1.5 cursor-pointer" title="Open standalone printable page with auto-print">
          <i class="fa-solid fa-arrow-up-right-from-square"></i>
          <span>Clean Print Tab</span>
        </a>
      <?php else: ?>
        <button type="button" onclick="printInNewWindow()" class="py-2.5 px-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center gap-1.5 cursor-pointer" title="Open clean printable receipt window">
          <i class="fa-solid fa-arrow-up-right-from-square"></i>
          <span>Clean Print Tab</span>
        </button>
      <?php endif; ?>
      <a href="<?= ihms_url($homePageForUser ?? 'dashboard.php', $currentUser['role'] === 'admin' ? 'dashboard' : 'billing') ?>" class="py-2.5 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition flex items-center justify-center">
        Home Workstation
      </a>
    </div>

  </div>

</div>

<?php require_once $baseDir . '/footer.php'; ?>
