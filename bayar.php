<?php
require_once 'koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengunjung') {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['jumlah'])) {
    header("Location: index.php");
    exit;
}

$items = [];
$total_bayar = 0;

foreach ($_POST['jumlah'] as $id_tiket => $qty) {
    $qty = (int)$qty;
    $id_tiket = (int)$id_tiket;
    if ($qty > 0) {
        $q = mysqli_query($conn, "SELECT t.*, e.nama_event FROM tiket t JOIN event e ON t.id_event = e.id_event WHERE t.id_tiket = $id_tiket");
        if ($row = mysqli_fetch_assoc($q)) {
            if ($qty <= $row['kuota']) {
                $subtotal = $row['harga'] * $qty;
                $total_bayar += $subtotal;
                $items[] = [
                    'id_tiket'    => $id_tiket,
                    'nama_event'  => $row['nama_event'],
                    'jenis_tiket' => $row['jenis_tiket'],
                    'harga'       => $row['harga'],
                    'jumlah'      => $qty,
                    'subtotal'    => $subtotal
                ];
            }
        }
    }
}

if (empty($items)) {
    echo "<script>alert('Pilih minimal 1 tiket!'); history.back();</script>";
    exit;
}

$_SESSION['checkout'] = [
    'items'       => $items,
    'total_bayar' => $total_bayar
];

include 'header.php';
?>

<main class="container main-content">
    <div class="card form-box" style="max-width: 620px;" data-aos="fade-up">
        <h2>Konfirmasi Pembayaran</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Event / Tiket</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['nama_event']); ?> - <strong><?= htmlspecialchars($item['jenis_tiket']); ?></strong></td>
                        <td><?= $item['jumlah']; ?></td>
                        <td><?= rupiah($item['subtotal']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="2">Total Bayar</th>
                    <th><?= rupiah($total_bayar); ?></th>
                </tr>
            </tbody>
        </table>

        <form action="payment_gateway.php" method="POST" class="mt-1">
            <div class="form-group">
                <label>Pilih Metode Pembayaran</label>
                <select name="metode_pembayaran" required>
                    <option value="Transfer Bank (VA)">Transfer Bank (Virtual Account)</option>
                    <option value="QRIS">QRIS (GoPay / OVO / DANA / ShopeePay)</option>
                    <option value="Kartu Kredit">Kartu Kredit / Debit</option>
                </select>
            </div>
            <button type="submit" class="btn btn-success btn-block">Bayar Sekarang</button>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>