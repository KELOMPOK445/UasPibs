<?php
require_once '../koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penyelenggara') {
    header("Location: ../login.php");
    exit;
}

$id_penyelenggara = (int)$_SESSION['user_id'];
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_tiket'])) {
    $id_event    = (int)$_POST['id_event'];
    $jenis_tiket = trim($_POST['jenis_tiket']);
    $harga       = (float)$_POST['harga'];
    $kuota       = (int)$_POST['kuota'];

    $stmt = mysqli_prepare($conn, "INSERT INTO tiket (id_event, jenis_tiket, harga, kuota) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isdi", $id_event, $jenis_tiket, $harga, $kuota);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = "<div class='alert alert-success'>Kategori tiket berhasil ditambahkan!</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verifikasi_qr'])) {
    $kode_qr = trim($_POST['kode_qr']);
    $cek = mysqli_prepare($conn, "SELECT et.id_etiket, et.status_tiket, e.nama_event, t.jenis_tiket, p.nama AS nama_pengunjung
                                  FROM e_tiket et
                                  JOIN detail_transaksi dt ON et.id_detail = dt.id_detail
                                  JOIN transaksi tr ON dt.id_transaksi = tr.id_transaksi
                                  JOIN pengunjung p ON tr.id_pengunjung = p.id_pengunjung
                                  JOIN tiket t ON dt.id_tiket = t.id_tiket
                                  JOIN event e ON t.id_event = e.id_event
                                  WHERE et.kode_qr = ? AND e.id_penyelenggara = ?");
    mysqli_stmt_bind_param($cek, "si", $kode_qr, $id_penyelenggara);
    mysqli_stmt_execute($cek);
    $res_qr = mysqli_stmt_get_result($cek);

    if ($tiket = mysqli_fetch_assoc($res_qr)) {
        if ($tiket['status_tiket'] === 'aktif') {
            mysqli_query($conn, "UPDATE e_tiket SET status_tiket = 'terpakai' WHERE id_etiket = " . (int)$tiket['id_etiket']);
            $pesan = "<div class='alert alert-success'><strong>VALID!</strong> Tiket milik <b>" . htmlspecialchars($tiket['nama_pengunjung']) . "</b> (" . htmlspecialchars($tiket['nama_event']) . " - " . htmlspecialchars($tiket['jenis_tiket']) . ") berhasil di-check-in!</div>";
        } else {
            $pesan = "<div class='alert alert-danger'><strong>GAGAL!</strong> Tiket dengan kode <b>" . htmlspecialchars($kode_qr) . "</b> sudah terpakai sebelumnya.</div>";
        }
    } else {
        $pesan = "<div class='alert alert-danger'>Kode QR tidak ditemukan untuk event Anda.</div>";
    }
}

if (isset($_GET['hapus'])) {
    $id_tiket = (int)$_GET['hapus'];

    $cek_tk = mysqli_query($conn, "SELECT t.id_tiket FROM tiket t JOIN event e ON t.id_event = e.id_event WHERE t.id_tiket = $id_tiket AND e.id_penyelenggara = $id_penyelenggara");
    if (mysqli_num_rows($cek_tk) > 0) {
        mysqli_begin_transaction($conn);
        try {
            $q_det = mysqli_query($conn, "SELECT id_detail FROM detail_transaksi WHERE id_tiket = $id_tiket");
            while ($dt = mysqli_fetch_assoc($q_det)) {
                $id_dt = (int)$dt['id_detail'];
                mysqli_query($conn, "DELETE FROM e_tiket WHERE id_detail = $id_dt");
            }
            mysqli_query($conn, "DELETE FROM detail_transaksi WHERE id_tiket = $id_tiket");
            mysqli_query($conn, "DELETE FROM tiket WHERE id_tiket = $id_tiket");
            mysqli_commit($conn);
        } catch (Exception $e) {
            mysqli_rollback($conn);
        }
    }

    header("Location: tiket.php");
    exit;
}

$events = mysqli_query($conn, "SELECT id_event, nama_event FROM event WHERE id_penyelenggara = $id_penyelenggara");
$tikets = mysqli_query($conn, "SELECT t.*, e.nama_event FROM tiket t JOIN event e ON t.id_event = e.id_event WHERE e.id_penyelenggara = $id_penyelenggara ORDER BY e.id_event DESC");

include '../header.php';
?>

<?= $pesan; ?>

<div class="row g-4" data-aos="fade-up">
    <div class="col-md-6">
        <div class="card h-100">
            <h3>Tambah Kategori Tiket</h3>
            <form method="POST" class="mt-1">
                <div class="form-group">
                    <label>Pilih Event</label>
                    <select name="id_event" required>
                        <?php while ($ev = mysqli_fetch_assoc($events)): ?>
                            <option value="<?= $ev['id_event']; ?>" <?= (isset($_GET['id_event']) && $_GET['id_event'] == $ev['id_event']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($ev['nama_event']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jenis Tiket (cth: Regular, VIP)</label>
                    <input type="text" name="jenis_tiket" required>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="harga" min="0" required>
                </div>
                <div class="form-group">
                    <label>Kuota Tersedia</label>
                    <input type="number" name="kuota" min="1" required>
                </div>
                <button type="submit" name="tambah_tiket" class="btn btn-primary btn-block">Simpan Tiket</button>
            </form>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <h3>Verifikasi / Check-In E-Tiket</h3>
            <p><small>Masukkan kode QR / booking pengunjung saat masuk ke lokasi acara.</small></p>
            <form method="POST" class="mt-1">
                <div class="form-group">
                    <label>Kode QR E-Tiket</label>
                    <input type="text" name="kode_qr" placeholder="Contoh: EVT-1-1-A1B2C3" required>
                </div>
                <button type="submit" name="verifikasi_qr" class="btn btn-success btn-block">Validasi Tiket</button>
            </form>
        </div>
    </div>
</div>

<div class="card mt-4" data-aos="fade-up" data-aos-delay="100">
    <h3>Daftar Tiket Event Anda</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Event</th>
                <th>Jenis Tiket</th>
                <th>Harga</th>
                <th>Sisa Kuota</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($t = mysqli_fetch_assoc($tikets)): ?>
                <tr>
                    <td><?= htmlspecialchars($t['nama_event']); ?></td>
                    <td><?= htmlspecialchars($t['jenis_tiket']); ?></td>
                    <td><?= rupiah($t['harga']); ?></td>
                    <td><?= $t['kuota']; ?></td>
                    <td>
                        <a href="tiket.php?hapus=<?= $t['id_tiket']; ?>" class="btn btn-danger-sm" onclick="return confirm('Hapus jenis tiket ini?')">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include '../footer.php'; ?>