// ===== Beranda Sintverse: slider banner, hitung mundur, tab katalog =====
(function () {

  // ---------- 1. Slider banner ----------
  var hero = document.querySelector('.hero');
  if (hero) {
    var track  = document.getElementById('hero-track');
    var slides = hero.querySelectorAll('.slide');
    var titikBox = document.getElementById('hero-titik');
    var tombolJeda = document.getElementById('hero-jeda');
    var index = 0, timer = null, dijeda = false;
    var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var titik = [];
    if (titikBox) {
      slides.forEach(function (_, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.setAttribute('aria-label', 'Ke slide ' + (i + 1));
        b.addEventListener('click', function () { tampil(i); });
        titikBox.appendChild(b);
        titik.push(b);
      });
    }

    function tampil(n) {
      index = (n + slides.length) % slides.length;
      slides.forEach(function (s, i) { s.classList.toggle('aktif', i === index); });
      titik.forEach(function (t, i) {
        if (i === index) { t.setAttribute('aria-current', 'true'); } else { t.removeAttribute('aria-current'); }
      });
    }
    function mulai() {
      if (kurangiGerak || dijeda || timer) { return; }
      timer = setInterval(function () { tampil(index + 1); }, 5000);
      track.setAttribute('aria-live', 'off');
    }
    function henti() {
      clearInterval(timer);
      timer = null;
      track.setAttribute('aria-live', 'polite');
    }

    document.getElementById('hero-prev').addEventListener('click', function () { tampil(index - 1); });
    document.getElementById('hero-next').addEventListener('click', function () { tampil(index + 1); });

    if (tombolJeda) {
      tombolJeda.addEventListener('click', function () {
        dijeda = !dijeda;
        tombolJeda.textContent = dijeda ? 'Putar' : 'Jeda';
        tombolJeda.setAttribute('aria-label', dijeda ? 'Putar slide otomatis' : 'Jeda slide otomatis');
        if (dijeda) { henti(); } else { mulai(); }
      });
    }
    hero.addEventListener('mouseenter', henti);
    hero.addEventListener('mouseleave', mulai);
    hero.addEventListener('focusin', henti);
    hero.addEventListener('focusout', mulai);

    tampil(0);
    if (kurangiGerak) {
      if (tombolJeda) { tombolJeda.hidden = true; }
      track.setAttribute('aria-live', 'polite');
    } else {
      mulai();
    }
  }


  // Klik kupon 12.12 untuk menyalin kode promo
  document.querySelectorAll('.kode.tiket[data-kode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var kode = btn.getAttribute('data-kode');
      var label = btn.querySelector('span');
      if (!kode || !label) { return; }
      function selesai() {
        var asli = label.textContent;
        label.textContent = 'TERSALIN!';
        btn.classList.add('tersalin');
        setTimeout(function () {
          label.textContent = asli;
          btn.classList.remove('tersalin');
        }, 1500);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(kode).then(selesai);
      } else {
        var area = document.createElement('textarea');
        area.value = kode;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        try { document.execCommand('copy'); selesai(); } catch (e) {}
        document.body.removeChild(area);
      }
    });
  });

  // ---------- 2. Hitung mundur flash sale (sampai tengah malam) ----------
  var elJam = document.getElementById('jam');
  if (elJam) {
    var elMenit = document.getElementById('menit');
    var elDetik = document.getElementById('detik');
    var dua = function (n) { return (n < 10 ? '0' : '') + n; };

    var hitung = function () {
      var sekarang = new Date();
      var akhir = new Date(sekarang);
      akhir.setHours(24, 0, 0, 0);               // tengah malam berikutnya
      var sisa = Math.max(0, Math.floor((akhir - sekarang) / 1000));
      elJam.textContent   = dua(Math.floor(sisa / 3600));
      elMenit.textContent = dua(Math.floor((sisa % 3600) / 60));
      elDetik.textContent = dua(sisa % 60);
    };
    hitung();
    setInterval(hitung, 1000);
  }

  // ---------- 3. Tab katalog (tanpa reload) ----------
  var pilihan = document.querySelectorAll('.pil[data-filter]');
  var item    = document.querySelectorAll('#grid-katalog .item');
  if (pilihan.length && item.length) {
    var status = document.getElementById('status-katalog');
    var kosong = document.getElementById('kosong-katalog');

    function cocok(el, filter) {
      var untuk  = el.getAttribute('data-untuk');
      var diskon = parseInt(el.getAttribute('data-diskon'), 10) || 0;
      if (filter === 'semua')  { return true; }
      if (filter === 'anak')   { return untuk === 'anak'; }
      return untuk === filter || untuk === 'unisex';   // pria / wanita ikut produk unisex
    }

    pilihan.forEach(function (p) {
      p.addEventListener('click', function () {
        var filter = p.getAttribute('data-filter');
        var jumlah = 0;

        pilihan.forEach(function (x) { x.setAttribute('aria-pressed', x === p ? 'true' : 'false'); });
        item.forEach(function (el) {
          var tampil = cocok(el, filter);
          el.hidden = !tampil;
          if (tampil) { jumlah++; }
        });
        status.textContent = jumlah + ' produk';
        kosong.hidden = jumlah !== 0;
      });
    });
  }

  // ---------- 4. Flash sale: bisa digeser manual + jalan sendiri pelan ----------
  // Cara menggeser: roda/trackpad (horizontal), seret dengan mouse, geser dengan jari,
  // tombol panah kiri-kanan, atau tombol panah di keyboard. Saat kamu menyentuhnya,
  // gerak otomatis berhenti, lalu lanjut lagi beberapa detik setelah kamu selesai.
  var fs = document.querySelector('.fs-scroll');
  if (fs && fs.querySelector('.fs-card')) {
    var kecepatan   = 40;     // piksel per detik untuk gerak otomatis
    var jedaSetelah = 3000;   // milidetik berhenti setelah kamu menggeser sendiri
    var kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var asli = Array.prototype.slice.call(fs.querySelectorAll('.fs-card'));
    var csFs = getComputedStyle(fs);
    var gap  = parseFloat(csFs.columnGap) || parseFloat(csFs.gap) || 0;
    var W    = asli.reduce(function (s, k) { return s + k.offsetWidth + gap; }, 0);   // lebar satu putaran

    fs.classList.add('jalan');   // matikan scroll-snap supaya gerakan halus

    // Salinan kartu: satu putaran di kiri dan beberapa di kanan, supaya bisa berputar tanpa ujung
    function salin(k) {
      var c = k.cloneNode(true);
      c.setAttribute('aria-hidden', 'true');
      c.querySelectorAll('a, button').forEach(function (el) { el.tabIndex = -1; });
      c.querySelectorAll('img').forEach(function (im) { im.draggable = false; });
      return c;
    }
    var jumlahKanan = Math.ceil(Math.max(window.screen.width, fs.clientWidth) / Math.max(W, 1));
    var kiri = document.createDocumentFragment();
    asli.forEach(function (k) { kiri.appendChild(salin(k)); });
    fs.insertBefore(kiri, asli[0]);
    for (var n = 0; n < jumlahKanan; n++) {
      asli.forEach(function (k) { fs.appendChild(salin(k)); });
    }
    asli.forEach(function (k) { k.querySelectorAll('img').forEach(function (im) { im.draggable = false; }); });
    document.dispatchEvent(new Event('sintverse:perbarui'));   // beri tahu skrip favorit ada kartu baru

    // Tombol panah kiri-kanan
    var bungkus = document.createElement('div');
    bungkus.className = 'fs-wrap';
    fs.parentNode.insertBefore(bungkus, fs);
    bungkus.appendChild(fs);
    function buatPanah(arah, label, simbol) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'fs-panah ' + arah;
      b.setAttribute('aria-label', label);
      b.textContent = simbol;
      bungkus.appendChild(b);
      return b;
    }
    var tombolKiri  = buatPanah('kiri',  'Geser flash sale ke kiri',  '\u2039');
    var tombolKanan = buatPanah('kanan', 'Geser flash sale ke kanan', '\u203A');

    // pos = posisi gulir dalam angka desimal (browser membulatkan scrollLeft)
    var pos = W;
    fs.scrollLeft = pos;
    var hover = false, fokus = false, seret = false, sentuh = false, beranimasi = false, jedaSampai = 0;

    // Jaga posisi tetap di antara satu putaran asli agar terasa tanpa ujung
    function normal() {
      var geser = 0;
      if (fs.scrollLeft >= 2 * W) { geser = -W; }
      else if (fs.scrollLeft < W)  { geser = W; }
      if (geser !== 0) { fs.scrollLeft = fs.scrollLeft + geser; pos = fs.scrollLeft; }
      return geser;
    }

    fs.addEventListener('scroll', function () {
      if (Math.abs(fs.scrollLeft - Math.round(pos)) > 1.5) {   // digeser orang, bukan oleh gerak otomatis
        pos = fs.scrollLeft;
        jedaSampai = performance.now() + jedaSetelah;
      }
      normal();
    }, { passive: true });

    // Geser halus sejauh "jarak" piksel (dipakai tombol panah dan keyboard)
    function geserHalus(jarak) {
      if (beranimasi) { return; }
      beranimasi = true;
      var mulai = fs.scrollLeft, durasi = 380, t0 = performance.now();
      function langkah(t) {
        var p = Math.min(1, (t - t0) / durasi);
        var e = 1 - Math.pow(1 - p, 3);
        fs.scrollLeft = mulai + jarak * e;
        mulai += normal();
        pos = fs.scrollLeft;
        if (p < 1) { requestAnimationFrame(langkah); }
        else { beranimasi = false; jedaSampai = performance.now() + jedaSetelah; }
      }
      requestAnimationFrame(langkah);
    }
    var langkahKartu = function () { return (asli[0].offsetWidth + gap) * 2; };
    tombolKiri.addEventListener('click',  function () { geserHalus(-langkahKartu()); });
    tombolKanan.addEventListener('click', function () { geserHalus(langkahKartu()); });

    fs.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); geserHalus(langkahKartu()); }
      if (e.key === 'ArrowLeft')  { e.preventDefault(); geserHalus(-langkahKartu()); }
    });

    // Berhenti saat disentuh / disorot / difokuskan
    fs.addEventListener('mouseenter', function () { hover = true; });
    fs.addEventListener('mouseleave', function () { hover = false; jedaSampai = performance.now() + 800; });
    fs.addEventListener('focusin',    function () { fokus = true; });
    fs.addEventListener('focusout',   function () { fokus = false; jedaSampai = performance.now() + 800; });
    fs.addEventListener('touchstart', function () { sentuh = true; }, { passive: true });
    fs.addEventListener('touchend',   function () { sentuh = false; jedaSampai = performance.now() + jedaSetelah; }, { passive: true });
    fs.addEventListener('touchcancel', function () { sentuh = false; }, { passive: true });

    // Seret dengan mouse
    var mulaiX = 0, mulaiGulir = 0, bergeser = false, batalkanKlik = false;
    fs.addEventListener('mousedown', function (e) {
      if (e.button !== 0) { return; }
      seret = true; bergeser = false; mulaiX = e.clientX; mulaiGulir = fs.scrollLeft;
    });
    window.addEventListener('mousemove', function (e) {
      if (!seret) { return; }
      var dx = e.clientX - mulaiX;
      if (!bergeser && Math.abs(dx) > 5) { bergeser = true; fs.classList.add('menyeret'); }
      if (bergeser) { fs.scrollLeft = mulaiGulir - dx; }
    });
    window.addEventListener('mouseup', function () {
      if (!seret) { return; }
      seret = false;
      fs.classList.remove('menyeret');
      if (bergeser) { batalkanKlik = true; setTimeout(function () { batalkanKlik = false; }, 0); }
      jedaSampai = performance.now() + jedaSetelah;
    });
    // Setelah menyeret, jangan ikut membuka tautan kartu
    fs.addEventListener('click', function (e) {
      if (batalkanKlik) { e.preventDefault(); e.stopPropagation(); }
    }, true);
    fs.addEventListener('dragstart', function (e) { e.preventDefault(); });

    // Gerak otomatis pelan
    var tAkhir = performance.now();
    function putar(t) {
      var dt = Math.min(0.1, (t - tAkhir) / 1000);
      tAkhir = t;
      var boleh = !kurangiGerak && !hover && !fokus && !seret && !sentuh && !beranimasi &&
                  !document.hidden && t > jedaSampai;
      if (boleh) {
        pos += kecepatan * dt;
        fs.scrollLeft = pos;
        normal();
      }
      requestAnimationFrame(putar);
    }
    requestAnimationFrame(putar);
  }

})();
