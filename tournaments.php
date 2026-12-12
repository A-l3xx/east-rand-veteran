<?php
$pageTitle = 'Competitions';
$pageStyles = ['tournaments.css'];
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo=erv_try_database();
$competitions=[];$leagueTeams=[];$leagueFixtures=[];$externalFixtures=[];$indoorFixtures=[];$squadRoles=[];
if($pdo){
    $competitions=erv_public_competitions($pdo);
    $league=$competitions['league']??null;$external=$competitions['external']??null;$indoor=$competitions['indoor']??null;
    if($league){$i=0;foreach(erv_competition_entries($pdo,(int)$league['id']) as $e){$i++;$tone=strtolower(str_replace(' XI','',$e['team_name']));$gd=(int)$e['goals_for']-(int)$e['goals_against'];$leagueTeams[]=['position'=>$i,'team'=>$e['team_name'],'played'=>$e['played'],'won'=>$e['won'],'drawn'=>$e['drawn'],'lost'=>$e['lost'],'gd'=>($gd>0?'+':'').$gd,'points'=>$e['points'],'tone'=>$tone];}
        foreach(erv_competition_matches($pdo,(int)$league['id']) as $m){$ts=strtotime($m['kickoff_at']);$leagueFixtures[]=['round'=>$m['stage']?:'Match','date'=>date('d M',$ts),'time'=>date('H:i',$ts),'home'=>$m['home_team'],'away'=>$m['away_team']];}}
    if($external){foreach(erv_competition_matches($pdo,(int)$external['id']) as $m){$ts=strtotime($m['kickoff_at']);$opp=strcasecmp($m['home_team'],'East Rand Veteran')===0?$m['away_team']:$m['home_team'];$externalFixtures[]=['date'=>date('d M',$ts),'time'=>date('H:i',$ts),'stage'=>$m['stage']?:'Tournament','home'=>$m['home_team'],'away'=>$m['away_team'],'code'=>erv_opponent_code($opp)];}}
    if($indoor){foreach(erv_competition_matches($pdo,(int)$indoor['id']) as $m){$ts=strtotime($m['kickoff_at']);$opp=strcasecmp($m['home_team'],'East Rand Veteran')===0?$m['away_team']:$m['home_team'];$indoorFixtures[]=['date'=>date('d M',$ts),'time'=>date('H:i',$ts),'stage'=>$m['stage']?:'Indoor','home'=>$m['home_team'],'away'=>$m['away_team'],'code'=>erv_opponent_code($opp)];}}
    $st=$pdo->query("SELECT shirt_number,position FROM users WHERE role='player' AND account_status='active' ORDER BY team,COALESCE(shirt_number,999),first_name LIMIT 18");foreach($st->fetchAll() as $p){$squadRoles[]=['number'=>str_pad((string)($p['shirt_number']??'--'),2,'0',STR_PAD_LEFT),'role'=>$p['position']?:'Player'];}
}
$league=$competitions['league']??['name'=>'Four-Team Club League','start_date'=>null,'venue'=>'','format_label'=>'','status'=>'draft','description'=>'Competition details will appear when published.'];
$external=$competitions['external']??['name'=>'External Tournament','start_date'=>null,'end_date'=>null,'venue'=>'','format_label'=>'','squad_size'=>null,'status'=>'draft','description'=>'Competition details will appear when published.'];
$indoor=$competitions['indoor']??['name'=>'Indoor Tournament','start_date'=>null,'venue'=>'','format_label'=>'','squad_size'=>null,'status'=>'draft','description'=>'Competition details will appear when published.'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="competition-hero">
    <div class="competition-hero__shade"></div>
    <div class="competition-shell competition-hero__inner">
        <span class="eyebrow eyebrow--light brand-lockup--dark"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span> FC</span>
        <h1 class="site-hero-title">Competition <span class="site-hero-accent">Centre</span></h1>
        <p>One place for the club league, external tournaments and indoor football — with schedules, tables, squads and competition progress.</p>
        <div class="competition-hero__meta" aria-label="Competition summary">
            <div><strong>03</strong><span>Competition formats</span></div>
            <div><strong>04</strong><span>Internal league teams</span></div>
            <div><strong><?= htmlspecialchars($siteSeason); ?></strong><span>Current season</span></div>
        </div>
    </div>
</section>

<section class="competition-switcher-wrap" aria-label="Competition navigation">
    <div class="competition-shell">
        <div class="competition-switcher" role="tablist">
            <button class="competition-switch active" type="button" role="tab" aria-selected="true" aria-controls="league-panel" data-panel="league-panel">
                <span>01</span><div><strong>Four-Team League</strong><small>Internal club competition</small></div>
            </button>
            <button class="competition-switch" type="button" role="tab" aria-selected="false" aria-controls="external-panel" data-panel="external-panel">
                <span>02</span><div><strong>External Tournament</strong><small><?= htmlspecialchars($external['name']); ?></small></div>
            </button>
            <button class="competition-switch" type="button" role="tab" aria-selected="false" aria-controls="indoor-panel" data-panel="indoor-panel">
                <span>03</span><div><strong>Indoor Tournament</strong><small>Fast-format club football</small></div>
            </button>
        </div>
    </div>
</section>

<div class="competition-panels">
    <section class="competition-panel active" id="league-panel" role="tabpanel">
        <div class="competition-shell">
            <div class="competition-intro">
                <div>
                    <span class="eyebrow">Internal Competition</span>
                    <h2><?= htmlspecialchars($league['name']); ?></h2>
                    <p>Players are divided into four balanced club teams for a compact round-robin competition that supports fitness, selection, teamwork and club engagement.</p>
                </div>
                <div class="status-card">
                    <span class="status-pill status-pill--live">Active format</span>
                    <strong><?= $league['start_date'] ? htmlspecialchars(date('d F Y', strtotime($league['start_date']))) : 'Date TBC'; ?></strong>
                    <small><?= htmlspecialchars(($league['venue'] ?: 'Venue TBC') . ' · ' . ($league['format_label'] ?: 'Format TBC')); ?></small>
                </div>
            </div>

            <div class="competition-kpis">
                <article><span>Teams</span><strong><?= count($leagueTeams); ?></strong><small>Published competition entries</small></article>
                <article><span>League matches</span><strong>6</strong><small>Single round robin</small></article>
                <article><span>Points system</span><strong>3–1–0</strong><small>Win · Draw · Loss</small></article>
                <article><span>Champion</span><strong>1st</strong><small>Highest points total</small></article>
            </div>

            <div class="competition-grid competition-grid--league">
                <article class="competition-card competition-card--table">
                    <div class="card-heading"><div><span class="eyebrow">Current Table</span><h3>League Standings</h3></div><span class="card-note">Database standings</span></div>
                    <div class="table-scroll">
                        <table class="competition-table">
                            <thead><tr><th>#</th><th>Team</th><th>P</th><th>W</th><th>D</th><th>L</th><th>GD</th><th>Pts</th></tr></thead>
                            <tbody>
                            <?php foreach ($leagueTeams as $team): ?>
                                <tr>
                                    <td><strong><?= (int)$team['position']; ?></strong></td>
                                    <td><div class="table-team"><span class="team-dot team-dot--<?= htmlspecialchars($team['tone']); ?>"></span><strong><?= htmlspecialchars($team['team']); ?></strong></div></td>
                                    <td><?= (int)$team['played']; ?></td><td><?= (int)$team['won']; ?></td><td><?= (int)$team['drawn']; ?></td><td><?= (int)$team['lost']; ?></td><td><?= htmlspecialchars($team['gd']); ?></td><td><strong><?= (int)$team['points']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="competition-card">
                    <div class="card-heading"><div><span class="eyebrow">Matchday</span><h3>League Schedule</h3></div><span class="card-note"><?= htmlspecialchars($league['venue'] ?: 'Venue TBC'); ?></span></div>
                    <div class="compact-fixtures">
                        <?php foreach ($leagueFixtures as $fixture): ?>
                            <div class="compact-fixture">
                                <div class="compact-fixture__meta"><span><?= htmlspecialchars($fixture['round']); ?></span><strong><?= htmlspecialchars($fixture['time']); ?></strong></div>
                                <div class="compact-fixture__teams"><strong><?= htmlspecialchars($fixture['home']); ?></strong><span>vs</span><strong><?= htmlspecialchars($fixture['away']); ?></strong></div>
                                <small><?= htmlspecialchars($fixture['date']); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            </div>

            <div class="format-steps">
                <article><span>01</span><div><h3>Squad balancing</h3><p>Coaches distribute available players across four balanced teams before the competition.</p></div></article>
                <article><span>02</span><div><h3>Round robin</h3><p>Every team plays each of the other three teams once, producing six league matches.</p></div></article>
                <article><span>03</span><div><h3>Champion confirmed</h3><p>Points decide the winner, followed by goal difference and goals scored when required.</p></div></article>
            </div>
        </div>
    </section>

    <section class="competition-panel" id="external-panel" role="tabpanel" hidden>
        <div class="competition-shell">
            <div class="featured-competition">
                <div class="featured-competition__image">
                    <img src="<?= BASE_URL; ?>/assets/images/youth-team.png" alt="East Rand Veteran squad on the football field">
                    <span class="status-pill">Upcoming</span>
                </div>
                <div class="featured-competition__content">
                    <span class="eyebrow">External Tournament</span>
                    <h2><?= htmlspecialchars($external['name']); ?></h2>
                    <p><?= htmlspecialchars($external['description']); ?></p>
                    <div class="detail-grid">
                        <div><span>Date</span><strong><?= $external['start_date'] ? htmlspecialchars(date('d M Y',strtotime($external['start_date'])) . ($external['end_date'] ? ' – '.date('d M Y',strtotime($external['end_date'])) : '')) : 'TBC'; ?></strong></div>
                        <div><span>Venue</span><strong><?= htmlspecialchars($external['venue'] ?: 'TBC'); ?></strong></div>
                        <div><span>Format</span><strong><?= htmlspecialchars($external['format_label'] ?: 'TBC'); ?></strong></div>
                        <div><span>Club squad</span><strong><?= $external['squad_size'] ? (int)$external['squad_size'] . ' players' : 'TBC'; ?></strong></div>
                    </div>
                </div>
            </div>

            <div class="competition-grid">
                <article class="competition-card">
                    <div class="card-heading"><div><span class="eyebrow">Group Stage</span><h3>Confirmed Fixtures</h3></div><span class="card-note">Times subject to organiser confirmation</span></div>
                    <div class="external-fixtures">
                    <?php foreach ($externalFixtures as $fixture):
                        $homeIsERV = $fixture['home'] === 'East Rand Veteran';
                        $awayIsERV = $fixture['away'] === 'East Rand Veteran'; ?>
                        <div class="external-fixture">
                            <div class="external-fixture__date"><strong><?= htmlspecialchars($fixture['date']); ?></strong><span><?= htmlspecialchars($fixture['time']); ?></span></div>
                            <div class="external-fixture__match">
                                <small><?= htmlspecialchars($fixture['stage']); ?></small>
                                <div class="versus-row">
                                    <div class="versus-team versus-team--home"><strong><?= htmlspecialchars($fixture['home']); ?></strong><?php if ($homeIsERV): ?><img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest"><?php else: ?><span class="opponent-mark"><?= htmlspecialchars($fixture['code']); ?></span><?php endif; ?></div>
                                    <span class="vs">VS</span>
                                    <div class="versus-team"><?php if ($awayIsERV): ?><img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest"><?php else: ?><span class="opponent-mark"><?= htmlspecialchars($fixture['code']); ?></span><?php endif; ?><strong><?= htmlspecialchars($fixture['away']); ?></strong></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </article>

                <article class="competition-card competition-card--progress">
                    <div class="card-heading"><div><span class="eyebrow">Progress</span><h3>Tournament Path</h3></div><span class="card-note">Not started</span></div>
                    <div class="progress-path">
                        <div class="progress-stage active"><span>1</span><div><strong>Group Stage</strong><small>3 scheduled matches</small></div></div>
                        <div class="progress-line"></div>
                        <div class="progress-stage"><span>2</span><div><strong>Quarter / Semi-final</strong><small>Qualification required</small></div></div>
                        <div class="progress-line"></div>
                        <div class="progress-stage"><span>3</span><div><strong>Final</strong><small>Championship match</small></div></div>
                    </div>
                    <div class="competition-notice"><strong>No standings yet.</strong><p>The tournament has not started. Results and a live table should appear only after matches are played.</p></div>
                </article>
            </div>

            <section class="squad-section">
                <div class="section-heading-inline"><div><span class="eyebrow">Selection</span><h3>Tournament Squad Structure</h3></div><p>Final names can be connected to the player database once coaches confirm selection.</p></div>
                <div class="squad-grid">
                    <?php foreach ($squadRoles as $slot): ?>
                    <article class="squad-slot"><span><?= htmlspecialchars($slot['number']); ?></span><div><strong>Selection pending</strong><small><?= htmlspecialchars($slot['role']); ?></small></div></article>
                    <?php endforeach; ?>
                </div>
                <div class="squad-policy"><strong>Selection criteria</strong><span>Attendance</span><span>Fitness</span><span>Discipline</span><span>Availability</span><span>Performance</span></div>
            </section>
        </div>
    </section>

    <section class="competition-panel" id="indoor-panel" role="tabpanel" hidden>
        <div class="competition-shell">
            <div class="competition-intro">
                <div><span class="eyebrow">Indoor Competition</span><h2><?= htmlspecialchars($indoor['name']); ?></h2><p><?= htmlspecialchars($indoor['description']); ?></p></div>
                <div class="status-card"><span class="status-pill"><?= htmlspecialchars(ucfirst($indoor['status'])); ?></span><strong><?= $indoor['start_date'] ? htmlspecialchars(date('d F Y',strtotime($indoor['start_date']))) : 'Date TBC'; ?></strong><small><?= htmlspecialchars(($indoor['venue'] ?: 'Venue TBC') . ' · ' . ($indoor['format_label'] ?: 'Format TBC')); ?></small></div>
            </div>

            <div class="competition-kpis">
                <article><span>Format</span><strong><?= htmlspecialchars($indoor['format_label'] ?: 'TBC'); ?></strong><small>Fast indoor football</small></article>
                <article><span>Squad</span><strong><?= $indoor['squad_size'] ? (int)$indoor['squad_size'] : '—'; ?></strong><small>Selected players</small></article>
                <article><span>Match length</span><strong>20m</strong><small>Two 10-minute halves</small></article>
                <article><span>Target</span><strong>Final</strong><small>Group + knockout path</small></article>
            </div>

            <div class="competition-grid competition-grid--indoor">
                <article class="competition-card">
                    <div class="card-heading"><div><span class="eyebrow">Draft Schedule</span><h3>Indoor Fixtures</h3></div><span class="card-note">Provisional</span></div>
                    <div class="compact-fixtures compact-fixtures--indoor">
                        <?php foreach ($indoorFixtures as $fixture): ?>
                        <div class="compact-fixture">
                            <div class="compact-fixture__meta"><span><?= htmlspecialchars($fixture['stage']); ?></span><strong><?= htmlspecialchars($fixture['time']); ?></strong></div>
                            <div class="compact-fixture__teams"><strong><?= htmlspecialchars($fixture['home']); ?></strong><span>vs</span><strong><?= htmlspecialchars($fixture['away']); ?></strong></div>
                            <small><?= htmlspecialchars($fixture['date'] ?? 'TBC'); ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </article>

                <article class="competition-card indoor-rules">
                    <div class="card-heading"><div><span class="eyebrow">Format</span><h3>Indoor Rules</h3></div></div>
                    <div class="rule-list">
                        <div><span>01</span><div><strong>Rolling substitutions</strong><p>Players rotate throughout the match to maintain intensity.</p></div></div>
                        <div><span>02</span><div><strong>Smaller squad</strong><p>Selection prioritises mobility, ball control and quick decision-making.</p></div></div>
                        <div><span>03</span><div><strong>Knockout progression</strong><p>Qualification from the group moves the team into elimination matches.</p></div></div>
                    </div>
                </article>
            </div>
        </div>
    </section>
</div>

<section class="competition-cta">
    <div class="competition-shell competition-cta__inner">
        <div><span class="eyebrow eyebrow--light">Pride of East Rand</span><h2>Follow every competition.</h2><p>Fixtures, results and squad announcements will be published as each competition is confirmed.</p></div>
        <div class="competition-cta__actions"><a class="button button--light" href="<?= BASE_URL; ?>/fixtures.php">View Fixtures</a><a class="button button--outline" href="<?= BASE_URL; ?>/contact.php">Contact the Club</a></div>
    </div>
</section>

<script>
(function () {
    const switches = document.querySelectorAll('.competition-switch');
    const panels = document.querySelectorAll('.competition-panel');

    switches.forEach(function (button) {
        button.addEventListener('click', function () {
            const targetId = button.dataset.panel;
            const target = document.getElementById(targetId);
            if (!target) return;

            switches.forEach(function (item) {
                item.classList.remove('active');
                item.setAttribute('aria-selected', 'false');
            });

            panels.forEach(function (panel) {
                panel.classList.remove('active');
                panel.hidden = true;
            });

            button.classList.add('active');
            button.setAttribute('aria-selected', 'true');
            target.hidden = false;
            target.classList.add('active');
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
