<?php

declare(strict_types=1);

require_once __DIR__ . '/attendance.php';
require_once __DIR__ . '/csrf.php';

/**
 * Shared attendance access panel used by Admin, Coach and the live register.
 * Keeping one renderer prevents the code/QR experience drifting between portals.
 */
function attendance_access_panel_html(
    array $session,
    string $role,
    string $returnTo,
    ?string $registerUrl = null,
    string $idPrefix = 'attendance'
): string {
    $sessionId = (int) ($session['id'] ?? 0);
    $isActive = (string) ($session['session_status'] ?? '') === 'active';
    if (!$isActive || $sessionId <= 0) {
        return '';
    }

    $code = trim((string) ($session['checkin_code'] ?? ''));
    $token = trim((string) ($session['checkin_token'] ?? ''));
    $hasAccess = $code !== '' && $token !== '';
    $checkinUrl = $hasAccess ? attendance_checkin_url($token) : '';
    $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '-', $idPrefix) ?: 'attendance';
    $qrId = $safePrefix . '-qr-' . $sessionId;
    $linkId = $safePrefix . '-link-' . $sessionId;

    ob_start();
    ?>
    <div class="erv-session-access<?= $hasAccess ? '' : ' compact'; ?>" aria-label="Attendance session access">
        <?php if ($hasAccess): ?>
            <div class="erv-code-block">
                <span>Attendance Code</span>
                <strong><?= htmlspecialchars($code); ?></strong>
                <small>Players and members can enter this six-character code.</small>
                <button class="erv-mini-button" type="button" data-copy-value="<?= htmlspecialchars($code); ?>">Copy Code</button>
            </div>

            <div class="erv-qr-block">
                <div id="<?= htmlspecialchars($qrId); ?>" class="erv-qr-canvas" data-erv-qr="<?= htmlspecialchars($checkinUrl); ?>" aria-label="Attendance QR code"></div>
                <small>Scan to open secure automatic check-in.</small>
                <button class="erv-mini-button" type="button" data-download-qr="<?= htmlspecialchars($qrId); ?>" data-download-name="east-rand-veteran-session-<?= $sessionId; ?>-qr.svg">Download QR</button>
            </div>

            <div class="erv-session-link">
                <span>Secure Check-in Link</span>
                <input id="<?= htmlspecialchars($linkId); ?>" type="text" readonly value="<?= htmlspecialchars($checkinUrl); ?>" aria-label="Secure attendance check-in link">
                <small>The QR contains this link. The code remains the manual fallback.</small>
                <button class="erv-mini-button" type="button" data-copy-target="<?= htmlspecialchars($linkId); ?>">Copy Link</button>
            </div>
        <?php else: ?>
            <div class="erv-code-block">
                <span>Attendance Access</span>
                <strong>Code not generated</strong>
                <small>This session predates secure attendance access or its credentials are incomplete.</small>
            </div>
            <div class="erv-session-link">
                <span>Action Required</span>
                <small>Generate a code and QR before asking players or members to check in.</small>
            </div>
        <?php endif; ?>

        <div class="erv-session-actions">
            <?php if ($registerUrl): ?>
                <a class="erv-secondary-button" href="<?= htmlspecialchars($registerUrl); ?>">Open Attendance List</a>
            <?php endif; ?>
            <form method="post" action="<?= BASE_URL; ?>/attendance/action.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="portal_role" value="<?= htmlspecialchars($role); ?>">
                <input type="hidden" name="action" value="regenerate_access">
                <input type="hidden" name="session_id" value="<?= $sessionId; ?>">
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo); ?>">
                <button class="<?= $hasAccess ? 'erv-outline-button' : 'erv-primary-button'; ?>" type="submit"<?= $hasAccess ? ' onclick="return confirm(\'Generate a new attendance code and QR? The previous code and QR link will stop working.\');"' : ''; ?>>
                    <?= $hasAccess ? 'Refresh Code / QR' : 'Generate Code & QR'; ?>
                </button>
            </form>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
