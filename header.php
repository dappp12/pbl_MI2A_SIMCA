<?php
// header.php - bagian atas semua halaman.
// Variabel opsional sebelum include:
//   $judul          -> judul tab
//   $halaman_login  -> true untuk halaman tanpa sidebar
//   $menu_aktif     -> nama file menu yang aktif (untuk sidebar)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$judul         = $judul ?? 'Beranda';
$halaman_login = $halaman_login ?? false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($judul) ?> | Sudut Kafe</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Newsreader:opsz,wght@6..72,400;6..72,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="<?= $halaman_login ? 'body-login' : 'body-app' ?>">
<?php if (!$halaman_login): ?>
  <div class="app">
    <?php include "sidebar.php"; ?>
    <div class="app-isi">
      <header class="topbar">
        <button class="menu-btn" id="menuBtn" aria-label="Buka menu">&#9776;</button>
        <h1 class="topbar-judul"><?= htmlspecialchars($judul) ?></h1>
        <div class="topbar-user">
          <span><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></span>
          <small><?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></small>
        </div>
      </header>
      <div class="konten">
<?php endif; ?>