   <?php
    require_once __DIR__ . '/../koneksi.php';

    // Wajib login terlebih dahulu
    if (!isset($_SESSION['user_id'])) {
        header("Location: /SIMCAKASIR/login.php");
        exit;
    }

    // Admin dan kasir boleh mengakses halaman ini
    if (!in_array($_SESSION['role'] ?? '', ['admin', 'kasir'], true)) {
        header("Location: /SIMCAKASIR/login.php");
        exit;
    }


    // Ambil kategori menu.
    $sqlKategori = "SELECT id_kategori, nama_kategori
                    FROM kategori_menu
                    ORDER BY nama_kategori ASC";
    $resultKategori = mysqli_query($koneksi, $sqlKategori);

    $kategori = [];
    if ($resultKategori) {
        while ($row = mysqli_fetch_assoc($resultKategori)) {
            $kategori[] = $row;
        }
    }

    // Ambil menu yang tersedia.
    $sqlMenu = "SELECT
                m.id_menu,
                m.nama_menu,
                m.harga_jual,
                m.foto_menu,
                m.status_ketersediaan,
                m.id_kategori,
                k.nama_kategori
            FROM menu m
            INNER JOIN kategori_menu k
                ON m.id_kategori = k.id_kategori
            WHERE m.status_ketersediaan = 'tersedia'
            ORDER BY m.nama_menu ASC";

    $resultMenu = mysqli_query($koneksi, $sqlMenu);

    $menu = [];
    if ($resultMenu) {
        while ($row = mysqli_fetch_assoc($resultMenu)) {
            $menu[] = $row;
        }
    }

    function e($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
    ?>
   <!DOCTYPE html>
   <html lang="id">

   <head>
       <meta charset="UTF-8">
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
       <title>Transaksi Kasir | Soedoet Coffee</title>
       <link rel="stylesheet" href="/SIMCAKASIR/assets/css/kasir.css?v=11">
       <meta
           name="csrf-token"
           content="<?= e($_SESSION['csrf_token']) ?>">
   </head>

   <body>

       <div class="app">

           <aside class="sidebar">
               <div class="brand">
                   <img src="/SIMCAKASIR/assets/images/logocafe.jpeg"
                       alt="Logo Soedoet Coffee"
                       class="brand-logo">
                   <div>
                       <h2>Soedoet</h2>
                       <span>COFFEE SHOP</span>
                   </div>
               </div>

               <div class="user-profile">
                   <div class="avatar">
                       <?= strtoupper(substr($_SESSION['nama'] ?? 'K', 0, 1)) ?>
                   </div>
                   <div>
                       <strong><?= e($_SESSION['nama'] ?? 'Kasir') ?></strong>
                       <small><?= e($_SESSION['role'] ?? 'kasir') ?></small>
                   </div>
               </div>

               <p class="nav-label">MENU UTAMA</p>

               <nav>
                   <a href="beranda_kasir.php" class="nav-item">
                       Beranda
                   </a>
                   <a href="kasir.php" class="nav-item active">
                       Transaksi
                   </a>
                   <a href="list_menu.php" class="nav-item">
                       List Menu
                   </a>
                   <a href="#" class="nav-item">
                       Diskon
                   </a>
                   <a href="riwayat_transaksi.php" class="nav-item">
                       Riwayat Transaksi
                   </a>
               </nav>

               <a href="/SIMCAKASIR/logout.php" class="logout">Keluar</a>
           </aside>

           <main class="main-content">

               <header class="topbar">
                   <div>
                       <p>SOEDOET COFFEE / KASIR</p>
                       <h1>Transaksi</h1>
                   </div>
                   <div class="date-info" id="currentDate"></div>
               </header>

               <div class="workspace">

                   <section class="menu-section">
                       <div class="section-heading">
                           <div>
                               <h2>Pilih Menu</h2>
                               <p>Pilih menu favorit pelanggan.</p>
                           </div>
                           <span class="menu-count">
                               <?= count($menu) ?> Menu tersedia
                           </span>
                       </div>

                       <div class="search-box">
                           <span>⌕</span>
                           <input
                               type="search"
                               id="searchMenu"
                               placeholder="Cari nama menu...">
                       </div>

                       <div class="category-list">
                           <button class="category-btn active" data-category="all">
                               Semua
                           </button>

                           <?php foreach ($kategori as $kat): ?>
                               <button
                                   class="category-btn"
                                   data-category="<?= e($kat['id_kategori']) ?>">
                                   <?= e($kat['nama_kategori']) ?>
                               </button>
                           <?php endforeach; ?>
                       </div>

                       <div class="menu-grid" id="menuGrid">

                           <?php foreach ($menu as $item): ?>
                               <article
                                   class="menu-card"
                                   data-id="<?= (int)$item['id_menu'] ?>"
                                   data-name="<?= e($item['nama_menu']) ?>"
                                   data-price="<?= (int)$item['harga_jual'] ?>"
                                   data-category="<?= (int)$item['id_kategori'] ?>">

                                   <div class="menu-image">
                                       <?php if (!empty($item['foto_menu'])): ?>
                                           <img
                                               src="<?= e($item['foto_menu']) ?>"
                                               alt="<?= e($item['nama_menu']) ?>"
                                               onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                           <div class="image-placeholder" style="display:none;">

                                           </div>
                                       <?php else: ?>
                                           <div class="image-placeholder"></div>
                                       <?php endif; ?>
                                   </div>

                                   <div class="menu-info">
                                       <span class="menu-category">
                                           <?= e($item['nama_kategori']) ?>
                                       </span>

                                       <h3><?= e($item['nama_menu']) ?></h3>

                                       <div class="menu-bottom">
                                           <strong>
                                               Rp <?= number_format($item['harga_jual'], 0, ',', '.') ?>
                                           </strong>

                                           <button
                                               type="button"
                                               class="add-button"
                                               aria-label="Tambah <?= e($item['nama_menu']) ?>">+</button>
                                       </div>
                                   </div>

                               </article>
                           <?php endforeach; ?>

                           <div class="empty-menu" id="emptyMenu"
                               style="display:none;">
                               Menu tidak ditemukan.
                           </div>

                       </div>
                   </section>

                   <aside class="cart-section">

                       <div class="cart-heading">
                           <div>
                               <h2>Keranjang</h2>
                               <p>Daftar pesanan pelanggan</p>
                           </div>
                           <span class="cart-counter" id="cartCount">0</span>
                       </div>

                       <div class="customer-form">
                           <label for="customerName">Nama Pelanggan</label>
                           <input
                               type="text"
                               id="customerName"
                               placeholder="Masukkan nama pelanggan"
                               maxlength="100">

                           <label for="orderType">Jenis Pesanan</label>
                           <select id="orderType">
                               <option value="dine-in">Dine In</option>
                               <option value="take-away">Take Away</option>
                           </select>
                       </div>

                       <div class="cart-items" id="cartItems">
                           <div class="cart-empty">
                               <strong>Keranjang masih kosong</strong>
                               <p>Pilih menu untuk memulai transaksi.</p>
                           </div>
                       </div>

                       <div class="cart-summary">
                           <div class="summary-row">
                               <span>Total Item</span>
                               <strong id="totalItems">0</strong>
                           </div>

                           <div class="summary-row total-row">
                               <span>Subtotal</span>
                               <strong id="subtotal">Rp 0</strong>
                           </div>

                           <button
                               type="button"
                               class="checkout-button"
                               id="checkoutButton"
                               disabled>
                               Lanjut Pembayaran →
                           </button>
                       </div>

                   </aside>

               </div>
           </main>
       </div>

       <!-- PEMBAYARAN -->

       <div class="payment-overlay" id="paymentModal" hidden>
           <div class="payment-modal">
               <div class="payment-header">
                   <div>
                       <h2>Pembayaran</h2>
                       <p>Selesaikan transaksi pelanggan</p>
                   </div>
                   <button type="button" id="closePayment">Tutup</button>
               </div>

               <div class="payment-total">
                   <span>Total Tagihan</span>
                   <strong id="paymentTotal">Rp 0</strong>
               </div>

               <label for="paymentMethod">Metode Pembayaran</label>
               <select id="paymentMethod">
                   <option value="tunai">Tunai</option>
                   <option value="QRIS">QRIS</option>
                   <option value="debit">Debit</option>
               </select>

               <div id="cashPayment">
                   <label for="cashReceived">Uang Diterima</label>
                   <input
                       type="number"
                       id="cashReceived"
                       min="0"
                       step="1"
                       placeholder="Masukkan nominal pembayaran">

                   <div class="change-row">
                       <span>Kembalian</span>
                       <strong id="changeAmount">Rp 0</strong>
                   </div>
               </div>

               <p id="paymentError" class="payment-error" hidden></p>

               <div class="payment-actions">
                   <button type="button" id="cancelPayment">Batal</button>
                   <button type="button" id="confirmPayment">
                       Konfirmasi Pembayaran
                   </button>
               </div>
           </div>
       </div>

       <script src="/SIMCAKASIR/assets/js/kasir.js?v=10"></script>
   </body>

   </html>