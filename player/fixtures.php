<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/match-prep.php';

portal_require_auth(['player']);
$user = portal_user() ?? [];
$playerId = (int)($user['id'] ?? 0);
$team = trim((string)($user['team'] ?? ''));
$fixtures = [];
$availability = [];
$dbError = null;

try {
    $pdo = database();
    $all = match_upcoming_fixtures($pdo, 40);
    $fixtures = array_values(array_filter($all, static function(array $fixture) use ($team): bool {
        return $team === '' || strcasecmp($team, match_team_scope((string)$fixture['squad'])) === 0;
    }));
    if ($fixtures) {
        $ids = array_map(static fn(array $f): int => (int)$f['id'], $fixtures);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM player_match_availability WHERE player_id=? AND fixture_id IN ({$ph})");
        $stmt->execute(array_merge([$playerId], $ids));
        foreach ($stmt->fetchAll() as $row) $availability[(int)$row['fixture_id']] = $row;
    }
} catch (Throwable $e) {
    error_log('[Player Fixtures V34] ' . $e->getMessage());
    $dbError = 'Fixture availability will populate when the match-preparation database tables are available.';
}

ob_start();
?>
<?php if ($dbError): ?><section class="erv-panel"><div class="erv-module-note"><span>Database</span><h3>Player match centre ready</h3><p><?= htmlspecialchars($dbError); ?></p></div></section><?php else: ?>
<section class="erv-matchprep-overview">
    <article class="erv-matchprep-stat"><span>Your Category</span><strong><?= htmlspecialchars($team ?: 'Not recorded'); ?></strong><small><?= $team ? 'Fixtures follow the category selected in your approved registration' : 'Youth/Veteran category is missing from this account'; ?></small></article>
    <article class="erv-matchprep-stat"><span>Upcoming</span><strong><?= count($fixtures); ?></strong><small>Fixtures currently published for you</small></article>
    <article class="erv-matchprep-stat"><span>Responses</span><strong><?= count($availability); ?></strong><small>Availability responses submitted</small></article>
    <article class="erv-matchprep-stat"><span>Responsibility</span><strong>Player</strong><small>Keep your availability accurate</small></article>
</section>

<section class="erv-panel">
    <div class="erv-panel-header"><div><span>Player Match Centre</span><h2>Fixtures & Availability</h2></div></div>
    <div class="erv-player-fixture-list">
        <?php if (!$fixtures): ?><div class="erv-empty-state"><strong><?= $team === '' ? 'Player category not recorded.' : 'No upcoming fixtures are published for your category.'; ?></strong><span><?= $team === '' ? 'New players choose Youth or Veteran during registration. Contact Admin if this is an older account.' : 'New fixtures will appear here when Admin publishes the schedule.'; ?></span></div><?php endif; ?>
        <?php foreach ($fixtures as $fixture): $fid=(int)$fixture['id']; $av=$availability[$fid]??null; ?>
            <article class="erv-player-fixture-card">
                <div class="erv-player-fixture-head"><div class="erv-session-date"><strong><?= htmlspecialchars(date('d',strtotime((string)$fixture['kickoff_at']))); ?></strong><span><?= htmlspecialchars(date('M',strtotime((string)$fixture['kickoff_at']))); ?></span></div><div><span><?= htmlspecialchars(match_competition_label((string)$fixture['competition']).' · '.match_home_away($fixture)); ?></span><h3><?= htmlspecialchars(match_opponent($fixture)); ?></h3><p><?= htmlspecialchars(date('D, d M Y · H:i',strtotime((string)$fixture['kickoff_at'])).' · '.$fixture['venue']); ?></p></div><span class="erv-status <?= match_availability_class($av['availability_status']??null); ?>"><?= htmlspecialchars(match_availability_label($av['availability_status']??null)); ?></span></div>
                <div class="erv-player-fixture-body" style="grid-template-columns:1fr;">
                    <form method="post" action="<?= BASE_URL; ?>/squad/action.php" class="erv-availability-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="update_availability"><input type="hidden" name="fixture_id" value="<?= $fid; ?>"><input type="hidden" name="return_to" value="<?= BASE_URL; ?>/player/fixtures.php">
                        <label>My Availability<select name="availability_status" required><option value="available" <?= ($av['availability_status']??'')==='available'?'selected':''; ?>>Available</option><option value="doubtful" <?= ($av['availability_status']??'')==='doubtful'?'selected':''; ?>>Doubtful</option><option value="unavailable" <?= ($av['availability_status']??'')==='unavailable'?'selected':''; ?>>Unavailable</option></select></label>
                        <label>Optional Note<input name="note" maxlength="500" value="<?= htmlspecialchars((string)($av['note']??'')); ?>" placeholder="e.g. work until 13:00, transport needed"></label>
                        <button class="erv-primary-button" type="submit">Update Availability</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<section class="erv-panel"><div class="erv-module-note"><span>Availability Standard</span><h3>Respond early and update when circumstances change.</h3><p>Available means you can attend as scheduled. Doubtful signals uncertainty. Unavailable tells the coaching staff you cannot attend.</p></div></section>
<?php endif; ?>
<?php
$content=ob_get_clean();
render_portal_page(['role'=>'player','title'=>'Fixtures & Availability','eyebrow'=>'Player Match Centre','description'=>'View upcoming fixtures and keep your availability accurate for the coaching staff.','content'=>$content]);
