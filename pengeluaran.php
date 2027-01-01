<?php
// pengeluaran.php - Pencatatan pengeluaran operasional (butuh database/tambahan.sql)
require_once "koneksi.php";
wajib_login('admin');

$tabel_ada = cek_tabel_ada($koneksi, 'pengeluaran');
$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$cari   = trim($_GET['cari'] ?? '');

$daftar = [];
$total_pengeluaran = 0;

if ($tabel_ada) {
    $sql = "SELECT pg.id_pengeluaran, pg.tanggal, pg.kategori, pg.keterangan, pg.jumlah,
                   COALESCE(NULLIF(u.nama, ''), u.nama_pengguna) AS pencatat
            FROM pengeluaran pg
            LEFT JOIN pengguna u ON u.id_pengguna = pg.pencatat_id
            WHERE pg.tanggal BETWEEN ? AND ?";
    $tipe = "ss";
    $param = [$dari, $sampai];
    if ($cari !== '') {
        $sql .= " AND (pg.kategori LIKE ? OR pg.keterangan LIKE ?)";
        $tipe .= "ss";
        $like = '%' . $cari . '%';
        $param[] = $like;
        $param[] = $like;
    }
    $sql .= " ORDER BY pg.tanggal DESC, pg.id_pengeluaran DESC";
    $st = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($st, $tipe, ...$param);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
        $daftar[] = $r;
        $total_pengeluaran += (int)$r['jumlah'];
    }
}

$judul      = "Pengeluaran";
$subjudul   = "Catat biaya operasional kafe di luar pembelian stok otomatis.";
$menu_aktif = "pengeluaran.php";
$aksi_header = $tabel_ada ? '<a href="tambah_pengeluaran.php" class="btn btn-utama">+ Tambah Pengeluaran</a>' : '';
include "header.php";
?>

<?php if (!$tabel_ada): ?>
  <section class="kartu">
    <div class="alert alert-peringatan" style="margin-bottom:10px;">
      <strong>Tabel <code>pengeluaran</code> belum tersedia di database <code>simca</code>.</strong>
    </div>
    <p class="muted-kecil">
      Jalankan file SQL <code>database/tambahan.sql</code> di phpMyAdmin / HeidiSQL / terminal MySQL untuk mengaktifkan fitur pencatatan pengeluaran.
    </p>
  </section>
<?php else: ?>
  <form class="toolbar-filter" method="get" action="pengeluaran.php">
    <input type="date" class="input-tgl" name="dari" value="<?= esc($dari) ?>">
    <span class="muted-kecil">s/d</span>
    <input type="date" class="input-tgl" name="sampai" value="<?= esc($sampai) ?>">
    <input type="text" class="cari-input" name="cari" value="<?= esc($cari) ?>" placeholder="Cari kategori / keterangan...">
    <button type="submit" class="btn btn-garis btn-kecil">Filter</button>
  </form>

  <section class="grid-kpi grid-kpi-3">
    <div class="kartu kartu-kpi">
      <p class="kpi-label">Total pengeluaran</p>
      <p class="kpi-nilai"><?= rupiah($total_pengeluaran) ?></p>
    </div>
    <div class="kartu kartu-kpi">
      <p class="kpi-label">Jumlah catatan</p>
      <p class="kpi-nilai"><?= count($daftar) ?></p>
    </div>
    <div class="kartu kartu-kpi">
      <p class="kpi-label">Rata-rata per catatan</p>
      <p class="kpi-nilai"><?= rupiah(count($daftar) > 0 ? round($total_pengeluaran / count($daftar)) : 0) ?></p>
    </div>
  </section>

  <section class="kartu">
    <div class="kartu-kepala">
      <h2>Daftar Pengeluaran</h2>
    </div>
    <div class="tabel-wrap">
      <table class="tabel">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Kategori</th>
            <th>Keterangan</th>
            <th>Pencatat</th>
            <th class="tabel-kanan">Jumlah</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($daftar)): ?>
            <?php foreach ($daftar as $pg): ?>
              <tr>
                <td><?= esc(tanggal_pendek($pg['tanggal'])) ?> <?= esc(date('Y', strtotime($pg['tanggal']))) ?></td>
                <td><span class="badge badge-krem"><?= esc($pg['kategori']) ?></span></td>
                <td><?= esc($pg['keterangan']) ?></td>
                <td><?= esc($pg['pencatat'] ?: '-') ?></td>
                <td class="tabel-kanan"><strong><?= rupiah($pg['jumlah']) ?></strong></td>
                <td>
                  <div class="aksi-sel">
                    <a href="edit_pengeluaran.php?id=<?= (int)$pg['id_pengeluaran'] ?>" class="btn btn-garis btn-kecil">Edit</a>
                    <button type="button" class="btn btn-garis btn-kecil"
                            data-hapus-url="hapus_pengeluaran.php"
                            data-hapus-id="<?= (int)$pg['id_pengeluaran'] ?>"
                            data-hapus-nama="<?= esc($pg['keterangan']) ?>">Hapus</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="6" class="kosong-info">Belum ada catatan pengeluaran pada periode ini.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php include "footer.php"; ?>
