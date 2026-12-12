<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/portal-ui.php';
require_once __DIR__ . '/../../includes/attendance.php';
require_once __DIR__ . '/../../includes/member-experience.php';

$user = portal_user() ?? [];
$userId = (int)($user['id'] ?? 0);
$attendance = ['rate'=>null,'early'=>0,'late'=>0,'absent'=>0,'excused'=>0,'total'=>0];
$fixtures = $announcements = $sessions = [];
$fines = ['total_count'=>0,'unpaid_count'=>0,'outstanding'=>0.0,'paid_total'=>0.0];
$dbReady = true;

try {
    $pdo = database();
    $attendance = attendance_summary($pdo, $userId);
    $fixtures = match_upcoming_fixtures($pdo, 12);
    $announcements = erv_member_announcements($pdo, 'member', 5);
    $sessions = erv_member_upcoming_sessions($pdo, $user, 6);
    $fines = erv_member_fine_summary($pdo, $userId);
} catch (Throwable $exception) {
    $dbReady = false;
    error_log('[Member Dashboard V13] ' . $exception->getMessage());
}

$nextFixture = $fixtures[0] ?? null;
$nextSession = $sessions[0] ?? null;
$openSession = null;
foreach ($sessions as $session) {
    if (attendance_session_state($session) === 'open' && empty($session['user_status'])) { $openSession = $session; break; }
}

ob_start();
?>
<section class="erv-portal-welcome erv-member-welcome">
    <div class="erv-welcome-copy">
        <span class="erv-overline">Club Member Centre</span>
        <h2>Welcome back, <?= htmlspecialchars((string)($user['first_name'] ?? 'Member')); ?>.</h2>
        <p>Your private view of club activities, fixtures, announcements, attendance and your membership account.</p>
        <div class="erv-welcome-meta">
            <span><b><?= htmlspecialchars((string)($user['member_number'] ?? 'Pending')); ?></b> Member no.</span>
            <span><b><?= htmlspecialchars((string)($user['membership_type'] ?? 'Club Member')); ?></b> Membership</span>
            <span><b>Active</b> Account status</span>
        </div>
    </div>
    <div class="erv-welcome-crest"><img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest"></div>
</section>

<?php if (!$dbReady): ?>
<section class="erv-panel erv-space-bottom"><div class="erv-module-note"><span>Database Connection</span><h3>Your member portal design is ready</h3><p>Live club activity, fixtures, announcements, fines and attendance will populate when the database is connected in XAMPP.</p></div></section>
<?php endif; ?>

<section class="erv-kpi-grid">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Attendance</span><span class="erv-kpi-badge">Verified</span></div><strong><?= $attendance['rate'] === null ? '—' : number_format((float)$attendance['rate'],1) . '%'; ?></strong><p><?= (int)$attendance['early']; ?> early · <?= (int)$attendance['late']; ?> late · <?= (int)$attendance['excused']; ?> excused</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Upcoming Activities</span><span class="erv-kpi-badge">Calendar</span></div><strong><?= count($sessions) + count($fixtures); ?></strong><p>Published sessions and fixtures currently ahead.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Club Notices</span><span class="erv-kpi-badge">Latest</span></div><strong><?= count($announcements); ?></strong><p>Recent announcements visible to your account.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Outstanding Fines</span><span class="erv-kpi-badge">Account</span></div><strong><?= erv_portal_money((float)$fines['outstanding']); ?></strong><p><?= (int)$fines['unpaid_count']; ?> unpaid <?= (int)$fines['unpaid_count'] === 1 ? 'record' : 'records'; ?>.</p></article>
</section>

<section class="erv-focus-grid">
    <article class="erv-focus-card erv-focus-primary">
        <div class="erv-focus-head"><div><span>Member Action</span><h2><?= $openSession ? 'Attendance check-in is open' : 'Your club account is ready'; ?></h2></div><span class="erv-live-dot <?= $openSession ? 'is-live' : ''; ?>"><?= $openSession ? 'Live' : 'Active'; ?></span></div>
        <?php if ($openSession): ?>
            <div class="erv-focus-body"><strong><?= htmlspecialchars((string)$openSession['title']); ?></strong><p><?= htmlspecialchars(date('D, d M · H:i', strtotime((string)$openSession['starts_at'])) . ' · ' . ((string)$openSession['venue'] ?: 'Venue TBC')); ?></p></div>
            <a class="erv-portal-cta" href="<?= htmlspecialchars(attendance_checkin_url((string)$openSession['checkin_token'])); ?>">Check in now →</a>
        <?php elseif ($announcements): ?>
            <div class="erv-focus-body"><strong><?= htmlspecialchars((string)$announcements[0]['title']); ?></strong><p><?= htmlspecialchars(erv_portal_excerpt((string)$announcements[0]['body'], 155)); ?></p></div>
            <a class="erv-portal-cta" href="announcements.php">Read club notices →</a>
        <?php else: ?>
            <div class="erv-focus-body"><strong>No action required</strong><p>There are no open check-ins or urgent member notices at the moment.</p></div>
            <a class="erv-portal-cta" href="activities.php">View club calendar →</a>
        <?php endif; ?>
    </article>

    <article class="erv-focus-card">
        <div class="erv-focus-head"><div><span>Next Club Event</span><h2><?= $nextSession ? htmlspecialchars((string)$nextSession['title']) : ($nextFixture ? htmlspecialchars(match_opponent($nextFixture)) : 'Schedule pending'); ?></h2></div></div>
        <?php if ($nextSession): ?>
            <div class="erv-match-summary"><div><span><?= htmlspecialchars(date('d',strtotime((string)$nextSession['starts_at']))); ?></span><small><?= htmlspecialchars(strtoupper(date('M',strtotime((string)$nextSession['starts_at'])))); ?></small></div><div><strong><?= htmlspecialchars(date('H:i',strtotime((string)$nextSession['starts_at']))); ?></strong><p><?= htmlspecialchars(attendance_session_type_label((string)$nextSession['session_type'])); ?></p><small><?= htmlspecialchars((string)$nextSession['venue'] ?: 'Venue TBC'); ?></small></div></div>
        <?php elseif ($nextFixture): ?>
            <div class="erv-match-summary"><div><span><?= htmlspecialchars(date('d',strtotime((string)$nextFixture['kickoff_at']))); ?></span><small><?= htmlspecialchars(strtoupper(date('M',strtotime((string)$nextFixture['kickoff_at'])))); ?></small></div><div><strong><?= htmlspecialchars(date('H:i',strtotime((string)$nextFixture['kickoff_at']))); ?></strong><p><?= htmlspecialchars(match_team_label((string)$nextFixture['squad']) . ' · ' . match_competition_label((string)$nextFixture['competition'])); ?></p><small><?= htmlspecialchars(match_opponent($nextFixture) . ' · ' . $nextFixture['venue']); ?></small></div></div>
        <?php else: ?><div class="erv-empty-state compact"><strong>No event published.</strong><span>Upcoming activities will appear here when club staff publish them.</span></div><?php endif; ?>
    </article>
</section>

<section class="erv-dashboard-grid erv-space-top">
    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Member Services</span><h2>Your Club Workspace</h2></div></div>
        <div class="erv-action-grid">
            <a class="erv-action-card" href="activities.php"><span class="erv-action-code">AC</span><div><strong>Club Activities</strong><p>Training, meetings, match days and club events in one calendar.</p></div><b>→</b></a>
            <a class="erv-action-card" href="fixtures.php"><span class="erv-action-code">FX</span><div><strong>Fixtures</strong><p>Follow Youth Team and Veteran Team match schedules.</p></div><b>→</b></a>
            <a class="erv-action-card" href="attendance.php"><span class="erv-action-code">AT</span><div><strong>Attendance</strong><p>Securely check in and review your attendance history.</p></div><b>→</b></a>
            <a class="erv-action-card" href="announcements.php"><span class="erv-action-code">AN</span><div><strong>Announcements</strong><p>Read official notices published to club members.</p></div><b>→</b></a>
            <a class="erv-action-card" href="payments.php"><span class="erv-action-code">PF</span><div><strong>Payments & Fines</strong><p>Review verified fines and account information.</p></div><b>→</b></a>
            <a class="erv-action-card" href="profile.php"><span class="erv-action-code">PR</span><div><strong>My Profile</strong><p>Check your approved membership and account details.</p></div><b>→</b></a>
        </div>
    </div>

    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Club Communications</span><h2>Latest Notices</h2></div><a class="erv-panel-link" href="announcements.php">View all →</a></div>
        <div class="erv-notice-list">
            <?php if (!$announcements): ?><div class="erv-empty-state"><strong>No announcements published.</strong><span>Official member notices will appear here.</span></div><?php endif; ?>
            <?php foreach ($announcements as $notice): ?>
                <article class="erv-notice-item"><div class="erv-notice-date"><strong><?= htmlspecialchars(date('d',strtotime((string)$notice['published_at']))); ?></strong><span><?= htmlspecialchars(date('M',strtotime((string)$notice['published_at']))); ?></span></div><div><span>Club notice</span><strong><?= htmlspecialchars((string)$notice['title']); ?></strong><p><?= htmlspecialchars(erv_portal_excerpt((string)$notice['body'],120)); ?></p></div></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="erv-panel erv-space-top">
    <div class="erv-panel-header"><div><span>Coming Up</span><h2>Club Schedule</h2></div><a class="erv-panel-link" href="activities.php">Full calendar →</a></div>
    <div class="erv-timeline-grid">
        <?php if (!$fixtures && !$sessions): ?><div class="erv-empty-state"><strong>No upcoming activity.</strong><span>Club sessions and fixtures will appear here when published.</span></div><?php endif; ?>
        <?php foreach (array_slice($sessions,0,3) as $session): ?><article class="erv-timeline-card"><span><?= htmlspecialchars(attendance_session_type_label((string)$session['session_type'])); ?></span><strong><?= htmlspecialchars((string)$session['title']); ?></strong><p><?= htmlspecialchars(date('D, d M · H:i',strtotime((string)$session['starts_at']))); ?></p><small><?= htmlspecialchars((string)$session['venue'] ?: 'Venue TBC'); ?></small></article><?php endforeach; ?>
        <?php foreach (array_slice($fixtures,0,3) as $fixture): ?><article class="erv-timeline-card"><span><?= htmlspecialchars(match_team_label((string)$fixture['squad'])); ?></span><strong><?= htmlspecialchars(match_opponent($fixture)); ?></strong><p><?= htmlspecialchars(date('D, d M · H:i',strtotime((string)$fixture['kickoff_at']))); ?></p><small><?= htmlspecialchars(match_competition_label((string)$fixture['competition']) . ' · ' . $fixture['venue']); ?></small></article><?php endforeach; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
render_portal_page([
    'role'=>'member',
    'title'=>'Member Dashboard',
    'eyebrow'=>'Member Portal',
    'description'=>'Your secure club workspace for activities, fixtures, attendance, announcements, competitions, account information and membership details.',
    'content'=>$content,
]);
