<?php
// tambah_stok.php - Form Stok Masuk (desain 10 Form Stok Masuk)
require_once "koneksi.php";
wajib_login('admin');

$id_bahan_pilih = (int)($_GET['id_bahan'] ?? $_POST['id_bahan'] ?? 0);

$daftar_bahan = [];
$peta_bahan = [];
$res_b = mysqli_query($koneksi, "SELECT id_bahan, nama_bahan, satuan, stok_saat_ini, stok_minimum, harga_per_satuan, id_supplier FROM bahan_baku ORDER BY nama_bahan ASC");
while ($r = mysqli_fetch_assoc($res_b)) {
    $daftar_bahan[] = $r;
    $peta_bahan[(int)$r['id_bahan']] = $r;
}

$daftar_supplier = [];
$res_s = mysqli_query($koneksi, "SELECT id_supplier, nama_supplier FROM supplier ORDER BY nama_supplier ASC");
while ($r = mysqli_fetch_assoc($res_s)) {
    $daftar_supplier[] = $r;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf()) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $id_bahan    = (int)($_POST['id_bahan'] ?? 0);
        $jumlah      = (float)str_replace(',', '.', trim((string)($_POST['jumlah'] ?? '0')));
        $tgl_masuk   = trim($_POST['tanggal_masuk'] ?? date('Y-m-d'));
        $tgl_exp     = trim($_POST['tanggal_kedaluwarsa'] ?? '') ?: null;
        $harga_sat   = trim((string)($_POST['harga_beli_satuan'] ?? ''));
        $harga_sat_n = $harga_sat !== '' ? (int)preg_replace('/[^0-9]/', '', $harga_sat) : 0;
        $id_supplier = (int)($_POST['id_supplier'] ?? 0) ?: null;
        $keterangan  = trim($_POST['keterangan'] ?? '');

        if (!isset($peta_bahan[$id_bahan])) {
            $error = 'Pilih bahan baku yang valid.';
        } elseif ($jumlah <= 0) {
            $error = 'Jumlah stok masuk harus lebih besar dari 0.';
        } else {
            $bahan = $peta_bahan[$id_bahan];
            $biaya_satuan = $harga_sat_n > 0 ? (float)$harga_sat_n : (float)$bahan['harga_per_satuan'];
            $total_harga  = (int)round($jumlah * $biaya_satuan);
            $kode_kel     = 'KB-' . date('Ymd-His') . '-' . $id_bahan;
            $tgl_pergerakan = $tgl_masuk . ' ' . date('H:i:s');
            $pencatat_id  = (int)$_SESSION['user_id'];
            $ket_final    = $keterangan !== '' ? $keterangan : 'Stok masuk ' . $bahan['nama_bahan'];
            $no_ref       = 'SM-' . date('Ymd-His');

            mysqli_begin_transaction($koneksi);
            try {
                // 1. Buat kelompok_stok baru untuk pelacakan FEFO
                $st_kel = mysqli_prepare($koneksi,
                    "INSERT INTO kelompok_stok (id_bahan, kode_kelompok, sisa_jumlah, biaya_satuan, tanggal_kedaluwarsa, status)
                     VALUES (?, ?, ?, ?, ?, 'tersedia')");
                mysqli_stmt_bind_param($st_kel, "isdds", $id_bahan, $kode_kel, $jumlah, $biaya_satuan, $tgl_exp);
                if (!mysqli_stmt_execute($st_kel)) {
                    throw new Exception('Gagal menyimpan kelompok stok.');
                }
                $id_kelompok = mysqli_insert_id($koneksi);

                // 2. Catat di pergerakan_stok (masuk)
                $st_log = mysqli_prepare($koneksi,
                    "INSERT INTO pergerakan_stok
                     (id_bahan, id_kelompok, jenis_pergerakan, jumlah, total_harga, id_supplier, nomor_referensi, keterangan, pencatat_id, tanggal_pergerakan)
                     VALUES (?, ?, 'masuk', ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($st_log, "iidiissis",
                    $id_bahan, $id_kelompok, $jumlah, $total_harga, $id_supplier, $no_ref, $ket_final, $pencatat_id, $tgl_pergerakan);
                if (!mysqli_stmt_execute($st_log)) {
                    throw new Exception('Gagal mencatat riwayat pergerakan stok.');
                }

                // 3. Tambah stok_saat_ini (JANGAN update harga_per_satuan karena kolom generated)
                $st_upd = mysqli_prepare($koneksi, "UPDATE bahan_baku SET stok_saat_ini = stok_saat_ini + ? WHERE id_bahan = ?");
                mysqli_stmt_bind_param($st_upd, "di", $jumlah, $id_bahan);
                if (!mysqli_stmt_execute($st_upd)) {
                    throw new Exception('Gagal memperbarui stok bahan baku.');
                }

                mysqli_commit($koneksi);
                set_flash('sukses', 'Stok masuk ' . angka_stok($jumlah) . ' ' . $bahan['satuan'] . ' untuk "' . $bahan['nama_bahan'] . '" berhasil disimpan.');
                header("Location: stok.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $error = $e->getMessage();
            }
        }
    }
}

$judul      = "Form Stok Masuk";
$subjudul   = "Tambahkan stok bahan yang baru diterima.";
$menu_aktif = "stok.php";
include "header.php";
?>

<section class="kartu">
  <?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= esc($error) ?></div>
  <?php endif; ?>

  <?php if (empty($daftar_bahan)): ?>
    <div class="alert alert-peringatan">
      Belum ada data bahan baku. Silakan <a href="edit_stok.php?mode=tambah"><strong>Tambah Bahan</strong></a> terlebih dahulu.
    </div>
  <?php endif; ?>

  <form method="post" action="tambah_stok.php">
    <?= csrf_field() ?>

    <div class="field">
      <div class="baris-label-badge">
        <label for="id_bahan">Nama bahan</label>
        <span class="badge badge-krem" id="infoStokBadge">Pilih bahan terlebih dahulu</span>
      </div>
      <select id="id_bahan" name="id_bahan" required>
        <option value="">Pilih bahan baku</option>
        <?php foreach ($daftar_bahan as $bh): ?>
          <option value="<?= (int)$bh['id_bahan'] ?>"
                  data-stok="<?= esc(angka_stok($bh['stok_saat_ini'])) ?>"
                  data-min="<?= esc(angka_stok($bh['stok_minimum'])) ?>"
                  data-satuan="<?= esc($bh['satuan']) ?>"
                  data-harga="<?= (int)round((float)$bh['harga_per_satuan']) ?>"
                  data-supplier="<?= (int)($bh['id_supplier'] ?? 0) ?>"
                  <?= $id_bahan_pilih === (int)$bh['id_bahan'] ? 'selected' : '' ?>>
            <?= esc($bh['nama_bahan']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-grid-2">
      <div class="field">
        <label for="jumlah">Jumlah stok masuk</label>
        <input type="number" step="0.001" min="0.001" id="jumlah" name="jumlah" placeholder="Contoh: 2" required>
      </div>
      <div class="field">
        <label for="tanggal_masuk">Tanggal masuk</label>
        <input type="date" id="tanggal_masuk" name="tanggal_masuk" value="<?= date('Y-m-d') ?>" required>
      </div>
    </div>

    <div class="form-grid-2">
      <div class="field">
        <label for="harga_beli_satuan">Harga beli per satuan (opsional)</label>
        <input type="number" min="0" step="1" id="harga_beli_satuan" name="harga_beli_satuan" placeholder="Rp 0">
      </div>
      <div class="field">
        <label for="total_otomatis">Total harga (otomatis)</label>
        <input type="text" id="total_otomatis" value="Rp 0" readonly>
      </div>
    </div>

    <div class="form-grid-2">
      <div class="field">
        <label for="id_supplier">Supplier (opsional)</label>
        <select id="id_supplier" name="id_supplier">
          <option value="">Pilih supplier</option>
          <?php foreach ($daftar_supplier as $sp): ?>
            <option value="<?= (int)$sp['id_supplier'] ?>"><?= esc($sp['nama_supplier']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="tanggal_kedaluwarsa">Tanggal kedaluwarsa (opsional, untuk FEFO)</label>
        <input type="date" id="tanggal_kedaluwarsa" name="tanggal_kedaluwarsa">
      </div>
    </div>

    <div class="field">
      <label for="keterangan">Keterangan</label>
      <input type="text" id="keterangan" name="keterangan" placeholder="Contoh: Pembelian bahan dari supplier" maxlength="255">
    </div>

    <div class="form-aksi-kanan">
      <a href="stok.php" class="btn btn-garis">Batal</a>
      <button type="submit" class="btn btn-utama" <?= empty($daftar_bahan) ? 'disabled' : '' ?>>Simpan</button>
    </div>
  </form>
</section>

<script>
document.addEventListener("DOMContentLoaded", function () {
  var selBahan = document.getElementById("id_bahan");
  var badge = document.getElementById("infoStokBadge");
  var jumlah = document.getElementById("jumlah");
  var harga = document.getElementById("harga_beli_satuan");
  var total = document.getElementById("total_otomatis");
  var selSup = document.getElementById("id_supplier");

  function perbaruiInfo() {
    var opt = selBahan.options[selBahan.selectedIndex];
    if (opt && opt.value) {
      var st = opt.getAttribute("data-stok");
      var mn = opt.getAttribute("data-min");
      var sat = opt.getAttribute("data-satuan");
      badge.textContent = "Stok saat ini: " + st + " " + sat + " · Minimum: " + mn + " " + sat;
      var sup = opt.getAttribute("data-supplier");
      if (sup && sup !== "0" && !selSup.value) {
        selSup.value = sup;
      }
    } else {
      badge.textContent = "Pilih bahan terlebih dahulu";
    }
    hitungTotal();
  }
  function hitungTotal() {
    var j = parseFloat(jumlah.value) || 0;
    var h = parseFloat(harga.value) || 0;
    total.value = formatRupiah(j * h);
  }
  selBahan.addEventListener("change", perbaruiInfo);
  jumlah.addEventListener("input", hitungTotal);
  harga.addEventListener("input", hitungTotal);
  perbaruiInfo();
});
</script>

<?php include "footer.php"; ?>
