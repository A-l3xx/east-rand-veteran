<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../includes/attendance-ui.php';

portal_require_auth(['admin', 'coach']);

$user = portal_user() ?? [];
$role = portal_normalize_role((string) ($user['role'] ?? 'member'));
$sessionId = filter_var($_GET['session_id'] ?? null, FILTER_VALIDATE_INT);

$back = BASE_URL . '/' . ($role === 'admin' ? 'admin' : 'coach') . '/attendance.php';
if (!$sessionId) {
    $_SESSION['portal_notice'] = 'Select a valid attendance session.';
    header('Location: ' . $back);
    exit;
}

$session = null;
$people = [];
$records = [];
$counts = ['early' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0, 'missing' => 0];
$dbError = null;

try {
    $pdo = database();
    $session = attendance_fetch_session($pdo, (int) $sessionId);
    if (!$session) {
        throw new RuntimeException('Attendance session not found.');
    }

    if ($role === 'coach' && !in_array((string) $session['audience'], ['all', 'players'], true)) {
        throw new RuntimeException('This register is not available in the Coach Portal.');
    }

    if (($session['session_status'] ?? '') === 'active') {
        $session = attendance_ensure_access_credentials($pdo, $session);
    }

    $snapshot = attendance_register_snapshot($pdo, $session);
    $people = $snapshot['people'];
    $records = $snapshot['records'];
    $counts = $snapshot['counts'];
} catch (Throwable $exception) {
    $dbError = $exception->getMessage();
    error_log('[Attendance Register] ' . $exception->getMessage());
}

$isActive = $session && (($session['session_status'] ?? '') === 'active');
$returnTo = BASE_URL . '/attendance/register.php?session_id=' . (int) $sessionId . '&portal_role=' . urlencode($role);
$statusOptions = attendance_status_options();

ob_start();
?>
<?php if ($dbError): ?>
    <section class="erv-panel">
        <div class="erv-module-note">
            <span>Attendance</span>
            <h3>Register unavailable</h3>
            <p><?= htmlspecialchars($dbError); ?></p>
        </div>
    </section>
<?php else: ?>
    <section
        class="erv-panel erv-register-overview"
        <?php if ($isActive): ?>
            data-live-attendance-register
            data-session-id="<?= (int) $sessionId; ?>"
            data-live-endpoint="<?= htmlspecialchars(BASE_URL . '/api/attendance-register-live.php?session_id=' . (int) $sessionId); ?>"
        <?php endif; ?>
    >
        <div class="erv-panel-header erv-attendance-panel-heading">
            <div>
                <span><?= $isActive ? 'Active Register' : 'Final Attendance List'; ?></span>
                <h2><?= htmlspecialchars((string) $session['title']); ?></h2>
            </div>
            <div class="erv-live-register-meta">
                <?php if ($isActive): ?><span class="erv-live-indicator" data-live-indicator>● Live</span><?php endif; ?>
                <small data-live-updated><?= $isActive ? 'Waiting for check-ins…' : 'Register finalized'; ?></small>
                <a class="erv-panel-link" href="<?= htmlspecialchars($back); ?>">← Attendance overview</a>
            </div>
        </div>

        <div class="erv-register-session-summary">
            <div class="erv-session-date">
                <strong><?= htmlspecialchars(date('d', strtotime((string) $session['starts_at']))); ?></strong>
                <span><?= htmlspecialchars(date('M', strtotime((string) $session['starts_at']))); ?></span>
            </div>
            <div class="erv-session-copy">
                <span><?= htmlspecialchars(attendance_session_type_label((string) $session['session_type'])); ?> · <?= htmlspecialchars(attendance_audience_label((string) $session['audience'])); ?></span>
                <h3><?= htmlspecialchars(date('l, d F Y · H:i', strtotime((string) $session['starts_at']))); ?></h3>
                <p><?= htmlspecialchars((string) $session['venue']); ?><?= $session['team_scope'] ? ' · ' . htmlspecialchars((string) $session['team_scope']) : ''; ?></p>
            </div>
            <span class="erv-status <?= $isActive ? 'green' : 'red'; ?>"><?= $isActive ? 'Editable' : 'Finalized · Read only'; ?></span>
        </div>

        <div class="erv-session-stats erv-register-stats">
            <span><strong data-live-count="early"><?= $counts['early']; ?></strong>Early</span>
            <span><strong data-live-count="late"><?= $counts['late']; ?></strong>Late</span>
            <span><strong data-live-count="absent"><?= $counts['absent']; ?></strong>Absent</span>
            <span><strong data-live-count="excused"><?= $counts['excused']; ?></strong>Excused</span>
            <span><strong data-live-count="missing"><?= $counts['missing']; ?></strong>Missing</span>
        </div>

        <?php if ($isActive): ?>
            <?= attendance_access_panel_html($session, $role, $returnTo, null, 'register-attendance'); ?>
        <?php endif; ?>
    </section>

    <section class="erv-panel erv-space-top erv-attendance-register-panel">
        <div class="erv-panel-header erv-attendance-panel-heading">
            <div><span>Attendance List</span><h2><?= $isActive ? 'Live Attendance Register' : 'Final Register'; ?></h2></div>
            <div class="erv-attendance-heading-meta"><strong data-register-visible-count><?= count($people); ?></strong><span>of <?= count($people); ?> shown</span></div>
        </div>

        <?php if ($isActive): ?>
            <div class="erv-attendance-warning" data-live-missing-note <?= $counts['missing'] === 0 ? 'hidden' : ''; ?>>
                <div><span>Review required</span><strong data-live-missing-copy><?= $counts['missing']; ?> eligible <?= $counts['missing'] === 1 ? 'person has' : 'people have'; ?> no attendance status.</strong></div>
                <p>Anyone still missing when this register is finalized will automatically be marked Absent.</p>
            </div>
        <?php endif; ?>

        <div class="erv-register-toolbar" data-register-toolbar>
            <label class="erv-register-search">
                <span>Search attendance list</span>
                <input type="search" placeholder="Search name, member number, team or position" data-register-search autocomplete="off">
            </label>
            <label>
                <span>Status</span>
                <select data-register-status-filter>
                    <option value="all">All statuses</option>
                    <option value="early">Early</option>
                    <option value="late">Late</option>
                    <option value="absent">Absent</option>
                    <option value="excused">Excused</option>
                    <option value="missing">Missing</option>
                </select>
            </label>
            <button class="erv-filter-reset erv-register-reset" type="button" data-register-reset>Reset</button>
        </div>

        <div class="erv-table-wrap erv-attendance-list-table">
            <table class="erv-table">
                <thead>
                    <tr>
                        <th>Player / Member</th>
                        <th>Team / Position</th>
                        <th>Status</th>
                        <th>Check-in</th>
                        <th><?= $isActive ? 'Manual Update' : 'Record'; ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$people): ?><tr><td colspan="5">No eligible active accounts for this attendance session.</td></tr><?php endif; ?>
                <?php foreach ($people as $person): ?>
                    <?php
                    $record = $records[(int) $person['id']] ?? null;
                    $status = (string) ($record['status'] ?? 'missing');
                    $fullName = trim((string) $person['first_name'] . ' ' . (string) $person['last_name']);
                    $searchText = strtolower(implode(' ', [
                        $fullName,
                        (string) ($person['member_number'] ?? ''),
                        (string) ($person['team'] ?? ''),
                        (string) ($person['position'] ?? ''),
                        (string) ($person['role'] ?? ''),
                    ]));
                    $initials = strtoupper(substr((string) $person['first_name'], 0, 1) . substr((string) $person['last_name'], 0, 1));
                    ?>
                    <tr
                        data-attendance-user-id="<?= (int) $person['id']; ?>"
                        data-register-row
                        data-register-status="<?= htmlspecialchars($status); ?>"
                        data-register-search-text="<?= htmlspecialchars($searchText); ?>"
                    >
                        <td>
                            <div class="erv-attendance-person">
                                <span class="erv-attendance-avatar"><?= htmlspecialchars($initials ?: 'ER'); ?></span>
                                <span><strong><?= htmlspecialchars($fullName); ?></strong><small><?= htmlspecialchars((string) ($person['member_number'] ?: ucfirst((string) $person['role']))); ?></small></span>
                            </div>
                        </td>
                        <td><strong class="erv-table-primary"><?= htmlspecialchars((string) ($person['team'] ?: 'Club Member')); ?></strong><br><small><?= htmlspecialchars((string) ($person['position'] ?: ucfirst((string) $person['role']))); ?></small></td>
                        <td><span data-live-status class="erv-status <?= $status === 'missing' ? 'amber' : attendance_status_class($status); ?>"><?= htmlspecialchars($status === 'missing' ? 'Missing' : ($statusOptions[$status] ?? ucfirst($status))); ?></span></td>
                        <td>
                            <div class="erv-checkin-record">
                                <span data-live-source><?= $record ? htmlspecialchars(ucfirst((string) ($record['source'] ?? 'manual'))) : 'Not checked in'; ?></span>
                                <small data-live-time><?= $record && !empty($record['checked_in_at']) ? htmlspecialchars(date('H:i:s', strtotime((string) $record['checked_in_at']))) : '—'; ?></small>
                            </div>
                        </td>
                        <td>
                            <?php if ($isActive): ?>
                                <form class="erv-manual-attendance-form" method="post" action="<?= BASE_URL; ?>/attendance/action.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="portal_role" value="<?= htmlspecialchars($role); ?>">
                                    <input type="hidden" name="action" value="mark_attendance">
                                    <input type="hidden" name="session_id" value="<?= (int) $sessionId; ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $person['id']; ?>">
                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo); ?>">
                                    <select name="status" data-manual-attendance-status required aria-label="Attendance status for <?= htmlspecialchars($fullName); ?>">
                                        <option value="" <?= $status === 'missing' ? 'selected' : ''; ?> disabled>Select status</option>
                                        <?php foreach ($statusOptions as $value => $label): ?>
                                            <option value="<?= htmlspecialchars($value); ?>" <?= $status === $value ? 'selected' : ''; ?>><?= htmlspecialchars($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="note" data-manual-attendance-note maxlength="500" value="<?= htmlspecialchars((string) ($record['note'] ?? '')); ?>" placeholder="Optional note" aria-label="Attendance note for <?= htmlspecialchars($fullName); ?>">
                                    <button class="erv-secondary-button" type="submit">Save</button>
                                </form>
                            <?php else: ?>
                                <div class="erv-final-record">
                                    <strong><?= htmlspecialchars($statusOptions[$status] ?? ucfirst($status)); ?></strong>
                                    <small><?= $record && !empty($record['checked_in_at']) ? htmlspecialchars(date('d M Y · H:i', strtotime((string) $record['checked_in_at']))) : 'Recorded when register was finalized'; ?></small>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="erv-register-no-results" data-register-no-results hidden><td colspan="5">No attendance records match your current search or status filter.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($isActive): ?>
        <section class="erv-panel erv-space-top erv-finalize-panel">
            <div class="erv-panel-header erv-attendance-panel-heading"><div><span>Final Step</span><h2>Review &amp; Close Register</h2></div></div>
            <div class="erv-finalize-layout">
                <div>
                    <strong>Finalization is permanent.</strong>
                    <p>Once closed, this attendance list becomes read-only. Eligible people without a saved status will be marked Absent automatically.</p>
                </div>
                <form method="post" action="<?= BASE_URL; ?>/attendance/action.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="portal_role" value="<?= htmlspecialchars($role); ?>">
                    <input type="hidden" name="action" value="close_session">
                    <input type="hidden" name="session_id" value="<?= (int) $sessionId; ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo); ?>">
                    <button class="erv-action-button approve" type="submit" onclick="return confirm('Finalize this attendance register? It cannot be reopened or edited after closing.');">Finalize Attendance Register</button>
                </form>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();

render_portal_page([
    'role' => $role,
    'title' => $session ? 'Attendance List · ' . date('d M Y', strtotime((string) $session['starts_at'])) : 'Attendance List',
    'eyebrow' => $role === 'admin' ? 'Club Operations' : 'Technical Team',
    'description' => $isActive
        ? 'Monitor live check-ins, search the attendance list and make controlled manual corrections before finalizing.'
        : 'Review the finalized attendance register. Closed registers are permanently read-only.',
    'styles' => ['css/attendance-management.css'],
    'scripts' => ['js/erv-qrcode.js', 'js/attendance.js'],
    'content' => $content,
]);
