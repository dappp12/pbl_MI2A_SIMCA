<?php
require_once __DIR__ . '/../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: /SIMCAKASIR/login.php");
    exit;
}

// Ambil data kasir
$nama_kasir = $_SESSION['nama'] ?? 'Kasir';
$id_kasir = $_SESSION['user_id'];

// Fungsi untuk menampilkan teks dengan aman
function e($teks)
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Tanggal hari ini
$hari = [
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu'
];

$bulan = [
    'January' => 'Januari',
    'February' => 'Februari',
    'March' => 'Maret',
    'April' => 'April',
    'May' => 'Mei',
    'June' => 'Juni',
    'July' => 'Juli',
    'August' => 'Agustus',
    'September' => 'September',
    'October' => 'Oktober',
    'November' => 'November',
    'December' => 'Desember'
];

$tanggal = date('l, d F Y');
$tanggal = str_replace(array_keys($hari), array_values($hari), $tanggal);
$tanggal = str_replace(array_keys($bulan), array_values($bulan), $tanggal);

// Menghitung penjualan hari ini
$queryPenjualan = mysqli_query($koneksi, "
    SELECT SUM(total_akhir) AS total_penjualan
    FROM transaksi
    WHERE id_kasir = '$id_kasir'
    AND DATE(tanggal_transaksi) = CURDATE()
    AND status_transaksi = 'selesai'
");

$dataPenjualan = mysqli_fetch_assoc($queryPenjualan);
$total_penjualan = $dataPenjualan['total_penjualan'] ?? 0;

// Menghitung transaksi hari ini
$queryTransaksi = mysqli_query($koneksi, "
    SELECT COUNT(*) AS jumlah_transaksi
    FROM transaksi
    WHERE id_kasir = '$id_kasir'
    AND DATE(tanggal_transaksi) = CURDATE()
    AND status_transaksi = 'selesai'
");

$dataTransaksi = mysqli_fetch_assoc($queryTransaksi);
$jumlah_transaksi = $dataTransaksi['jumlah_transaksi'] ?? 0;

// Mengambil diskon aktif
$queryDiskon = mysqli_query($koneksi, "
    SELECT *
    FROM potongan_harga
    WHERE status = 'aktif'
    AND CURDATE() BETWEEN tanggal_mulai AND tanggal_akhir
    ORDER BY tanggal_akhir ASC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Beranda Kasir | Soedoet Coffee</title>

    <link rel="stylesheet" href="/SIMCAKASIR/assets/css/kasir.css?v=11">


</head>

<body>

    <div class="app">

        <!-- SIDEBAR -->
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
                <a href="beranda_kasir.php"
                    class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'beranda_kasir.php' ? 'active' : '' ?>">
                    Beranda
                </a>

                <a href="kasir.php"
                    class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'kasir.php' ? 'active' : '' ?>">
                    Transaksi
                </a>

                <a href="list_menu.php"
                    class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'list_menu.php' ? 'active' : '' ?>">
                    List Menu
                </a>

                <a href="#" class="nav-item">Diskon</a>
                <a href="riwayat_transaksi.php" class="nav-item">Riwayat Transaksi</a>
            </nav>

            <a href="/SIMCAKASIR/logout.php" class="logout">Keluar</a>

        </aside>
        <!-- KONTEN UTAMA -->
        <main class="main-content">

            <!-- HEADER -->
            <header class="topbar">

                <div>
                    <p>SOEDOET COFFEE / KASIR</p>

                    <h1>
                        Selamat datang, <?= e($nama_kasir); ?>
                    </h1>

                    <div class="date-info">
                        <?= $tanggal; ?>
                    </div>
                </div>

                <a href="kasir.php" class="checkout-button"
                    style="width:auto; text-decoration:none; margin:0;">
                    + Tambah Transaksi
                </a>

            </header>

            <!-- RINGKASAN -->
            <section class="dashboard-summary">

                <div class="summary-card">

                    <p>Penjualan saya hari ini</p>

                    <h2>
                        Rp <?= number_format($total_penjualan, 0, ',', '.'); ?>
                    </h2>

                </div>

                <div class="summary-card">

                    <p>Transaksi hari ini</p>

                    <h2><?= $jumlah_transaksi; ?></h2>

                </div>

                <div class="summary-card">

                    <p>Pesanan tersimpan</p>

                    <h2>0</h2>

                </div>

            </section>

            <!-- PESANAN DAN DISKON -->
            <section class="dashboard-content">

                <!-- PESANAN TERSIMPAN -->
                <div class="dashboard-panel">

                    <h2>Pesanan Tersimpan</h2>

                    <div class="empty-message">
                        Belum ada pesanan tersimpan.
                    </div>

                </div>

                <!-- DISKON AKTIF -->
                <div class="dashboard-panel">

                    <h2>Diskon Aktif</h2>

                    <?php if ($queryDiskon && mysqli_num_rows($queryDiskon) > 0) { ?>

                        <?php while ($diskon = mysqli_fetch_assoc($queryDiskon)) { ?>

                            <div class="discount-item">

                                <div>

                                    <strong>
                                        <?= e($diskon['nama_potongan']); ?>
                                    </strong>

                                    <p>

                                        <?php if ($diskon['jenis_potongan'] == 'persen') { ?>

                                            <?= $diskon['nilai_potongan']; ?>%

                                        <?php } else { ?>

                                            Rp <?= number_format($diskon['nilai_potongan'], 0, ',', '.'); ?>

                                        <?php } ?>

                                        · Berlaku sampai
                                        <?= date('d-m-Y', strtotime($diskon['tanggal_akhir'])); ?>

                                    </p>

                                </div>

                                <a href="kasir.php" class="discount-button">
                                    Pakai
                                </a>

                            </div>

                        <?php } ?>

                    <?php } else { ?>

                        <div class="empty-message">
                            Belum ada diskon aktif.
                        </div>

                    <?php } ?>

                </div>

            </section>

        </main>

    </div>

</body>

</html>