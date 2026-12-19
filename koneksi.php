<?php
// koneksi.php - koneksi ke database MySQL (database: simca)
$host = "localhost";
$user = "root";
$pass = "";          // Laragon default kosong
$db   = "simca";

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal. Periksa pengaturan di koneksi.php.");
}
mysqli_set_charset($koneksi, "utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('NAMA_KAFE', 'Sudut Kafe');

// Halaman tujuan setelah login, sesuai peran (admin / kasir).
function halaman_awal($role) {
    return $role === 'admin' ? 'dashboard_owner.php' : 'kasir.php';
}

// Dipakai di halaman yang wajib login. Contoh: wajib_login('admin');
function wajib_login($role = null) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
    if ($role !== null && $_SESSION['role'] !== $role) {
        header("Location: " . halaman_awal($_SESSION['role']));
        exit;
    }
}