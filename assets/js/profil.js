// ===== Halaman Profil User: Tab, Skeleton, Validasi, Tema, Toast, Modal =====
(function () {
  var root = document.getElementById('prf-root');
  if (!root) { return; }

  // ---------- 1. Toast Notifikasi ----------
  var toastEl   = document.getElementById('prf-toast');
  var toastTeks = toastEl ? toastEl.querySelector('.prf-toast-teks') : null;
  var toastTimer = null;

  function tampilkanToast(pesan, tipe) {
    if (!toastEl || !toastTeks || !pesan) { return; }
    toastTeks.textContent = pesan;
    toastEl.className = 'prf-toast tampil ' + (tipe === 'error' ? 'error' : 'sukses');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toastEl.classList.remove('tampil');
    }, 3600);
  }

  if (toastEl) {
    var tutupToast = toastEl.querySelector('.prf-toast-tutup');
    if (tutupToast) {
      tutupToast.addEventListener('click', function () {
        toastEl.classList.remove('tampil');
      });
    }
    var pesanAwal = toastEl.getAttribute('data-pesan') || '';
    if (pesanAwal) {
      tampilkanToast(pesanAwal, toastEl.getAttribute('data-tipe') || 'sukses');
    }
  }

  // ---------- 3. Navigasi Tab + Skeleton Loading ----------
  var tabs     = document.querySelectorAll('.prf-tab[data-tab]');
  var panels   = document.querySelectorAll('.prf-panel');
  var skeleton = document.getElementById('prf-skeleton');
  var kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var tabTimer = null;

  function bukaTab(namaTab, denganSkeleton) {
    tabs.forEach(function (t) {
      var aktif = t.getAttribute('data-tab') === namaTab;
      t.classList.toggle('aktif', aktif);
      t.setAttribute('aria-selected', aktif ? 'true' : 'false');
    });

    clearTimeout(tabTimer);
    if (denganSkeleton && skeleton && !kurangiGerak) {
      panels.forEach(function (p) { p.hidden = true; p.classList.remove('aktif'); });
      skeleton.hidden = false;
      tabTimer = setTimeout(function () {
        skeleton.hidden = true;
        var target = document.getElementById('panel-' + namaTab);
        if (target) { target.hidden = false; target.classList.add('aktif'); }
      }, 220);
    } else {
      if (skeleton) { skeleton.hidden = true; }
      panels.forEach(function (p) {
        var cocok = p.id === 'panel-' + namaTab;
        p.hidden = !cocok;
        p.classList.toggle('aktif', cocok);
      });
    }

    if (window.history && window.history.replaceState) {
      var url = new URL(window.location.href);
      url.searchParams.set('tab', namaTab);
      window.history.replaceState({}, '', url.toString());
    }
  }

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      bukaTab(btn.getAttribute('data-tab'), true);
    });
  });

  // Tombol "Edit Profil" -> arahkan ke tab Informasi Pribadi & fokus input Nama
  var btnEdit = document.getElementById('btn-edit-profil');
  if (btnEdit) {
    btnEdit.addEventListener('click', function () {
      bukaTab('pribadi', false);
      var fNama = document.getElementById('f-nama');
      if (fNama) {
        fNama.scrollIntoView({ behavior: 'smooth', block: 'center' });
        fNama.focus();
      }
    });
  }

  // Tombol "Bagikan Profil" -> salin tautan/handle
  var btnBagikan = document.getElementById('btn-bagikan-profil');
  if (btnBagikan) {
    btnBagikan.addEventListener('click', function () {
      var handle = btnBagikan.getAttribute('data-handle') || '';
      var nama   = btnBagikan.getAttribute('data-nama') || 'Profil Sintverse';
      var teks   = nama + ' (' + handle + ') - ' + window.location.origin + window.location.pathname;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(teks).then(function () {
          tampilkanToast('Tautan profil ' + handle + ' berhasil disalin!', 'sukses');
        });
      } else {
        tampilkanToast('Profil: ' + handle, 'sukses');
      }
    });
  }

  // ---------- 4. Upload Avatar Instant Preview + Submit ----------
  var inputAvatar = document.getElementById('input-avatar');
  var formAvatar  = document.getElementById('form-avatar');
  if (inputAvatar && formAvatar) {
    inputAvatar.addEventListener('change', function () {
      var file = inputAvatar.files && inputAvatar.files[0];
      if (!file) { return; }
      if (file.size > 2 * 1024 * 1024) {
        tampilkanToast('Ukuran foto maksimal 2 MB.', 'error');
        inputAvatar.value = '';
        return;
      }
      var preview = document.getElementById('prf-avatar-preview');
      var placeholder = document.getElementById('prf-avatar-placeholder');
      if (preview) {
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
      }
      if (placeholder) { placeholder.hidden = true; }
      formAvatar.submit();
    });
  }

  // ---------- 5. Hitung karakter Bio & Validasi Form ----------
  var fBio = document.getElementById('f-bio');
  var bioHitung = document.getElementById('bio-hitung');
  if (fBio && bioHitung) {
    fBio.addEventListener('input', function () {
      bioHitung.textContent = String(fBio.value.length);
    });
  }

  function setErr(nama, pesan) {
    var el = document.querySelector('[data-err="' + nama + '"]');
    if (el) { el.textContent = pesan || ''; }
  }

  var formInfo = document.getElementById('form-info');
  if (formInfo) {
    formInfo.addEventListener('submit', function (e) {
      var valid = true;
      var nama  = document.getElementById('f-nama').value.trim();
      var uname = document.getElementById('f-username').value.trim();
      var email = document.getElementById('f-email').value.trim();
      var telp  = document.getElementById('f-telepon').value.trim();

      setErr('nama', ''); setErr('username', ''); setErr('email', ''); setErr('telepon', '');

      if (nama.length < 2) {
        setErr('nama', 'Nama lengkap minimal 2 karakter.');
        valid = false;
      }
      if (uname !== '' && !/^[a-zA-Z0-9._]{3,30}$/.test(uname)) {
        setErr('username', 'Gunakan 3–30 huruf, angka, titik, atau garis bawah.');
        valid = false;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        setErr('email', 'Masukkan alamat email yang valid.');
        valid = false;
      }
      if (telp !== '' && !/^[0-9+\-\s()]{8,25}$/.test(telp)) {
        setErr('telepon', 'Format nomor telepon tidak valid.');
        valid = false;
      }
      if (!valid) {
        e.preventDefault();
        tampilkanToast('Periksa kembali isian formulir yang ditandai merah.', 'error');
      }
    });
  }

  var formPass = document.getElementById('form-password');
  if (formPass) {
    formPass.addEventListener('submit', function (e) {
      var valid = true;
      var lama = document.getElementById('p-lama').value;
      var baru = document.getElementById('p-baru').value;
      var konf = document.getElementById('p-konf').value;

      setErr('password_lama', ''); setErr('password_baru', ''); setErr('konfirmasi_password', '');

      if (!lama) { setErr('password_lama', 'Kata sandi saat ini wajib diisi.'); valid = false; }
      if (baru.length < 6) { setErr('password_baru', 'Kata sandi baru minimal 6 karakter.'); valid = false; }
      if (baru !== konf) { setErr('konfirmasi_password', 'Konfirmasi kata sandi tidak cocok.'); valid = false; }

      if (!valid) {
        e.preventDefault();
        tampilkanToast('Periksa kembali kolom kata sandi.', 'error');
      }
    });
  }

  // ---------- 6. Keluarkan Perangkat Lain (UI) ----------
  document.querySelectorAll('.btn-keluar-dev').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var li = btn.closest('.prf-perangkat-item');
      if (li) { li.remove(); }
      tampilkanToast('Sesi perangkat tersebut telah dikeluarkan.', 'sukses');
    });
  });

  // ---------- 7. Modal Konfirmasi Hapus Akun ----------
  var modalHapus = document.getElementById('modal-hapus');
  var btnBuka    = document.getElementById('btn-buka-hapus');
  var btnTutup   = document.getElementById('btn-tutup-hapus');
  var btnBatal   = document.getElementById('btn-batal-hapus');

  function tutupModal() {
    if (modalHapus) { modalHapus.hidden = true; }
  }
  if (btnBuka && modalHapus) {
    btnBuka.addEventListener('click', function () {
      modalHapus.hidden = false;
      var inp = document.getElementById('konf-hapus');
      if (inp) { inp.focus(); }
    });
  }
  if (btnTutup) { btnTutup.addEventListener('click', tutupModal); }
  if (btnBatal) { btnBatal.addEventListener('click', tutupModal); }
  if (modalHapus) {
    modalHapus.addEventListener('click', function (e) {
      if (e.target === modalHapus) { tutupModal(); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modalHapus.hidden) { tutupModal(); }
    });
  }
})();
