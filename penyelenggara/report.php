<?php
require_once '../koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penyelenggara') {
    header("Location: ../login.php");
    exit;
}

include '../header.php';

$id_penyelenggara = (int)$_SESSION['user_id'];

$query = "SELECT e.nama_event, t.jenis_tiket, t.harga, t.kuota AS sisa_kuota,
                 COALESCE(SUM(dt.jumlah), 0) AS tiket_terjual,
                 COALESCE(SUM(dt.subtotal), 0) AS total_pendapatan
          FROM event e
          JOIN tiket t ON e.id_event = t.id_event
          LEFT JOIN detail_transaksi dt ON t.id_tiket = dt.id_tiket
          LEFT JOIN transaksi tr ON dt.id_transaksi = tr.id_transaksi AND tr.status_pembayaran = 'lunas'
          WHERE e.id_penyelenggara = $id_penyelenggara
          GROUP BY t.id_tiket
          ORDER BY e.tanggal_event DESC";
$result = mysqli_query($conn, $query);

$grand_total = 0;
$total_tiket = 0;
?>

<h2 data-aos="fade-right">Laporan Penjualan Tiket</h2>
<table class="table" data-aos="fade-up">
    <thead>
        <tr>
            <th>Nama Event</th>
            <th>Kategori Tiket</th>
            <th>Harga Satuan</th>
            <th>Sisa Kuota</th>
            <th>Terjual</th>
            <th>Total Pendapatan</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <?php
                $grand_total += $row['total_pendapatan'];
                $total_tiket += $row['tiket_terjual'];
            ?>
            <tr>
                <td><?= htmlspecialchars($row['nama_event']); ?></td>
                <td><?= htmlspecialchars($row['jenis_tiket']); ?></td>
                <td><?= rupiah($row['harga']); ?></td>
                <td><?= $row['sisa_kuota']; ?></td>
                <td><?= $row['tiket_terjual']; ?> tiket</td>
                <td><?= rupiah($row['total_pendapatan']); ?></td>
            </tr>
        <?php endwhile; ?>
        <tr style="background: rgba(56, 189, 248, 0.12); font-weight: bold;">
            <td colspan="4">TOTAL KESELURUHAN</td>
            <td><?= $total_tiket; ?> tiket</td>
            <td><?= rupiah($grand_total); ?></td>
        </tr>
    </tbody>
</table>

<button onclick="window.print()" class="btn btn-primary mt-1">Cetak Laporan</button>

<?php include '../footer.php'; ?>