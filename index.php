<?php
// [1. KONEKSI & CEK ROLE]
require_once 'koneksi.php';

if (isset($_SESSION['role']) &&$_SESSION['role'] === 'penyelenggara') {
    header("Location: penyelenggara/event.php");
    exit;
}

include 'header.php';

// [2. QUERY DATA EVENT & HARGA TIKET TERENDAH]
$query = "SELECT e.*, p.nama AS nama_penyelenggara, MIN(t.harga) AS harga_mulai 
          FROM event e 
          JOIN penyelenggara p ON e.id_penyelenggara = p.id_penyelenggara 
          LEFT JOIN tiket t ON e.id_event = t.id_event 
          GROUP BY e.id_event 
          ORDER BY e.tanggal_event ASC";
$result = mysqli_query($conn,$query);
?>

<!-- [3. HERO SECTION: FESTIVAL JAKARTA & WHERE DREAMS TAKE THE STAGE] -->
<section class="jjf-stage-hero" id="heroStage">
    <!-- Cahaya spotlight merah-oranye di latar belakang -->
    <div class="stage-spotlight-glow" id="spotlightGlow"></div>

    <!-- Gelembung melayang di latar belakang -->
    <div class="stage-bubbles" id="stageBubbles" aria-hidden="true">
        <span class="bubble b1"></span>
        <span class="bubble b2"></span>
        <span class="bubble b3"></span>
        <span class="bubble b4"></span>
        <span class="bubble b5"></span>
        <span class="bubble b6"></span>
        <span class="bubble b7"></span>
        <span class="bubble b8"></span>
    </div>

    <!-- Konten tengah hero: FESTIVAL JAKARTA + 29 - 31 MAY 2026 • JAKARTA + WHERE DREAMS TAKE THE STAGE -->
    <div class="stage-center-wrap" id="stageSlide" data-aos="zoom-in" data-aos-duration="900">
        <div class="hero-stage-stack" id="tilt21">
            <div class="festival-jakarta-lockup">
                <span class="festival-jakarta-kicker">OFFICIAL STAGE</span>
                <div class="festival-jakarta-wordmark">FESTIVAL<br>JAKARTA</div>
            </div>

            <div class="hero-stage-headline">
                <span class="section-tag">01 - 31 DEC 2026 • JAKARTA</span>
                <h2 class="hero-stage-title">WHERE DREAMS<br>TAKE THE STAGE</h2>
            </div>
        </div>
    </div>

    <!-- Tombol Explore More mengikuti kursor hanya saat di dalam hero -->
    <a href="#lineup-events" class="explore-circle-btn cursor-follow-btn" id="exploreCursorBtn">
        Explore<br>More
    </a>
</section>

<!-- [4. DAFTAR FEATURED EVENTS] -->
<main class="container main-content" id="lineup-events">
    <div class="section-header mb-4" data-aos="fade-right">
        <span class="section-tag">OFFICIAL TICKETS & LINEUP</span>
        <h2>Featured Events — Festival Jakarta</h2>
    </div>

    <div class="row g-4">
        <?php $delay = 0; while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= $delay; ?>">
                <div class="poster-showcase-card h-100 d-flex flex-column">
                    <!-- Poster / Thumbnail Event -->
                    <div class="poster-img-wrapper">
                        <?php if (!empty($row['poster']) && file_exists(__DIR__ . '/uploads/' . basename($row['poster']))): ?>
                            <img src="uploads/<?= htmlspecialchars(basename($row['poster'])); ?>" alt="<?= htmlspecialchars($row['nama_event']); ?>">
                        <?php else: ?>
                            <div class="poster-placeholder">
                                <span>UAS EVENT<br><small>FESTIVAL JAKARTA</small></span>
                            </div>
                        <?php endif; ?>
                        <span class="poster-badge-date"><?= date('d M Y', strtotime($row['tanggal_event'])); ?></span>
                    </div>

                    <!-- Judul, Lokasi, Harga & Tombol Order -->
                    <div class="poster-card-body d-flex flex-column justify-content-between flex-grow-1">
                        <div>
                            <h3 class="poster-title"><?= htmlspecialchars($row['nama_event']); ?></h3>
                            <p class="poster-subtitle"><?= date('Y', strtotime($row['tanggal_event'])); ?> <?= htmlspecialchars($row['nama_event']); ?> • <?= htmlspecialchars($row['lokasi']); ?></p>
                        </div>

                        <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="poster-price">
                                Mulai <?= $row['harga_mulai'] !== null ? rupiah($row['harga_mulai']) : 'TBA'; ?>
                            </span>
                            <a href="event_detail.php?id=<?= $row['id_event']; ?>" class="btn btn-dark btn-sm rounded-pill px-3 fw-bold">
                                Order →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php $delay += 100; endwhile; ?>
    </div>
</main>

<!-- [5. SCRIPT SPOTLIGHT & TOMBOL EXPLORE MORE] -->
<script>
    const heroStage = document.getElementById('heroStage');
    const spotlight = document.getElementById('spotlightGlow');
    const exploreBtn = document.getElementById('exploreCursorBtn');

    let targetX = heroStage.clientWidth * 0.64;
    let targetY = heroStage.clientHeight * 0.56;
    let currentX = targetX;
    let currentY = targetY;

    heroStage.addEventListener('mousemove', (e) => {
        const rect = heroStage.getBoundingClientRect();
        const localX = Math.max(45, Math.min(rect.width - 45, e.clientX - rect.left));
        const localY = Math.max(45, Math.min(rect.height - 45, e.clientY - rect.top));

        targetX = localX;
        targetY = localY;

        if (exploreBtn) {
            exploreBtn.classList.add('is-visible');
        }

        const xNorm = ((e.clientX - rect.left) / rect.width) - 0.5;
        const yNorm = ((e.clientY - rect.top) / rect.height) - 0.5;

        if (spotlight) {
            spotlight.style.transform = `translate(${xNorm * 45}px, ${yNorm * 35}px) scale(1.05)`;
        }

        const tiltEl = document.getElementById('tilt21');
        if (tiltEl) {
            tiltEl.style.setProperty('--px', `${xNorm * -18}px`);
            tiltEl.style.setProperty('--py', `${yNorm * -14}px`);
        }
    });

    heroStage.addEventListener('mouseleave', () => {
        if (exploreBtn) {
            exploreBtn.classList.remove('is-visible');
        }
        if (spotlight) spotlight.style.transform = '';
        const tiltEl = document.getElementById('tilt21');
        if (tiltEl) {
            tiltEl.style.setProperty('--px', '0px');
            tiltEl.style.setProperty('--py', '0px');
        }
    });

    function animateExploreButton() {
        const ease = 0.16;
        currentX += (targetX - currentX) * ease;
        currentY += (targetY - currentY) * ease;

        if (exploreBtn) {
            exploreBtn.style.left = `${currentX}px`;
            exploreBtn.style.top = `${currentY}px`;
        }
        requestAnimationFrame(animateExploreButton);
    }
    animateExploreButton();
</script>

<?php include 'footer.php'; ?>