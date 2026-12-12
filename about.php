<?php
$pageTitle = 'About Us';
$pageStyles = ['about.css'];
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo=erv_try_database();$clubRoles=[];$aboutStats=['members'=>0,'teams'=>0,'matches'=>0];
if($pdo){$clubRoles=erv_club_roles($pdo);$aboutStats['members']=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE account_status='active' AND role IN('member','player')")->fetchColumn();$aboutStats['teams']=(int)$pdo->query("SELECT COUNT(*) FROM teams WHERE is_public=1")->fetchColumn();$aboutStats['matches']=(int)$pdo->query("SELECT COUNT(*) FROM fixtures WHERE YEAR(kickoff_at)=YEAR(CURDATE())")->fetchColumn();}
function about_role(array $roles,string $key):string{$r=$roles[$key]??null;return $r&&trim((string)($r['first_name']??''))!==''?trim($r['first_name'].' '.$r['last_name']):'Position currently unassigned';}
require_once __DIR__ . '/includes/header.php';
?>

<!-- About hero -->
<section class="page-hero about-page-hero">

    <div class="page-hero-overlay"></div>

    <div class="page-hero-content">
        <span class="page-hero-label">Our Club</span>

        <h1 class="site-hero-title">About East Rand <span class="site-hero-accent">Veteran</span></h1>

        <p>
            Pride in our history. Passion in our game.
            Community in our heart.
        </p>

        <div class="page-breadcrumb">
            <a href="<?= BASE_URL; ?>/index.php">Home</a>
            <span>/</span>
            <span>About Us</span>
        </div>
    </div>

</section>

<!-- Club introduction -->
<section class="about-introduction section-container">

    <div class="about-introduction-content">

        <span class="section-eyebrow">Who We Are</span>

        <h2>More Than a Football Club</h2>

        <div class="section-red-line"></div>

        <p class="about-lead">
            East Rand Veteran is a community-driven football club built
            around friendship, discipline, competition and a shared love
            for the game.
        </p>

        <p>
            The club brings together members from across the East Rand
            to participate in organised football, training sessions,
            tournaments and community activities. Our aim is to create
            an environment where members remain active, build lasting
            relationships and represent the club with pride.
        </p>

        <p>
            Through structured leadership, responsible club management
            and strong member participation, East Rand Veteran continues
            to grow both on and off the field.
        </p>

        <a
            href="<?= BASE_URL; ?>/join.php"
            class="about-primary-button"
        >
            Become a Member
        </a>

    </div>

    <div class="about-introduction-image">
        <img
            src="<?= BASE_URL; ?>/assets/images/veteran-team.png"
            alt="East Rand Veteran football team"
        >

        <div class="about-image-badge">
            <strong>United</strong>
            <span>Through Football</span>
        </div>
    </div>

</section>

<!-- Club statistics -->
<section class="about-statistics">

    <div class="about-statistics-container">

        <article class="about-stat-card">
            <strong><?= $aboutStats['members']; ?></strong>
            <span>Registered Members</span>
        </article>

        <article class="about-stat-card">
            <strong><?= $aboutStats['teams']; ?></strong>
            <span>Competitive Teams</span>
        </article>

        <article class="about-stat-card">
            <strong><?= $aboutStats['matches']; ?></strong>
            <span>Season Fixtures</span>
        </article>

        <article class="about-stat-card">
            <strong>1</strong>
            <span>United Community</span>
        </article>

    </div>

</section>

<!-- Mission and vision -->
<section class="club-purpose-section">

    <div class="section-container">

        <div class="centered-section-heading">
            <span class="section-eyebrow">Our Purpose</span>
            <h2>What Drives the Club</h2>
            <div class="section-red-line centered-line"></div>
        </div>

        <div class="club-purpose-grid">

            <article class="purpose-card">
                <div class="purpose-icon">⚽</div>

                <h3>Our Mission</h3>

                <p>
                    To provide a structured, competitive and welcoming
                    football environment that promotes fitness,
                    discipline, teamwork and community.
                </p>
            </article>

            <article class="purpose-card featured-purpose-card">
                <div class="purpose-icon">🏆</div>

                <h3>Our Vision</h3>

                <p>
                    To become a respected veteran football club known
                    for strong leadership, excellent organisation,
                    committed members and competitive football.
                </p>
            </article>

            <article class="purpose-card">
                <div class="purpose-icon">🤝</div>

                <h3>Our Commitment</h3>

                <p>
                    To manage the club transparently, support our
                    members and build a football community that future
                    generations can be proud of.
                </p>
            </article>

        </div>

    </div>

</section>

<!-- Club values -->
<section class="club-values-section">

    <div class="section-container">

        <div class="centered-section-heading">
            <span class="section-eyebrow">Our Values</span>
            <h2>The Principles We Represent</h2>
            <div class="section-red-line centered-line"></div>
        </div>

        <div class="club-values-grid">

            <article class="club-value-card">
                <span>01</span>
                <h3>Unity</h3>
                <p>
                    We work together as one club and support one another.
                </p>
            </article>

            <article class="club-value-card">
                <span>02</span>
                <h3>Discipline</h3>
                <p>
                    We respect club rules, teammates and opponents.
                </p>
            </article>

            <article class="club-value-card">
                <span>03</span>
                <h3>Respect</h3>
                <p>
                    We treat every member and visitor with dignity.
                </p>
            </article>

            <article class="club-value-card">
                <span>04</span>
                <h3>Commitment</h3>
                <p>
                    We show up, participate and represent the club proudly.
                </p>
            </article>

        </div>

    </div>

</section>

<!-- Executives -->
<section class="executives-section">

    <div class="section-container">

        <div class="executives-heading">

            <div>
                <span class="section-eyebrow">Club Leadership</span>
                <h2>Meet Our Executives</h2>
                <div class="section-red-line"></div>
            </div>

            <p>
                Our executive committee is responsible for the leadership,
                administration and continued development of East Rand Veteran.
            </p>

        </div>

        <div class="executives-grid">

            <article class="executive-card">

                <div class="executive-image">
                    <img
                        src="<?= BASE_URL; ?>/assets/images/logo.png"
                        alt="East Rand Veteran chairperson"
                    >

                    <span class="executive-position-number">01</span>
                </div>

                <div class="executive-information">
                    <span class="executive-role">Chairperson</span>
                    <h3><?= htmlspecialchars(about_role($clubRoles, 'chairperson')); ?></h3>
                    <p>
                        Provides strategic leadership and oversees the
                        overall direction of the club.
                    </p>
                </div>

            </article>

            <article class="executive-card">

                <div class="executive-image">
                    <img
                        src="<?= BASE_URL; ?>/assets/images/logo.png"
                        alt="East Rand Veteran deputy chairperson"
                    >

                    <span class="executive-position-number">02</span>
                </div>

                <div class="executive-information">
                    <span class="executive-role">Deputy Chairperson</span>
                    <h3><?= htmlspecialchars(about_role($clubRoles, 'deputy_chairperson')); ?></h3>
                    <p>
                        Supports the chairperson and assists with club
                        leadership and decision-making.
                    </p>
                </div>

            </article>

            <article class="executive-card">

                <div class="executive-image">
                    <img
                        src="<?= BASE_URL; ?>/assets/images/logo.png"
                        alt="East Rand Veteran secretary"
                    >

                    <span class="executive-position-number">03</span>
                </div>

                <div class="executive-information">
                    <span class="executive-role">Secretary</span>
                    <h3><?= htmlspecialchars(about_role($clubRoles, 'secretary')); ?></h3>
                    <p>
                        Manages club records, meetings, notices and
                        official communication.
                    </p>
                </div>

            </article>

            <article class="executive-card">

                <div class="executive-image">
                    <img
                        src="<?= BASE_URL; ?>/assets/images/logo.png"
                        alt="East Rand Veteran treasurer"
                    >

                    <span class="executive-position-number">04</span>
                </div>

                <div class="executive-information">
                    <span class="executive-role">Treasurer</span>
                    <h3><?= htmlspecialchars(about_role($clubRoles, 'treasurer')); ?></h3>
                    <p>
                        Oversees club finances, member payments,
                        financial records and reporting.
                    </p>
                </div>

            </article>

            <article class="executive-card">

                <div class="executive-image">
                    <img
                        src="<?= BASE_URL; ?>/assets/images/logo.png"
                        alt="East Rand Veteran team manager"
                    >

                    <span class="executive-position-number">05</span>
                </div>

                <div class="executive-information">
                    <span class="executive-role">Team Manager</span>
                    <h3><?= htmlspecialchars(about_role($clubRoles, 'team_manager')); ?></h3>
                    <p>
                        Coordinates teams, players, fixtures and
                        match-day operations.
                    </p>
                </div>

            </article>

            <article class="executive-card">

                <div class="executive-image">
                    <img
                        src="<?= BASE_URL; ?>/assets/images/logo.png"
                        alt="East Rand Veteran head coach"
                    >

                    <span class="executive-position-number">06</span>
                </div>

                <div class="executive-information">
                    <span class="executive-role">Head Coach</span>
                    <h3><?= htmlspecialchars(about_role($clubRoles, 'head_coach')); ?></h3>
                    <p>
                        Leads training, squad selection, tactics and
                        player development.
                    </p>
                </div>

            </article>

        </div>

    </div>

</section>

<!-- Join CTA -->
<section class="about-join-cta">

    <div class="about-join-overlay"></div>

    <div class="about-join-content">
        <span>Become Part of the Club</span>

        <h2>Football Is Our Bond</h2>

        <p>
            Join East Rand Veteran and become part of a committed,
            competitive and united football community.
        </p>

        <a href="<?= BASE_URL; ?>/join.php">
            Join the Club
        </a>
    </div>

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>