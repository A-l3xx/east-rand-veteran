<?php
$pageTitle = 'Home';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo=erv_try_database();
$homeFixtures=$pdo?erv_public_fixtures($pdo,3,true):[];
$homeSponsors=$pdo?erv_public_sponsors($pdo,4):[];
$homeTeams=$pdo?erv_public_team_records($pdo):[];
$homeFirst=$homeTeams['youth-team']??['name'=>'Youth Team','description'=>'Youth football focused on development, energy, unity and determination.','image_path'=>'assets/images/youth-team.png'];
$homeVeteran=$homeTeams['veteran-team']??['name'=>'Veteran Team','description'=>'Experience, leadership and the competitive spirit of the club.','image_path'=>'assets/images/veteran-team.png'];
$homeTeamImage=static function(array $t):string{$p=(string)($t['image_path']??'');return preg_match('#^https?://#i',$p)?$p:BASE_URL.'/'.ltrim($p,'/');};
$nextHomeFixture=$homeFixtures[0]??null;
$homeGround=$pdo?erv_setting($pdo,'home_ground','Club Home Ground'):'Club Home Ground';
$clubAddress=$pdo?erv_setting($pdo,'club_address','Venue address to be configured'):'Venue address to be configured';
require_once __DIR__ . '/includes/header.php';
?>

<section class="home-hero">
    <div class="home-hero-overlay"></div>

    <div class="home-hero-content">
        <div class="hero-copy">
            <span class="hero-kicker">East Rand · Primrose · Football</span>
            <h1 class="brand-lockup--dark"><span class="brand-east">East Rand</span><br><span class="brand-veteran">Veteran</span></h1>
            <p class="hero-lead">
                Pride in our history. Passion in our game. A football community
                built on commitment, friendship and the love of competition.
            </p>

            <div class="hero-actions">
                <a href="<?= BASE_URL; ?>/join.php" class="hero-button hero-button-primary">Join the Club</a>
                <a href="<?= BASE_URL; ?>/fixtures.php" class="hero-button hero-button-outline">View Fixtures</a>
            </div>
        </div>

        <div class="hero-club-card" aria-label="Club identity">
            <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
            <div>
                <span>Home Ground</span>
                <strong><?= htmlspecialchars($homeGround); ?></strong>
                <small><?= htmlspecialchars($clubAddress); ?></small>
            </div>
        </div>
    </div>
</section>

<section class="match-overview" aria-label="Club match centre">
    <article class="overview-item overview-featured">
        <div class="overview-number">01</div>
        <div class="overview-content">
            <span class="overview-label">Next Fixture</span>
            <?php if ($nextHomeFixture): ?>
            <h2><?= htmlspecialchars($nextHomeFixture['home_team']); ?> <span>vs</span> <?= htmlspecialchars($nextHomeFixture['away_team']); ?></h2>
            <p><?= htmlspecialchars(date('l, d F Y', strtotime($nextHomeFixture['date_iso'])) . ' · ' . $nextHomeFixture['time']); ?></p>
            <small><?= htmlspecialchars($nextHomeFixture['venue'] . ' · ' . $nextHomeFixture['location_type']); ?></small>
            <?php else: ?><h2>Fixture schedule pending</h2><p>No upcoming fixture has been published.</p><small>Check the Match Centre for updates.</small><?php endif; ?>
        </div>
        <a href="<?= BASE_URL; ?>/fixtures.php" class="overview-link">Fixture details →</a>
    </article>

    <article class="overview-item">
        <div class="overview-number">02</div>
        <div class="overview-content">
            <span class="overview-label">Match Centre</span>
            <h2>Results & Reports</h2>
            <p>Follow recent club results and match updates.</p>
            <a href="<?= BASE_URL; ?>/results.php" class="text-link">View results →</a>
        </div>
    </article>

    <article class="overview-item">
        <div class="overview-number">03</div>
        <div class="overview-content">
            <span class="overview-label">Club Membership</span>
            <h2>Be Part of the Team</h2>
            <p>Players and non-playing members are welcome.</p>
            <a href="<?= BASE_URL; ?>/join.php" class="text-link">Apply to join →</a>
        </div>
    </article>
</section>

<section class="home-section home-teams-section">
    <div class="home-section-container">
        <div class="home-section-heading">
            <div>
                <span class="section-kicker">Representing the Club</span>
                <h2>Our Teams</h2>
            </div>
            <p>
                Two squads, one identity. Every player represents East Rand Veteran
                with discipline, respect and pride.
            </p>
        </div>

        <div class="homepage-team-grid">
            <article class="homepage-team-card">
                <a href="<?= BASE_URL; ?>/teams.php" class="team-card-image">
                    <img src="<?= htmlspecialchars($homeTeamImage($homeFirst)); ?>" alt="<?= htmlspecialchars($homeFirst['name']); ?>">
                    <span class="team-card-tag"><?= htmlspecialchars($homeFirst['name']); ?></span>
                </a>
                <div class="homepage-team-content">
                    <div class="team-card-number">01</div>
                    <div>
                        <h3><?= htmlspecialchars($homeFirst['name']); ?></h3>
                        <p><?= htmlspecialchars($homeFirst['description']); ?></p>
                        <a href="<?= BASE_URL; ?>/teams.php">Meet the squad →</a>
                    </div>
                </div>
            </article>

            <article class="homepage-team-card">
                <a href="<?= BASE_URL; ?>/teams.php" class="team-card-image">
                    <img src="<?= htmlspecialchars($homeTeamImage($homeVeteran)); ?>" alt="<?= htmlspecialchars($homeVeteran['name']); ?>">
                    <span class="team-card-tag"><?= htmlspecialchars($homeVeteran['name']); ?></span>
                </a>
                <div class="homepage-team-content">
                    <div class="team-card-number">02</div>
                    <div>
                        <h3><?= htmlspecialchars($homeVeteran['name']); ?></h3>
                        <p><?= htmlspecialchars($homeVeteran['description']); ?></p>
                        <a href="<?= BASE_URL; ?>/teams.php">Meet the squad →</a>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="home-section fixtures-section">
    <div class="home-section-container fixtures-layout">
        <div class="fixtures-copy">
            <span class="section-kicker">Match Schedule</span>
            <h2>Upcoming Fixtures</h2>
            <p>
                Keep up with the next East Rand Veteran matches, venues and kick-off times.
            </p>
            <a href="<?= BASE_URL; ?>/fixtures.php" class="section-action">Full fixture list →</a>
        </div>

        <div class="fixture-panel">
            <?php if (!$homeFixtures): ?><article class="fixture-row"><div class="fixture-competition"><span>Schedule</span><small>Database</small></div><div class="fixture-clubs"><span>No upcoming fixtures published yet.</span></div></article><?php endif; ?>
            <?php foreach ($homeFixtures as $fixture): ?>
            <article class="fixture-row">
                <div class="fixture-date"><strong><?= htmlspecialchars($fixture['day']); ?></strong><span><?= strtoupper(htmlspecialchars($fixture['month'])); ?></span></div>
                <div class="fixture-competition"><span><?= htmlspecialchars($fixture['team_label']); ?></span><small><?= htmlspecialchars($fixture['location_type']); ?></small></div>
                <div class="fixture-clubs"><span><?= htmlspecialchars($fixture['home_team']); ?></span><b>VS</b><span><?= htmlspecialchars($fixture['away_team']); ?></span></div>
                <div class="fixture-details"><strong><?= htmlspecialchars($fixture['time']); ?></strong><span><?= htmlspecialchars($fixture['venue']); ?></span></div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="home-section club-life-section">
    <div class="home-section-container">
        <div class="home-section-heading compact">
            <div>
                <span class="section-kicker">Inside the Club</span>
                <h2>Club Life</h2>
            </div>
        </div>

        <div class="homepage-shortcuts">
            <a href="<?= BASE_URL; ?>/tournaments.php" class="shortcut-item">
                <span class="shortcut-index">01</span>
                <h3>Tournaments</h3>
                <p>External competitions, indoor tournaments and the club's four-team league.</p>
                <span class="shortcut-arrow">Explore →</span>
            </a>

            <a href="<?= BASE_URL; ?>/gallery.php" class="shortcut-item">
                <span class="shortcut-index">02</span>
                <h3>Gallery</h3>
                <p>Match days, training sessions, tournaments and community moments.</p>
                <span class="shortcut-arrow">View gallery →</span>
            </a>

            <a href="<?= BASE_URL; ?>/sponsors.php" class="shortcut-item">
                <span class="shortcut-index">03</span>
                <h3>Sponsors</h3>
                <p>Meet the organisations and community partners supporting the club.</p>
                <span class="shortcut-arrow">Our partners →</span>
            </a>

            <a href="<?= BASE_URL; ?>/about.php" class="shortcut-item">
                <span class="shortcut-index">04</span>
                <h3>Our Story</h3>
                <p>Learn more about the values, leadership and community behind the badge.</p>
                <span class="shortcut-arrow">About us →</span>
            </a>
        </div>
    </div>
</section>

<section class="home-cta">
    <div class="home-cta-container">
        <div>
            <span class="section-kicker light">Membership</span>
            <h2>Wear the badge.<br>Represent the community.</h2>
        </div>
        <div class="home-cta-copy">
            <p>
                Whether you want to play, support, volunteer or contribute to the club,
                there is a place for you at East Rand Veteran.
            </p>
            <a href="<?= BASE_URL; ?>/join.php" class="hero-button hero-button-white">Join East Rand Veteran</a>
        </div>
    </div>
</section>

<section class="sponsor-strip">
    <div class="sponsor-strip-inner">
        <span class="sponsor-strip-title">Proudly supported by</span>
        <div class="sponsor-list">
            <?php if (!$homeSponsors): ?><div class="sponsor-placeholder">Partnership opportunities available</div><?php endif; ?>
            <?php foreach ($homeSponsors as $sponsor): ?><div class="sponsor-placeholder"><?= htmlspecialchars($sponsor['name']); ?></div><?php endforeach; ?>
        </div>
        <a href="<?= BASE_URL; ?>/sponsors.php" class="sponsor-link">Partnership opportunities →</a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
