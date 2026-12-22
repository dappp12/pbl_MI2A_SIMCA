<?php
require_once __DIR__ . '/../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: /SIMCAKASIR/login.php");
    exit;
}

// Admin dan kasir boleh mengakses
if (!in_array($_SESSION['role'] ?? '', ['admin', 'kasir'], true)) {
    header("Location: /SIMCAKASIR/login.php");
    exit;
}

// Fungsi keamanan output
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Ambil filter dari URL
$cari = trim($_GET['cari'] ?? '');
$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';
$status = $_GET['status'] ?? '';

// Susun query riwayat transaksi
$sql = "SELECT
            t.id_transaksi,
            t.tanggal_transaksi,
            t.nama_pelanggan,
            t.jenis_pesanan,
            t.total_akhir,
            t.metode_pembayaran,
            t.status_transaksi,
            p.nama_pengguna AS nama_kasir
        FROM transaksi t
        INNER JOIN pengguna p ON t.id_kasir = p.id_pengguna
        WHERE 1=1";

$types = "";
$params = [];

// Kasir hanya melihat transaksi miliknya
if ($_SESSION['role'] === 'kasir') {
    $sql .= " AND t.id_kasir = ?";
    $types .= "i";
    $params[] = $_SESSION['user_id'];
}

// Pencarian ID transaksi atau nama pelanggan
if ($cari !== '') {
    $sql .= " AND (CAST(t.id_transaksi AS CHAR) LIKE ? OR t.nama_pelanggan LIKE ?)";
    $types .= "ss";
    $keyword = "%$cari%";
    $params[] = $keyword;
    $params[] = $keyword;
}

// Filter tanggal awal
if ($tanggal_awal !== '') {
    $sql .= " AND DATE(t.tanggal_transaksi) >= ?";
    $types .= "s";
    $params[] = $tanggal_awal;
}

// Filter tanggal akhir
if ($tanggal_akhir !== '') {
    $sql .= " AND DATE(t.tanggal_transaksi) <= ?";
    $types .= "s";
    $params[] = $tanggal_akhir;
}

// Filter status
if ($status !== '') {
    $sql .= " AND t.status_transaksi = ?";
    $types .= "s";
    $params[] = $status;
}

$sql .= " ORDER BY t.tanggal_transaksi DESC";

// Jalankan query
$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die("Query riwayat transaksi gagal disiapkan.");
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Simpan hasil transaksi
$transaksi = [];

while ($row = mysqli_fetch_assoc($result)) {
    $transaksi[] = $row;
}

// Hitung total transaksi yang tampil
$total_transaksi = count($transaksi);
$total_penjualan = 0;

foreach ($transaksi as $item) {
    if ($item['status_transaksi'] === 'selesai') {
        $total_penjualan += (int)$item['total_akhir'];
    }
}

mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi | Soedoet Coffee</title>

    <link rel="stylesheet" href="/SIMCAKASIR/assets/css/kasir.css">
    <link rel="stylesheet" href="/SIMCAKASIR/assets/css/riwayat.css">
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
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'K', 0, 1)); ?>
                </div>

                <div>
                    <strong><?= e($_SESSION['nama'] ?? 'Kasir'); ?></strong>
                    <small><?= e($_SESSION['role']); ?></small>
                </div>
            </div>

            <p class="nav-label">MENU UTAMA</p>

            <nav>
                <a href="beranda_kasir.php" class="nav-item">
                    Beranda
                </a>
                <a href="kasir.php" class="nav-item">
                    Transaksi
                </a>

                <a href="list_menu.php" class="nav-item">
                    List Menu
                </a>

                <a href="#" class="nav-item">
                    Diskon
                </a>

                <a href="riwayat_transaksi.php" class="nav-item active">
                    Riwayat Transaksi
                </a>
            </nav>

            <a href="/SIMCAKASIR/logout.php" class="logout">
                Keluar
            </a>

        </aside>

        <!-- KONTEN UTAMA -->
        <main class="main-content">

            <header class="topbar">
                <div>
                    <p>SOEDOET COFFEE / KASIR</p>
                    <h1>Riwayat Transaksi</h1>
                </div>

                <div class="date-info">
                    <?= date('d M Y'); ?>
                </div>
            </header>

            <div class="history-container">

                <!-- RINGKASAN -->
                <section class="history-summary">

                    <div class="summary-card">
                        <span>Total Transaksi Ditampilkan</span>
                        <h2><?= $total_transaksi; ?></h2>
                    </div>

                    <div class="summary-card">
                        <span>Total Penjualan Selesai</span>
                        <h2>Rp <?= number_format($total_penjualan, 0, ',', '.'); ?></h2>
                    </div>

                </section>

                <!-- FILTER -->
                <section class="history-panel">

                    <div class="history-heading">
                        <div>
                            <h2>Daftar Transaksi</h2>
                            <p>Lihat dan cari transaksi yang sudah tercatat.</p>
                        </div>
                    </div>

                    <form method="GET" class="filter-form">

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari ID atau nama pelanggan..."
                            value="<?= e($cari); ?>">

                        <input
                            type="date"
                            name="tanggal_awal"
                            value="<?= e($tanggal_awal); ?>"
                            title="Tanggal awal">

                        <input
                            type="date"
                            name="tanggal_akhir"
                            value="<?= e($tanggal_akhir); ?>"
                            title="Tanggal akhir">

                        <select name="status">
                            <option value="">Semua Status</option>
                            <option value="selesai" <?= $status === 'selesai' ? 'selected' : ''; ?>>
                                Selesai
                            </option>
                            <option value="batal" <?= $status === 'batal' ? 'selected' : ''; ?>>
                                Batal
                            </option>
                        </select>

                        <button type="submit" class="btn-filter">
                            Cari
                        </button>

                        <a href="riwayat_transaksi.php" class="btn-reset">
                            Reset
                        </a>

                    </form>

                    <!-- TABEL TRANSAKSI -->
                    <div class="table-wrapper">

                        <table class="history-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>ID Transaksi</th>
                                    <th>Tanggal</th>
                                    <th>Pelanggan</th>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <th>Kasir</th>
                                    <?php endif; ?>
                                    <th>Pesanan</th>
                                    <th>Pembayaran</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($transaksi) > 0): ?>

                                    <?php foreach ($transaksi as $index => $item): ?>

                                        <tr>
                                            <td><?= $index + 1; ?></td>

                                            <td>
                                                <strong>#<?= (int)$item['id_transaksi']; ?></strong>
                                            </td>

                                            <td>
                                                <?= date('d/m/Y H:i', strtotime($item['tanggal_transaksi'])); ?>
                                            </td>

                                            <td>
                                                <?= e($item['nama_pelanggan'] ?: 'Umum'); ?>
                                            </td>

                                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                                <td><?= e($item['nama_kasir']); ?></td>
                                            <?php endif; ?>

                                            <td>
                                                <?= e($item['jenis_pesanan']); ?>
                                            </td>

                                            <td>
                                                <?= e($item['metode_pembayaran']); ?>
                                            </td>

                                            <td class="price">
                                                Rp <?= number_format($item['total_akhir'], 0, ',', '.'); ?>
                                            </td>

                                            <td>
                                                <span class="status <?= $item['status_transaksi'] === 'selesai' ? 'status-selesai' : 'status-batal'; ?>">
                                                    <?= ucfirst(e($item['status_transaksi'])); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <a
                                                    href="struk.php?id=<?= (int)$item['id_transaksi']; ?>"
                                                    class="btn-detail">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="<?= $_SESSION['role'] === 'admin' ? 10 : 9; ?>"
                                            class="empty-data">
                                            Belum ada transaksi yang ditemukan.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            </div>

        </main>

    </div>

</body>

</html>