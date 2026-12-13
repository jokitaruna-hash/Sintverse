// Tombol favorit (hati): tersimpan per akun di database (tabel favorit_user) + cookie per user.
// Saat keluar akun, favorit otomatis tersembunyi, dan muncul kembali saat login ulang.
(function () {
  var sudahLogin = false;
  var uid = 0;
  var daftarAktif = [];

  var elLogin = document.getElementById('status-login');
  if (elLogin) {
    try {
      var info = JSON.parse(elLogin.textContent);
      sudahLogin = info.login === true;
      uid = Number(info.uid || 0);
      if (Array.isArray(info.favorit)) {
        daftarAktif = info.favorit.map(Number).filter(function (n) { return n > 0; });
      }
    } catch (e) {}
  }

  var NAMA_COOKIE = sudahLogin && uid > 0 ? ('favorit_sv_u' + uid) : '';

  var sah = null;
  var elSah = document.getElementById('id-produk-valid');
  if (elSah) {
    try { sah = JSON.parse(elSah.textContent).map(Number); } catch (e) { sah = null; }
  }

  function bacaCookieUser() {
    if (!NAMA_COOKIE) { return []; }
    var m = document.cookie.match(new RegExp('(?:^|; )' + NAMA_COOKIE + '=([^;]*)'));
    if (!m || !m[1]) { return []; }
    return m[1].split('-').map(Number).filter(function (n, i, a) {
      return n > 0 && a.indexOf(n) === i;
    });
  }

  function simpanCookieUser(daftar) {
    if (!NAMA_COOKIE) { return; }
    document.cookie = NAMA_COOKIE + '=' + daftar.join('-') + '; path=/; max-age=31536000; SameSite=Lax';
  }

  function baca() {
    if (!sudahLogin || uid <= 0) { return []; }
    var sumber = daftarAktif.length > 0 ? daftarAktif : bacaCookieUser();
    if (sah) { sumber = sumber.filter(function (n) { return sah.indexOf(n) !== -1; }); }
    return sumber;
  }

  function perbaruiBadge() {
    var badge = document.getElementById('badge-favorit');
    if (!badge) { return; }
    var n = baca().length;
    badge.textContent = n;
    badge.style.display = n > 0 ? '' : 'none';
  }

  function tandai() {
    var daftar = baca();
    document.querySelectorAll('.wish[data-id]').forEach(function (t) {
      var aktif = daftar.indexOf(Number(t.getAttribute('data-id'))) !== -1;
      t.setAttribute('aria-pressed', aktif ? 'true' : 'false');
      t.setAttribute('aria-label', aktif ? 'Hapus dari favorit' : 'Tambah ke favorit');
    });
    perbaruiBadge();
  }

  function hapusKartuDiFavorit(tombol) {
    var grid = document.getElementById('grid-favorit');
    var kartu = tombol.closest('.card');
    if (!grid || !kartu || !grid.contains(kartu)) { return; }
    kartu.remove();
    var sisa = grid.querySelectorAll('.card').length;
    var jumlah = document.getElementById('jumlah-favorit');
    if (jumlah) { jumlah.textContent = sisa; }
    var kosong = document.getElementById('favorit-kosong');
    if (kosong && sisa === 0) { kosong.hidden = false; }
    var formHapusSemua = document.getElementById('form-hapus-semua-favorit');
    if (formHapusSemua && sisa === 0) { formHapusSemua.hidden = true; }
  }

  var formHapusSemua = document.getElementById('form-hapus-semua-favorit');
  if (formHapusSemua) {
    formHapusSemua.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!confirm('Yakin ingin menghapus semua produk dari daftar favorit?')) { return; }
      daftarAktif = [];
      simpanCookieUser([]);
      tandai();
      var grid = document.getElementById('grid-favorit');
      if (grid) { grid.innerHTML = ''; }
      var jumlah = document.getElementById('jumlah-favorit');
      if (jumlah) { jumlah.textContent = '0'; }
      var kosong = document.getElementById('favorit-kosong');
      if (kosong) { kosong.hidden = false; }
      formHapusSemua.hidden = true;

      var fd = new FormData();
      fd.append('aksi', 'hapus_semua');
      fetch('favorit_aksi.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      }).catch(function () {});
    });
  }

  function sinkronServer(id, aksi) {
    var fd = new FormData();
    fd.append('id', String(id));
    fd.append('aksi', aksi);
    fetch('favorit_aksi.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    }).then(function (r) {
      return r.ok ? r.json() : null;
    }).then(function (res) {
      if (res && res.ok && Array.isArray(res.daftar)) {
        daftarAktif = res.daftar.map(Number);
        simpanCookieUser(daftarAktif);
        tandai();
      }
    }).catch(function () {});
  }

  document.addEventListener('click', function (e) {
    var tombol = e.target.closest ? e.target.closest('.wish') : null;
    if (!tombol) { return; }
    e.preventDefault();

    if (!sudahLogin) {
      window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
      return;
    }

    var id = Number(tombol.getAttribute('data-id'));
    var aktif = tombol.getAttribute('aria-pressed') === 'true';

    if (id > 0) {
      var daftar = baca().filter(function (n) { return n !== id; });
      var aksi = aktif ? 'hapus' : 'tambah';
      if (!aktif) { daftar.push(id); }
      daftarAktif = daftar;
      simpanCookieUser(daftar);
      tandai();
      if (aktif) { hapusKartuDiFavorit(tombol); }
      sinkronServer(id, aksi);
    } else {
      tombol.setAttribute('aria-pressed', aktif ? 'false' : 'true');
    }
  });

  if (sudahLogin && daftarAktif.length > 0) {
    simpanCookieUser(daftarAktif);
  }
  tandai();
  window.addEventListener('pageshow', tandai);
  document.addEventListener('sintverse:perbarui', tandai);
  window.addEventListener('focus', tandai);
})();


// ---------- Toggle Tema Light / Dark Mode Global (di samping keranjang) ----------
(function () {
  var KUNCI = 'sintverse_tema';
  var btn = document.getElementById('btn-tema');

  function bacaTema() {
    try { return localStorage.getItem(KUNCI) === 'dark' ? 'dark' : 'light'; }
    catch (e) { return 'light'; }
  }

  function terapkan(tema) {
    var gelap = tema === 'dark';
    document.body.classList.toggle('tema-gelap', gelap);
    if (btn) {
      btn.setAttribute('aria-pressed', gelap ? 'true' : 'false');
      var label = gelap ? 'Ganti ke Light Mode' : 'Ganti ke Dark Mode';
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
    }
  }

  terapkan(bacaTema());

  if (btn) {
    btn.addEventListener('click', function () {
      var baru = document.body.classList.contains('tema-gelap') ? 'light' : 'dark';
      try { localStorage.setItem(KUNCI, baru); } catch (e) {}
      terapkan(baru);
    });
  }

  window.addEventListener('storage', function (e) {
    if (e.key === KUNCI) { terapkan(bacaTema()); }
  });
})();
