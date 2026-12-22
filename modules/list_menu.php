<?php
require_once __DIR__ . '/../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
// Ambil data kasir
$nama_kasir = $_SESSION['nama'] ?? 'Kasir';
$id_kasir = $_SESSION['user_id'];

// Ambil data kategori
$queryKategori = mysqli_query($koneksi, "
    SELECT * FROM kategori_menu
");

function e($teks)
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}


// Ambil data menu
$queryMenu = mysqli_query($koneksi, "
    SELECT menu.*, kategori_menu.nama_kategori
    FROM menu
    JOIN kategori_menu
    ON menu.id_kategori = kategori_menu.id_kategori
    ORDER BY nama_menu ASC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>List Menu | Soedoet Coffee</title>

    <link rel="stylesheet" href="/SIMCAKASIR/assets/css/kasir.css?v=11">


</head>

<body>

    <div class="app">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="brand">
                <img src="/SIMCAKASIR/assets/images/logocafe.jpeg"
                    class="brand-logo">

                <div>
                    <h2>Soedoet</h2>
                    <span>COFFEE SHOP</span>
                </div>
            </div>
            <div class="user-profile">

                <div class="avatar">
                    <?= strtoupper(substr($nama_kasir, 0, 1)); ?>
                </div>

                <div>
                    <strong><?= e($nama_kasir); ?></strong>
                    <small><?= e($_SESSION['role'] ?? 'kasir'); ?></small>
                </div>

            </div>

            <p class="nav-label">MENU UTAMA</p>

            <nav>
                <a href="beranda_kasir.php" class="nav-item">Beranda</a>
                <a href="kasir.php" class="nav-item">Transaksi</a>
                <a href="list_menu.php" class="nav-item active">List Menu</a>
                <a href="#" class="nav-item">Diskon</a>
                <a href="riwayat_transaksi.php" class="nav-item">Riwayat Transaksi</a>
            </nav>

            <a href="/SIMCAKASIR/logout.php" class="logout">
                Keluar
            </a>

        </aside>

        <!-- KONTEN -->
        <main class="main-content">

            <p>SOEDOET COFFEE / KASIR</p>

            <h1>List Menu</h1>

            <p>Hanya untuk dilihat. Pengelolaan menu dilakukan oleh Admin / Owner.</p>

            <!-- PENCARIAN -->
            <input
                type="text"
                id="cariMenu"
                class="search-menu"
                placeholder="Cari menu...">

            <!-- FILTER KATEGORI -->
            <div class="filter">

                <button class="active" onclick="filterKategori('semua', this)">
                    Semua
                </button>

                <?php while ($kategori = mysqli_fetch_assoc($queryKategori)) { ?>

                    <button
                        onclick="filterKategori('<?php echo $kategori['id_kategori']; ?>', this)">
                        <?php echo $kategori['nama_kategori']; ?>
                    </button>

                <?php } ?>

            </div>

            <!-- DAFTAR MENU -->
            <div class="list-menu">

                <?php while ($menu = mysqli_fetch_assoc($queryMenu)) { ?>

                    <div class="menu-card"
                        data-nama="<?php echo strtolower($menu['nama_menu']); ?>"
                        data-kategori="<?php echo $menu['id_kategori']; ?>">

                        <img
                            src="<?php echo $menu['foto_menu']; ?>"
                            alt="<?php echo $menu['nama_menu']; ?>">

                        <div class="menu-info">

                            <span class="kategori">
                                <?php echo $menu['nama_kategori']; ?>
                            </span>

                            <h3>
                                <?php echo $menu['nama_menu']; ?>
                            </h3>

                            <p class="harga">
                                Rp <?php echo number_format($menu['harga_jual'], 0, ',', '.'); ?>
                            </p>

                            <?php if ($menu['status_ketersediaan'] == 'tersedia') { ?>

                                <span class="status">Tersedia</span>

                            <?php } else { ?>

                                <span class="status habis">Habis</span>

                            <?php } ?>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <p id="pesanKosong" style="display:none; text-align:center;">
                Menu tidak ditemukan.
            </p>

        </main>

    </div>

    <script>
        // Filter kategori
        function filterKategori(kategori, tombol) {

            let menu = document.querySelectorAll('.menu-card');

            document.querySelectorAll('.filter button').forEach(function(btn) {
                btn.classList.remove('active');
            });

            tombol.classList.add('active');

            menu.forEach(function(item) {

                if (kategori == 'semua' || item.dataset.kategori == kategori) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }

            });

            cariMenu();
        }

        // Pencarian menu
        document.getElementById('cariMenu').addEventListener('input', cariMenu);

        function cariMenu() {

            let kataKunci = document.getElementById('cariMenu').value.toLowerCase();

            let menu = document.querySelectorAll('.menu-card');
            let jumlah = 0;

            menu.forEach(function(item) {

                let nama = item.dataset.nama;
                let kategoriAktif = document.querySelector('.filter button.active');

                let tampil = nama.includes(kataKunci);

                if (kategoriAktif && kategoriAktif.textContent.trim() !== 'Semua') {
                    tampil = tampil && item.style.display !== 'none';
                }

                if (tampil) {
                    item.style.display = '';
                    jumlah++;
                } else {
                    item.style.display = 'none';
                }

            });

            document.getElementById('pesanKosong').style.display =
                jumlah == 0 ? 'block' : 'none';
        }
    </script>

</body>

</html>