
<?php
require_once __DIR__ . '/../koneksi.php';

header('Content-Type: application/json');

// Ambil data dari JavaScript
$data = json_decode(file_get_contents("php://input"), true);

$nama_pelanggan = $data['nama_pelanggan'] ?? '';
$jenis_pesanan = $data['jenis_pesanan'] ?? '';
$metode_pembayaran = $data['metode_pembayaran'] ?? '';
$uang_diterima = (int) ($data['uang_diterima'] ?? 0);
$items = $data['items'] ?? [];

// Ambil ID kasir dari session
$id_kasir = $_SESSION['user_id'];

// Hitung total transaksi
$total_tagihan = 0;
$detail = [];

foreach ($items as $item) {

    $id_menu = (int) $item['id_menu'];
    $jumlah = (int) $item['jumlah'];

    // Ambil harga menu dari database
    $query_menu = mysqli_query(
        $koneksi,
        "SELECT harga_jual FROM menu WHERE id_menu = $id_menu"
    );

    $menu = mysqli_fetch_assoc($query_menu);

    if (!$menu) {
        echo json_encode([
            'success' => false,
            'message' => 'Menu tidak ditemukan.'
        ]);
        exit;
    }

    $harga = (int) $menu['harga_jual'];
    $subtotal = $harga * $jumlah;

    $total_tagihan += $subtotal;

    $detail[] = [
        'id_menu' => $id_menu,
        'jumlah' => $jumlah,
        'harga' => $harga,
        'subtotal' => $subtotal
    ];
}

// Hitung diskon dan total akhir
$potongan_diskon = 0;
$total_akhir = $total_tagihan - $potongan_diskon;

// Hitung pembayaran
if ($metode_pembayaran == 'tunai') {
    $kembalian = $uang_diterima - $total_akhir;
} else {
    $uang_diterima = $total_akhir;
    $kembalian = 0;
}

// Simpan transaksi
mysqli_begin_transaction($koneksi);

try {

    $query_transaksi = mysqli_query($koneksi, "
        INSERT INTO transaksi (
            id_kasir,
            nama_pelanggan,
            jenis_pesanan,
            total_tagihan,
            potongan_diskon,
            total_akhir,
            metode_pembayaran,
            uang_diterima,
            kembalian
        ) VALUES (
            '$id_kasir',
            '$nama_pelanggan',
            '$jenis_pesanan',
            '$total_tagihan',
            '$potongan_diskon',
            '$total_akhir',
            '$metode_pembayaran',
            '$uang_diterima',
            '$kembalian'
        )
    ");

    if (!$query_transaksi) {
        throw new Exception(mysqli_error($koneksi));
    }

    // Ambil ID transaksi yang baru disimpan
    $id_transaksi = mysqli_insert_id($koneksi);

    // Simpan detail transaksi
    foreach ($detail as $row) {

        $id_menu = $row['id_menu'];
        $jumlah = $row['jumlah'];
        $harga = $row['harga'];
        $subtotal = $row['subtotal'];

        $query_detail = mysqli_query($koneksi, "
            INSERT INTO rincian_transaksi (
                id_transaksi,
                id_menu,
                jumlah,
                harga_saat_transaksi,
                subtotal
            ) VALUES (
                '$id_transaksi',
                '$id_menu',
                '$jumlah',
                '$harga',
                '$subtotal'
            )
        ");

        if (!$query_detail) {
            throw new Exception(mysqli_error($koneksi));
        }
    }

    mysqli_commit($koneksi);

    echo json_encode([
        'success' => true,
        'message' => 'Transaksi berhasil disimpan.',
        'id_transaksi' => $id_transaksi,
        'total_akhir' => $total_akhir,
        'kembalian' => $kembalian
    ]);
} catch (Exception $e) {

    mysqli_rollback($koneksi);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
