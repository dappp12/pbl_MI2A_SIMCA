<?php
// hapus_stok.php - Hapus bahan baku lewat POST + CSRF (tolak jika sudah punya riwayat/resep)
require_once "koneksi.php";
wajib_login('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: stok.php");
    exit;
}
if (!cek_csrf()) {
    set_flash('error', 'Token keamanan tidak valid.');
    header("Location: stok.php");
    exit;
}

$id_bahan = (int)($_POST['id'] ?? 0);
$st = mysqli_prepare($koneksi, "SELECT nama_bahan FROM bahan_baku WHERE id_bahan = ? LIMIT 1");
mysqli_stmt_bind_param($st, "i", $id_bahan);
mysqli_stmt_execute($st);
$bahan = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

if (!$bahan) {
    set_flash('error', 'Bahan baku tidak ditemukan.');
    header("Location: stok.php");
    exit;
}

$st_log = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jml FROM pergerakan_stok WHERE id_bahan = ?");
mysqli_stmt_bind_param($st_log, "i", $id_bahan);
mysqli_stmt_execute($st_log);
$jml_log = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($st_log))['jml'] ?? 0);

$st_rsp = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jml FROM rincian_resep WHERE id_bahan = ?");
mysqli_stmt_bind_param($st_rsp, "i", $id_bahan);
mysqli_stmt_execute($st_rsp);
$jml_rsp = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($st_rsp))['jml'] ?? 0);

if ($jml_log > 0 || $jml_rsp > 0) {
    set_flash('peringatan', 'Bahan "' . $bahan['nama_bahan'] . '" sudah memiliki riwayat stok atau dipakai di resep menu sehingga tidak boleh dihapus.');
    header("Location: stok.php");
    exit;
}

$st_del = mysqli_prepare($koneksi, "DELETE FROM bahan_baku WHERE id_bahan = ?");
mysqli_stmt_bind_param($st_del, "i", $id_bahan);
if (mysqli_stmt_execute($st_del)) {
    set_flash('sukses', 'Bahan "' . $bahan['nama_bahan'] . '" berhasil dihapus.');
} else {
    set_flash('error', 'Gagal menghapus bahan baku.');
}
header("Location: stok.php");
exit;
