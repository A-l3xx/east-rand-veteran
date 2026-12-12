<?php
$pageTitle = 'Fixtures & Match Centre';
$pageStyles = ['match-centre.css'];
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo = erv_try_database();
$fixtures = $pdo ? erv_public_fixtures($pdo, 100, true) : [];
$today = new DateTimeImmutable('today', new DateTimeZone('Africa/Johannesburg'));
$nextFixture = $fixtures[0] ?? [
    'date_iso'=>date('Y-m-d'),'date'=>'No fixture published','day'=>'--','month'=>'---','time'=>'--:--',
    'team_key'=>'veteran-team','team_label'=>'Club Team','competition_key'=>'friendly','competition'=>'Schedule pending',
    'home_team'=>'East Rand Veteran','away_team'=>'To be confirmed','venue'=>'To be confirmed','location_type'=>'Home','opponent_code'=>'TBC'
];
$nextFixtureDate = new DateTimeImmutable($nextFixture['date_iso'], new DateTimeZone('Africa/Johannesburg'));
$daysToMatch = $fixtures ? max(0, (int)$today->diff($nextFixtureDate)->format('%a')) : 0;
$countdownLabel = !$fixtures ? 'Awaiting fixture' : ($daysToMatch===0?'Matchday':($daysToMatch===1?'Tomorrow':$daysToMatch.' days to go'));
require_once __DIR__ . '/includes/header.php';
?>

<section class="match-centre-hero">
    <div class="match-centre-hero__overlay"></div>

    <div class="match-centre-shell match-centre-hero__content">
        <div class="match-centre-hero__copy">
            <span class="match-centre-kicker brand-lockup--dark"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span> • Match Centre</span>
            <h1 class="site-hero-title">Fixtures</h1>
            <p>
                Follow every upcoming Youth Team and Veteran Team match across
                the club league, external tournaments and indoor competitions.
            </p>
        </div>

        <div class="match-centre-season-card" aria-label="Current season">
            <span>Current season</span>
            <strong><?= htmlspecialchars($siteSeason); ?></strong>
            <small>Pride of East Rand</small>
        </div>
    </div>
</section>

<nav class="match-centre-nav" aria-label="Match centre sections">
    <div class="match-centre-shell match-centre-nav__inner">
        <a class="active" href="<?= BASE_URL; ?>/fixtures.php">Fixtures</a>
        <a href="<?= BASE_URL; ?>/results.php">Results</a>
        <a href="<?= BASE_URL; ?>/tournaments.php">Competitions</a>
    </div>
</nav>

<section class="next-fixture-section">
    <div class="match-centre-shell">
        <div class="section-heading-row">
            <div>
                <span class="match-centre-kicker">Next appointment</span>
                <h2>Next Match</h2>
            </div>

            <span class="countdown-pill"><?= htmlspecialchars($countdownLabel); ?></span>
        </div>

        <article class="featured-fixture-card">
            <div class="featured-fixture-card__meta">
                <div>
                    <span class="competition-badge competition-badge--<?= htmlspecialchars($nextFixture['competition_key']); ?>">
                        <?= htmlspecialchars($nextFixture['competition']); ?>
                    </span>
                    <span class="team-badge"><?= htmlspecialchars($nextFixture['team_label']); ?></span>
                </div>

                <time datetime="<?= htmlspecialchars($nextFixture['date_iso']); ?>">
                    <?= htmlspecialchars($nextFixture['date']); ?>
                </time>
            </div>

            <div class="featured-fixture-card__main">
                <div class="featured-club">
                    <?php if ($nextFixture['home_team'] === 'East Rand Veteran'): ?>
                        <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                    <?php else: ?>
                        <div class="opponent-crest opponent-crest--large">
                            <?= htmlspecialchars($nextFixture['opponent_code']); ?>
                        </div>
                    <?php endif; ?>
                    <span>Home</span>
                    <h3><?= htmlspecialchars($nextFixture['home_team']); ?></h3>
                </div>

                <div class="featured-fixture-card__kickoff">
                    <span>Kick-off</span>
                    <strong><?= htmlspecialchars($nextFixture['time']); ?></strong>
                    <small>VS</small>
                </div>

                <div class="featured-club">
                    <?php if ($nextFixture['away_team'] === 'East Rand Veteran'): ?>
                        <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                    <?php else: ?>
                        <div class="opponent-crest opponent-crest--large">
                            <?= htmlspecialchars($nextFixture['opponent_code']); ?>
                        </div>
                    <?php endif; ?>
                    <span>Away</span>
                    <h3><?= htmlspecialchars($nextFixture['away_team']); ?></h3>
                </div>
            </div>

            <div class="featured-fixture-card__footer">
                <div class="fixture-venue-block">
                    <span>Venue</span>
                    <strong><?= htmlspecialchars($nextFixture['venue']); ?></strong>
                </div>

                <div class="fixture-location-block">
                    <span class="location-pill location-pill--<?= strtolower(htmlspecialchars($nextFixture['location_type'])); ?>">
                        <?= htmlspecialchars($nextFixture['location_type']); ?> match
                    </span>
                    <a href="<?= BASE_URL; ?>/contact.php">Club contact &amp; directions →</a>
                </div>
            </div>
        </article>
    </div>
</section>

<section class="fixture-schedule-section" id="schedule">
    <div class="match-centre-shell">
        <div class="schedule-heading">
            <div>
                <span class="match-centre-kicker"><?= htmlspecialchars($siteSeason); ?> schedule</span>
                <h2>Upcoming Fixtures</h2>
                <p>Use the filters to focus on a squad or competition.</p>
            </div>

            <div class="schedule-filters">
                <label>
                    <span>Squad</span>
                    <select id="teamFilter" aria-label="Filter fixtures by squad">
                        <option value="all">All squads</option>
                        <option value="youth-team">Youth Team</option>
                        <option value="veteran-team">Veteran Team</option>
                    </select>
                </label>

                <label>
                    <span>Competition</span>
                    <select id="competitionFilter" aria-label="Filter fixtures by competition">
                        <option value="all">All competitions</option>
                        <option value="league">Four-Team League</option>
                        <option value="external">External Tournament</option>
                        <option value="indoor">Indoor Tournament</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="fixture-list" id="fixtureList">
            <?php foreach ($fixtures as $fixture): ?>
                <?php
                $eastRandIsHome = $fixture['home_team'] === 'East Rand Veteran';
                $eastRandIsAway = $fixture['away_team'] === 'East Rand Veteran';
                ?>

                <article
                    class="fixture-row-card"
                    data-team="<?= htmlspecialchars($fixture['team_key']); ?>"
                    data-competition="<?= htmlspecialchars($fixture['competition_key']); ?>"
                >
                    <div class="fixture-date-tile">
                        <strong><?= htmlspecialchars($fixture['day']); ?></strong>
                        <span><?= htmlspecialchars($fixture['month']); ?></span>
                    </div>

                    <div class="fixture-context">
                        <span class="competition-badge competition-badge--<?= htmlspecialchars($fixture['competition_key']); ?>">
                            <?= htmlspecialchars($fixture['competition']); ?>
                        </span>
                        <strong><?= htmlspecialchars($fixture['team_label']); ?></strong>
                        <small><?= htmlspecialchars($fixture['location_type']); ?> match</small>
                    </div>

                    <div class="fixture-clubs">
                        <div class="fixture-club fixture-club--home">
                            <span><?= htmlspecialchars($fixture['home_team']); ?></span>
                            <?php if ($eastRandIsHome): ?>
                                <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                            <?php else: ?>
                                <div class="opponent-crest"><?= htmlspecialchars($fixture['opponent_code']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="fixture-versus">VS</div>

                        <div class="fixture-club fixture-club--away">
                            <?php if ($eastRandIsAway): ?>
                                <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                            <?php else: ?>
                                <div class="opponent-crest"><?= htmlspecialchars($fixture['opponent_code']); ?></div>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($fixture['away_team']); ?></span>
                        </div>
                    </div>

                    <div class="fixture-kickoff">
                        <span>Kick-off</span>
                        <strong><?= htmlspecialchars($fixture['time']); ?></strong>
                        <small><?= htmlspecialchars($fixture['venue']); ?></small>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="match-centre-empty" id="fixturesEmptyState" hidden>
            <strong>No fixtures match these filters.</strong>
            <span>Choose another squad or competition to view the schedule.</span>
        </div>
    </div>
</section>

<section class="matchday-details-section">
    <div class="match-centre-shell">
        <div class="matchday-details-heading">
            <span class="match-centre-kicker">Matchday information</span>
            <h2>Before You Go</h2>
        </div>

        <div class="matchday-details-grid">
            <article>
                <span class="detail-number">01</span>
                <h3>Home Ground</h3>
                <p>Home outdoor fixtures are scheduled at Club Home Ground unless the club announces a different venue.</p>
            </article>

            <article>
                <span class="detail-number">02</span>
                <h3>Schedule Changes</h3>
                <p>Kick-off times and venues can change. The latest confirmed schedule will always be reflected in the Match Centre.</p>
            </article>

            <article>
                <span class="detail-number">03</span>
                <h3>Member Updates</h3>
                <p>Registered members receive squad, attendance and matchday information through their private club portal.</p>
            </article>
        </div>
    </div>
</section>

<section class="match-centre-cta">
    <div class="match-centre-shell match-centre-cta__inner">
        <div>
            <span class="match-centre-kicker">Stay with the season</span>
            <h2>See how the club is performing.</h2>
        </div>
        <div class="match-centre-cta__actions">
            <a class="primary-action" href="<?= BASE_URL; ?>/results.php">View Results</a>
            <a class="secondary-action" href="<?= BASE_URL; ?>/tournaments.php">View Competitions</a>
        </div>
    </div>
</section>

<script>
(function () {
    const teamFilter = document.getElementById('teamFilter');
    const competitionFilter = document.getElementById('competitionFilter');
    const cards = Array.from(document.querySelectorAll('.fixture-row-card'));
    const emptyState = document.getElementById('fixturesEmptyState');

    function applyFixtureFilters() {
        const selectedTeam = teamFilter ? teamFilter.value : 'all';
        const selectedCompetition = competitionFilter ? competitionFilter.value : 'all';
        let visibleCount = 0;

        cards.forEach(function (card) {
            const teamMatches = selectedTeam === 'all' || card.dataset.team === selectedTeam;
            const competitionMatches = selectedCompetition === 'all' || card.dataset.competition === selectedCompetition;
            const shouldShow = teamMatches && competitionMatches;

            card.hidden = !shouldShow;
            if (shouldShow) visibleCount += 1;
        });

        if (emptyState) emptyState.hidden = visibleCount !== 0;
    }

    if (teamFilter) teamFilter.addEventListener('change', applyFixtureFilters);
    if (competitionFilter) competitionFilter.addEventListener('change', applyFixtureFilters);
}());
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
