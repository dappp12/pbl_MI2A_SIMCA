<?php
// index.php - pintu masuk aplikasi
require_once "koneksi.php";

if (isset($_SESSION['user_id'])) {
    header("Location: " . halaman_awal($_SESSION['role']));
} else {
    header("Location: login.php");
}
exit;