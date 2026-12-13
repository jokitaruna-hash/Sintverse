// ===== Percakapan CS: balasan baru muncul sendiri tanpa memuat ulang halaman =====
(function () {
  var kotak = document.getElementById('daftar-pesan');
  if (!kotak || kotak.getAttribute('data-aktif') !== '1') { return; }

  function dekatBawah() {
    return window.innerHeight + window.scrollY >= document.body.offsetHeight - 140;
  }

  function perbarui() {
    if (document.hidden) { return; }
    fetch(window.location.href, {
      headers: { 'X-Requested-With': 'fetch' },
      credentials: 'same-origin'
    }).then(function (r) {
      return r.ok ? r.text() : null;
    }).then(function (html) {
      if (html === null) { return; }
      var baru = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html').body.firstChild;
      // Ganti isi hanya kalau jumlah pesan berubah (hindari berkedip)
      if (baru.querySelectorAll('.gelembung').length === kotak.querySelectorAll('.gelembung').length) { return; }
      var turun = dekatBawah();
      kotak.innerHTML = html;
      if (turun) { window.scrollTo(0, document.body.scrollHeight); }
    }).catch(function () { /* abaikan, coba lagi nanti */ });
  }

  setInterval(perbarui, 8000);
})();
