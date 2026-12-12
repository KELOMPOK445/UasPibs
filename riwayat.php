<?php
require_once 'koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengunjung') {
    header("Location: login.php");
    exit;
}

$id_pengunjung = (int)$_SESSION['user_id'];

if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];

    $cek_trx = mysqli_query($conn, "SELECT id_transaksi FROM transaksi WHERE id_transaksi = $id_hapus AND id_pengunjung = $id_pengunjung");
    if (mysqli_num_rows($cek_trx) > 0) {
        mysqli_begin_transaction($conn);
        try {
            $q_det = mysqli_query($conn, "SELECT id_detail, id_tiket, jumlah FROM detail_transaksi WHERE id_transaksi = $id_hapus");
            while ($d = mysqli_fetch_assoc($q_det)) {
                $id_det = (int)$d['id_detail'];
                $id_tik = (int)$d['id_tiket'];
                $jml    = (int)$d['jumlah'];

                mysqli_query($conn, "UPDATE tiket SET kuota = kuota + $jml WHERE id_tiket = $id_tik");
                mysqli_query($conn, "DELETE FROM e_tiket WHERE id_detail = $id_det");
            }

            mysqli_query($conn, "DELETE FROM detail_transaksi WHERE id_transaksi = $id_hapus");
            mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi = $id_hapus AND id_pengunjung = $id_pengunjung");

            mysqli_commit($conn);
        } catch (Exception $e) {
            mysqli_rollback($conn);
        }
    }
    header("Location: riwayat.php");
    exit;
}

include 'header.php';

$query = "SELECT * FROM transaksi WHERE id_pengunjung = $id_pengunjung ORDER BY tanggal_transaksi DESC";
$result = mysqli_query($conn, $query);
?>

<main class="container main-content">
    <h2 data-aos="fade-right">Riwayat Transaksi & E-Tiket Saya</h2>
    <table class="table" data-aos="fade-up">
        <thead>
            <tr>
                <th>ID Transaksi</th>
                <th>Tanggal</th>
                <th>Metode</th>
                <th>Total Bayar</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>#TRX-<?= $row['id_transaksi']; ?></td>
                    <td><?= date('d M Y H:i', strtotime($row['tanggal_transaksi'])); ?></td>
                    <td><?= htmlspecialchars($row['metode_pembayaran']); ?></td>
                    <td><?= rupiah($row['total_bayar']); ?></td>
                    <td><span class="badge badge-lunas"><?= htmlspecialchars($row['status_pembayaran']); ?></span></td>
                    <td>
                        <a href="etiket.php?id_transaksi=<?= $row['id_transaksi']; ?>" class="btn btn-primary-sm">Lihat E-Tiket</a>
                        <a href="riwayat.php?hapus=<?= $row['id_transaksi']; ?>" class="btn btn-danger-sm" onclick="return confirm('Hapus riwayat transaksi #TRX-<?= $row['id_transaksi']; ?> ini?')">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</main>

<?php include 'footer.php'; ?>