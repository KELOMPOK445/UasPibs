<?php
require_once '../koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'penyelenggara') {
    header("Location: ../login.php");
    exit;
}

$id_penyelenggara = (int) ($_SESSION['user_id'] ?? 0);
$upload_root = (realpath(__DIR__ . '/..') ?: (__DIR__ . '/..')) . DIRECTORY_SEPARATOR . 'uploads';
$error = '';
$success = '';

if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];

    if ($id_hapus > 0) {
        $stmt = $conn->prepare("SELECT id_event, poster FROM event WHERE id_event = ? AND id_penyelenggara = ?");
        $stmt->bind_param("ii", $id_hapus, $id_penyelenggara);
        $stmt->execute();
        $res = $stmt->get_result();
        $target = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if ($target) {
            $poster_to_delete = $target['poster'] ?? '';

            $conn->begin_transaction();
            try {
                $del_etiket = $conn->prepare("DELETE et FROM e_tiket et INNER JOIN tiket t ON et.id_tiket = t.id_tiket WHERE t.id_event = ?");
                $del_etiket->bind_param("i", $id_hapus);
                $del_etiket->execute();
                $del_etiket->close();

                $del_detail = $conn->prepare("DELETE dt FROM detail_transaksi dt INNER JOIN tiket t ON dt.id_tiket = t.id_tiket WHERE t.id_event = ?");
                $del_detail->bind_param("i", $id_hapus);
                $del_detail->execute();
                $del_detail->close();

                $del_tiket = $conn->prepare("DELETE FROM tiket WHERE id_event = ?");
                $del_tiket->bind_param("i", $id_hapus);
                $del_tiket->execute();
                $del_tiket->close();

                $del_event = $conn->prepare("DELETE FROM event WHERE id_event = ? AND id_penyelenggara = ?");
                $del_event->bind_param("ii", $id_hapus, $id_penyelenggara);
                $del_event->execute();
                $del_event->close();

                $conn->commit();

                if (!empty($poster_to_delete)) {
                    $file_path = $upload_root . DIRECTORY_SEPARATOR . basename($poster_to_delete);
                    if (is_file($file_path)) {
                        @unlink($file_path);
                    }
                }

                header("Location: event.php?deleted=1");
                exit;
            } catch (Throwable $e) {
                $conn->rollback();
                $error = "Gagal menghapus event: " . $e->getMessage();
            }
        } else {
            $error = "Event tidak ditemukan atau bukan milik akun Anda.";
        }
    }
}

if (isset($_GET['deleted'])) {
    $success = "Event berhasil dihapus.";
} elseif (isset($_GET['saved'])) {
    $success = "Event berhasil disimpan.";
}

$stmt_list = $conn->prepare("SELECT id_event, nama_event, tanggal_event, lokasi, poster FROM event WHERE id_penyelenggara = ? ORDER BY tanggal_event ASC");
$stmt_list->bind_param("i", $id_penyelenggara);
$stmt_list->execute();
$result = $stmt_list->get_result();

include '../header.php';
?>

<div class="eo-main">
    <header class="eo-topbar">
        <span>Manajemen Event</span>
        <span><?= date('d M Y'); ?></span>
    </header>

    <main class="eo-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="section-tag">ORGANIZER PANEL</span>
                <h2 class="mb-0">Daftar Event</h2>
            </div>
            <a href="event_form.php" class="btn btn-primary">+ Tambah Event</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="card p-0 overflow-hidden">
            <table class="table m-0">
                <thead>
                    <tr>
                        <th>Poster</th>
                        <th>Nama Event</th>
                        <th>Tanggal & Waktu</th>
                        <th>Lokasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                            $poster_file = !empty($row['poster']) ? basename($row['poster']) : '';
                            $has_poster = ($poster_file !== '' && is_file($upload_root . DIRECTORY_SEPARATOR . $poster_file));
                            ?>
                            <tr>
                                <td>
                                    <?php if ($has_poster): ?>
                                        <img src="../uploads/<?= htmlspecialchars($poster_file); ?>" alt="<?= htmlspecialchars($row['nama_event']); ?>" style="width: 64px; height: 64px; object-fit: cover; border-radius: 6px;">
                                    <?php else: ?>
                                        <span class="badge bg-secondary">NO IMAGE</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($row['nama_event']); ?></strong></td>
                                <td><?= date('d M Y, H:i', strtotime($row['tanggal_event'])); ?> WIB</td>
                                <td><?= htmlspecialchars($row['lokasi']); ?></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="event_form.php?id=<?= (int) $row['id_event']; ?>" class="btn btn-warning btn-sm rounded-pill fw-bold">EDIT</a>
                                        <a href="tiket.php?id_event=<?= (int) $row['id_event']; ?>" class="btn btn-info btn-sm rounded-pill text-white fw-bold">ATUR TIKET</a>
                                        <a href="event.php?hapus=<?= (int) $row['id_event']; ?>" class="btn btn-danger btn-sm rounded-pill fw-bold" onclick="return confirm('Yakin ingin menghapus event ini?')">HAPUS</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4">Belum ada event yang dibuat.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php
if ($stmt_list) {
    $stmt_list->close();
}
include '../footer.php';
?>