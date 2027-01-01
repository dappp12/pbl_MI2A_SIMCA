<?php
// tambah_pengeluaran.php - Form tambah pengeluaran operasional
require_once "koneksi.php";
wajib_login('admin');

if (!cek_tabel_ada($koneksi, 'pengeluaran')) {
    set_flash('peringatan', 'Jalankan database/tambahan.sql terlebih dahulu untuk mengaktifkan tabel pengeluaran.');
    header("Location: pengeluaran.php");
    exit;
}

$error = '';
$nilai = [
    'tanggal'    => date('Y-m-d'),
    'kategori'   => 'Operasional',
    'keterangan' => '',
    'jumlah'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $nilai['tanggal']    = trim($_POST['tanggal'] ?? date('Y-m-d'));
        $nilai['kategori']   = trim($_POST['kategori'] ?? '');
        $nilai['keterangan'] = trim($_POST['keterangan'] ?? '');
        $nilai['jumlah']     = (int)preg_replace('/[^0-9]/', '', (string)($_POST['jumlah'] ?? '0'));

        if ($nilai['tanggal'] === '' || $nilai['kategori'] === '' || $nilai['keterangan'] === '' || $nilai['jumlah'] <= 0) {
            $error = 'Semua kolom wajib diisi dan jumlah harus lebih dari 0.';
        } else {
            $pencatat = (int)$_SESSION['user_id'];
            $st = mysqli_prepare($koneksi,
                "INSERT INTO pengeluaran (tanggal, kategori, keterangan, jumlah, pencatat_id)
                 VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($st, "sssii", $nilai['tanggal'], $nilai['kategori'], $nilai['keterangan'], $nilai['jumlah'], $pencatat);
            if (mysqli_stmt_execute($st)) {
                set_flash('sukses', 'Pengeluaran berhasil dicatat.');
                header("Location: pengeluaran.php");
                exit;
            }
            $error = 'Gagal menyimpan pengeluaran.';
        }
    }
}

$opsi_kategori = ['Operasional', 'Listrik & Air', 'Gaji', 'Perawatan', 'Kemasan', 'Belanja Bahan', 'Lainnya'];
$judul      = "Tambah Pengeluaran";
$subjudul   = "Catat biaya operasional baru.";
$menu_aktif = "pengeluaran.php";
include "header.php";
?>

<section class="kartu">
  <?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= esc($error) ?></div>
  <?php endif; ?>

  <form method="post" action="tambah_pengeluaran.php">
    <?= csrf_field() ?>

    <div class="form-grid-2">
      <div class="field">
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= esc($nilai['tanggal']) ?>" required>
      </div>
      <div class="field">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori" required>
          <?php foreach ($opsi_kategori as $k): ?>
            <option value="<?= esc($k) ?>" <?= $nilai['kategori'] === $k ? 'selected' : '' ?>><?= esc($k) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="field">
      <label for="keterangan">Keterangan</label>
      <input type="text" id="keterangan" name="keterangan" value="<?= esc($nilai['keterangan']) ?>" placeholder="Contoh: Tagihan listrik bulan Desember" maxlength="255" required>
    </div>

    <div class="field">
      <label for="jumlah">Jumlah (Rp)</label>
      <input type="number" id="jumlah" name="jumlah" min="1" step="100" value="<?= esc($nilai['jumlah']) ?>" placeholder="Rp 0" required>
    </div>

    <div class="form-aksi-kanan">
      <a href="pengeluaran.php" class="btn btn-garis">Batal</a>
      <button type="submit" class="btn btn-utama">Simpan</button>
    </div>
  </form>
</section>

<?php include "footer.php"; ?>
