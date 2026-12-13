// ===== Halaman pesanan: tombol "Salin nomor" rekening =====
(function () {
  document.querySelectorAll('[data-salin]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      var teks = tombol.getAttribute('data-salin') || '';
      var awal = tombol.textContent;

      function selesai(ok) {
        tombol.textContent = ok ? 'Tersalin' : 'Salin manual ya';
        setTimeout(function () { tombol.textContent = awal; }, 2000);
      }

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(teks).then(function () { selesai(true); }, function () { selesai(false); });
        return;
      }
      // Cadangan untuk browser lama
      var area = document.createElement('textarea');
      area.value = teks;
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.appendChild(area);
      area.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      document.body.removeChild(area);
      selesai(ok);
    });
  });
})();

// ===== Hitung mundur batas waktu pembayaran (30 menit) & auto-batal =====
(function () {
  var kotak = document.querySelectorAll('[data-countdown]');
  if (!kotak.length) { return; }

  kotak.forEach(function (el) {
    var sisa = parseInt(el.getAttribute('data-countdown'), 10);
    if (isNaN(sisa)) { return; }
    var tampilan = el.querySelector('.ly-timer-angka') || el;

    function formatWaktu(detik) {
      var m = Math.floor(detik / 60);
      var s = detik % 60;
      return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }

    function perbarui() {
      if (sisa <= 0) {
        tampilan.textContent = '00:00';
        el.classList.add('habis');
        var tombolKirim = document.querySelector('form.ly-form button[type="submit"]');
        if (tombolKirim) {
          tombolKirim.disabled = true;
          tombolKirim.textContent = 'WAKTU HABIS - MEMBATALKAN...';
        }
        setTimeout(function () { window.location.reload(); }, 1200);
        return false;
      }
      tampilan.textContent = formatWaktu(sisa);
      if (sisa <= 300) { el.classList.add('mendesak'); }
      return true;
    }

    if (perbarui()) {
      var interval = setInterval(function () {
        sisa -= 1;
        if (!perbarui()) { clearInterval(interval); }
      }, 1000);
    }
  });
})();
