<?php
require_once '../koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'penyelenggara') {
    header("Location: ../login.php");
    exit;
}

$id_penyelenggara = (int) ($_SESSION['user_id'] ?? 0);
$id_edit = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error = '';

$event_data = [
    'nama_event'    => '',
    'tanggal_event' => '',
    'lokasi'        => '',
    'deskripsi'     => '',
    'poster'        => ''
];

if ($id_edit > 0) {
    $stmt = $conn->prepare("SELECT * FROM event WHERE id_event = ? AND id_penyelenggara = ?");
    $stmt->bind_param("ii", $id_edit, $id_penyelenggara);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $event_data = $res->fetch_assoc();
    } else {
        header("Location: event.php");
        exit;
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_event    = trim($_POST['nama_event'] ?? '');
    $tanggal_event = trim($_POST['tanggal_event'] ?? '');
    $lokasi        = trim($_POST['lokasi'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');
    $poster_nama   = $event_data['poster'] ?? '';

    if ($nama_event === '' || $tanggal_event === '' || $lokasi === '') {
        $error = "Nama event, tanggal & waktu, serta lokasi wajib diisi.";
    }

    if ($error === '' && isset($_FILES['poster']) && $_FILES['poster']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['poster']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['poster']['tmp_name'];
            $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'jfif'];

            if (!in_array($ext, $allowed_ext, true)) {
                $error = "Format poster harus JPG, JPEG, PNG, WEBP, atau GIF.";
            } else {
                $base_dir = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
                $upload_dir = $base_dir . DIRECTORY_SEPARATOR . 'uploads';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $new_filename = 'poster_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $target_path  = $upload_dir . DIRECTORY_SEPARATOR . $new_filename;

                if (move_uploaded_file($tmp_name, $target_path)) {
                    if (!empty($poster_nama)) {
                        $old_path = $upload_dir . DIRECTORY_SEPARATOR . basename($poster_nama);
                        if (is_file($old_path)) {
                            @unlink($old_path);
                        }
                    }
                    $poster_nama = $new_filename;
                } else {
                    $error = "Gagal memindahkan file poster ke folder uploads.";
                }
            }
        } else {
            $error = "Terjadi kesalahan saat mengupload file poster (Kode: " . (int) $_FILES['poster']['error'] . ").";
        }
    }

    if ($error === '') {
        if ($id_edit > 0) {
            $stmt = $conn->prepare("UPDATE event SET nama_event = ?, tanggal_event = ?, lokasi = ?, deskripsi = ?, poster = ? WHERE id_event = ? AND id_penyelenggara = ?");
            $stmt->bind_param("sssssii", $nama_event, $tanggal_event, $lokasi, $deskripsi, $poster_nama, $id_edit, $id_penyelenggara);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare("INSERT INTO event (id_penyelenggara, nama_event, tanggal_event, lokasi, deskripsi, poster) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $id_penyelenggara, $nama_event, $tanggal_event, $lokasi, $deskripsi, $poster_nama);
            $stmt->execute();
            $stmt->close();
        }

        header("Location: event.php?saved=1");
        exit;
    }

    $event_data['nama_event']    = $nama_event;
    $event_data['tanggal_event'] = $tanggal_event;
    $event_data['lokasi']        = $lokasi;
    $event_data['deskripsi']     = $deskripsi;
    $event_data['poster']        = $poster_nama;
}

$formatted_dt = '';
if (!empty($event_data['tanggal_event'])) {
    $ts = strtotime($event_data['tanggal_event']);
    if ($ts !== false) {
        $formatted_dt = date('Y-m-d\TH:i', $ts);
    }
}

$upload_preview_dir = (realpath(__DIR__ . '/..') ?: (__DIR__ . '/..')) . DIRECTORY_SEPARATOR . 'uploads';
$has_preview = !empty($event_data['poster']) && is_file($upload_preview_dir . DIRECTORY_SEPARATOR . basename($event_data['poster']));

include '../header.php';
?>

<div class="eo-main">
    <header class="eo-topbar">
        <span><?= $id_edit > 0 ? 'Edit Event' : 'Tambah Event Baru'; ?></span>
        <span><?= date('d M Y'); ?></span>
    </header>

    <main class="eo-content">
        <div class="card" style="max-width: 680px;">
            <span class="section-tag">EVENT MANAGER</span>
            <h2><?= $id_edit > 0 ? 'Edit Event' : 'Tambah Event Baru'; ?></h2>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" onsubmit="const btn=this.querySelector('button[type=submit]'); btn.disabled=true; btn.textContent='Menyimpan...';">
                <div class="form-group">
                    <label for="nama_event">Nama Event</label>
                    <input type="text" id="nama_event" name="nama_event" value="<?= htmlspecialchars($event_data['nama_event']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_event">Tanggal & Waktu</label>
                    <input type="datetime-local" id="tanggal_event" name="tanggal_event" value="<?= htmlspecialchars($formatted_dt); ?>" required>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" name="lokasi" value="<?= htmlspecialchars($event_data['lokasi']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4"><?= htmlspecialchars($event_data['deskripsi']); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="poster">Poster Event (JPG, PNG, WEBP, GIF)</label>
                    <input type="file" id="poster" name="poster" accept="image/*">
                    <?php if ($has_preview): ?>
                        <div class="mt-2">
                            <small class="d-block mb-1">Poster saat ini:</small>
                            <img src="../uploads/<?= htmlspecialchars(basename($event_data['poster'])); ?>" alt="Poster Event" style="width: 120px; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2);">
                        </div>
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="btn btn-primary">Simpan Event</button>
                    <a href="event.php" class="btn btn-danger">Batal</a>
                </div>
            </form>
        </div>
    </main>
</div>

<?php include '../footer.php'; ?>