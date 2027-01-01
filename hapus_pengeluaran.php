<?php
// hapus_pengeluaran.php - Hapus catatan pengeluaran lewat POST + CSRF
require_once "koneksi.php";
wajib_login('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pengeluaran.php");
    exit;
}
if (!cek_csrf()) {
    set_flash('error', 'Token keamanan tidak valid.');
    header("Location: pengeluaran.php");
    exit;
}
if (!cek_tabel_ada($koneksi, 'pengeluaran')) {
    set_flash('peringatan', 'Tabel pengeluaran belum ada.');
    header("Location: pengeluaran.php");
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$st = mysqli_prepare($koneksi, "DELETE FROM pengeluaran WHERE id_pengeluaran = ?");
mysqli_stmt_bind_param($st, "i", $id);
if (mysqli_stmt_execute($st) && mysqli_stmt_affected_rows($st) > 0) {
    set_flash('sukses', 'Catatan pengeluaran berhasil dihapus.');
} else {
    set_flash('error', 'Data pengeluaran tidak ditemukan.');
}
header("Location: pengeluaran.php");
exit;
