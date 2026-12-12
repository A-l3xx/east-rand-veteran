<?php
$pageTitle = 'Results & Performance';
$pageStyles = ['match-centre.css', 'results.css'];
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo = erv_try_database();
$results = $pdo ? erv_public_results($pdo, 100) : [];
$latestResult = $results[0] ?? [
    'date_iso'=>date('Y-m-d'),'date'=>'No result published','team_key'=>'veteran-team','team_label'=>'Club Team',
    'competition_key'=>'friendly','competition'=>'Match Centre','home_team'=>'East Rand Veteran','away_team'=>'No completed match',
    'home_score'=>0,'away_score'=>0,'venue'=>'—','opponent_code'=>'—','result'=>'draw','day'=>'--','month'=>'---'
];
$seasonStatistics=['played'=>count($results),'wins'=>0,'draws'=>0,'losses'=>0,'goals_for'=>0,'goals_against'=>0];
foreach($results as $result){
    $seasonStatistics[$result['result']==='win'?'wins':($result['result']==='loss'?'losses':'draws')]++;
    $home=strcasecmp($result['home_team'],'East Rand Veteran')===0;
    $seasonStatistics['goals_for'] += $home?(int)$result['home_score']:(int)$result['away_score'];
    $seasonStatistics['goals_against'] += $home?(int)$result['away_score']:(int)$result['home_score'];
}
$latestResultLabel = !$results ? 'Awaiting result' : match($latestResult['result']){'win'=>'Win','draw'=>'Draw','loss'=>'Loss',default=>'Result'};
require_once __DIR__ . '/includes/header.php';
?>

<section class="match-centre-hero">
    <div class="match-centre-hero__overlay"></div>

    <div class="match-centre-shell match-centre-hero__content">
        <div class="match-centre-hero__copy">
            <span class="match-centre-kicker brand-lockup--dark"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span> • Match Centre</span>
            <h1 class="site-hero-title">Results</h1>
            <p>
                Review confirmed scores, recent form and season performance
                across the club league, external tournaments and indoor competitions.
            </p>
        </div>

        <div class="match-centre-season-card" aria-label="Current season">
            <span>Current season</span>
            <strong><?= htmlspecialchars($siteSeason); ?></strong>
            <small>Performance centre</small>
        </div>
    </div>
</section>

<nav class="match-centre-nav" aria-label="Match centre sections">
    <div class="match-centre-shell match-centre-nav__inner">
        <a href="<?= BASE_URL; ?>/fixtures.php">Fixtures</a>
        <a class="active" href="<?= BASE_URL; ?>/results.php">Results</a>
        <a href="<?= BASE_URL; ?>/tournaments.php">Competitions</a>
    </div>
</nav>

<section class="latest-result-section">
    <div class="match-centre-shell">
        <div class="section-heading-row">
            <div>
                <span class="match-centre-kicker">Most recent match</span>
                <h2>Latest Result</h2>
            </div>

            <span class="result-state result-state--<?= htmlspecialchars($latestResult['result']); ?>">
                <?= htmlspecialchars($latestResultLabel); ?>
            </span>
        </div>

        <article class="featured-result-card">
            <div class="featured-result-card__meta">
                <div>
                    <span class="competition-badge competition-badge--<?= htmlspecialchars($latestResult['competition_key']); ?>">
                        <?= htmlspecialchars($latestResult['competition']); ?>
                    </span>
                    <span class="team-badge"><?= htmlspecialchars($latestResult['team_label']); ?></span>
                </div>
                <time datetime="<?= htmlspecialchars($latestResult['date_iso']); ?>">
                    <?= htmlspecialchars($latestResult['date']); ?>
                </time>
            </div>

            <div class="featured-result-card__main">
                <div class="featured-club">
                    <?php if ($latestResult['home_team'] === 'East Rand Veteran'): ?>
                        <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                    <?php else: ?>
                        <div class="opponent-crest opponent-crest--large"><?= htmlspecialchars($latestResult['opponent_code']); ?></div>
                    <?php endif; ?>
                    <span>Home</span>
                    <h3><?= htmlspecialchars($latestResult['home_team']); ?></h3>
                </div>

                <div class="featured-result-card__score">
                    <span>Full time</span>
                    <div>
                        <strong><?= htmlspecialchars((string) $latestResult['home_score']); ?></strong>
                        <small>–</small>
                        <strong><?= htmlspecialchars((string) $latestResult['away_score']); ?></strong>
                    </div>
                </div>

                <div class="featured-club">
                    <?php if ($latestResult['away_team'] === 'East Rand Veteran'): ?>
                        <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                    <?php else: ?>
                        <div class="opponent-crest opponent-crest--large"><?= htmlspecialchars($latestResult['opponent_code']); ?></div>
                    <?php endif; ?>
                    <span>Away</span>
                    <h3><?= htmlspecialchars($latestResult['away_team']); ?></h3>
                </div>
            </div>

            <div class="featured-result-card__footer">
                <div>
                    <span>Venue</span>
                    <strong><?= htmlspecialchars($latestResult['venue']); ?></strong>
                </div>
                <a href="#result-history">View full match history →</a>
            </div>
        </article>
    </div>
</section>

<section class="season-performance-section">
    <div class="match-centre-shell">
        <div class="performance-heading">
            <div>
                <span class="match-centre-kicker">Season snapshot</span>
                <h2>Performance</h2>
            </div>
            <p>Statistics below are calculated directly from the results currently published in this Match Centre.</p>
        </div>

        <div class="performance-grid">
            <article><span>Played</span><strong><?= $seasonStatistics['played']; ?></strong></article>
            <article class="performance-win"><span>Wins</span><strong><?= $seasonStatistics['wins']; ?></strong></article>
            <article class="performance-draw"><span>Draws</span><strong><?= $seasonStatistics['draws']; ?></strong></article>
            <article class="performance-loss"><span>Losses</span><strong><?= $seasonStatistics['losses']; ?></strong></article>
            <article><span>Goals for</span><strong><?= $seasonStatistics['goals_for']; ?></strong></article>
            <article><span>Goals against</span><strong><?= $seasonStatistics['goals_against']; ?></strong></article>
        </div>
    </div>
</section>

<section class="result-history-section" id="result-history">
    <div class="match-centre-shell">
        <div class="history-heading">
            <div>
                <span class="match-centre-kicker">Match history</span>
                <h2>All Results</h2>
                <p>Filter the confirmed match history by squad and competition.</p>
            </div>

            <div class="history-filters">
                <label>
                    <span>Squad</span>
                    <select id="resultTeamFilter" aria-label="Filter results by squad">
                        <option value="all">All squads</option>
                        <option value="youth-team">Youth Team</option>
                        <option value="veteran-team">Veteran Team</option>
                    </select>
                </label>

                <label>
                    <span>Competition</span>
                    <select id="resultCompetitionFilter" aria-label="Filter results by competition">
                        <option value="all">All competitions</option>
                        <option value="league">Four-Team League</option>
                        <option value="external">External Tournament</option>
                        <option value="indoor">Indoor Tournament</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="result-list">
            <?php foreach ($results as $result): ?>
                <?php
                $eastRandIsHome = $result['home_team'] === 'East Rand Veteran';
                $eastRandIsAway = $result['away_team'] === 'East Rand Veteran';
                $resultLabel = match ($result['result']) {
                    'win' => 'Win',
                    'draw' => 'Draw',
                    'loss' => 'Loss',
                    default => 'Result'
                };
                ?>

                <article
                    class="result-row-card"
                    data-team="<?= htmlspecialchars($result['team_key']); ?>"
                    data-competition="<?= htmlspecialchars($result['competition_key']); ?>"
                >
                    <div class="result-date-tile">
                        <strong><?= htmlspecialchars($result['day']); ?></strong>
                        <span><?= htmlspecialchars($result['month']); ?></span>
                    </div>

                    <div class="result-context">
                        <span class="competition-badge competition-badge--<?= htmlspecialchars($result['competition_key']); ?>">
                            <?= htmlspecialchars($result['competition']); ?>
                        </span>
                        <strong><?= htmlspecialchars($result['team_label']); ?></strong>
                        <small><?= htmlspecialchars($result['venue']); ?></small>
                    </div>

                    <div class="result-clubs">
                        <div class="result-club result-club--home">
                            <span><?= htmlspecialchars($result['home_team']); ?></span>
                            <?php if ($eastRandIsHome): ?>
                                <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                            <?php else: ?>
                                <div class="opponent-crest"><?= htmlspecialchars($result['opponent_code']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="result-score">
                            <strong><?= htmlspecialchars((string) $result['home_score']); ?></strong>
                            <span>–</span>
                            <strong><?= htmlspecialchars((string) $result['away_score']); ?></strong>
                        </div>

                        <div class="result-club result-club--away">
                            <?php if ($eastRandIsAway): ?>
                                <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
                            <?php else: ?>
                                <div class="opponent-crest"><?= htmlspecialchars($result['opponent_code']); ?></div>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($result['away_team']); ?></span>
                        </div>
                    </div>

                    <div class="result-status-block">
                        <span class="result-state result-state--<?= htmlspecialchars($result['result']); ?>">
                            <?= htmlspecialchars($resultLabel); ?>
                        </span>
                        <small>Full time</small>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="match-centre-empty" id="resultsEmptyState" hidden>
            <strong>No results match these filters.</strong>
            <span>Choose another squad or competition to view match history.</span>
        </div>
    </div>
</section>

<section class="result-notes-section">
    <div class="match-centre-shell">
        <div class="result-notes-grid">
            <article><span>01</span><h3>Confirmed Scores</h3><p>Public scores are shown after confirmation by club administration.</p></article>
            <article><span>02</span><h3>Automatic Statistics</h3><p>Once the database is connected, performance totals can update automatically after each result.</p></article>
            <article><span>03</span><h3>Match Reports</h3><p>The same structure can later support player ratings, coach notes and match reports for selected fixtures.</p></article>
        </div>
    </div>
</section>

<section class="match-centre-cta">
    <div class="match-centre-shell match-centre-cta__inner">
        <div>
            <span class="match-centre-kicker">What’s next</span>
            <h2>Follow the next East Rand Veteran match.</h2>
        </div>
        <div class="match-centre-cta__actions">
            <a class="primary-action" href="<?= BASE_URL; ?>/fixtures.php">Upcoming Fixtures</a>
            <a class="secondary-action" href="<?= BASE_URL; ?>/tournaments.php">View Competitions</a>
        </div>
    </div>
</section>

<script>
(function () {
    const teamFilter = document.getElementById('resultTeamFilter');
    const competitionFilter = document.getElementById('resultCompetitionFilter');
    const cards = Array.from(document.querySelectorAll('.result-row-card'));
    const emptyState = document.getElementById('resultsEmptyState');

    function applyResultFilters() {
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

    if (teamFilter) teamFilter.addEventListener('change', applyResultFilters);
    if (competitionFilter) competitionFilter.addEventListener('change', applyResultFilters);
}());
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
