<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../includes/match-prep.php';
require_once __DIR__ . '/../includes/member-experience.php';

$user = portal_user() ?? [];
$playerId = (int)($user['id'] ?? 0);
$team = trim((string)($user['team'] ?? ''));
$attendance = ['rate'=>null,'early'=>0,'late'=>0,'absent'=>0,'excused'=>0,'total'=>0];
$fixtures = $announcements = $sessions = [];
$fixtureState = ['availability'=>[], 'selection'=>[]];
$fines = ['total_count'=>0,'unpaid_count'=>0,'outstanding'=>0.0,'paid_total'=>0.0];
$dbReady = true;

try {
    $pdo = database();
    $attendance = attendance_summary($pdo, $playerId);
    $allFixtures = match_upcoming_fixtures($pdo, 30);
    $fixtures = array_values(array_filter($allFixtures, static function(array $fixture) use ($team): bool {
        return $team === '' || strcasecmp($team, match_team_scope((string)$fixture['squad'])) === 0;
    }));
    $fixtureState = erv_player_fixture_state($pdo, $playerId, $fixtures);
    $announcements = erv_member_announcements($pdo, 'player', 4);
    $sessions = erv_member_upcoming_sessions($pdo, $user, 4);
    $fines = erv_member_fine_summary($pdo, $playerId);
} catch (Throwable $exception) {
    $dbReady = false;
    error_log('[Player Dashboard V34] ' . $exception->getMessage());
}

$next = $fixtures[0] ?? null;
$nextId = (int)($next['id'] ?? 0);
$nextAvailability = $fixtureState['availability'][$nextId]['availability_status'] ?? null;
$openSession = null;
foreach ($sessions as $session) {
    if (attendance_session_state($session) === 'open' && empty($session['user_status'])) { $openSession = $session; break; }
}
$availabilityPending = 0;
foreach ($fixtures as $fixture) {
    if (!isset($fixtureState['availability'][(int)$fixture['id']])) $availabilityPending++;
}
$categoryMissing = $team === '';

ob_start();
?>
<section class="erv-portal-welcome erv-player-welcome">
    <div class="erv-welcome-copy">
        <span class="erv-overline">Player Portal</span>
        <h2>Welcome back, <?= htmlspecialchars((string)($user['first_name'] ?? 'Player')); ?>.</h2>
        <p>Manage your fixtures, availability, attendance, competitions and club account from one secure place.</p>
        <div class="erv-welcome-meta">
            <span><b><?= htmlspecialchars($team ?: 'Category not recorded'); ?></b> Player category</span>
            <span><b>#<?= htmlspecialchars((string)($user['shirt_number'] ?? '—')); ?></b> Jersey</span>
            <span><b><?= htmlspecialchars((string)($user['position'] ?? 'Not provided')); ?></b> Position</span>
            <span><b><?= htmlspecialchars((string)($user['member_number'] ?? 'Pending')); ?></b> Member no.</span>
        </div>
    </div>
    <div class="erv-welcome-crest"><img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest"></div>
</section>

<?php if (!$dbReady): ?>
<section class="erv-panel erv-space-bottom"><div class="erv-module-note"><span>Database Connection</span><h3>Your player portal is ready</h3><p>Live attendance, fixtures, announcements and account information will populate when MySQL is connected.</p></div></section>
<?php endif; ?>

<?php if ($categoryMissing): ?>
<section class="erv-panel erv-space-bottom"><div class="erv-module-note"><span>Player Category Missing</span><h3>Your account does not yet record Youth or Veteran.</h3><p>New Active Players choose this during registration. If this is an older account, contact club administration so your membership record can be corrected.</p></div></section>
<?php endif; ?>

<section class="erv-kpi-grid">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Attendance</span><span class="erv-kpi-badge">Verified</span></div><strong><?= $attendance['rate'] === null ? '—' : number_format((float)$attendance['rate'], 1) . '%'; ?></strong><p><?= (int)$attendance['early']; ?> early · <?= (int)$attendance['late']; ?> late · <?= (int)$attendance['absent']; ?> absent</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Availability</span><span class="erv-kpi-badge">Action</span></div><strong><?= $availabilityPending; ?></strong><p><?= $availabilityPending === 1 ? 'fixture still needs' : 'fixtures still need'; ?> your response.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Player Category</span><span class="erv-kpi-badge">Registration Choice</span></div><strong class="erv-kpi-word"><?= htmlspecialchars($team ?: 'Pending'); ?></strong><p><?= $categoryMissing ? 'Category is not recorded on this legacy account.' : 'Selected during your approved membership registration.'; ?></p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Outstanding Fines</span><span class="erv-kpi-badge">Account</span></div><strong><?= erv_portal_money((float)$fines['outstanding']); ?></strong><p><?= (int)$fines['unpaid_count']; ?> unpaid <?= (int)$fines['unpaid_count'] === 1 ? 'record' : 'records'; ?>.</p></article>
</section>

<section class="erv-focus-grid">
    <article class="erv-focus-card erv-focus-primary">
        <div class="erv-focus-head"><div><span>Next Action</span><h2><?= $openSession ? 'Attendance check-in is open' : ($availabilityPending > 0 ? 'Update match availability' : ($categoryMissing ? 'Player category missing' : 'You are up to date')); ?></h2></div><span class="erv-live-dot <?= $openSession ? 'is-live' : ''; ?>"><?= $openSession ? 'Live' : 'Ready'; ?></span></div>
        <?php if ($openSession): ?>
            <div class="erv-focus-body"><strong><?= htmlspecialchars((string)$openSession['title']); ?></strong><p><?= htmlspecialchars(date('D, d M · H:i', strtotime((string)$openSession['starts_at'])) . ' · ' . ((string)$openSession['venue'] ?: 'Venue TBC')); ?></p></div>
            <a class="erv-portal-cta" href="<?= htmlspecialchars(attendance_checkin_url((string)$openSession['checkin_token'])); ?>">Check in now →</a>
        <?php elseif ($availabilityPending > 0 && $next): ?>
            <div class="erv-focus-body"><strong><?= htmlspecialchars(match_opponent($next)); ?></strong><p><?= htmlspecialchars(date('D, d M Y · H:i', strtotime((string)$next['kickoff_at'])) . ' · ' . $next['venue']); ?></p></div>
            <a class="erv-portal-cta" href="fixtures.php">Respond to fixture →</a>
        <?php elseif ($categoryMissing): ?>
            <div class="erv-focus-body"><strong>Category not recorded</strong><p>Youth or Veteran should come from your membership registration. Contact club administration if this is an older account.</p></div>
            <a class="erv-portal-cta" href="profile.php">Review my profile →</a>
        <?php else: ?>
            <div class="erv-focus-body"><strong>No urgent player action</strong><p>Your availability and attendance are current. Check the latest club announcements.</p></div>
            <a class="erv-portal-cta" href="announcements.php">Open announcements →</a>
        <?php endif; ?>
    </article>

    <article class="erv-focus-card">
        <div class="erv-focus-head"><div><span>Next Fixture</span><h2><?= $next ? htmlspecialchars(match_opponent($next)) : 'Schedule pending'; ?></h2></div><?php if ($next): ?><span class="erv-status <?= htmlspecialchars(match_availability_class($nextAvailability)); ?>"><?= htmlspecialchars(match_availability_label($nextAvailability)); ?></span><?php endif; ?></div>
        <?php if ($next): ?>
            <div class="erv-match-summary"><div><span><?= htmlspecialchars(date('d', strtotime((string)$next['kickoff_at']))); ?></span><small><?= htmlspecialchars(strtoupper(date('M', strtotime((string)$next['kickoff_at'])))); ?></small></div><div><strong><?= htmlspecialchars(date('H:i', strtotime((string)$next['kickoff_at']))); ?></strong><p><?= htmlspecialchars(match_competition_label((string)$next['competition']) . ' · ' . match_home_away($next)); ?></p><small><?= htmlspecialchars((string)$next['venue']); ?></small></div></div>
        <?php else: ?><div class="erv-empty-state compact"><strong>No fixture published.</strong><span>Your next match will appear here when the schedule is confirmed.</span></div><?php endif; ?>
    </article>
</section>

<section class="erv-dashboard-grid erv-space-top">
    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Player Workspace</span><h2>Quick Access</h2></div><a class="erv-panel-link" href="fixtures.php">Match centre →</a></div>
        <div class="erv-action-grid">
            <a class="erv-action-card" href="fixtures.php"><span class="erv-action-code">FX</span><div><strong>Fixtures & Availability</strong><p>See upcoming matches and submit your availability.</p></div><b>→</b></a>
            <a class="erv-action-card" href="attendance.php"><span class="erv-action-code">AT</span><div><strong>Attendance</strong><p>Check in and review your verified attendance record.</p></div><b>→</b></a>
            <a class="erv-action-card" href="announcements.php"><span class="erv-action-code">AN</span><div><strong>Announcements</strong><p>Read official player and club communications.</p></div><b>→</b></a>
            <a class="erv-action-card" href="tournaments.php"><span class="erv-action-code">TR</span><div><strong>Competitions</strong><p>View club tournament and competition information.</p></div><b>→</b></a>
            <a class="erv-action-card" href="profile.php"><span class="erv-action-code">PR</span><div><strong>My Profile</strong><p>Review your approved football and membership details.</p></div><b>→</b></a>
            <a class="erv-action-card" href="fines.php"><span class="erv-action-code">PF</span><div><strong>Payments & Fines</strong><p>Review your current club account records.</p></div><b>→</b></a>
        </div>
    </div>

    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Club Communications</span><h2>Latest Notices</h2></div><a class="erv-panel-link" href="announcements.php">View all →</a></div>
        <div class="erv-notice-list">
            <?php if (!$announcements): ?><div class="erv-empty-state"><strong>No announcements published.</strong><span>Official player and club notices will appear here.</span></div><?php endif; ?>
            <?php foreach ($announcements as $notice): ?>
                <article class="erv-notice-item"><div class="erv-notice-date"><strong><?= htmlspecialchars(date('d', strtotime((string)$notice['published_at']))); ?></strong><span><?= htmlspecialchars(date('M', strtotime((string)$notice['published_at']))); ?></span></div><div><span><?= htmlspecialchars(ucfirst((string)$notice['audience'])); ?> notice</span><strong><?= htmlspecialchars((string)$notice['title']); ?></strong><p><?= htmlspecialchars(erv_portal_excerpt((string)$notice['body'], 120)); ?></p></div></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
render_portal_page([
    'role'=>'player',
    'title'=>'Player Dashboard',
    'eyebrow'=>'Player Portal',
    'description'=>'Your secure football workspace for fixtures, availability, attendance, competitions, communications and your club account.',
    'content'=>$content,
]);
