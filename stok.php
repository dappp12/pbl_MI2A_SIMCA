<?php
// stok.php - Kelola Stok & Riwayat Perubahan Stok (desain 09 Kelola Stok)
require_once "koneksi.php";
wajib_login('admin');

$cari   = trim($_GET['cari'] ?? '');
$filter = ($_GET['status'] ?? 'semua') === 'menipis' ? 'menipis' : 'semua';

// Hitung total bahan menipis
$res_jml_m = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM bahan_baku WHERE stok_saat_ini <= stok_minimum");
$jml_menipis = (int)(mysqli_fetch_assoc($res_jml_m)['jml'] ?? 0);

// Query daftar bahan baku
$sql = "SELECT b.id_bahan, b.nama_bahan, b.satuan, b.stok_saat_ini, b.stok_minimum,
               b.harga_per_satuan, s.nama_supplier
        FROM bahan_baku b
        LEFT JOIN supplier s ON s.id_supplier = b.id_supplier
        WHERE 1=1";
$tipe = "";
$param = [];
if ($filter === 'menipis') {
    $sql .= " AND b.stok_saat_ini <= b.stok_minimum";
}
if ($cari !== '') {
    $sql .= " AND b.nama_bahan LIKE ?";
    $tipe .= "s";
    $param[] = '%' . $cari . '%';
}
$sql .= " ORDER BY (b.stok_saat_ini <= b.stok_minimum) DESC, b.nama_bahan ASC";
$stmt = mysqli_prepare($koneksi, $sql);
if ($tipe !== '') {
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$daftar_bahan = [];
while ($r = mysqli_fetch_assoc($res)) {
    $daftar_bahan[] = $r;
}

// Query riwayat perubahan stok terbaru
$riwayat = [];
$res_riw = mysqli_query($koneksi,
    "SELECT ps.tanggal_pergerakan, ps.jenis_pergerakan, ps.jumlah, ps.total_harga,
            ps.nomor_referensi, ps.keterangan, b.nama_bahan, b.satuan,
            COALESCE(NULLIF(p.nama, ''), p.nama_pengguna) AS nama_pencatat
     FROM pergerakan_stok ps
     JOIN bahan_baku b ON b.id_bahan = ps.id_bahan
     LEFT JOIN pengguna p ON p.id_pengguna = ps.pencatat_id
     ORDER BY ps.tanggal_pergerakan DESC, ps.id_pergerakan DESC
     LIMIT 25");
if ($res_riw) {
    while ($r = mysqli_fetch_assoc($res_riw)) {
        $riwayat[] = $r;
    }
}

$judul      = "Kelola Stok";
$subjudul   = "Pantau stok bahan dan pergerakan stok.";
$menu_aktif = "stok.php";
$aksi_header =
    '<a href="tambah_stok.php" class="btn btn-garis">Stok Masuk</a>' .
    '<a href="edit_stok.php?mode=penyesuaian" class="btn btn-garis">Penyesuaian Stok</a>' .
    '<a href="edit_stok.php?mode=tambah" class="btn btn-utama">+ Tambah Bahan</a>';
include "header.php";
?>

<?php if ($jml_menipis > 0): ?>
  <div class="alert alert-peringatan" role="status">
    <strong>Perhatian:</strong> <?= $jml_menipis ?> bahan berada di bawah atau sama dengan batas stok minimum.
  </div>
<?php endif; ?>

<form class="toolbar-filter" method="get" action="stok.php">
  <input type="text" class="cari-input" name="cari" value="<?= esc($cari) ?>" placeholder="Cari nama bahan...">
  <input type="hidden" name="status" value="<?= esc($filter) ?>">
  <button type="submit" class="btn btn-garis btn-kecil">Cari</button>
  <div class="filter-grup">
    <a href="stok.php?status=semua<?= $cari !== '' ? '&cari=' . urlencode($cari) : '' ?>" class="btn-filter <?= $filter === 'semua' ? 'aktif' : '' ?>">Semua</a>
    <a href="stok.php?status=menipis<?= $cari !== '' ? '&cari=' . urlencode($cari) : '' ?>" class="btn-filter <?= $filter === 'menipis' ? 'aktif' : '' ?>">Menipis</a>
  </div>
</form>

<section class="kartu">
  <div class="kartu-kepala">
    <h2>Daftar bahan</h2>
  </div>
  <div class="tabel-wrap">
    <table class="tabel">
      <thead>
        <tr>
          <th>Bahan</th>
          <th>Satuan</th>
          <th class="tabel-kanan">Stok</th>
          <th class="tabel-kanan">Minimum</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($daftar_bahan)): ?>
          <?php foreach ($daftar_bahan as $bh):
            $menipis = ((float)$bh['stok_saat_ini'] <= (float)$bh['stok_minimum']);
          ?>
            <tr>
              <td>
                <strong><?= esc($bh['nama_bahan']) ?></strong>
                <?php if (!empty($bh['nama_supplier'])): ?>
                  <p class="muted-kecil"><?= esc($bh['nama_supplier']) ?></p>
                <?php endif; ?>
              </td>
              <td><?= esc($bh['satuan']) ?></td>
              <td class="tabel-kanan"><strong><?= esc(angka_stok($bh['stok_saat_ini'])) ?></strong></td>
              <td class="tabel-kanan"><?= esc(angka_stok($bh['stok_minimum'])) ?></td>
              <td>
                <span class="badge <?= $menipis ? 'badge-menipis' : 'badge-aman' ?>">
                  <?= $menipis ? 'Menipis' : 'Aman' ?>
                </span>
              </td>
              <td>
                <div class="aksi-sel">
                  <a href="edit_stok.php?mode=edit&id=<?= (int)$bh['id_bahan'] ?>" class="btn btn-garis btn-kecil">Edit</a>
                  <button type="button" class="btn btn-garis btn-kecil"
                          data-hapus-url="hapus_stok.php"
                          data-hapus-id="<?= (int)$bh['id_bahan'] ?>"
                          data-hapus-nama="<?= esc($bh['nama_bahan']) ?>">Hapus</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="kosong-info">Belum ada data bahan baku.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="kartu">
  <div class="kartu-kepala">
    <h2>Riwayat Perubahan Stok</h2>
  </div>
  <div class="tabel-wrap">
    <table class="tabel">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Bahan</th>
          <th>Jenis</th>
          <th class="tabel-kanan">Jumlah</th>
          <th>Keterangan</th>
          <th>Pencatat</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($riwayat)): ?>
          <?php foreach ($riwayat as $rw):
            $badge_cls = $rw['jenis_pergerakan'] === 'masuk' ? 'badge-aman' : ($rw['jenis_pergerakan'] === 'keluar' ? 'badge-habis' : 'badge-krem');
            $tanda = $rw['jenis_pergerakan'] === 'keluar' ? '-' : ($rw['jenis_pergerakan'] === 'masuk' ? '+' : '');
          ?>
            <tr>
              <td><?= esc(date('d/m/Y H:i', strtotime($rw['tanggal_pergerakan']))) ?></td>
              <td><strong><?= esc($rw['nama_bahan']) ?></strong></td>
              <td><span class="badge <?= $badge_cls ?>"><?= esc(ucfirst($rw['jenis_pergerakan'])) ?></span></td>
              <td class="tabel-kanan"><?= $tanda . esc(angka_stok($rw['jumlah'])) ?> <?= esc($rw['satuan']) ?></td>
              <td><?= esc($rw['keterangan'] ?: ($rw['nomor_referensi'] ?: '-')) ?></td>
              <td><?= esc($rw['nama_pencatat'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="kosong-info">Belum ada riwayat perubahan stok.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include "footer.php"; ?>
