<?php
require_once 'koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengunjung' || empty($_SESSION['checkout'])) {
    header("Location: index.php");
    exit;
}

$id_pengunjung     = (int)$_SESSION['user_id'];
$checkout          = $_SESSION['checkout'];
$metode_pembayaran = $_POST['metode_pembayaran'] ?? 'QRIS';
$total_bayar       = $checkout['total_bayar'];
$tanggal_transaksi = date('Y-m-d H:i:s');
$status_pembayaran = 'lunas';

mysqli_begin_transaction($conn);

try {
    $stmt_trx = mysqli_prepare($conn, "INSERT INTO transaksi (id_pengunjung, tanggal_transaksi, metode_pembayaran, total_bayar, status_pembayaran) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt_trx, "issds", $id_pengunjung, $tanggal_transaksi, $metode_pembayaran, $total_bayar, $status_pembayaran);
    mysqli_stmt_execute($stmt_trx);
    $id_transaksi = mysqli_insert_id($conn);

    foreach ($checkout['items'] as $item) {
        $id_tiket = (int)$item['id_tiket'];
        $jumlah   = (int)$item['jumlah'];
        $subtotal = $item['subtotal'];

        $stmt_det = mysqli_prepare($conn, "INSERT INTO detail_transaksi (id_transaksi, id_tiket, jumlah, subtotal) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_det, "iiid", $id_transaksi, $id_tiket, $jumlah, $subtotal);
        mysqli_stmt_execute($stmt_det);
        $id_detail = mysqli_insert_id($conn);

        mysqli_query($conn, "UPDATE tiket SET kuota = kuota - $jumlah WHERE id_tiket = $id_tiket");

        for ($i = 1; $i <= $jumlah; $i++) {
            $kode_qr = "EVT-" . $id_transaksi . "-" . $id_detail . "-" . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
            $stmt_et = mysqli_prepare($conn, "INSERT INTO e_tiket (id_detail, kode_qr, status_tiket) VALUES (?, ?, 'aktif')");
            mysqli_stmt_bind_param($stmt_et, "is", $id_detail, $kode_qr);
            mysqli_stmt_execute($stmt_et);
        }
    }

    mysqli_commit($conn);
    unset($_SESSION['checkout']);
    header("Location: etiket.php?id_transaksi=" . $id_transaksi);
    exit;
} catch (Exception $e) {
    mysqli_rollback($conn);
    die("Terjadi kesalahan saat memproses pembayaran: " . $e->getMessage());
}
?>