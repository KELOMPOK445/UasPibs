<?php
// =========================================================================
// [BACKEND] 1. INISIALISASI KONEKSI & DEFAULT INPUT DARI ALTERNATIVE FLOW
// =========================================================================
require_once 'koneksi.php';

$error       = '';
$alt_reg_url = '';
$email_input = strtolower(trim($_GET['email'] ?? ''));
$role_input  = (($_GET['role'] ?? 'pengunjung') === 'penyelenggara') ? 'penyelenggara' : 'pengunjung';

// =========================================================================
// [BACKEND] 2. PEMROSESAN REQUEST POST LOGIN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_input = strtolower(trim($_POST['email'] ?? ''));
    $password    = $_POST['password'] ?? '';
    $role_input  = (($_POST['role'] ?? 'pengunjung') === 'penyelenggara') ? 'penyelenggara' : 'pengunjung';

    // ---------------------------------------------------------------------
    // [ALTERNATIVE FLOW 1] Email atau password kosong
    // ---------------------------------------------------------------------
    if ($email_input === '' || $password === '') {
        $error = "Email, password, dan peran wajib diisi.";
    } else {
        // [BACKEND] Pilih query tabel sesuai peran yang dipilih saat login
        if ($role_input === 'penyelenggara') {
            $stmt = $conn->prepare("SELECT id_penyelenggara AS id_akun, nama, email, password FROM penyelenggara WHERE email = ? LIMIT 1");
        } else {
            $stmt = $conn->prepare("SELECT id_pengunjung AS id_akun, nama, email, password FROM pengunjung WHERE email = ? LIMIT 1");
        }

        $stmt->bind_param("s", $email_input);
        $stmt->execute();
        $res  = $stmt->get_result();
        $user = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        // [BACKEND] Verifikasi password hash (dengan fallback teks biasa untuk data lama)
        $password_valid = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $password_valid = true;
            } elseif (hash_equals((string) $user['password'], $password)) {
                $password_valid = true;
            }
        }

        if ($user && $password_valid) {
            // -------------------------------------------------------------
            // [BACKEND / MAIN FLOW] Autentikasi berhasil -> buat session & redirect
            // -------------------------------------------------------------
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id_akun'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $role_input;

            if ($role_input === 'penyelenggara') {
                header("Location: penyelenggara/event.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            // -------------------------------------------------------------
            // [ALTERNATIVE FLOW 2] Akun belum ada di peran ini atau password salah
            // Cek apakah email ternyata terdaftar di peran seberang untuk beri petunjuk jelas
            // -------------------------------------------------------------
            $other_table = ($role_input === 'penyelenggara') ? 'pengunjung' : 'penyelenggara';
            $other_role  = ($role_input === 'penyelenggara') ? 'pengunjung' : 'penyelenggara';
            $other_label = ($role_input === 'penyelenggara') ? 'Pengunjung' : 'Penyelenggara';
            $curr_label  = ($role_input === 'penyelenggara') ? 'Penyelenggara' : 'Pengunjung';

            $stmt_other = $conn->prepare("SELECT email FROM {$other_table} WHERE email = ? LIMIT 1");
            $stmt_other->bind_param("s", $email_input);
            $stmt_other->execute();
            $res_other = $stmt_other->get_result();
            $ada_di_seberang = ($res_other && $res_other->num_rows > 0);
            $stmt_other->close();

            if (!$user && $ada_di_seberang) {
                $error = "Email ini terdaftar sebagai {$other_label}, belum terdaftar sebagai {$curr_label}.";
                $alt_reg_url = "register.php";
            } else {
                $error = "Email atau password tidak sesuai untuk peran {$curr_label}.";
            }
        }
    }
}

include 'header.php';
?>

<!-- =======================================================================
     [FRONTEND] TAMPILAN FORM LOGIN & PETUNJUK ALTERNATIVE FLOW
     ======================================================================= -->
<main class="container main-content">
    <div class="auth-plain-box">
        <h2>Login</h2>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <div><?= htmlspecialchars($error); ?></div>
                <?php if ($alt_reg_url !== ''): ?>
                    <div class="mt-1">
                        <a href="<?= htmlspecialchars($alt_reg_url); ?>" style="color:#ffffff; text-decoration:underline; font-weight:700;">
                            Daftarkan email ini ke peran baru →
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email_input); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="form-group">
                <label for="role">Login Sebagai</label>
                <select id="role" name="role">
                    <option value="pengunjung" <?= $role_input === 'pengunjung' ? 'selected' : ''; ?>>Pengunjung</option>
                    <option value="penyelenggara" <?= $role_input === 'penyelenggara' ? 'selected' : ''; ?>>Penyelenggara</option>
                </select>
            </div>

            <button type="submit" class="auth-plain-btn" id="btnLogin">Masuk</button>
        </form>

        <div class="auth-plain-footer">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
    </div>
</main>

<!-- [FRONTEND] Mencegah double-submit saat tombol Masuk diklik -->
<script>
    document.getElementById('loginForm').addEventListener('submit', function () {
        const btn = document.getElementById('btnLogin');
        btn.disabled = true;
        btn.textContent = 'Memproses...';
    });
</script>

<?php include 'footer.php'; ?>