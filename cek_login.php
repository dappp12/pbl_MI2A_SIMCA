<?php
// cek_login.php - memproses form login (tabel: pengguna)
require_once "koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

// Cek token CSRF
if (!isset($_POST['token'], $_SESSION['token']) || !hash_equals($_SESSION['token'], $_POST['token'])) {
    $_SESSION['error'] = "Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.";
    header("Location: login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['error'] = "Isi username dan password.";
    header("Location: login.php");
    exit;
}

$stmt = mysqli_prepare($koneksi,
    "SELECT id_pengguna, nama_pengguna, kata_sandi_terenkripsi, tingkat_pengguna, status_akun
     FROM pengguna WHERE nama_pengguna = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$user  = mysqli_fetch_assoc($hasil);

if ($user && password_verify($password, $user['kata_sandi_terenkripsi'])) {

    // Akun yang dinonaktifkan tidak boleh masuk
    if ($user['status_akun'] !== 'aktif') {
        $_SESSION['error'] = "Akun ini nonaktif. Hubungi admin.";
        $_SESSION['username_lama'] = $username;
        header("Location: login.php");
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id_pengguna'];
    $_SESSION['nama']     = $user['nama_pengguna'];
    $_SESSION['username'] = $user['nama_pengguna'];
    $_SESSION['role']     = $user['tingkat_pengguna'];
    unset($_SESSION['token'], $_SESSION['error']);

    // Catat waktu login terakhir
    $upd = mysqli_prepare($koneksi, "UPDATE pengguna SET login_terakhir = NOW() WHERE id_pengguna = ?");
    mysqli_stmt_bind_param($upd, "i", $user['id_pengguna']);
    mysqli_stmt_execute($upd);

    header("Location: " . halaman_awal($user['tingkat_pengguna']));
    exit;
}

$_SESSION['error']         = "Username atau password salah.";
$_SESSION['username_lama'] = $username;
header("Location: login.php");
exit;