<?php
require_once 'koneksi.php';
include 'header.php';

$id_event = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn, "SELECT e.*, p.nama AS nama_penyelenggara FROM event e JOIN penyelenggara p ON e.id_penyelenggara = p.id_penyelenggara WHERE e.id_event = ?");
mysqli_stmt_bind_param($stmt, "i", $id_event);
mysqli_stmt_execute($stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>

<main class="container main-content">
    <?php if (!$event): ?>
        <div class="alert alert-danger">Event tidak ditemukan.</div>
    <?php else: ?>
        <?php $tiket_res = mysqli_query($conn, "SELECT * FROM tiket WHERE id_event = $id_event"); ?>
        <div class="card" data-aos="fade-up">
            <div class="row g-4 align-items-center">
                <?php if (!empty($event['poster']) && file_exists(__DIR__ . '/uploads/' . $event['poster'])): ?>
                    <div class="col-md-4">
                        <img src="uploads/<?= htmlspecialchars($event['poster']); ?>" alt="Poster" class="img-fluid rounded-3 shadow">
                    </div>
                <?php endif; ?>
                <div class="<?= !empty($event['poster']) ? 'col-md-8' : 'col-12'; ?>">
                    <span class="section-tag">OFFICIAL SHOW DETAILS</span>
                    <h2><?= htmlspecialchars($event['nama_event']); ?></h2>
                    <p><small>Penyelenggara: <?= htmlspecialchars($event['nama_penyelenggara']); ?></small></p>
                    <p class="mt-2"><?= nl2br(htmlspecialchars($event['deskripsi'])); ?></p>
                    <hr style="margin: 16px 0; border-color: rgba(255,255,255,0.12);">
                    <p class="mb-1"><strong>Tanggal & Waktu:</strong> <?= date('d M Y, H:i', strtotime($event['tanggal_event'])); ?> WIB</p>
                    <p class="mb-0"><strong>Lokasi:</strong> <?= htmlspecialchars($event['lokasi']); ?></p>
                </div>
            </div>
        </div>

        <div class="card" data-aos="fade-up" data-aos-delay="150">
            <h3>Pilih Kategori Tiket</h3>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'pengunjung'): ?>
                <form action="bayar.php" method="POST">
                    <input type="hidden" name="id_event" value="<?= $id_event; ?>">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Jenis Tiket</th>
                                <th>Harga</th>
                                <th>Sisa Kuota</th>
                                <th>Jumlah Beli</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($t = mysqli_fetch_assoc($tiket_res)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($t['jenis_tiket']); ?></td>
                                    <td><?= rupiah($t['harga']); ?></td>
                                    <td><?= $t['kuota']; ?> tiket</td>
                                    <td>
                                        <input type="number" name="jumlah[<?= $t['id_tiket']; ?>]" min="0" max="<?= $t['kuota']; ?>" value="0" style="width: 85px; padding: 6px;">
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <button type="submit" class="btn btn-primary mt-2">Lanjut ke Pembayaran →</button>
                </form>
            <?php else: ?>
                <div class="alert alert-danger mt-2">
                    Silakan <a href="login.php" style="color: #fff; text-decoration: underline;"><strong>Login sebagai Pengunjung</strong></a> terlebih dahulu untuk memesan tiket.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>