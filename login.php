<?php
// login.php - halaman masuk
require_once "koneksi.php";

if (isset($_SESSION['user_id'])) {
    header("Location: " . halaman_awal($_SESSION['role']));
    exit;
}

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

$error         = $_SESSION['error'] ?? '';
$username_lama = $_SESSION['username_lama'] ?? '';
unset($_SESSION['error'], $_SESSION['username_lama']);

$judul = "Masuk";
$halaman_login = true;
include "header.php";
?>
<main class="login">
  <section class="login-visual" aria-hidden="true">
    <div class="brand">
      <span class="brand-ikon">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9h12v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"/><path d="M16 11h1.5a2.5 2.5 0 0 1 0 5H16"/><path d="M8 3v3M12 3v3"/></svg>
      </span>
      <?= NAMA_KAFE ?>
    </div>
    <div class="visual-teks">
      <p class="visual-label">Kasir dan manajemen kafe</p>
      <h2>Satu tempat untuk mengelola kafe.</h2>
      <p>Dari pesanan pertama hingga laporan penjualan.</p>
    </div>
  </section>

  <section class="login-form-wrap">
    <form class="login-form" action="cek_login.php" method="post" autocomplete="on" novalidate>
      <h1>Selamat datang</h1>
      <p class="sub">Masuk dengan akun Anda untuk melanjutkan.</p>

      <?php if ($error): ?>
        <div class="alert" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token']) ?>">

      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= htmlspecialchars($username_lama) ?>"
               placeholder="Masukkan username" autocomplete="username" required autofocus>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input type="password" id="password" name="password" placeholder="Masukkan password"
                 autocomplete="current-password" required>
          <button type="button" class="pw-toggle" id="pwToggle" aria-label="Tampilkan password" aria-pressed="false">Lihat</button>
        </div>
      </div>

      <button type="submit" class="btn-masuk" id="btnMasuk">Masuk</button>
    </form>
  </section>
</main>
<?php include "footer.php"; ?>