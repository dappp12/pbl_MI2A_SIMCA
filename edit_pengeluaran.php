<?php
// edit_pengeluaran.php - Edit catatan pengeluaran operasional
require_once "koneksi.php";
wajib_login('admin');

if (!cek_tabel_ada($koneksi, 'pengeluaran')) {
    set_flash('peringatan', 'Jalankan database/tambahan.sql terlebih dahulu.');
    header("Location: pengeluaran.php");
    exit;
}

$id = (int)($_GET['id'] ?? $_POST['id_pengeluaran'] ?? 0);
$st = mysqli_prepare($koneksi, "SELECT * FROM pengeluaran WHERE id_pengeluaran = ? LIMIT 1");
mysqli_stmt_bind_param($st, "i", $id);
mysqli_stmt_execute($st);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

if (!$data) {
    set_flash('error', 'Data pengeluaran tidak ditemukan.');
    header("Location: pengeluaran.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $tanggal    = trim($_POST['tanggal'] ?? date('Y-m-d'));
        $kategori   = trim($_POST['kategori'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $jumlah     = (int)preg_replace('/[^0-9]/', '', (string)($_POST['jumlah'] ?? '0'));

        if ($tanggal === '' || $kategori === '' || $keterangan === '' || $jumlah <= 0) {
            $error = 'Semua kolom wajib diisi dan jumlah harus lebih dari 0.';
        } else {
            $st_u = mysqli_prepare($koneksi,
                "UPDATE pengeluaran SET tanggal = ?, kategori = ?, keterangan = ?, jumlah = ? WHERE id_pengeluaran = ?");
            mysqli_stmt_bind_param($st_u, "sssii", $tanggal, $kategori, $keterangan, $jumlah, $id);
            if (mysqli_stmt_execute($st_u)) {
                set_flash('sukses', 'Pengeluaran berhasil diperbarui.');
                header("Location: pengeluaran.php");
                exit;
            }
            $error = 'Gagal memperbarui pengeluaran.';
        }
    }
}

$opsi_kategori = ['Operasional', 'Listrik & Air', 'Gaji', 'Perawatan', 'Kemasan', 'Belanja Bahan', 'Lainnya'];
$judul      = "Edit Pengeluaran";
$subjudul   = "Perbarui rincian biaya operasional.";
$menu_aktif = "pengeluaran.php";
include "header.php";
?>

<section class="kartu">
  <?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= esc($error) ?></div>
  <?php endif; ?>

  <form method="post" action="edit_pengeluaran.php?id=<?= $id ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id_pengeluaran" value="<?= $id ?>">

    <div class="form-grid-2">
      <div class="field">
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= esc($data['tanggal']) ?>" required>
      </div>
      <div class="field">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori" required>
          <?php foreach ($opsi_kategori as $k): ?>
            <option value="<?= esc($k) ?>" <?= $data['kategori'] === $k ? 'selected' : '' ?>><?= esc($k) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="field">
      <label for="keterangan">Keterangan</label>
      <input type="text" id="keterangan" name="keterangan" value="<?= esc($data['keterangan']) ?>" maxlength="255" required>
    </div>

    <div class="field">
      <label for="jumlah">Jumlah (Rp)</label>
      <input type="number" id="jumlah" name="jumlah" min="1" step="100" value="<?= (int)$data['jumlah'] ?>" required>
    </div>

    <div class="form-aksi-kanan">
      <a href="pengeluaran.php" class="btn btn-garis">Batal</a>
      <button type="submit" class="btn btn-utama">Simpan Perubahan</button>
    </div>
  </form>
</section>

<?php include "footer.php"; ?>
