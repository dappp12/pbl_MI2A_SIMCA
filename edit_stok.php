<?php
// edit_stok.php - Tambah Bahan (desain 27), Penyesuaian Stok (desain 11), dan Edit Bahan
require_once "koneksi.php";
wajib_login('admin');

$mode = $_GET['mode'] ?? $_POST['mode'] ?? (isset($_GET['id']) ? 'edit' : 'tambah');
if (!in_array($mode, ['tambah', 'penyesuaian', 'edit'], true)) {
    $mode = 'tambah';
}

$daftar_supplier = [];
$res_s = mysqli_query($koneksi, "SELECT id_supplier, nama_supplier FROM supplier ORDER BY nama_supplier ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $daftar_supplier[] = $r;
}

$daftar_bahan = [];
$peta_bahan = [];
$res_b = mysqli_query($koneksi, "SELECT * FROM bahan_baku ORDER BY nama_bahan ASC");
while ($r = mysqli_fetch_assoc($res_b)) {
    $daftar_bahan[] = $r;
    $peta_bahan[(int)$r['id_bahan']] = $r;
}

$id_edit = (int)($_GET['id'] ?? $_POST['id_bahan'] ?? 0);
$bahan_edit = $peta_bahan[$id_edit] ?? null;
if ($mode === 'edit' && !$bahan_edit) {
    set_flash('error', 'Bahan baku tidak ditemukan.');
    header("Location: stok.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf()) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($mode === 'tambah') {
        $nama_bahan   = trim($_POST['nama_bahan'] ?? '');
        $satuan       = trim($_POST['satuan'] ?? '');
        $stok_awal    = (float)str_replace(',', '.', trim((string)($_POST['stok_awal'] ?? '0')));
        $stok_minimum = (float)str_replace(',', '.', trim((string)($_POST['stok_minimum'] ?? '0')));
        $harga_sat    = (int)preg_replace('/[^0-9]/', '', (string)($_POST['harga_beli_satuan'] ?? '0'));
        $id_supplier  = (int)($_POST['id_supplier'] ?? 0) ?: null;
        $keterangan   = trim($_POST['keterangan'] ?? '');

        if ($nama_bahan === '' || $satuan === '') {
            $error = 'Nama bahan dan satuan wajib diisi.';
        } elseif ($stok_awal < 0 || $stok_minimum < 0) {
            $error = 'Stok awal dan stok minimum tidak boleh negatif.';
        } else {
            $isi_kemasan = 1.000;
            $pencatat_id = (int)$_SESSION['user_id'];
            mysqli_begin_transaction($koneksi);
            try {
                // JANGAN INSERT harga_per_satuan karena kolom GENERATED
                $st = mysqli_prepare($koneksi,
                    "INSERT INTO bahan_baku (nama_bahan, satuan, nama_kemasan, isi_per_kemasan, harga_per_kemasan, stok_saat_ini, stok_minimum, id_supplier)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($st, "sssdiddi",
                    $nama_bahan, $satuan, $satuan, $isi_kemasan, $harga_sat, $stok_awal, $stok_minimum, $id_supplier);
                if (!mysqli_stmt_execute($st)) {
                    throw new Exception('Gagal menambahkan bahan baku.');
                }
                $id_baru = mysqli_insert_id($koneksi);

                if ($stok_awal > 0) {
                    $kode_kel = 'AWAL-' . date('Ymd') . '-' . $id_baru;
                    $biaya_sat = (float)$harga_sat;
                    $st_kel = mysqli_prepare($koneksi,
                        "INSERT INTO kelompok_stok (id_bahan, kode_kelompok, sisa_jumlah, biaya_satuan, status)
                         VALUES (?, ?, ?, ?, 'tersedia')");
                    mysqli_stmt_bind_param($st_kel, "isdd", $id_baru, $kode_kel, $stok_awal, $biaya_sat);
                    mysqli_stmt_execute($st_kel);
                    $id_kel = mysqli_insert_id($koneksi);

                    $total_h = (int)round($stok_awal * $biaya_sat);
                    $ket_log = $keterangan !== '' ? $keterangan : 'Stok awal bahan baru';
                    $no_ref  = 'AWAL-' . $id_baru;
                    $st_log = mysqli_prepare($koneksi,
                        "INSERT INTO pergerakan_stok (id_bahan, id_kelompok, jenis_pergerakan, jumlah, total_harga, id_supplier, nomor_referensi, keterangan, pencatat_id)
                         VALUES (?, ?, 'masuk', ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($st_log, "iidiissi",
                        $id_baru, $id_kel, $stok_awal, $total_h, $id_supplier, $no_ref, $ket_log, $pencatat_id);
                    mysqli_stmt_execute($st_log);
                }

                mysqli_commit($koneksi);
                set_flash('sukses', 'Bahan baku "' . $nama_bahan . '" berhasil ditambahkan.');
                header("Location: stok.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $error = $e->getMessage();
            }
        }
    } elseif ($mode === 'edit') {
        $nama_bahan   = trim($_POST['nama_bahan'] ?? '');
        $satuan       = trim($_POST['satuan'] ?? '');
        $stok_minimum = (float)str_replace(',', '.', trim((string)($_POST['stok_minimum'] ?? '0')));
        $harga_sat    = (int)preg_replace('/[^0-9]/', '', (string)($_POST['harga_beli_satuan'] ?? '0'));
        $id_supplier  = (int)($_POST['id_supplier'] ?? 0) ?: null;

        if ($nama_bahan === '' || $satuan === '') {
            $error = 'Nama bahan dan satuan wajib diisi.';
        } else {
            // Sesuaikan harga_per_kemasan berdasarkan isi_per_kemasan existing agar kolom generated ikut benar
            $isi = max(0.001, (float)$bahan_edit['isi_per_kemasan']);
            $harga_kemasan = (int)round($harga_sat * $isi);
            $st = mysqli_prepare($koneksi,
                "UPDATE bahan_baku SET nama_bahan = ?, satuan = ?, harga_per_kemasan = ?, stok_minimum = ?, id_supplier = ?
                 WHERE id_bahan = ?");
            mysqli_stmt_bind_param($st, "ssidii", $nama_bahan, $satuan, $harga_kemasan, $stok_minimum, $id_supplier, $id_edit);
            if (mysqli_stmt_execute($st)) {
                set_flash('sukses', 'Data bahan "' . $nama_bahan . '" berhasil diperbarui.');
                header("Location: stok.php");
                exit;
            } else {
                $error = 'Gagal memperbarui data bahan.';
            }
        }
    } elseif ($mode === 'penyesuaian') {
        $id_bahan   = (int)($_POST['id_bahan'] ?? 0);
        $jenis_adj  = ($_POST['jenis_adj'] ?? 'tambah') === 'kurangi' ? 'kurangi' : 'tambah';
        $jumlah     = (float)str_replace(',', '.', trim((string)($_POST['jumlah'] ?? '0')));
        $tgl_adj    = trim($_POST['tanggal_penyesuaian'] ?? date('Y-m-d'));
        $keterangan = trim($_POST['keterangan'] ?? '');

        if (!isset($peta_bahan[$id_bahan])) {
            $error = 'Pilih bahan baku yang valid.';
        } elseif ($jumlah <= 0) {
            $error = 'Jumlah penyesuaian harus lebih dari 0.';
        } else {
            $bh = $peta_bahan[$id_bahan];
            $tgl_log = $tgl_adj . ' ' . date('H:i:s');
            $pencatat_id = (int)$_SESSION['user_id'];
            $ket_log = $keterangan !== '' ? $keterangan : ($jenis_adj === 'tambah' ? 'Penyesuaian tambah stok' : 'Penyesuaian kurangi stok');
            $no_ref = 'ADJ-' . date('Ymd-His');

            mysqli_begin_transaction($koneksi);
            try {
                $st_lock = mysqli_prepare($koneksi, "SELECT stok_saat_ini, harga_per_satuan FROM bahan_baku WHERE id_bahan = ? FOR UPDATE");
                mysqli_stmt_bind_param($st_lock, "i", $id_bahan);
                mysqli_stmt_execute($st_lock);
                $data_lock = mysqli_fetch_assoc(mysqli_stmt_get_result($st_lock));

                if ($jenis_adj === 'kurangi' && (float)$data_lock['stok_saat_ini'] + 0.0001 < $jumlah) {
                    throw new Exception('Stok saat ini tidak mencukupi untuk dikurangi sebanyak ' . angka_stok($jumlah) . ' ' . $bh['satuan'] . '.');
                }

                $id_kel_log = null;
                if ($jenis_adj === 'tambah') {
                    $kode_kel = 'ADJ-' . date('Ymd-His') . '-' . $id_bahan;
                    $biaya = (float)$data_lock['harga_per_satuan'];
                    $st_ik = mysqli_prepare($koneksi, "INSERT INTO kelompok_stok (id_bahan, kode_kelompok, sisa_jumlah, biaya_satuan, status) VALUES (?, ?, ?, ?, 'tersedia')");
                    mysqli_stmt_bind_param($st_ik, "isdd", $id_bahan, $kode_kel, $jumlah, $biaya);
                    mysqli_stmt_execute($st_ik);
                    $id_kel_log = mysqli_insert_id($koneksi);

                    $st_ub = mysqli_prepare($koneksi, "UPDATE bahan_baku SET stok_saat_ini = stok_saat_ini + ? WHERE id_bahan = ?");
                    mysqli_stmt_bind_param($st_ub, "di", $jumlah, $id_bahan);
                    mysqli_stmt_execute($st_ub);
                    $delta_log = $jumlah;
                } else {
                    // Kurangi dari kelompok_stok secara FEFO
                    $sisa_kurang = $jumlah;
                    $st_kl = mysqli_prepare($koneksi,
                        "SELECT id_kelompok, sisa_jumlah FROM kelompok_stok
                         WHERE id_bahan = ? AND sisa_jumlah > 0 AND status = 'tersedia'
                         ORDER BY (tanggal_kedaluwarsa IS NULL) ASC, tanggal_kedaluwarsa ASC, id_kelompok ASC FOR UPDATE");
                    mysqli_stmt_bind_param($st_kl, "i", $id_bahan);
                    mysqli_stmt_execute($st_kl);
                    $res_kl = mysqli_stmt_get_result($st_kl);
                    $st_uk = mysqli_prepare($koneksi, "UPDATE kelompok_stok SET sisa_jumlah = ?, status = ? WHERE id_kelompok = ?");
                    while ($sisa_kurang > 0.0001 && ($kel = mysqli_fetch_assoc($res_kl))) {
                        $ambil = min((float)$kel['sisa_jumlah'], $sisa_kurang);
                        $sisa_baru = max(0, round((float)$kel['sisa_jumlah'] - $ambil, 3));
                        $status_b = $sisa_baru <= 0 ? 'habis' : 'tersedia';
                        $id_k = (int)$kel['id_kelompok'];
                        mysqli_stmt_bind_param($st_uk, "dsi", $sisa_baru, $status_b, $id_k);
                        mysqli_stmt_execute($st_uk);
                        $sisa_kurang = round($sisa_kurang - $ambil, 3);
                    }

                    $st_ub = mysqli_prepare($koneksi, "UPDATE bahan_baku SET stok_saat_ini = GREATEST(0, stok_saat_ini - ?) WHERE id_bahan = ?");
                    mysqli_stmt_bind_param($st_ub, "di", $jumlah, $id_bahan);
                    mysqli_stmt_execute($st_ub);
                    $delta_log = -$jumlah;
                }

                $total_h = (int)round($jumlah * (float)$data_lock['harga_per_satuan']);
                $st_log = mysqli_prepare($koneksi,
                    "INSERT INTO pergerakan_stok (id_bahan, id_kelompok, jenis_pergerakan, jumlah, total_harga, nomor_referensi, keterangan, pencatat_id, tanggal_pergerakan)
                     VALUES (?, ?, 'penyesuaian', ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($st_log, "iidissis", $id_bahan, $id_kel_log, $delta_log, $total_h, $no_ref, $ket_log, $pencatat_id, $tgl_log);
                mysqli_stmt_execute($st_log);

                mysqli_commit($koneksi);
                set_flash('sukses', 'Penyesuaian stok "' . $bh['nama_bahan'] . '" berhasil disimpan.');
                header("Location: stok.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $error = $e->getMessage();
            }
        }
    }
}

$judul_map = [
    'tambah'      => 'Tambah Bahan',
    'penyesuaian' => 'Form Penyesuaian Stok',
    'edit'        => 'Edit Bahan Baku',
];
$sub_map = [
    'tambah'      => 'Daftarkan bahan baku baru dan atur batas minimum stoknya.',
    'penyesuaian' => 'Sesuaikan jumlah stok berdasarkan hasil opname atau koreksi.',
    'edit'        => 'Perbarui informasi dan batas minimum stok bahan.',
];
$judul      = $judul_map[$mode];
$subjudul   = $sub_map[$mode];
$menu_aktif = "stok.php";
include "header.php";
?>

<section class="kartu">
  <?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= esc($error) ?></div>
  <?php endif; ?>

  <?php if ($mode === 'penyesuaian'): ?>
    <form method="post" action="edit_stok.php?mode=penyesuaian">
      <?= csrf_field() ?>
      <input type="hidden" name="mode" value="penyesuaian">

      <div class="field">
        <div class="baris-label-badge">
          <label for="id_bahan_adj">Nama bahan</label>
          <span class="badge badge-krem" id="infoAdjBadge">Pilih bahan</span>
        </div>
        <select id="id_bahan_adj" name="id_bahan" required>
          <option value="">Pilih bahan baku</option>
          <?php foreach ($daftar_bahan as $bh): ?>
            <option value="<?= (int)$bh['id_bahan'] ?>"
                    data-stok="<?= esc(angka_stok($bh['stok_saat_ini'])) ?>"
                    data-min="<?= esc(angka_stok($bh['stok_minimum'])) ?>"
                    data-satuan="<?= esc($bh['satuan']) ?>">
              <?= esc($bh['nama_bahan']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label>Jenis penyesuaian</label>
        <div class="filter-grup">
          <button type="button" class="btn-filter aktif" data-adj-jenis="tambah">Tambah stok</button>
          <button type="button" class="btn-filter" data-adj-jenis="kurangi">Kurangi stok</button>
        </div>
        <input type="hidden" name="jenis_adj" id="jenisAdjInput" value="tambah">
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label for="jumlah_adj">Jumlah penyesuaian</label>
          <input type="number" step="0.001" min="0.001" id="jumlah_adj" name="jumlah" placeholder="Contoh: 1" required>
        </div>
        <div class="field">
          <label for="tanggal_penyesuaian">Tanggal penyesuaian</label>
          <input type="date" id="tanggal_penyesuaian" name="tanggal_penyesuaian" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>

      <div class="field">
        <label for="keterangan_adj">Alasan / keterangan</label>
        <input type="text" id="keterangan_adj" name="keterangan" placeholder="Contoh: Selisih opname atau bahan rusak" maxlength="255" required>
      </div>

      <div class="form-aksi-kanan">
        <a href="stok.php" class="btn btn-garis">Batal</a>
        <button type="submit" class="btn btn-utama">Simpan</button>
      </div>
    </form>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
      var sel = document.getElementById("id_bahan_adj");
      var badge = document.getElementById("infoAdjBadge");
      sel.addEventListener("change", function () {
        var o = sel.options[sel.selectedIndex];
        badge.textContent = (o && o.value)
          ? ("Stok saat ini: " + o.getAttribute("data-stok") + " " + o.getAttribute("data-satuan") + " · Minimum: " + o.getAttribute("data-min") + " " + o.getAttribute("data-satuan"))
          : "Pilih bahan";
      });
      var btns = document.querySelectorAll("[data-adj-jenis]");
      var inputJenis = document.getElementById("jenisAdjInput");
      btns.forEach(function (b) {
        b.addEventListener("click", function () {
          btns.forEach(function (x) { x.classList.toggle("aktif", x === b); });
          inputJenis.value = b.getAttribute("data-adj-jenis");
        });
      });
    });
    </script>

  <?php else: ?>
    <form method="post" action="edit_stok.php?mode=<?= esc($mode) ?><?= $mode === 'edit' ? '&id=' . (int)$id_edit : '' ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="mode" value="<?= esc($mode) ?>">
      <?php if ($mode === 'edit'): ?>
        <input type="hidden" name="id_bahan" value="<?= (int)$id_edit ?>">
      <?php endif; ?>

      <div class="field">
        <div class="baris-label-badge">
          <label for="nama_bahan">Nama bahan</label>
          <span class="badge badge-krem"><?= $mode === 'tambah' ? 'Bahan baru' : 'ID #' . (int)$id_edit ?></span>
        </div>
        <input type="text" id="nama_bahan" name="nama_bahan" value="<?= esc($bahan_edit['nama_bahan'] ?? '') ?>" placeholder="Masukkan nama bahan" maxlength="100" required>
      </div>

      <div class="form-grid-2">
        <?php if ($mode === 'tambah'): ?>
          <div class="field">
            <label for="stok_awal">Stok awal</label>
            <input type="number" step="0.001" min="0" id="stok_awal" name="stok_awal" value="0" required>
          </div>
        <?php else: ?>
          <div class="field">
            <label>Stok saat ini (ubah lewat Stok Masuk / Penyesuaian)</label>
            <input type="text" value="<?= esc(angka_stok($bahan_edit['stok_saat_ini'])) ?> <?= esc($bahan_edit['satuan']) ?>" readonly>
          </div>
        <?php endif; ?>
        <div class="field">
          <label for="stok_minimum">Stok minimum</label>
          <input type="number" step="0.001" min="0" id="stok_minimum" name="stok_minimum" value="<?= esc($bahan_edit ? (float)$bahan_edit['stok_minimum'] : '0') ?>" required>
        </div>
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label for="satuan">Satuan</label>
          <select id="satuan" name="satuan" required>
            <?php
            $opsi_satuan = ['kg', 'g', 'L', 'ml', 'pcs', 'pack', 'botol', 'sachet'];
            $sat_aktif = $bahan_edit['satuan'] ?? '';
            if ($sat_aktif !== '' && !in_array($sat_aktif, $opsi_satuan, true)) {
                $opsi_satuan[] = $sat_aktif;
            }
            ?>
            <option value="">Pilih satuan</option>
            <?php foreach ($opsi_satuan as $s): ?>
              <option value="<?= esc($s) ?>" <?= $sat_aktif === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="harga_beli_satuan">Harga beli per satuan (opsional)</label>
          <input type="number" min="0" step="1" id="harga_beli_satuan" name="harga_beli_satuan"
                 value="<?= $bahan_edit ? (int)round((float)$bahan_edit['harga_per_satuan']) : 0 ?>" placeholder="Rp 0">
        </div>
      </div>

      <div class="field">
        <label for="id_supplier">Supplier (opsional)</label>
        <select id="id_supplier" name="id_supplier">
          <option value="">Pilih supplier</option>
          <?php foreach ($daftar_supplier as $sp): ?>
            <option value="<?= (int)$sp['id_supplier'] ?>" <?= (int)($bahan_edit['id_supplier'] ?? 0) === (int)$sp['id_supplier'] ? 'selected' : '' ?>>
              <?= esc($sp['nama_supplier']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if ($mode === 'tambah'): ?>
        <div class="field">
          <label for="keterangan">Keterangan</label>
          <input type="text" id="keterangan" name="keterangan" placeholder="Contoh: Pembelian bahan dari supplier" maxlength="255">
        </div>
      <?php endif; ?>

      <div class="form-aksi-kanan">
        <a href="stok.php" class="btn btn-garis">Batal</a>
        <button type="submit" class="btn btn-utama">Simpan</button>
      </div>
    </form>
  <?php endif; ?>
</section>

<?php include "footer.php"; ?>
