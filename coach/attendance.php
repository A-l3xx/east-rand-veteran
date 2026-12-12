<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../includes/attendance-ui.php';

portal_require_auth(['coach']);
[$from, $to] = attendance_date_filter($_GET);
$sessions = $report = [];
$dbError = null;

try {
    $pdo = database();
    $sessions = $pdo->query("SELECT s.*,COUNT(ar.id) record_count,SUM(ar.status='early') early_count,SUM(ar.status='late') late_count,SUM(ar.status='absent') absent_count,SUM(ar.status='excused') excused_count FROM attendance_sessions s LEFT JOIN attendance_records ar ON ar.session_id=s.id WHERE s.audience IN ('all','players') GROUP BY s.id ORDER BY s.starts_at DESC LIMIT 50")->fetchAll();
    foreach ($sessions as &$session) {
        if (($session['session_status'] ?? '') === 'active' && !attendance_has_access_credentials($session)) {
            $fresh = attendance_ensure_access_credentials($pdo, $session);
            $session['checkin_code'] = $fresh['checkin_code'] ?? $session['checkin_code'] ?? null;
            $session['checkin_token'] = $fresh['checkin_token'] ?? $session['checkin_token'] ?? null;
        }
    }
    unset($session);
    $stmt = $pdo->prepare("SELECT u.id,u.first_name,u.last_name,u.member_number,u.team,u.position,COALESCE(a.total,0) total,COALESCE(a.early_count,0) early_count,COALESCE(a.late_count,0) late_count,COALESCE(a.absent_count,0) absent_count,COALESCE(a.excused_count,0) excused_count FROM users u LEFT JOIN (SELECT ar.user_id,COUNT(*) total,SUM(ar.status='early') early_count,SUM(ar.status='late') late_count,SUM(ar.status='absent') absent_count,SUM(ar.status='excused') excused_count FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE DATE(s.starts_at) BETWEEN :from_date AND :to_date AND s.session_status <> 'cancelled' GROUP BY ar.user_id) a ON a.user_id=u.id WHERE u.account_status='active' AND (u.role='player' OR LOWER(REPLACE(REPLACE(TRIM(COALESCE(u.membership_type,'')), '-', '_'), ' ', '_')) IN ('active_player','player')) ORDER BY u.first_name,u.last_name");
    $stmt->execute(['from_date'=>$from,'to_date'=>$to]);
    $report = $stmt->fetchAll();
} catch (Throwable $e) {
    $dbError = 'Attendance data is not available. Import the attendance database migration and try again.';
    error_log('[Coach Attendance V34] ' . $e->getMessage());
}

$openCount = count(array_filter($sessions, static fn($s) => ($s['session_status'] ?? '') === 'active'));

ob_start();
?>
<?php if ($dbError): ?><section class="erv-panel"><div class="erv-module-note"><span>Database</span><h3>Coach attendance ready</h3><p><?= htmlspecialchars($dbError); ?></p></div></section><?php else: ?>
<section class="erv-kpi-grid">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Registers</span><span class="erv-kpi-badge">Recent</span></div><strong><?= count($sessions); ?></strong><p>Active Player attendance sessions.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Active</span><span class="erv-kpi-badge">Editable</span></div><strong><?= $openCount; ?></strong><p>Registers still open for manual updates or check-in.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Players</span><span class="erv-kpi-badge">Report</span></div><strong><?= count($report); ?></strong><p>Approved Active Players in the selected report period.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Period</span><span class="erv-kpi-badge">Filter</span></div><strong class="erv-kpi-word"><?= htmlspecialchars(date('d M', strtotime($from))); ?></strong><p>Through <?= htmlspecialchars(date('d M Y', strtotime($to))); ?>.</p></article>
</section>

<section class="erv-panel erv-space-top">
    <div class="erv-panel-header"><div><span>Training Operations</span><h2>Create Active Player Session</h2></div></div>
    <form class="erv-attendance-form" method="post" action="<?= BASE_URL; ?>/attendance/action.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="portal_role" value="coach"><input type="hidden" name="action" value="create_session"><input type="hidden" name="return_to" value="<?= BASE_URL; ?>/coach/attendance.php">
        <div class="erv-form-grid">
            <label class="wide">Session title<input name="title" maxlength="160" required placeholder="e.g. Tuesday Technical Training"></label>
            <label>Type<select name="session_type"><option value="training">Training</option><option value="match">Match</option><option value="tournament">Tournament</option><option value="meeting">Team Meeting</option><option value="other">Other</option></select></label>
            <label>Audience<select name="audience"><option value="players">Active Players only</option><option value="all">Active Players &amp; Club Members</option></select></label>
            <label>Player category<select name="team_scope"><option value="">All Teams</option><option value="Youth Team">Youth Team</option><option value="Veteran Team">Veteran Team</option></select></label>
            <label>Venue<input name="venue" maxlength="190" required placeholder="Club Home Ground"></label>
            <label>Session start<input type="datetime-local" name="starts_at" required></label>
            <label>Check-in opens<input type="datetime-local" name="checkin_opens_at"><small>Blank = 30 min before.</small></label>
            <label>Late after<input type="datetime-local" name="late_after_at"><small>Blank = 10 min after.</small></label>
            <label>Check-in closes<input type="datetime-local" name="checkin_closes_at"><small>Blank = 90 min after.</small></label>
            <label class="wide">Coach notes<textarea name="notes" rows="3" maxlength="1000" placeholder="Optional instructions"></textarea></label>
        </div>
        <button class="erv-primary-button" type="submit">Create Session &amp; Generate Code / QR</button>
    </form>
</section>

<section class="erv-panel erv-space-top">
    <div class="erv-panel-header"><div><span>Attendance Sessions</span><h2>Player Registers</h2></div><span class="erv-review-count"><?= count($sessions); ?> shown</span></div>
    <div class="erv-session-list">
        <?php if (!$sessions): ?><div class="erv-empty-state"><strong>No player attendance sessions yet.</strong><span>Create the first register above.</span></div><?php endif; ?>
        <?php foreach ($sessions as $s):
            $state = attendance_session_state($s);
            $isActiveSession = (($s['session_status'] ?? '') === 'active');
        ?>
            <article class="erv-session-card">
                <div class="erv-session-main"><div class="erv-session-date"><strong><?= htmlspecialchars(date('d',strtotime((string)$s['starts_at']))); ?></strong><span><?= htmlspecialchars(date('M',strtotime((string)$s['starts_at']))); ?></span></div><div class="erv-session-copy"><span><?= htmlspecialchars(attendance_session_type_label((string)$s['session_type'])); ?><?= $s['team_scope'] ? ' · '.htmlspecialchars((string)$s['team_scope']) : ' · All Teams'; ?></span><h3><?= htmlspecialchars((string)$s['title']); ?></h3><p><?= htmlspecialchars(date('D, d M · H:i',strtotime((string)$s['starts_at']))); ?> · <?= htmlspecialchars((string)$s['venue']); ?></p></div><span class="erv-status <?= attendance_session_state_class($state); ?>"><?= htmlspecialchars(($s['session_status'] ?? '') === 'closed' ? 'Finalized' : attendance_session_state_label($state)); ?></span></div>
                <div class="erv-session-stats"><span><strong><?= (int)$s['early_count']; ?></strong>Early</span><span><strong><?= (int)$s['late_count']; ?></strong>Late</span><span><strong><?= (int)$s['absent_count']; ?></strong>Absent</span><span><strong><?= (int)$s['excused_count']; ?></strong>Excused</span></div>

                <?php if ($isActiveSession): ?>
                    <?= attendance_access_panel_html(
                        $s,
                        'coach',
                        BASE_URL . '/coach/attendance.php',
                        BASE_URL . '/attendance/register.php?session_id=' . (int) $s['id'] . '&portal_role=coach',
                        'coach-attendance'
                    ); ?>
                <?php else: ?>
                    <div class="erv-session-actions erv-session-actions-closed"><a class="erv-secondary-button" href="<?= BASE_URL; ?>/attendance/register.php?session_id=<?= (int)$s['id']; ?>&amp;portal_role=coach">View Final Attendance List</a></div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="erv-panel erv-space-top">
    <div class="erv-panel-header"><div><span>Attendance Report</span><h2>Active Players</h2></div></div>
    <form class="erv-report-filter" method="get"><label>From<input type="date" name="from" value="<?= htmlspecialchars($from); ?>"></label><label>To<input type="date" name="to" value="<?= htmlspecialchars($to); ?>"></label><button class="erv-secondary-button">Apply Period</button><a class="erv-filter-reset" href="attendance.php">Reset</a><a class="erv-export-link" href="<?= BASE_URL; ?>/attendance/export.php?from=<?= urlencode($from); ?>&amp;to=<?= urlencode($to); ?>&amp;portal_role=coach">Export CSV</a></form>
    <div class="erv-table-wrap"><table class="erv-table"><thead><tr><th>Player</th><th>Team / Position</th><th>Sessions</th><th>Early</th><th>Late</th><th>Absent</th><th>Excused</th><th>Rate</th></tr></thead><tbody>
    <?php if (!$report): ?><tr><td colspan="8">No active players available.</td></tr><?php endif; ?>
    <?php foreach ($report as $row): $accountable=(int)$row['early_count']+(int)$row['late_count']+(int)$row['absent_count'];$rate=$accountable?round(100*((int)$row['early_count']+(int)$row['late_count'])/$accountable,1):null; ?>
        <tr><td><strong><?= htmlspecialchars(trim((string)$row['first_name'].' '.(string)$row['last_name'])); ?></strong><br><small><?= htmlspecialchars((string)($row['member_number'] ?: 'No member number')); ?></small></td><td><?= htmlspecialchars((string)($row['team'] ?: 'Category not recorded')); ?><br><small><?= htmlspecialchars((string)($row['position'] ?: '—')); ?></small></td><td><?= (int)$row['total']; ?></td><td><?= (int)$row['early_count']; ?></td><td><?= (int)$row['late_count']; ?></td><td><?= (int)$row['absent_count']; ?></td><td><?= (int)$row['excused_count']; ?></td><td><strong><?= $rate===null?'—':number_format($rate,1).'%'; ?></strong></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<?php
$content = ob_get_clean();
render_portal_page(['role'=>'coach','title'=>'Attendance','eyebrow'=>'Technical Team','description'=>'Create player attendance sessions, share secure code or QR access and manage the live attendance list before finalization.','styles'=>['css/attendance-management.css'],'scripts'=>['js/erv-qrcode.js','js/attendance.js'],'content'=>$content]);
