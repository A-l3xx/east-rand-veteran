<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/attendance-admin.php';
require_once __DIR__ . '/../includes/attendance-ui.php';

portal_require_auth(['admin']);

[$from, $to] = attendance_date_filter($_GET);
$sessions = [];
$report = [];
$metrics = ['sessions' => 0, 'open' => 0, 'today' => 0, 'average' => null];
$dbError = null;

try {
    $data = attendance_admin_load(database(), $from, $to);
    $sessions = $data['sessions'];
    $report = $data['report'];
    $metrics = $data['metrics'];
} catch (Throwable $exception) {
    $dbError = 'Attendance data could not be loaded. Check the database connection and attendance schema, then try again.';
    error_log('[Admin Attendance] ' . $exception->getMessage());
}

ob_start();
?>
<?php if ($dbError): ?>
    <section class="erv-panel">
        <div class="erv-module-note">
            <span>Attendance unavailable</span>
            <h3>We could not load the attendance workspace.</h3>
            <p><?= htmlspecialchars($dbError); ?></p>
        </div>
    </section>
<?php else: ?>
    <section class="erv-attendance-commandbar" aria-label="Attendance quick actions">
        <div>
            <span class="erv-attendance-eyebrow">Attendance Control Centre</span>
            <h2>Manage registers without losing sight of the live picture.</h2>
            <p>Create a session, open its attendance list, monitor check-ins and review attendance performance from one workspace.</p>
        </div>
        <div class="erv-attendance-command-actions">
            <a class="erv-primary-button" href="#create-register">New Register</a>
            <a class="erv-secondary-button" href="reports.php">Attendance Reports</a>
        </div>
    </section>

    <section class="erv-kpi-grid erv-attendance-kpis">
        <article class="erv-kpi">
            <div class="erv-kpi-top"><span class="erv-kpi-label">Recent Registers</span><span class="erv-kpi-badge">60 max</span></div>
            <strong><?= (int) $metrics['sessions']; ?></strong>
            <p>Recent attendance sessions available to review.</p>
        </article>
        <article class="erv-kpi">
            <div class="erv-kpi-top"><span class="erv-kpi-label">Active Registers</span><span class="erv-kpi-badge">Live</span></div>
            <strong><?= (int) $metrics['open']; ?></strong>
            <p>Registers still accepting or allowing attendance updates.</p>
        </article>
        <article class="erv-kpi">
            <div class="erv-kpi-top"><span class="erv-kpi-label">Today</span><span class="erv-kpi-badge">Check-ins</span></div>
            <strong><?= (int) $metrics['today']; ?></strong>
            <p>Early and late check-ins recorded today.</p>
        </article>
        <article class="erv-kpi">
            <div class="erv-kpi-top"><span class="erv-kpi-label">Attendance Rate</span><span class="erv-kpi-badge">Selected Period</span></div>
            <strong><?= $metrics['average'] === null ? '—' : number_format((float) $metrics['average'], 1) . '%'; ?></strong>
            <p><?= htmlspecialchars(date('d M Y', strtotime($from))); ?> – <?= htmlspecialchars(date('d M Y', strtotime($to))); ?></p>
        </article>
    </section>

    <section class="erv-panel erv-space-top" id="create-register">
        <div class="erv-panel-header erv-attendance-panel-heading">
            <div><span>Create Register</span><h2>New Attendance Session</h2></div>
            <p>Only the title, venue and session start are required. Check-in windows can be left blank to use the safe defaults.</p>
        </div>
        <form class="erv-attendance-form erv-attendance-create-form" method="post" action="<?= BASE_URL; ?>/attendance/action.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
            <input type="hidden" name="portal_role" value="admin">
            <input type="hidden" name="action" value="create_session">
            <input type="hidden" name="return_to" value="<?= BASE_URL; ?>/admin/attendance.php">
            <div class="erv-form-grid">
                <label class="wide">Session title<input name="title" maxlength="160" required placeholder="e.g. Tuesday Training"></label>
                <label>Type<select name="session_type"><option value="training">Training</option><option value="match">Match</option><option value="tournament">Tournament</option><option value="meeting">Meeting</option><option value="other">Other</option></select></label>
                <label>Audience<select name="audience"><option value="players">Active Players only</option><option value="members">Club Members only</option><option value="all">Active Players &amp; Club Members</option></select></label>
                <label>Player category<select name="team_scope"><option value="">All Teams</option><option value="Youth Team">Youth Team</option><option value="Veteran Team">Veteran Team</option></select></label>
                <label>Venue<input name="venue" maxlength="190" required placeholder="Club Home Ground"></label>
                <label>Session start<input type="datetime-local" name="starts_at" required></label>
                <label>Check-in opens<input type="datetime-local" name="checkin_opens_at"><small>Default: 30 minutes before start.</small></label>
                <label>Late after<input type="datetime-local" name="late_after_at"><small>Default: 10 minutes after start.</small></label>
                <label>Check-in closes<input type="datetime-local" name="checkin_closes_at"><small>Default: 90 minutes after start.</small></label>
                <label class="wide">Notes<textarea name="notes" rows="3" maxlength="1000" placeholder="Optional session instructions"></textarea></label>
            </div>
            <div class="erv-form-actions">
                <button class="erv-primary-button" type="submit">Create Session &amp; Generate Code / QR</button>
            </div>
        </form>
    </section>

    <section class="erv-panel erv-space-top">
        <div class="erv-panel-header erv-attendance-panel-heading">
            <div><span>Attendance Sessions</span><h2>Attendance Registers</h2></div>
            <div class="erv-attendance-heading-meta"><strong><?= count($sessions); ?></strong><span>shown</span></div>
        </div>
        <div class="erv-session-list erv-admin-session-list">
            <?php if (!$sessions): ?>
                <div class="erv-empty-state"><strong>No attendance sessions yet.</strong><span>Create the first register above.</span></div>
            <?php endif; ?>

            <?php foreach ($sessions as $session): ?>
                <?php
                $state = attendance_session_state($session);
                $early = (int) $session['early_count'];
                $late = (int) $session['late_count'];
                $absent = (int) $session['absent_count'];
                $excused = (int) $session['excused_count'];
                $rate = attendance_rate_from_counts($early, $late, $absent);
                $isActive = ($session['session_status'] ?? '') === 'active';
                ?>
                <article class="erv-session-card erv-admin-session-card">
                    <div class="erv-session-main">
                        <div class="erv-session-date"><strong><?= htmlspecialchars(date('d', strtotime((string) $session['starts_at']))); ?></strong><span><?= htmlspecialchars(date('M', strtotime((string) $session['starts_at']))); ?></span></div>
                        <div class="erv-session-copy">
                            <span><?= htmlspecialchars(attendance_session_type_label((string) $session['session_type'])); ?> · <?= htmlspecialchars(attendance_audience_label((string) $session['audience'])); ?></span>
                            <h3><?= htmlspecialchars((string) $session['title']); ?></h3>
                            <p><?= htmlspecialchars(date('D, d M Y · H:i', strtotime((string) $session['starts_at']))); ?> · <?= htmlspecialchars((string) $session['venue']); ?><?= $session['team_scope'] ? ' · ' . htmlspecialchars((string) $session['team_scope']) : ''; ?></p>
                        </div>
                        <span class="erv-status <?= attendance_session_state_class($state); ?>"><?= htmlspecialchars($isActive ? attendance_session_state_label($state) : (($session['session_status'] ?? '') === 'closed' ? 'Finalized' : attendance_session_state_label($state))); ?></span>
                    </div>

                    <div class="erv-session-stats erv-admin-session-stats">
                        <span><strong><?= $early; ?></strong>Early</span>
                        <span><strong><?= $late; ?></strong>Late</span>
                        <span><strong><?= $absent; ?></strong>Absent</span>
                        <span><strong><?= $excused; ?></strong>Excused</span>
                        <span><strong><?= $rate === null ? '—' : number_format($rate, 1) . '%'; ?></strong>Rate</span>
                    </div>

                    <?= attendance_access_panel_html(
                        $session,
                        'admin',
                        BASE_URL . '/admin/attendance.php',
                        BASE_URL . '/attendance/register.php?session_id=' . (int) $session['id'] . '&portal_role=admin',
                        'admin-attendance'
                    ); ?>

                    <div class="erv-admin-session-footer">
                        <div class="erv-session-progress" aria-label="Attendance rate">
                            <span><b>Attendance rate</b><small><?= $rate === null ? 'No accountable records yet' : number_format($rate, 1) . '% attended'; ?></small></span>
                            <progress max="100" value="<?= $rate === null ? 0 : max(0, min(100, $rate)); ?>"><?= $rate === null ? 0 : max(0, min(100, $rate)); ?>%</progress>
                        </div>
                        <div class="erv-session-actions">
                            <?php if ($isActive): ?>
                                <form method="post" action="<?= BASE_URL; ?>/attendance/action.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="portal_role" value="admin">
                                    <input type="hidden" name="action" value="cancel_session">
                                    <input type="hidden" name="session_id" value="<?= (int) $session['id']; ?>">
                                    <input type="hidden" name="return_to" value="<?= BASE_URL; ?>/admin/attendance.php">
                                    <button class="erv-action-button reject" type="submit" onclick="return confirm('Cancel this attendance session?');">Cancel Session</button>
                                </form>
                            <?php else: ?>
                                <a class="erv-secondary-button" href="<?= BASE_URL; ?>/attendance/register.php?session_id=<?= (int) $session['id']; ?>&amp;portal_role=admin">View Final List</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="erv-panel erv-space-top">
        <div class="erv-panel-header erv-attendance-panel-heading">
            <div><span>Attendance Analytics</span><h2>Member &amp; Player Summary</h2></div>
            <a class="erv-panel-link" href="reports.php">Open detailed reports →</a>
        </div>
        <form class="erv-report-filter erv-attendance-report-filter" method="get">
            <label>From<input type="date" name="from" value="<?= htmlspecialchars($from); ?>"></label>
            <label>To<input type="date" name="to" value="<?= htmlspecialchars($to); ?>"></label>
            <button class="erv-secondary-button" type="submit">Apply Period</button>
            <a href="attendance.php" class="erv-filter-reset">Reset</a>
            <a class="erv-export-link" href="<?= BASE_URL; ?>/attendance/export.php?from=<?= urlencode($from); ?>&amp;to=<?= urlencode($to); ?>&amp;portal_role=admin">Export CSV</a>
        </form>
        <div class="erv-table-wrap erv-attendance-summary-table">
            <table class="erv-table">
                <thead><tr><th>Person</th><th>Role / Team</th><th>Sessions</th><th>Early</th><th>Late</th><th>Absent</th><th>Excused</th><th>Rate</th></tr></thead>
                <tbody>
                <?php if (!$report): ?><tr><td colspan="8">No active members or players are available.</td></tr><?php endif; ?>
                <?php foreach ($report as $row): ?>
                    <?php
                    $early = (int) $row['early_count'];
                    $late = (int) $row['late_count'];
                    $absent = (int) $row['absent_count'];
                    $rate = attendance_rate_from_counts($early, $late, $absent);
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars(trim((string) $row['first_name'] . ' ' . (string) $row['last_name'])); ?></strong><br><small><?= htmlspecialchars((string) ($row['member_number'] ?: 'No member number')); ?></small></td>
                        <td><?= htmlspecialchars(ucfirst((string) $row['role'])); ?><?= $row['team'] ? '<br><small>' . htmlspecialchars((string) $row['team']) . '</small>' : ''; ?></td>
                        <td><?= (int) $row['total']; ?></td>
                        <td><?= $early; ?></td>
                        <td><?= $late; ?></td>
                        <td><?= $absent; ?></td>
                        <td><?= (int) $row['excused_count']; ?></td>
                        <td><span class="erv-rate-pill <?= $rate !== null && $rate >= 80 ? 'good' : ($rate !== null && $rate < 60 ? 'risk' : ''); ?>"><?= $rate === null ? '—' : number_format($rate, 1) . '%'; ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php
$content = ob_get_clean();

render_portal_page([
    'role' => 'admin',
    'title' => 'Attendance',
    'eyebrow' => 'Club Operations',
    'description' => 'Create and monitor attendance registers, manage the live attendance list and review club attendance performance.',
    'styles' => ['css/attendance-management.css'],
    'scripts' => ['js/erv-qrcode.js', 'js/attendance.js'],
    'content' => $content,
]);
