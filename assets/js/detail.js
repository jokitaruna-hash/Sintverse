// ===== Halaman detail produk: galeri foto + video TikTok =====
(function () {

  // ---------- Galeri: klik gambar kecil untuk mengganti foto utama ----------
  var utama = document.getElementById('foto-utama');
  var thumbs = document.querySelectorAll('.galeri-thumb .thumb');
  if (utama && thumbs.length) {
    thumbs.forEach(function (t) {
      t.addEventListener('click', function () {
        utama.style.display = '';
        utama.src = t.getAttribute('data-src');
        thumbs.forEach(function (x) { x.setAttribute('aria-pressed', x === t ? 'true' : 'false'); });
      });
    });
  }

  // ---------- Video TikTok: dimuat hanya setelah tombol ditekan ----------
  var tombol = document.getElementById('video-muat');
  var kotak  = document.getElementById('video-kotak');
  if (tombol && kotak) {
    tombol.addEventListener('click', function () {
      var url = kotak.getAttribute('data-url') || '';
      var cocok = url.match(/^https:\/\/www\.tiktok\.com\/@[\w.\-]+\/video\/(\d+)/);
      if (!cocok) { return; }

      var kutipan = document.createElement('blockquote');
      kutipan.className = 'tiktok-embed';
      kutipan.setAttribute('cite', url);
      kutipan.setAttribute('data-video-id', cocok[1]);
      kutipan.style.maxWidth = '605px';
      kutipan.style.minWidth = '325px';
      var bagian = document.createElement('section');
      var tautan = document.createElement('a');
      tautan.href = url;
      tautan.target = '_blank';
      tautan.rel = 'noopener noreferrer';
      tautan.textContent = 'Lihat video di TikTok';
      bagian.appendChild(tautan);
      kutipan.appendChild(bagian);

      kotak.textContent = '';
      kotak.appendChild(kutipan);

      var skrip = document.createElement('script');
      skrip.async = true;
      skrip.src = 'https://www.tiktok.com/embed.js';
      document.body.appendChild(skrip);
    });
  }

})();
