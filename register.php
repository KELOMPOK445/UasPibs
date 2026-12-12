<?php
// =========================================================================
// [BACKEND] 1. INISIALISASI KONEKSI & VARIABEL STATE
// =========================================================================
require_once 'koneksi.php';

$error         = '';
$success       = '';
$alt_login_url = '';

$nama_input  = '';
$email_input = '';
$role_input  = 'pengunjung';

// =========================================================================
// [BACKEND] 2. PEMROSESAN REQUEST POST REGISTRASI
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_input  = trim($_POST['nama'] ?? '');
    $email_input = strtolower(trim($_POST['email'] ?? ''));
    $password    = $_POST['password'] ?? '';
    $role_input  = ($_POST['role'] ?? 'pengunjung') === 'penyelenggara' ? 'penyelenggara' : 'pengunjung';

    // ---------------------------------------------------------------------
    // [ALTERNATIVE FLOW 1] Input wajib kosong atau format email tidak valid
    // ---------------------------------------------------------------------
    if ($nama_input === '' || $email_input === '' || $password === '') {
        $error = "Nama, email, dan password wajib diisi.";
    } elseif (!filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 6) {
        // [ALTERNATIVE FLOW 2] Password terlalu pendek
        $error = "Password minimal 6 karakter.";
    } else {
        // [BACKEND] Tentukan tabel target sesuai role (pengunjung / penyelenggara)
        $tabel      = ($role_input === 'penyelenggara') ? 'penyelenggara' : 'pengunjung';
        $label_role = ($role_input === 'penyelenggara') ? 'Penyelenggara' : 'Pengunjung';
        $other_role = ($role_input === 'penyelenggara') ? 'pengunjung' : 'penyelenggara';
        $other_lbl  = ($role_input === 'penyelenggara') ? 'Pengunjung' : 'Penyelenggara';

        // [BACKEND] Cek apakah email sudah ada di tabel peran yang dipilih
        $stmt_cek = $conn->prepare("SELECT email FROM {$tabel} WHERE email = ? LIMIT 1");
        $stmt_cek->bind_param("s", $email_input);
        $stmt_cek->execute();
        $res_cek   = $stmt_cek->get_result();
        $sudah_ada = ($res_cek && $res_cek->num_rows > 0);
        $stmt_cek->close();

        if ($sudah_ada) {
            // -------------------------------------------------------------
            // [ALTERNATIVE FLOW 3] Email sudah terdaftar pada peran yang sama
            // Sistem menolak duplikat di peran tersebut & menawarkan shortcut login
            // -------------------------------------------------------------
            $error = "Email ini sudah terdaftar sebagai {$label_role}.";
            $alt_login_url = "login.php?email=" . urlencode($email_input) . "&role=" . urlencode($role_input);
        } else {
            // -------------------------------------------------------------
            // [BACKEND / MAIN FLOW] Simpan akun baru (1 email bisa punya 2 peran berbeda)
            // -------------------------------------------------------------
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt_ins = $conn->prepare("INSERT INTO {$tabel} (nama, email, password) VALUES (?, ?, ?)");
            $stmt_ins->bind_param("sss", $nama_input, $email_input, $password_hash);

            if ($stmt_ins->execute()) {
                $alt_login_url = "login.php?email=" . urlencode($email_input) . "&role=" . urlencode($role_input);
                $success = "Registrasi sebagai {$label_role} berhasil! Anda juga tetap bisa mendaftarkan email ini sebagai {$other_lbl} jika diperlukan.";
                $nama_input  = '';
                $email_input = '';
            } else {
                // ---------------------------------------------------------
                // [ALTERNATIVE FLOW 4] Gagal eksekusi query ke database
                // ---------------------------------------------------------
                $error = "Terjadi kendala saat menyimpan data ke database. Silakan coba lagi.";
            }
            $stmt_ins->close();
        }
    }
}

include 'header.php';
?>

<!-- =======================================================================
     [FRONTEND] TAMPILAN FORM REGISTRASI & NOTIFIKASI ALTERNATIVE FLOW
     ======================================================================= -->
<main class="container main-content">
    <div class="auth-plain-box">
        <h2>Register</h2>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <div><?= htmlspecialchars($error); ?></div>
                <?php if ($alt_login_url !== ''): ?>
                    <div class="mt-1">
                        <a href="<?= htmlspecialchars($alt_login_url); ?>" style="color:#ffffff; text-decoration:underline; font-weight:700;">
                            Langsung Login dengan akun ini →
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success">
                <div><?= htmlspecialchars($success); ?></div>
                <?php if ($alt_login_url !== ''): ?>
                    <div class="mt-1">
                        <a href="<?= htmlspecialchars($alt_login_url); ?>" style="color:#ffffff; text-decoration:underline; font-weight:700;">
                            Lanjut ke Halaman Login →
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="registerForm">
            <div class="form-group">
                <label for="nama">Nama Lengkap / Nama EO</label>
                <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama_input); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email_input); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="6" required>
            </div>

            <div class="form-group">
                <label for="role">Daftar Sebagai</label>
                <select id="role" name="role">
                    <option value="pengunjung" <?= $role_input === 'pengunjung' ? 'selected' : ''; ?>>Pengunjung</option>
                    <option value="penyelenggara" <?= $role_input === 'penyelenggara' ? 'selected' : ''; ?>>Penyelenggara</option>
                </select>
            </div>

            <button type="submit" class="auth-plain-btn" id="btnRegister">Daftar</button>
        </form>

        <div class="auth-plain-footer">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</main>

<!-- [FRONTEND] Mencegah double-submit saat tombol Daftar diklik -->
<script>
    document.getElementById('registerForm').addEventListener('submit', function () {
        const btn = document.getElementById('btnRegister');
        btn.disabled = true;
        btn.textContent = 'Memproses...';
    });
</script>

<?php include 'footer.php'; ?>