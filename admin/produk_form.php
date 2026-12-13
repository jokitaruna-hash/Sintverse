<?php
require_once "auth.php";
require_once __DIR__ . "/../includes/tiktok_fungsi.php";

$id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = $id > 0;

// Nilai awal form
$data = ["nama" => "", "deskripsi" => "", "harga" => "", "harga_asli" => "",
         "stok" => 0, "jumlah_warna" => 1, "gambar" => "", "id_kategori" => 0,
         "untuk" => "unisex", "foto_tambahan" => "", "foto_tryon" => "", "foto_ai" => 0, "video_tiktok" => "", "link_tiktok" => ""];

if ($edit) {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$ada) {
        header("Location: produk.php?pesan=gagal");
        exit;
    }
    $data = $ada;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();

    $data['nama']         = trim($_POST['nama'] ?? "");
    $data['deskripsi']    = trim($_POST['deskripsi'] ?? "");
    $data['harga']        = (int) ($_POST['harga'] ?? 0);
    $data['harga_asli']   = (int) ($_POST['harga_asli'] ?? 0);
    $data['stok']         = (int) ($_POST['stok'] ?? 0);
    $data['jumlah_warna'] = max(1, (int) ($_POST['jumlah_warna'] ?? 1));
    $data['id_kategori']  = (int) ($_POST['id_kategori'] ?? 0);
    $data['untuk']        = in_array($_POST['untuk'] ?? '', ['pria','wanita','unisex','anak'], true)
                            ? $_POST['untuk'] : 'unisex';
    $gambar_lama          = $data['gambar'];
    $extra_lama           = daftar_foto_tambahan($data['foto_tambahan'] ?? "");
    $data['foto_ai']      = isset($_POST['foto_ai']) ? 1 : 0;
    $data['video_tiktok'] = trim($_POST['video_tiktok'] ?? "");
    $data['link_tiktok']  = trim($_POST['link_tiktok'] ?? "");

    if ($data['nama'] === "") {
        $error = "Nama produk wajib diisi.";
    } elseif ($data['harga'] <= 0 || $data['harga_asli'] <= 0) {
        $error = "Harga dan harga asli harus lebih dari 0.";
    } elseif ($data['harga'] > $data['harga_asli']) {
        $error = "Harga diskon tidak boleh lebih besar dari harga asli.";
    } elseif ($data['stok'] < 0) {
        $error = "Stok tidak boleh negatif.";
    } elseif ($data['id_kategori'] <= 0) {
        $error = "Pilih kategori produk.";
    } elseif ($data['video_tiktok'] !== "" && video_tiktok_url($data['video_tiktok']) === "") {
        $error = "Alamat video TikTok harus lengkap, contoh: https://www.tiktok.com/@akunmu/video/1234567890123456789";
    } elseif ($data['link_tiktok'] !== "" && !url_https_tiktok($data['link_tiktok'])) {
        $error = "Link TikTok Shop harus diawali https:// dan berasal dari tiktok.com.";
    }

    // Upload gambar (opsional)
    $gambar_baru = "";
    if ($error === "" && isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['gambar'];
        $boleh = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

        if ($f['error'] !== UPLOAD_ERR_OK) {
            $error = "Upload gambar gagal. Coba lagi.";
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $error = "Ukuran gambar maksimal 2 MB.";
        } else {
            $mime = mime_content_type($f['tmp_name']);
            if (!isset($boleh[$mime])) {
                $error = "Format gambar harus JPG, PNG, atau WEBP.";
            } else {
                $gambar_baru = bin2hex(random_bytes(8)) . "." . $boleh[$mime];
                $tujuan = __DIR__ . "/../assets/img/" . $gambar_baru;
                if (!move_uploaded_file($f['tmp_name'], $tujuan)) {
                    $error = "Gambar tidak bisa disimpan. Cek folder assets/img.";
                    $gambar_baru = "";
                }
            }
        }
    }

    // Foto tambahan (maksimal 4 foto per produk)
    $hapus_foto   = array_map('basename', (array) ($_POST['hapus_foto'] ?? []));
    $extra_simpan = array_values(array_diff($extra_lama, $hapus_foto));
    $extra_baru   = [];
    if ($error === "" && isset($_FILES['foto_tambahan']) && is_array($_FILES['foto_tambahan']['name'])) {
        $boleh_extra = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
        foreach ($_FILES['foto_tambahan']['name'] as $i => $nama_asli) {
            $kode = $_FILES['foto_tambahan']['error'][$i];
            if ($kode === UPLOAD_ERR_NO_FILE) { continue; }
            if (count($extra_simpan) + count($extra_baru) >= 4) { $error = "Maksimal 4 foto tambahan per produk."; break; }
            if ($kode !== UPLOAD_ERR_OK) { $error = "Upload foto tambahan gagal. Coba lagi."; break; }
            if ($_FILES['foto_tambahan']['size'][$i] > 2 * 1024 * 1024) { $error = "Setiap foto maksimal 2 MB."; break; }
            $tmp  = $_FILES['foto_tambahan']['tmp_name'][$i];
            $mime = mime_content_type($tmp);
            if (!isset($boleh_extra[$mime])) { $error = "Format foto tambahan harus JPG, PNG, atau WEBP."; break; }
            $nama_file = bin2hex(random_bytes(8)) . "." . $boleh_extra[$mime];
            if (!move_uploaded_file($tmp, __DIR__ . "/../assets/img/" . $nama_file)) {
                $error = "Foto tambahan tidak bisa disimpan. Cek folder assets/img.";
                break;
            }
            $extra_baru[] = $nama_file;
        }
    }
    // Kalau ada kesalahan, buang foto baru yang sudah terlanjur tersimpan
    if ($error !== "") {
        foreach ($extra_baru as $f) { @unlink(__DIR__ . "/../assets/img/" . $f); }
        $extra_baru = [];
        if ($gambar_baru !== "") { @unlink(__DIR__ . "/../assets/img/" . $gambar_baru); $gambar_baru = ""; }
    }

    // Upload foto_tryon (PNG transparan untuk Virtual Try-On)
    $tryon_lama = $data['foto_tryon'] ?? "";
    $tryon_baru = "";
    $hapus_tryon = isset($_POST['hapus_foto_tryon']);
    if ($error === "" && isset($_FILES['foto_tryon']) && $_FILES['foto_tryon']['error'] !== UPLOAD_ERR_NO_FILE) {
        $ft = $_FILES['foto_tryon'];
        if ($ft['error'] !== UPLOAD_ERR_OK) {
            $error = "Upload foto Virtual Try-On gagal. Coba lagi.";
        } elseif ($ft['size'] > 3 * 1024 * 1024) {
            $error = "Ukuran foto Virtual Try-On maksimal 3 MB.";
        } else {
            $mime_t = mime_content_type($ft['tmp_name']);
            if ($mime_t !== "image/png") {
                $error = "Foto Virtual Try-On wajib berformat PNG transparan (.png).";
            } else {
                $dir_tryon = __DIR__ . "/../uploads/tryon/";
                if (!is_dir($dir_tryon)) { @mkdir($dir_tryon, 0777, true); }
                $tryon_baru = "tryon_" . bin2hex(random_bytes(8)) . ".png";
                if (!move_uploaded_file($ft['tmp_name'], $dir_tryon . $tryon_baru)) {
                    $error = "Foto Try-On tidak bisa disimpan. Cek folder uploads/tryon.";
                    $tryon_baru = "";
                }
            }
        }
    }
    if ($error !== "" && $tryon_baru !== "") {
        @unlink(__DIR__ . "/../uploads/tryon/" . $tryon_baru);
        $tryon_baru = "";
    }

    if ($error === "") {
        $gambar_simpan = $gambar_baru !== "" ? $gambar_baru : $gambar_lama;
        $tryon_simpan  = $hapus_tryon ? "" : ($tryon_baru !== "" ? $tryon_baru : $tryon_lama);

        $extra_teks   = implode(",", array_merge($extra_simpan, $extra_baru));
        $video_simpan = video_tiktok_url($data['video_tiktok']);
        $link_simpan  = $data['link_tiktok'];

        try {
            if ($edit) {
                $sql = "UPDATE produk SET nama=?, deskripsi=?, harga=?, harga_asli=?, stok=?, jumlah_warna=?,
                        gambar=?, foto_tambahan=?, foto_tryon=?, foto_ai=?, video_tiktok=?, link_tiktok=?, untuk=?, id_kategori=?
                        WHERE id=?";
                $st = mysqli_prepare($koneksi, $sql);
                mysqli_stmt_bind_param($st, "ssiiiisssisssii",
                    $data['nama'], $data['deskripsi'], $data['harga'], $data['harga_asli'],
                    $data['stok'], $data['jumlah_warna'], $gambar_simpan, $extra_teks, $tryon_simpan, $data['foto_ai'],
                    $video_simpan, $link_simpan, $data['untuk'], $data['id_kategori'], $id);
            } else {
                $sql = "INSERT INTO produk (nama, deskripsi, harga, harga_asli, stok, jumlah_warna,
                        gambar, foto_tambahan, foto_tryon, foto_ai, video_tiktok, link_tiktok, untuk, id_kategori)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $st = mysqli_prepare($koneksi, $sql);
                mysqli_stmt_bind_param($st, "ssiiiisssisssi",
                    $data['nama'], $data['deskripsi'], $data['harga'], $data['harga_asli'],
                    $data['stok'], $data['jumlah_warna'], $gambar_simpan, $extra_teks, $tryon_simpan, $data['foto_ai'],
                    $video_simpan, $link_simpan, $data['untuk'], $data['id_kategori']);
            }
            mysqli_stmt_execute($st);

            // Hapus file lama yang sudah diganti atau dicentang hapus
            if (($tryon_baru !== "" || $hapus_tryon) && $tryon_lama !== "") {
                $lama_t = __DIR__ . "/../uploads/tryon/" . basename($tryon_lama);
                if (is_file($lama_t)) { @unlink($lama_t); }
            }
            if ($gambar_baru !== "" && $gambar_lama !== "") {
                $lama = __DIR__ . "/../assets/img/" . basename($gambar_lama);
                if (is_file($lama)) { @unlink($lama); }
            }
            foreach (array_intersect($extra_lama, $hapus_foto) as $f) {
                $lama = __DIR__ . "/../assets/img/" . basename($f);
                if (is_file($lama)) { @unlink($lama); }
            }
            header("Location: produk.php?pesan=" . ($edit ? "ubah" : "tambah"));
            exit;
        } catch (Throwable $e) {
            foreach ($extra_baru as $f) { @unlink(__DIR__ . "/../assets/img/" . $f); }
            if ($gambar_baru !== "") { @unlink(__DIR__ . "/../assets/img/" . $gambar_baru); }
            $error = stripos($e->getMessage(), "Unknown column") !== false
                ? "Database belum diperbarui. Jalankan database/tambah_kolom_tiktok.sql di phpMyAdmin dulu."
                : "Data gagal disimpan.";
        }
    }
}

$daftar_kategori = mysqli_query($koneksi, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori");

$judul = $edit ? "Ubah Produk" : "Tambah Produk";
$menu  = "produk";
require "_atas.php";
?>
    <?php if ($error): ?>
      <div class="pesan error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="field">
        <label for="nama">Nama produk</label>
        <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" required>
      </div>

      <div class="field">
        <label for="id_kategori">Kategori</label>
        <select id="id_kategori" name="id_kategori" required>
          <option value="">- Pilih kategori -</option>
          <?php while ($k = mysqli_fetch_assoc($daftar_kategori)): ?>
            <option value="<?= $k['id'] ?>" <?= (int) $data['id_kategori'] === (int) $k['id'] ? 'selected' : '' ?>>
              <?= e($k['nama_kategori']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="field">
        <label for="untuk">Tampil di menu</label>
        <select id="untuk" name="untuk" required>
          <?php foreach (["pria" => "Pria", "wanita" => "Wanita", "unisex" => "Unisex (Pria dan Wanita)", "anak" => "Anak"] as $nilai => $label): ?>
            <option value="<?= $nilai ?>" <?= $data['untuk'] === $nilai ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="baris">
        <div class="field">
          <label for="harga">Harga diskon (Rp)</label>
          <div style="display:flex;gap:6px;align-items:center;">
            <input type="number" id="harga" name="harga" min="1" step="1" value="<?= e($data['harga']) ?>" required>
            <button type="button" class="btn kecil putih" onclick="tambahNol('harga')" title="Tambahkan satu angka 0">+0</button>
          </div>
          <small class="abu" id="preview-harga">Pratinjau: -</small>
        </div>
        <div class="field">
          <label for="harga_asli">Harga asli (Rp)</label>
          <div style="display:flex;gap:6px;align-items:center;">
            <input type="number" id="harga_asli" name="harga_asli" min="1" step="1" value="<?= e($data['harga_asli']) ?>" required>
            <button type="button" class="btn kecil putih" onclick="tambahNol('harga_asli')" title="Tambahkan satu angka 0">+0</button>
          </div>
          <small class="abu" id="preview-harga_asli">Pratinjau: -</small>
        </div>
      </div>
      <script>
      function formatRupiahPreview(id) {
        var inp = document.getElementById(id);
        var out = document.getElementById('preview-' + id);
        if (!inp || !out) return;
        var val = parseInt(inp.value, 10);
        out.textContent = (!isNaN(val) && val > 0)
          ? 'Pratinjau: Rp.' + val.toLocaleString('id-ID') + ',00'
          : 'Pratinjau: -';
      }
      function tambahNol(id) {
        var inp = document.getElementById(id);
        if (!inp) return;
        var val = parseInt(inp.value, 10) || 0;
        if (val > 0) { inp.value = val * 10; }
        formatRupiahPreview(id);
      }
      ['harga', 'harga_asli'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) {
          el.addEventListener('input', function () { formatRupiahPreview(id); });
          formatRupiahPreview(id);
        }
      });
      </script>

      <div class="baris">
        <div class="field">
          <label for="stok">Stok</label>
          <input type="number" id="stok" name="stok" min="0" value="<?= e($data['stok']) ?>" required>
        </div>
        <div class="field">
          <label for="jumlah_warna">Jumlah pilihan warna</label>
          <input type="number" id="jumlah_warna" name="jumlah_warna" min="1" value="<?= e($data['jumlah_warna']) ?>" required>
        </div>
      </div>

      <div class="field">
        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="4"><?= e($data['deskripsi']) ?></textarea>
      </div>

      <div class="field">
        <label for="gambar">Foto produk (JPG, PNG, WEBP, maks. 2 MB)</label>
        <?php if ($edit && $data['gambar']): ?>
          <div class="thumb besar">
            <img src="../assets/img/<?= e($data['gambar']) ?>" alt="Foto saat ini" onerror="this.style.display='none'">
          </div>
          <small class="abu">Pilih file baru hanya jika ingin mengganti foto.</small>
        <?php endif; ?>
        <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
      </div>

      <fieldset class="grup-tiktok">
        <legend>Foto tambahan, video, dan TikTok</legend>

        <?php $extra_tampil = daftar_foto_tambahan($data['foto_tambahan'] ?? ""); ?>
        <?php if ($extra_tampil): ?>
          <div class="field">
            <p class="label-kecil">Foto tambahan saat ini (centang untuk menghapus)</p>
            <div class="foto-lama">
              <?php foreach ($extra_tampil as $f): ?>
                <label class="foto-lama-item">
                  <span class="thumb"><img src="../assets/img/<?= e($f) ?>" alt="" onerror="this.style.display='none'"></span>
                  <span><input type="checkbox" name="hapus_foto[]" value="<?= e($f) ?>"> Hapus</span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="foto_tambahan">Tambah foto (maksimal 4 foto tambahan, JPG/PNG/WEBP, 2 MB per foto)</label>
          <input type="file" id="foto_tambahan" name="foto_tambahan[]" multiple accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="field">
          <label for="foto_tryon">Foto Baju Virtual Try-On (PNG transparan tanpa background, maks. 3 MB)</label>
          <?php if ($edit && !empty($data['foto_tryon'])): ?>
            <div class="thumb besar" style="background:#f3f4f6;">
              <img src="../uploads/tryon/<?= e(basename($data['foto_tryon'])) ?>" alt="Foto Try-On" onerror="this.style.display='none'">
            </div>
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;margin:6px 0;">
              <input type="checkbox" name="hapus_foto_tryon" value="1"> Hapus foto Virtual Try-On saat ini
            </label>
          <?php endif; ?>
          <input type="file" id="foto_tryon" name="foto_tryon" accept="image/png">
          <small class="abu">Jika diisi, tombol "Coba Baju (AI Virtual Try-On)" otomatis muncul di halaman detail produk.</small>
        </div>

        <div class="field cek">
          <label>
            <input type="checkbox" name="foto_ai" value="1" <?= !empty($data['foto_ai']) ? 'checked' : '' ?>>
            Foto memakai model AI (tampilkan label "Foto model dibuat dengan AI")
          </label>
        </div>

        <div class="field">
          <label for="video_tiktok">Alamat video TikTok (opsional)</label>
          <input type="url" id="video_tiktok" name="video_tiktok" value="<?= e($data['video_tiktok'] ?? '') ?>" placeholder="https://www.tiktok.com/@akunmu/video/1234567890123456789">
          <small class="abu">Pakai alamat video lengkap (bukan link pendek vt.tiktok.com), supaya bisa ditampilkan di halaman produk.</small>
        </div>

        <div class="field">
          <label for="link_tiktok">Link afiliasi TikTok Shop (opsional)</label>
          <input type="url" id="link_tiktok" name="link_tiktok" value="<?= e($data['link_tiktok'] ?? '') ?>" placeholder="https://vt.tiktok.com/...">
          <small class="abu">Kalau diisi, produk ini tidak dijual lewat keranjang web. Tombolnya berubah menjadi "Beli di TikTok Shop". Kosongkan untuk produk milikmu sendiri.</small>
        </div>
      </fieldset>

      <div class="aksi-form">
        <button type="submit" class="btn"><?= $edit ? "Simpan perubahan" : "Simpan produk" ?></button>
        <a href="produk.php" class="btn putih">Batal</a>
      </div>
    </form>
<?php require "_bawah.php"; ?>