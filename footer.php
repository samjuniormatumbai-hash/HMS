    </section>
  </main>

  <!-- FOOTER -->
  <footer class="bg-slate-900 text-slate-400 py-3 px-5 text-center text-xs border-t border-slate-800 no-print mt-auto">
    <span>AfyaSmart IHMS  &bull; Your Health, Our Priority </span>
  </footer>

  <!-- MEDICAL PRINT ENGINE & CLIENT SCRIPTS -->
  <script>
    /**
     * Bulletproof Thermal & A4 Receipt Print Engine
     * Uses invisible isolated iframe to completely bypass Chromium flex/overflow clipping.
     * Guaranteed to render receipt details on Microsoft Edge, Google Chrome, Firefox, and Windows Print Spooler.
     */
    function printReceipt() {
      var receiptEl = document.getElementById('printableReceipt');
      if (!receiptEl) {
        window.print();
        return;
      }

      // 1. Remove existing print frame if present
      var oldFrame = document.getElementById('__afyasmart_print_frame__');
      if (oldFrame) {
        oldFrame.parentNode.removeChild(oldFrame);
      }

      // 2. Create invisible iframe
      var iframe = document.createElement('iframe');
      iframe.id = '__afyasmart_print_frame__';
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      iframe.style.visibility = 'hidden';
      document.body.appendChild(iframe);

      // 3. Clone receipt element and strip interactive buttons
      var clone = receiptEl.cloneNode(true);
      var noPrintEls = clone.querySelectorAll('.no-print');
      for (var i = 0; i < noPrintEls.length; i++) {
        noPrintEls[i].remove();
      }

      // 4. Construct clean document in the iframe
      var doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><head><title>Official Medical Receipt</title>');
      doc.write('<style>');
      doc.write('@page { size: auto; margin: 6mm; }');
      doc.write('html, body { margin: 0; padding: 12px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #ffffff !important; color: #000000 !important; font-size: 13px; }');
      doc.write('.receipt-box { max-width: 400px; margin: 0 auto; border: 2px dashed #000000; padding: 20px; border-radius: 8px; background: #ffffff; }');
      doc.write('.text-center { text-align: center; }');
      doc.write('.uppercase { text-transform: uppercase; }');
      doc.write('.font-bold { font-weight: bold; }');
      doc.write('.font-black { font-weight: 900; }');
      doc.write('.font-mono { font-family: "Courier New", Courier, monospace; }');
      doc.write('.flex { display: flex; }');
      doc.write('.justify-between { justify-content: space-between; }');
      doc.write('.border-b { border-bottom: 1px dashed #666; padding-bottom: 8px; margin-bottom: 8px; }');
      doc.write('.border-t { border-top: 1px dashed #666; padding-top: 8px; margin-top: 8px; }');
      doc.write('.space-y-1 > * + * { margin-top: 4px; }');
      doc.write('.space-y-3 > * + * { margin-top: 10px; }');
      doc.write('.bg-slate-100 { background: #f1f5f9; padding: 6px; border-radius: 4px; border: 1px solid #cbd5e1; }');
      doc.write('.text-emerald-700 { color: #047857 !important; font-weight: bold; }');
      doc.write('.text-slate-400 { color: #64748b; }');
      doc.write('.text-slate-500 { color: #475569; }');
      doc.write('.text-slate-800, .text-slate-900 { color: #000000; }');
      doc.write('</style></head><body>');
      doc.write('<div class="receipt-box">' + clone.innerHTML + '</div>');
      doc.write('</body></html>');
      doc.close();

      // 5. Trigger print from iframe
      setTimeout(function() {
        try {
          iframe.contentWindow.focus();
          iframe.contentWindow.print();
        } catch (e) {
          window.print();
        }
      }, 250);
    }

    function printInNewWindow() {
      var receiptEl = document.getElementById('printableReceipt');
      if (!receiptEl) {
        window.open('receipt_print.php', '_blank');
        return;
      }

      var clone = receiptEl.cloneNode(true);
      var noPrintEls = clone.querySelectorAll('.no-print');
      for (var i = 0; i < noPrintEls.length; i++) {
        noPrintEls[i].remove();
      }

      var win = window.open('', '_blank', 'width=480,height=720,toolbar=0,menubar=0,scrollbars=1');
      if (!win) {
        window.location.href = 'receipt_print.php';
        return;
      }

      var doc = win.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><head><title>AfyaSmart Medical Receipt</title>');
      doc.write('<style>');
      doc.write('body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; background: #f8fafc; color: #1e293b; padding: 24px; margin: 0; }');
      doc.write('.font-mono { font-family: monospace; }');
      doc.write('.receipt-card { max-width: 400px; margin: 0 auto; border: 2px dashed #000; padding: 20px; border-radius: 8px; font-size: 13px; background: #fff; }');
      doc.write('.text-center { text-align: center; }');
      doc.write('.uppercase { text-transform: uppercase; }');
      doc.write('.font-bold { font-weight: bold; }');
      doc.write('.font-black { font-weight: 900; }');
      doc.write('.flex { display: flex; }');
      doc.write('.justify-between { justify-content: space-between; }');
      doc.write('.border-b { border-bottom: 1px dashed #cbd5e1; padding-bottom: 8px; margin-bottom: 8px; }');
      doc.write('.border-t { border-top: 1px dashed #cbd5e1; padding-top: 8px; margin-top: 8px; }');
      doc.write('.space-y-1 > * + * { margin-top: 5px; }');
      doc.write('.space-y-3 > * + * { margin-top: 12px; }');
      doc.write('.text-emerald-700 { color: #047857; font-weight: bold; }');
      doc.write('.text-slate-400 { color: #64748b; }');
      doc.write('.text-slate-500 { color: #475569; }');
      doc.write('.text-slate-800, .text-slate-900 { color: #0f172a; }');
      doc.write('.bg-slate-100 { background: #f1f5f9; border: 1px solid #cbd5e1; }');
      doc.write('.p-1 { padding: 4px; }');
      doc.write('.rounded { border-radius: 4px; }');
      doc.write('.print-action { text-align: center; margin-top: 20px; }');
      doc.write('.btn { background: #06559d; color: white; border: none; padding: 10px 20px; font-weight: bold; border-radius: 8px; cursor: pointer; font-size: 13px; }');
      doc.write('@media print { body { background: #fff; padding: 0; } .receipt-card { border: 2px dashed #000; max-width: 100%; margin: 0; } .print-action { display: none !important; } }');
      doc.write('</style></head><body>');
      doc.write('<div class="receipt-card">' + clone.innerHTML + '</div>');
      doc.write('<div class="print-action"><button class="btn" onclick="window.print()">Print Receipt</button></div>');
      doc.write('</body></html>');
      doc.close();
      win.focus();
      setTimeout(function() {
        win.print();
      }, 300);
    }

    // Real-Time Cross-Department Live Queue Sync (Polls every 3s without interrupting active typing)
    (function() {
      var initialVersion = window.__IHMS_LIVE_VERSION;
      if (!initialVersion) return;
      var bannerShown = false;

      function isUserTyping() {
        var el = document.activeElement;
        if (!el) return false;
        var tag = (el.tagName || '').toUpperCase();
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
      }

      function showSyncBanner() {
        if (bannerShown) return;
        bannerShown = true;
        var bar = document.createElement('div');
        bar.className = 'no-print fixed bottom-4 right-4 z-50 bg-emerald-700 text-white px-4 py-2.5 rounded-xl shadow-xl text-xs font-bold flex items-center gap-3 cursor-pointer border border-emerald-400';
        bar.innerHTML = '<i class="fa-solid fa-arrows-rotate fa-spin"></i><span>New patient update from another workstation — Click to refresh</span>';
        bar.onclick = function() { window.location.reload(); };
        document.body.appendChild(bar);
      }

      setInterval(function() {
        if (document.hidden) return;
        var sep = window.location.search ? '&' : '?';
        fetch(window.location.pathname + window.location.search + sep + 'ajax_sync=1', {
          credentials: 'same-origin',
          cache: 'no-store'
        })
          .then(function(r) { return r.ok ? r.json() : null; })
          .then(function(data) {
            if (!data || !data.version || data.version === initialVersion) return;
            if (!isUserTyping()) {
              window.location.reload();
            } else {
              initialVersion = data.version;
              showSyncBanner();
            }
          })
          .catch(function() {});
      }, 3000);
    })();
  </script>

</body>
</html>
