</main>
<footer class="club-footer">
    <div class="club-footer-main">
        <section class="footer-club-info">
            <a href="<?= BASE_URL; ?>/index.php" class="footer-logo-circle" aria-label="East Rand Veteran home">
                <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest" class="footer-logo-image">
            </a>
            <div class="footer-club-copy">
                <span class="footer-eyebrow brand-lockup--dark"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span> FC</span>
                <h2>Football. Friendship. Community.</h2>
                <p>A football club built on discipline, belonging and pride in the East Rand.</p>
            </div>
        </section>

        <section class="footer-column footer-links-section">
            <h3>Football</h3>
            <div class="footer-links-grid">
                <a href="<?= BASE_URL; ?>/teams.php">Teams</a>
                <a href="<?= BASE_URL; ?>/fixtures.php">Fixtures</a>
                <a href="<?= BASE_URL; ?>/results.php">Results</a>
                <a href="<?= BASE_URL; ?>/tournaments.php">Competitions</a>
                <a href="<?= BASE_URL; ?>/gallery.php">Media</a>
            </div>
        </section>

        <section class="footer-column footer-contact">
            <h3>Club</h3>
            <a class="footer-contact-link" href="<?= BASE_URL; ?>/about.php">About East Rand Veteran</a>
            <a class="footer-contact-link" href="<?= BASE_URL; ?>/sponsors.php">Partners & Sponsors</a>
            <a class="footer-contact-link" href="<?= BASE_URL; ?>/contact.php">Contact the Club</a>
            <p class="footer-location"><?= htmlspecialchars($siteHomeGround); ?><br><?= htmlspecialchars($siteAddress); ?></p>
        </section>

        <section class="footer-column footer-join">
            <h3>Membership</h3>
            <p>Apply as an Active Player or Club Member. Approved accounts receive secure portal access.</p>
            <div class="footer-action-row">
                <a href="<?= BASE_URL; ?>/join.php" class="footer-join-button">Join the Club</a>
                <a href="<?= BASE_URL; ?>/login.php" class="footer-login-link">Member login →</a>
            </div>
        </section>
    </div>
    <div class="club-footer-bottom">
        <div class="footer-bottom-container">
            <p>&copy; <?= date('Y'); ?> <?= htmlspecialchars($siteClubName); ?> Football Club. All rights reserved.</p>
            <p>Primrose · East Rand · Gauteng</p>
        </div>
    </div>
</footer>
<script src="<?= BASE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
