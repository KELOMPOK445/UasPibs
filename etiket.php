<?php
require_once 'koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengunjung') {
    header("Location: login.php");
    exit;
}

include 'header.php';

$id_transaksi  = isset($_GET['id_transaksi']) ? (int)$_GET['id_transaksi'] : 0;
$id_pengunjung = (int)$_SESSION['user_id'];

$query = "SELECT et.kode_qr, et.status_tiket, t.jenis_tiket, e.nama_event, e.tanggal_event, e.lokasi
          FROM e_tiket et
          JOIN detail_transaksi dt ON et.id_detail = dt.id_detail
          JOIN transaksi tr ON dt.id_transaksi = tr.id_transaksi
          JOIN tiket t ON dt.id_tiket = t.id_tiket
          JOIN event e ON t.id_event = e.id_event
          WHERE tr.id_transaksi = $id_transaksi AND tr.id_pengunjung = $id_pengunjung";
$result = mysqli_query($conn, $query);
?>

<main class="container main-content">
    <h2 data-aos="fade-right">E-Tiket Anda (#TRX-<?= $id_transaksi; ?>)</h2>
    <div class="mt-1">
        <?php if (mysqli_num_rows($result) === 0): ?>
            <div class="alert alert-danger">E-Tiket tidak ditemukan.</div>
        <?php else: ?>
            <?php while ($tiket = mysqli_fetch_assoc($result)): ?>
                <div class="ticket-box" data-aos="fade-up">
                    <h3><?= htmlspecialchars($tiket['nama_event']); ?></h3>
                    <p><strong>Kategori:</strong> <?= htmlspecialchars($tiket['jenis_tiket']); ?></p>
                    <p><strong>Waktu:</strong> <?= date('d M Y, H:i', strtotime($tiket['tanggal_event'])); ?> WIB</p>
                    <p><strong>Lokasi:</strong> <?= htmlspecialchars($tiket['lokasi']); ?></p>
                    <p class="mt-1"><strong>Kode QR / Booking:</strong> <code><?= htmlspecialchars($tiket['kode_qr']); ?></code></p>
                    <p class="mt-1">Status: <span class="badge badge-<?= htmlspecialchars($tiket['status_tiket']); ?>"><?= htmlspecialchars($tiket['status_tiket']); ?></span></p>
                </div>
            <?php endwhile; ?>
            <button onclick="window.print()" class="btn btn-primary">Cetak E-Tiket</button>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>