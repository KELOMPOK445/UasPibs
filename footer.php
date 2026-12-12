<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'penyelenggara'): ?>
            </div>
        </div>
    </div>
<?php else: ?>
    <footer class="footer">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y'); ?>  Festival — Official Ticketing & Live Experience.</p>
        </div>
    </footer>
<?php endif; ?>

<!-- Bootstrap 5 JS & AOS Animation JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    AOS.init({
        duration: 700,
        once: true,
        offset: 60
    });
</script>
</body>
</html>