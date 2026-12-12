<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/match-prep.php';
require_once __DIR__ . '/../includes/coach-experience.php';

portal_require_auth(['coach']);
$user = portal_user() ?? [];
$fixtures = $sessions = $announcements = $roster = [];
$nextAvailability = [];
$dbError = null;

try {
    $pdo = database();
    $fixtures = match_upcoming_fixtures($pdo, 5);
    $sessions = erv_coach_upcoming_sessions($pdo, 5);
    $announcements = erv_coach_announcements($pdo, 4);
    $roster = erv_coach_roster($pdo, 60);
    if ($fixtures) {
        $nextAvailability = erv_coach_fixture_availability($pdo, (int)$fixtures[0]['id']);
    }
} catch (Throwable $e) {
    error_log('[Coach Dashboard V34] ' . $e->getMessage());
    $dbError = 'The Coach Portal will populate when the MySQL database is connected.';
}

$rates = array_values(array_filter(array_map(static fn($p) => $p['attendance']['rate'] ?? null, $roster), static fn($v) => $v !== null));
$teamRate = $rates ? array_sum($rates) / count($rates) : null;
$youthCount = count(array_filter($roster, static fn($p) => strcasecmp(trim((string)($p['team'] ?? '')), 'Youth Team') === 0));
$veteranCount = count(array_filter($roster, static fn($p) => strcasecmp(trim((string)($p['team'] ?? '')), 'Veteran Team') === 0));
$next = $fixtures[0] ?? null;
$name = trim((string)($user['first_name'] ?? 'Coach') . ' ' . (string)($user['last_name'] ?? ''));

ob_start();
?>
<section class="erv-portal-welcome erv-coach-welcome">
    <div class="erv-welcome-copy">
        <span>Technical Team</span>
        <h2>Welcome, <?= htmlspecialchars($name ?: 'Coach'); ?>.</h2>
        <p>Manage the approved player roster, attendance and club communication from one focused football workspace.</p>
        <div class="erv-welcome-meta">
            <div><small>Active Players</small><strong><?= count($roster); ?></strong></div>
            <div><small>Youth Players</small><strong><?= $youthCount; ?></strong></div>
            <div><small>Upcoming Sessions</small><strong><?= count($sessions); ?></strong></div>
        </div>
    </div>
    <div class="erv-welcome-crest"><img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest"></div>
</section>

<?php if ($dbError): ?>
<section class="erv-panel erv-space-top"><div class="erv-module-note"><span>Database</span><h3>Coach workspace ready</h3><p><?= htmlspecialchars($dbError); ?></p></div></section>
<?php endif; ?>

<section class="erv-kpi-grid erv-space-top">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Next Match</span><span class="erv-kpi-badge"><?= $next ? htmlspecialchars(match_team_label((string)$next['squad'])) : 'Schedule'; ?></span></div><strong class="erv-kpi-word"><?= $next ? htmlspecialchars(date('d M', strtotime((string)$next['kickoff_at']))) : '—'; ?></strong><p><?= $next ? htmlspecialchars(match_opponent($next) . ' · ' . date('H:i', strtotime((string)$next['kickoff_at']))) : 'No upcoming fixture published.'; ?></p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Team Attendance</span><span class="erv-kpi-badge">60 Days</span></div><strong><?= $teamRate === null ? '—' : number_format($teamRate, 1) . '%'; ?></strong><p>Average verified attendance across active players with records.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Availability</span><span class="erv-kpi-badge">Next Fixture</span></div><strong><?= $next ? (int)($nextAvailability['available'] ?? 0) : '—'; ?></strong><p><?= $next ? ((int)($nextAvailability['no_response'] ?? 0) . ' still need to respond') : 'Availability opens when a fixture is published.'; ?></p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Player Categories</span><span class="erv-kpi-badge">Registration</span></div><strong class="erv-kpi-word"><?= $youthCount; ?> Youth · <?= $veteranCount; ?> Veteran</strong><p>Categories selected by players during membership registration.</p></article>
</section>

<section class="erv-dashboard-grid">
    <section class="erv-panel">
        <div class="erv-panel-header"><div><span>Coach Workspace</span><h2>Core Actions</h2></div></div>
        <div class="erv-action-grid">
            <a class="erv-action-card" href="players.php"><span class="erv-action-code">PL</span><div><strong>Players</strong><p>Review approved Youth and Veteran players, positions and attendance.</p></div><b>→</b></a>
            <a class="erv-action-card" href="attendance.php"><span class="erv-action-code">AT</span><div><strong>Attendance</strong><p>Create sessions, manage open registers and review player attendance.</p></div><b>→</b></a>
            <a class="erv-action-card" href="announcements.php"><span class="erv-action-code">AN</span><div><strong>Announcements</strong><p>Read technical and club communications relevant to coaching staff.</p></div><b>→</b></a>
            <a class="erv-action-card" href="profile.php"><span class="erv-action-code">PR</span><div><strong>My Profile</strong><p>Review your staff identity and secure portal account details.</p></div><b>→</b></a>
        </div>
    </section>

    <section class="erv-panel">
        <div class="erv-panel-header"><div><span>Next Up</span><h2>Upcoming Fixtures</h2></div></div>
        <div class="erv-list">
            <?php if (!$fixtures): ?><div class="erv-empty-state"><strong>No upcoming fixtures.</strong><span>Fixtures published by Admin will appear here.</span></div><?php endif; ?>
            <?php foreach ($fixtures as $f): ?>
                <div class="erv-list-item">
                    <div class="erv-list-date"><strong><?= htmlspecialchars(date('d', strtotime((string)$f['kickoff_at']))); ?></strong><span><?= htmlspecialchars(date('M', strtotime((string)$f['kickoff_at']))); ?></span></div>
                    <div class="erv-list-copy"><strong><?= htmlspecialchars(match_opponent($f)); ?></strong><span><?= htmlspecialchars(match_team_label((string)$f['squad']) . ' · ' . match_home_away($f) . ' · ' . date('H:i', strtotime((string)$f['kickoff_at'])) . ' · ' . $f['venue']); ?></span></div>
                    <span class="erv-status red">Upcoming</span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</section>

<section class="erv-dashboard-grid erv-space-top">
    <section class="erv-panel">
        <div class="erv-panel-header"><div><span>Training Operations</span><h2>Upcoming Sessions</h2></div><a class="erv-panel-link" href="attendance.php">Manage attendance →</a></div>
        <div class="erv-timeline-list">
            <?php if (!$sessions): ?><div class="erv-empty-state"><strong>No active sessions.</strong><span>Create the next training register from Attendance.</span></div><?php endif; ?>
            <?php foreach ($sessions as $s): ?><article><div class="erv-list-date"><strong><?= htmlspecialchars(date('d', strtotime((string)$s['starts_at']))); ?></strong><span><?= htmlspecialchars(date('M', strtotime((string)$s['starts_at']))); ?></span></div><div><span><?= htmlspecialchars(ucfirst((string)$s['session_type'])); ?></span><strong><?= htmlspecialchars((string)$s['title']); ?></strong><p><?= htmlspecialchars(date('H:i', strtotime((string)$s['starts_at'])) . ' · ' . ($s['venue'] ?: 'Venue TBC') . ' · ' . (int)$s['record_count'] . ' records'); ?></p></div><span class="erv-status green">Open</span></article><?php endforeach; ?>
        </div>
    </section>

    <section class="erv-panel">
        <div class="erv-panel-header"><div><span>Club Communication</span><h2>Coach Notices</h2></div><a class="erv-panel-link" href="announcements.php">All notices →</a></div>
        <div class="erv-notice-list">
            <?php if (!$announcements): ?><div class="erv-empty-state"><strong>No coach notices.</strong><span>Admin announcements for coaches will appear here.</span></div><?php endif; ?>
            <?php foreach ($announcements as $n): ?><div class="erv-notice-item"><div class="erv-notice-date"><strong><?= htmlspecialchars(date('d', strtotime((string)$n['published_at']))); ?></strong><span><?= htmlspecialchars(date('M', strtotime((string)$n['published_at']))); ?></span></div><div><span><?= htmlspecialchars(strtoupper((string)$n['audience'])); ?></span><strong><?= htmlspecialchars((string)$n['title']); ?></strong><p><?= htmlspecialchars(erv_portal_excerpt((string)$n['body'], 95)); ?></p></div></div><?php endforeach; ?>
        </div>
    </section>
</section>
<?php
$content = ob_get_clean();
render_portal_page([
    'role' => 'coach',
    'title' => 'Coach Portal',
    'eyebrow' => 'Technical Team',
    'description' => 'Review players, attendance and club communication.',
    'content' => $content,
]);
