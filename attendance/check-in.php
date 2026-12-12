<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/attendance.php';

portal_require_auth(['member','player']);
$user = portal_user() ?? [];
$token = trim((string) ($_GET['token'] ?? ''));
$session = null;
$dbError = null;

try {
    if ($token !== '') {
        $pdo = database();
        $statement = $pdo->prepare('SELECT * FROM attendance_sessions WHERE checkin_token=:token LIMIT 1');
        $statement->execute(['token' => $token]);
        $session = $statement->fetch() ?: null;
    }
} catch (Throwable $exception) {
    error_log('[Attendance Check-in Page] ' . $exception->getMessage());
    $dbError = 'The attendance database is not connected yet.';
}

$role = (string) ($user['role'] ?? 'member');
$returnTo = $role === 'player' ? BASE_URL . '/player/attendance.php' : BASE_URL . '/portal/member/attendance.php';
ob_start();
?>
<section class="erv-attendance-checkin-shell">
    <div class="erv-checkin-card">
        <span class="erv-section-kicker">Secure Club Check-in</span>
        <h2><?= $session ? htmlspecialchars((string) $session['title']) : 'Enter Attendance Code'; ?></h2>
        <?php if ($dbError): ?>
            <p><?= htmlspecialchars($dbError); ?></p>
        <?php elseif ($session):
            $state = attendance_session_state($session);
            $eligible = attendance_user_is_eligible($user, $session);
        ?>
            <div class="erv-checkin-session-meta">
                <div><span>Session</span><strong><?= htmlspecialchars(attendance_session_type_label((string) $session['session_type'])); ?></strong></div>
                <div><span>Date</span><strong><?= htmlspecialchars(date('D, d M Y · H:i', strtotime((string) $session['starts_at']))); ?></strong></div>
                <div><span>Venue</span><strong><?= htmlspecialchars((string) $session['venue']); ?></strong></div>
                <div><span>Status</span><strong><span class="erv-status <?= attendance_session_state_class($state); ?>"><?= htmlspecialchars(attendance_session_state_label($state)); ?></span></strong></div>
            </div>
            <?php if (!$eligible): ?>
                <div class="erv-form-message error">This session is not assigned to your membership group.</div>
            <?php elseif ($state !== 'open'): ?>
                <div class="erv-form-message error">Check-in is not currently open for this session.</div>
            <?php else: ?>
                <form method="post" action="<?= BASE_URL; ?>/attendance/action.php" class="erv-checkin-confirm-form" data-auto-qr-checkin>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="portal_role" value="<?= htmlspecialchars($role); ?>">
                    <input type="hidden" name="action" value="self_checkin">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo); ?>">
                    <p class="erv-form-message">Recording your attendance automatically…</p>
                    <button class="erv-primary-button" type="submit">Record Attendance Now</button>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <p>Enter the six-character code displayed by the coach or administrator. Your account and session eligibility are verified before attendance is recorded.</p>
            <form method="post" action="<?= BASE_URL; ?>/attendance/action.php" class="erv-code-checkin-form" data-auto-attendance-code>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="portal_role" value="<?= htmlspecialchars($role); ?>">
                <input type="hidden" name="action" value="self_checkin">
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo); ?>">
                <label>Attendance Code
                    <input type="text" name="checkin_code" maxlength="6" pattern="[A-Za-z0-9]{6}" required autocomplete="one-time-code" placeholder="A1B2C3">
                </label>
                <button class="erv-primary-button" type="submit">Check In</button>
            </form>
        <?php endif; ?>
    </div>
    <div class="erv-checkin-help">
        <span>How it works</span>
        <h3>Verified attendance only</h3>
        <ol>
            <li>Sign in with your approved club account.</li>
            <li>Scan the session QR code or enter the six-character code.</li>
            <li>The system checks the active time window and your eligibility, then records attendance automatically.</li>
            <li>Check-in before the late threshold is recorded as Early; after the threshold it is recorded as Late.</li>
        </ol>
        <a href="<?= htmlspecialchars($returnTo); ?>">← Return to attendance</a>
    </div>
</section>
<?php
$content = ob_get_clean();
render_portal_page([
    'role' => $role,
    'title' => 'Attendance Check-in',
    'eyebrow' => $role === 'player' ? 'Player Portal' : 'Member Services',
    'description' => 'Use the secure session QR link or attendance code to record your presence.',
    'content' => $content . '<script src="' . htmlspecialchars(erv_asset('js/attendance.js')) . '"></script>',
]);
