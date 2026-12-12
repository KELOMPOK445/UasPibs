<?php
require_once __DIR__ . '/koneksi.php';
$is_eo    = (isset($_SESSION['role']) && $_SESSION['role'] === 'penyelenggara');
$base_url = (basename(dirname($_SERVER['SCRIPT_NAME'])) === 'penyelenggara') ? '../' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_eo ? 'Organizer Studio — UasEvent' : 'UasEvent — 21 Edition Festival'; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- AOS Scroll Animation CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Custom Style -->
    <link rel="stylesheet" href="<?= $base_url; ?>style.css?v=<?= time(); ?>">
</head>
<body class="<?= $is_eo ? 'eo-mode' : 'visitor-mode'; ?>">

<?php if ($is_eo): ?>
    <div class="eo-layout">
        <aside class="eo-sidebar">
            <div class="eo-brand">
                <span>EventFestival</span>
                <small>ORGANIZER STUDIO</small>
            </div>
            <div class="eo-profile">
                <span class="eo-role-pill">PENYELENGGARA</span>
                <p class="mb-0"><?= htmlspecialchars($_SESSION['nama']); ?></p>
            </div>
            <nav class="eo-menu">
                <a href="<?= $base_url; ?>penyelenggara/event.php">📅 Kelola Event</a>
                <a href="<?= $base_url; ?>penyelenggara/event_form.php">➕ Buat Event Baru</a>
                <a href="<?= $base_url; ?>penyelenggara/tiket.php">🎟️ Tiket & Scan QR</a>
                <a href="<?= $base_url; ?>penyelenggara/report.php">📊 Laporan Penjualan</a>
            </nav>
            <div class="eo-sidebar-footer">
                <a href="<?= $base_url; ?>logout.php" class="btn btn-danger w-100 rounded-pill fw-bold">Logout</a>
            </div>
        </aside>
        <div class="eo-main">
            <header class="eo-topbar">
                <span>Panel Manajemen Event & Tiket</span>
                <span><?= date('d M Y'); ?></span>
            </header>
            <div class="eo-content">

<?php else: ?>
    <header class="jjf-topbar">
        <div class="jjf-logo-group">
            <a href="<?= $base_url; ?>index.php" class="jjf-main-logo">
                <span class="logo-box">FESTIVAL<br><small>EVENT</small></span>
            </a>
            <div class="jjf-producer">
                <small>PRODUCED BY</small>
                <strong>FESTIVAL<br>PRODUCTION</strong>
            </div>
        </div>

        <button type="button" class="jjf-menu-trigger" onclick="toggleJjfMenu()">
            <span>Menu</span>
            <span class="hamburger-lines"><i></i><i></i></span>
        </button>
    </header>

    <div id="jjfDrawer" class="jjf-drawer">
        <div class="jjf-drawer-header">
            <span class="jjf-drawer-title">NAVIGATION</span>
            <button type="button" class="jjf-menu-trigger" onclick="toggleJjfMenu()">
                <span>Close</span> ✕
            </button>
        </div>
        <div class="jjf-drawer-links">
            <a href="<?= $base_url; ?>index.php" onclick="toggleJjfMenu()">01. Home / Stage 21</a>
            <a href="<?= $base_url; ?>index.php#lineup-events" onclick="toggleJjfMenu()">02. Events & Tickets</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'pengunjung'): ?>
                <a href="<?= $base_url; ?>riwayat.php">03. My E-Tickets (<?= htmlspecialchars($_SESSION['nama']); ?>)</a>
                <a href="<?= $base_url; ?>logout.php" style="color: #ff4d4d;">04. Logout</a>
            <?php else: ?>
                <a href="<?= $base_url; ?>login.php">03. Login (Pengunjung / EO)</a>
                <a href="<?= $base_url; ?>register.php">04. Register Account</a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleJjfMenu() {
            document.getElementById('jjfDrawer').classList.toggle('open');
        }
    </script>
<?php endif; ?>