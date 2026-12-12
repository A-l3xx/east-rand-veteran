<?php
$pageTitle = 'Teams';
$pageStyles = ['teams.css'];
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/site-data.php';
$pdo=erv_try_database();
$firstTeamPlayers=[];$veteranTeamPlayers=[];$clubRoles=[];$teamRecords=[];
$teamStats=['Youth Team'=>['members'=>0,'matches'=>0,'wins'=>0],'Veteran Team'=>['members'=>0,'matches'=>0,'wins'=>0]];
if($pdo){
    foreach(erv_public_players($pdo,'Youth Team') as $p){$pos=strtolower((string)($p['position']?:'player'));$firstTeamPlayers[]=['number'=>str_pad((string)($p['shirt_number']??'--'),2,'0',STR_PAD_LEFT),'position'=>$pos,'position_label'=>ucfirst($pos),'name'=>$p['first_name'].' '.$p['last_name'],'bio'=>$p['bio']?:'Approved Youth Team player.'];}
    foreach(erv_public_players($pdo,'Veteran Team') as $p){$pos=strtolower((string)($p['position']?:'player'));$veteranTeamPlayers[]=['number'=>str_pad((string)($p['shirt_number']??'--'),2,'0',STR_PAD_LEFT),'position'=>$pos,'position_label'=>ucfirst($pos),'name'=>$p['first_name'].' '.$p['last_name'],'bio'=>$p['bio']?:'Approved Veteran Team player.'];}
    $clubRoles=erv_club_roles($pdo);$teamRecords=erv_public_team_records($pdo);
    foreach(['Youth Team'=>'youth-team','Veteran Team'=>'veteran-team'] as $label=>$key){
        $teamStats[$label]['members']=count($label==='Youth Team'?$firstTeamPlayers:$veteranTeamPlayers);
        $st=$pdo->prepare("SELECT COUNT(*) matches,SUM(CASE WHEN status='completed' AND ((LOWER(home_team)=LOWER('East Rand Veteran') AND home_score>away_score) OR (LOWER(away_team)=LOWER('East Rand Veteran') AND away_score>home_score)) THEN 1 ELSE 0 END) wins FROM fixtures WHERE squad=:s AND status='completed'");$st->execute(['s'=>$key]);$r=$st->fetch()?:[];$teamStats[$label]['matches']=(int)($r['matches']??0);$teamStats[$label]['wins']=(int)($r['wins']??0);
    }
}
$firstTeamRecord=$teamRecords['youth-team']??['name'=>'Youth Team','description'=>'Youth squad representing East Rand Veteran.','image_path'=>'assets/images/youth-team.png'];
$veteranTeamRecord=$teamRecords['veteran-team']??['name'=>'Veteran Team','description'=>'Experienced squad representing East Rand Veteran.','image_path'=>'assets/images/veteran-team.png'];
function team_image(array $team):string{$p=(string)($team['image_path']??'');return preg_match('#^https?://#i',$p)?$p:BASE_URL.'/'.ltrim($p,'/');}
function role_person(array $roles,string $key):string{$r=$roles[$key]??null;return $r&&trim((string)($r['first_name']??''))!==''?trim($r['first_name'].' '.$r['last_name']):'Not assigned';}
require_once __DIR__ . '/includes/header.php';
?>

<section class="teams-page-hero">
    <div class="teams-hero-overlay"></div>

    <div class="teams-container teams-hero-layout">
        <div class="teams-hero-content">
            <span class="teams-kicker brand-lockup--dark"><span class="brand-east">East Rand</span> <span class="brand-veteran">Veteran</span> Football Club</span>
            <h1 class="site-hero-title">One Club.<br><span class="site-hero-accent">Two Squads.</span></h1>
            <p>
                Youth development, veteran experience and one shared standard:
                discipline, commitment and pride in representing the East Rand.
            </p>

            <div class="teams-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= BASE_URL; ?>/index.php">Home</a>
                <span aria-hidden="true">/</span>
                <span>Teams</span>
            </div>
        </div>

        <aside class="teams-hero-summary" aria-label="Club team summary">
            <div class="hero-summary-item">
                <strong>02</strong>
                <span>Club Squads</span>
            </div>
            <div class="hero-summary-item">
                <strong>01</strong>
                <span>Club Captaincy</span>
            </div>
            <div class="hero-summary-item">
                <strong>PR</strong>
                <span>Primrose Base</span>
            </div>
        </aside>
    </div>
</section>

<section class="team-selector-section" aria-label="Choose a team">
    <div class="team-selector-container" role="tablist" aria-label="Club teams">
        <button
            class="team-selector-button active"
            id="firstTeamButton"
            type="button"
            role="tab"
            aria-controls="youth-team"
            aria-selected="true"
            onclick="openTeam('youth-team', this)"
        >
            <span class="selector-number">01</span>
            <span class="selector-copy">
                <strong>Youth Team</strong>
                <small>Competitive squad</small>
            </span>
            <span class="selector-arrow" aria-hidden="true">→</span>
        </button>

        <button
            class="team-selector-button"
            id="veteranTeamButton"
            type="button"
            role="tab"
            aria-controls="veteran-team"
            aria-selected="false"
            onclick="openTeam('veteran-team', this)"
        >
            <span class="selector-number">02</span>
            <span class="selector-copy">
                <strong>Veteran Team</strong>
                <small>Experience & leadership</small>
            </span>
            <span class="selector-arrow" aria-hidden="true">→</span>
        </button>
    </div>
</section>

<section class="club-player-leadership">
    <div class="teams-container">
        <div class="section-heading-row">
            <div>
                <span class="team-section-label">Club Leadership</span>
                <h2>Leadership that serves both squads.</h2>
            </div>
            <p>
                East Rand Veteran operates with one club captain and one vice-captain.
                They represent members across both the Youth Team and Veteran Team.
            </p>
        </div>

        <div class="club-leadership-grid">
            <article class="club-leader-card captain-card">
                <div class="leadership-role-mark">C</div>
                <div class="club-leader-information">
                    <span>Player Leadership</span>
                    <h3><?= htmlspecialchars(role_person($clubRoles, 'club_captain')); ?></h3>
                    <p>
                        Leads by example on and off the field, represents the player group
                        and supports discipline, communication and club standards.
                    </p>
                    <small><?= htmlspecialchars(($clubRoles['club_captain']['title'] ?? 'Club Captain')); ?></small>
                </div>
            </article>

            <article class="club-leader-card vice-card">
                <div class="leadership-role-mark">VC</div>
                <div class="club-leader-information">
                    <span>Player Leadership</span>
                    <h3><?= htmlspecialchars(role_person($clubRoles, 'club_vice_captain')); ?></h3>
                    <p>
                        Supports the captain, strengthens communication across the squads
                        and assumes captaincy duties when required.
                    </p>
                    <small><?= htmlspecialchars(($clubRoles['club_vice_captain']['title'] ?? 'Club Vice-Captain')); ?></small>
                </div>
            </article>
        </div>
    </div>
</section>

<section
    class="team-content-panel active"
    id="youth-team"
    role="tabpanel"
    aria-labelledby="firstTeamButton"
>
    <div class="teams-container">
        <div class="team-introduction">
            <div class="team-introduction-image">
                <img
                    src="<?= htmlspecialchars(team_image($firstTeamRecord)); ?>"
                    alt="East Rand Veteran Youth Team"
                >
                <div class="team-image-caption">
                    <span>Squad 01</span>
                    <strong>Youth Team</strong>
                </div>
            </div>

            <div class="team-introduction-copy">
                <span class="team-section-label">Competitive Squad</span>
                <h2><?= htmlspecialchars($firstTeamRecord['name']); ?></h2>
                <div class="team-red-line"></div>

                <p class="team-introduction-lead"><?= htmlspecialchars($firstTeamRecord['description']); ?></p>

                <p>
                    Selection is built around commitment to training, match readiness,
                    discipline and performance. The squad represents the club standard
                    every time it steps onto the pitch.
                </p>

                <div class="team-statistics" aria-label="Youth Team overview">
                    <div><strong><?= $teamStats['Youth Team']['members']; ?></strong><span>Squad Members</span></div>
                    <div><strong><?= $teamStats['Youth Team']['matches']; ?></strong><span>Matches</span></div>
                    <div><strong><?= $teamStats['Youth Team']['wins']; ?></strong><span>Victories</span></div>
                </div>
            </div>
        </div>

        <div class="squad-section">
            <div class="squad-heading">
                <div>
                    <span class="team-section-label">Squad Directory</span>
                    <h2>Youth Team Players</h2>
                    <p>Filter the current squad by playing position.</p>
                </div>

                <div class="player-filters" aria-label="Filter Youth Team players">
                    <button class="player-filter active" type="button" data-filter="all" onclick="filterPlayers(this, 'youth-team')">All</button>
                    <button class="player-filter" type="button" data-filter="goalkeeper" onclick="filterPlayers(this, 'youth-team')">Goalkeepers</button>
                    <button class="player-filter" type="button" data-filter="defender" onclick="filterPlayers(this, 'youth-team')">Defenders</button>
                    <button class="player-filter" type="button" data-filter="midfielder" onclick="filterPlayers(this, 'youth-team')">Midfielders</button>
                    <button class="player-filter" type="button" data-filter="forward" onclick="filterPlayers(this, 'youth-team')">Forwards</button>
                </div>
            </div>

            <div class="players-grid">
                <?php foreach ($firstTeamPlayers as $player): ?>
                    <article class="player-card" data-position="<?= htmlspecialchars($player['position']); ?>">
                        <div class="player-visual">
                            <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="" aria-hidden="true">
                            <span class="player-number"><?= htmlspecialchars($player['number']); ?></span>
                            <span class="player-status">Active player</span>
                        </div>
                        <div class="player-information">
                            <span><?= htmlspecialchars($player['position_label']); ?></span>
                            <h3><?= htmlspecialchars($player['name']); ?></h3>
                            <p><?= htmlspecialchars($player['bio']); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section
    class="team-content-panel"
    id="veteran-team"
    role="tabpanel"
    aria-labelledby="veteranTeamButton"
>
    <div class="teams-container">
        <div class="team-introduction">
            <div class="team-introduction-image">
                <img
                    src="<?= htmlspecialchars(team_image($veteranTeamRecord)); ?>"
                    alt="East Rand Veteran Veteran Team"
                >
                <div class="team-image-caption">
                    <span>Squad 02</span>
                    <strong>Veteran Team</strong>
                </div>
            </div>

            <div class="team-introduction-copy">
                <span class="team-section-label">Experience & Leadership</span>
                <h2><?= htmlspecialchars($veteranTeamRecord['name']); ?></h2>
                <div class="team-red-line"></div>

                <p class="team-introduction-lead"><?= htmlspecialchars($veteranTeamRecord['description']); ?></p>

                <p>
                    Experienced members continue to compete, maintain fitness and pass
                    on the values, knowledge and leadership that strengthen East Rand Veteran.
                </p>

                <div class="team-statistics" aria-label="Veteran Team overview">
                    <div><strong><?= $teamStats['Veteran Team']['members']; ?></strong><span>Squad Members</span></div>
                    <div><strong><?= $teamStats['Veteran Team']['matches']; ?></strong><span>Matches</span></div>
                    <div><strong><?= $teamStats['Veteran Team']['wins']; ?></strong><span>Victories</span></div>
                </div>
            </div>
        </div>

        <div class="squad-section">
            <div class="squad-heading">
                <div>
                    <span class="team-section-label">Squad Directory</span>
                    <h2>Veteran Team Players</h2>
                    <p>Filter the current squad by playing position.</p>
                </div>

                <div class="player-filters" aria-label="Filter Veteran Team players">
                    <button class="player-filter active" type="button" data-filter="all" onclick="filterPlayers(this, 'veteran-team')">All</button>
                    <button class="player-filter" type="button" data-filter="goalkeeper" onclick="filterPlayers(this, 'veteran-team')">Goalkeepers</button>
                    <button class="player-filter" type="button" data-filter="defender" onclick="filterPlayers(this, 'veteran-team')">Defenders</button>
                    <button class="player-filter" type="button" data-filter="midfielder" onclick="filterPlayers(this, 'veteran-team')">Midfielders</button>
                    <button class="player-filter" type="button" data-filter="forward" onclick="filterPlayers(this, 'veteran-team')">Forwards</button>
                </div>
            </div>

            <div class="players-grid">
                <?php foreach ($veteranTeamPlayers as $player): ?>
                    <article class="player-card" data-position="<?= htmlspecialchars($player['position']); ?>">
                        <div class="player-visual">
                            <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="" aria-hidden="true">
                            <span class="player-number"><?= htmlspecialchars($player['number']); ?></span>
                            <span class="player-status">Active player</span>
                        </div>
                        <div class="player-information">
                            <span><?= htmlspecialchars($player['position_label']); ?></span>
                            <h3><?= htmlspecialchars($player['name']); ?></h3>
                            <p><?= htmlspecialchars($player['bio']); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="coaching-staff-section">
    <div class="teams-container">
        <div class="section-heading-row section-heading-dark">
            <div>
                <span class="team-section-label">Technical Team</span>
                <h2>Football leadership behind the squads.</h2>
            </div>
            <p>
                The technical team is responsible for preparation, squad management,
                development and match-day execution across the club.
            </p>
        </div>

        <div class="coaching-grid">
            <article class="coach-card">
                <span class="coach-index">01</span>
                <div class="coach-icon">HC</div>
                <div class="coach-copy">
                    <span>Technical Leadership</span>
                    <h3><?= htmlspecialchars(role_person($clubRoles, 'head_coach')); ?></h3>
                    <p>Leads training, tactics, selection, preparation and player development.</p>
                    <small>Head Coach</small>
                </div>
            </article>

            <article class="coach-card">
                <span class="coach-index">02</span>
                <div class="coach-icon">AC</div>
                <div class="coach-copy">
                    <span>Technical Support</span>
                    <h3><?= htmlspecialchars(role_person($clubRoles, 'assistant_coach')); ?></h3>
                    <p>Supports training, player assessment, tactical work and match preparation.</p>
                    <small>Assistant Coach</small>
                </div>
            </article>

            <article class="coach-card">
                <span class="coach-index">03</span>
                <div class="coach-icon">TM</div>
                <div class="coach-copy">
                    <span>Team Operations</span>
                    <h3>Team Manager</h3>
                    <p>Coordinates fixtures, match-day administration, equipment and squad logistics.</p>
                    <small>Official profile to be published</small>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="teams-join-cta">
    <div class="teams-container teams-join-inner">
        <div>
            <span class="team-section-label">Wear the Badge</span>
            <h2>Think you can contribute to East Rand Veteran?</h2>
            <p>Register your interest and become part of the club community.</p>
        </div>
        <a href="<?= BASE_URL; ?>/join.php" class="teams-join-button">Join the Club <span aria-hidden="true">→</span></a>
    </div>
</section>

<script>
function openTeam(teamId, selectedButton) {
    const teamPanels = document.querySelectorAll('.team-content-panel');
    const teamButtons = document.querySelectorAll('.team-selector-button');
    const selectedPanel = document.getElementById(teamId);

    if (!selectedPanel) return;

    teamPanels.forEach(function (panel) {
        panel.classList.remove('active');
    });

    teamButtons.forEach(function (button) {
        button.classList.remove('active');
        button.setAttribute('aria-selected', 'false');
    });

    selectedPanel.classList.add('active');
    selectedButton.classList.add('active');
    selectedButton.setAttribute('aria-selected', 'true');

    resetTeamFilters(selectedPanel);
}

function filterPlayers(selectedButton, teamId) {
    const teamPanel = document.getElementById(teamId);
    if (!teamPanel) return;

    const selectedPosition = selectedButton.dataset.filter;
    const filterButtons = teamPanel.querySelectorAll('.player-filter');
    const playerCards = teamPanel.querySelectorAll('.player-card');

    filterButtons.forEach(function (button) {
        button.classList.remove('active');
    });

    selectedButton.classList.add('active');

    playerCards.forEach(function (card) {
        const shouldDisplay = selectedPosition === 'all' || selectedPosition === card.dataset.position;
        card.classList.toggle('is-hidden', !shouldDisplay);
    });
}

function resetTeamFilters(teamPanel) {
    teamPanel.querySelectorAll('.player-filter').forEach(function (button) {
        button.classList.toggle('active', button.dataset.filter === 'all');
    });

    teamPanel.querySelectorAll('.player-card').forEach(function (card) {
        card.classList.remove('is-hidden');
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
