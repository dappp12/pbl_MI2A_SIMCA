<?php
require_once __DIR__ . '/../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: /SIMCAKASIR/login.php");
    exit;
}

// Ambil ID transaksi dari URL
$id_transaksi = (int) ($_GET['id'] ?? 0);

if ($id_transaksi <= 0) {
    die("Nomor transaksi tidak valid.");
}

// Ambil data transaksi
$query = mysqli_prepare($koneksi, "
    SELECT
        t.*,
        p.nama_pengguna
    FROM transaksi t
    JOIN pengguna p ON t.id_kasir = p.id_pengguna
    WHERE t.id_transaksi = ?
");

mysqli_stmt_bind_param($query, "i", $id_transaksi);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$transaksi = mysqli_fetch_assoc($result);

if (!$transaksi) {
    die("Transaksi tidak ditemukan.");
}

// Kasir hanya boleh mencetak transaksinya sendiri.
// Admin boleh melihat seluruh transaksi.
if (
    $_SESSION['role'] === 'kasir' &&
    $transaksi['id_kasir'] != $_SESSION['user_id']
) {
    die("Anda tidak memiliki akses ke struk ini.");
}

// Ambil rincian menu
$query_detail = mysqli_prepare($koneksi, "
    SELECT
        m.nama_menu,
        r.jumlah,
        r.harga_saat_transaksi,
        r.subtotal
    FROM rincian_transaksi r
    JOIN menu m ON r.id_menu = m.id_menu
    WHERE r.id_transaksi = ?
");

mysqli_stmt_bind_param($query_detail, "i", $id_transaksi);
mysqli_stmt_execute($query_detail);

$result_detail = mysqli_stmt_get_result($query_detail);

function e($data)
{
    return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka)
{
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eee;
            margin: 0;
            padding: 20px;
        }

        .struk {
            width: 300px;
            margin: auto;
            background: white;
            padding: 20px;
            color: #222;
        }

        .center {
            text-align: center;
        }

        h2 {
            margin: 5px 0;
        }

        p {
            margin: 4px 0;
            font-size: 12px;
        }

        hr {
            border: none;
            border-top: 1px dashed #555;
            margin: 12px 0;
        }

        table {
            width: 100%;
            font-size: 12px;
            border-collapse: collapse;
        }

        td {
            padding: 4px 0;
        }

        .right {
            text-align: right;
        }

        .total {
            font-weight: bold;
            font-size: 14px;
        }

        .tombol {
            display: block;
            margin: 15px auto;
            padding: 10px 20px;
            border: none;
            background: #493126;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .struk {
                width: 100%;
                padding: 0;
            }

            .tombol {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="struk">

        <div class="center">
            <h2>SOEDOET COFFEE</h2>
            <p>Terima kasih sudah berkunjung!</p>
        </div>

        <hr>

        <p>No. Transaksi: #<?= e($transaksi['id_transaksi']) ?></p>
        <p>Tanggal: <?= e($transaksi['tanggal_transaksi']) ?></p>
        <p>Kasir: <?= e($transaksi['nama_pengguna']) ?></p>
        <p>Pelanggan: <?= e($transaksi['nama_pelanggan'] ?: '-') ?></p>
        <p>Pesanan: <?= e($transaksi['jenis_pesanan']) ?></p>

        <hr>

        <table>
            <?php while ($item = mysqli_fetch_assoc($result_detail)) : ?>
                <tr>
                    <td colspan="2">
                        <strong><?= e($item['nama_menu']) ?></strong>
                    </td>
                </tr>
                <tr>
                    <td>
                        <?= (int) $item['jumlah'] ?> x
                        <?= rupiah($item['harga_saat_transaksi']) ?>
                    </td>
                    <td class="right">
                        <?= rupiah($item['subtotal']) ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>

        <hr>

        <table>
            <tr>
                <td>Total Tagihan</td>
                <td class="right"><?= rupiah($transaksi['total_tagihan']) ?></td>
            </tr>
            <tr>
                <td>Diskon</td>
                <td class="right"><?= rupiah($transaksi['potongan_diskon']) ?></td>
            </tr>
            <tr class="total">
                <td>Total Akhir</td>
                <td class="right"><?= rupiah($transaksi['total_akhir']) ?></td>
            </tr>
            <tr>
                <td>Pembayaran</td>
                <td class="right"><?= e($transaksi['metode_pembayaran']) ?></td>
            </tr>
            <tr>
                <td>Uang Diterima</td>
                <td class="right"><?= rupiah($transaksi['uang_diterima']) ?></td>
            </tr>
            <tr>
                <td>Kembalian</td>
                <td class="right"><?= rupiah($transaksi['kembalian']) ?></td>
            </tr>
        </table>

        <hr>

        <div class="center">
            <p>Terima kasih!</p>
            <p>Selamat menikmati pesanan Anda.</p>
        </div>

        <button class="tombol" onclick="window.print()">
            Cetak Struk
        </button>

        <button class="tombol" onclick="window.location.href='kasir.php'">
            Kembali ke Kasir
        </button>

    </div>

</body>

</html>