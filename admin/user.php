<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/portal-ui.php';

portal_require_auth(['admin']);
$admin = portal_user() ?? [];
$userId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$userId) {
    header('Location: ' . BASE_URL . '/admin/users.php#member-register');
    exit;
}

$user = null;
$application = null;
$checkerName = null;
$dbError = null;

try {
    $pdo = database();
    $statement = $pdo->prepare(
        "SELECT u.*, CONCAT(COALESCE(c.first_name,''),' ',COALESCE(c.last_name,'')) AS checker_name
         FROM users u
         LEFT JOIN users c ON c.id = u.registration_checked_by
         WHERE u.id = :id LIMIT 1"
    );
    $statement->execute(['id' => $userId]);
    $user = $statement->fetch();
    if (!$user) {
        header('Location: ' . BASE_URL . '/admin/users.php#member-register');
        exit;
    }

    $app = $pdo->prepare(
        "SELECT * FROM membership_applications
         WHERE portal_user_id = :id
         ORDER BY id DESC LIMIT 1"
    );
    $app->execute(['id' => $userId]);
    $application = $app->fetch() ?: null;
} catch (Throwable $exception) {
    error_log('[Admin User Profile] ' . $exception->getMessage());
    $dbError = 'The member profile could not be loaded. Check the database connection or run Database Setup & Repair.';
}

function v44_membership_label(?string $type, string $role): string
{
    if ($type === 'active_player') return 'Playing Membership';
    if ($type === 'non_playing_member') return 'Club Membership';
    return in_array($role, ['admin','coach'], true) ? 'Staff / System' : 'Not assigned';
}

function v44_registration_label(?string $status): string
{
    return match ($status) {
        'registered' => 'Registered',
        'not_registered' => 'Not Registered',
        default => 'Awaiting Confirmation',
    };
}

function v44_status_class(?string $status): string
{
    return match ($status) {
        'registered', 'active', 'approved' => 'green',
        'pending', 'pending_confirmation' => 'amber',
        'not_registered', 'suspended', 'rejected' => 'red',
        default => '',
    };
}

ob_start();
?>
<?php if ($dbError): ?>
<section class="erv-panel"><div class="erv-module-note"><span>Database Update Required</span><h3>Member profile unavailable</h3><p><?= htmlspecialchars($dbError); ?></p></div></section>
<?php elseif ($user):
    $role = portal_normalize_role((string)$user['role']);
    $isMember = in_array((string)($user['membership_type'] ?? ''), ['active_player','non_playing_member'], true);
    $isPlayer = (string)($user['membership_type'] ?? '') === 'active_player';
    $fullName = trim((string)$user['first_name'] . ' ' . (string)$user['last_name']);
?>
<div class="erv-member-profile-toolbar"><a class="erv-text-button" href="users.php#member-register">← Back to Members & Users</a></div>

<section class="erv-profile-hero erv-admin-member-hero">
    <div class="erv-profile-avatar-large"><?= htmlspecialchars(strtoupper(substr((string)$user['first_name'],0,1).substr((string)$user['last_name'],0,1))); ?></div>
    <div>
        <span><?= htmlspecialchars(v44_membership_label($user['membership_type'] ?? null, $role)); ?></span>
        <h2><?= htmlspecialchars($fullName); ?></h2>
        <p><?= htmlspecialchars((string)($user['member_number'] ?: 'No member number')); ?> · <?= htmlspecialchars($user['email']); ?></p>
        <div>
            <?php if ($isMember): ?><span class="erv-status <?= v44_status_class($user['registration_status'] ?? null); ?>"><?= htmlspecialchars(v44_registration_label($user['registration_status'] ?? null)); ?></span><?php endif; ?>
            <span class="erv-status <?= v44_status_class((string)$user['account_status']); ?>"><?= htmlspecialchars(ucfirst((string)$user['account_status'])); ?> portal</span>
        </div>
    </div>
</section>

<section class="erv-profile-grid erv-admin-member-grid">
    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Member Record</span><h2>Account & Contact Details</h2></div></div>
        <dl class="erv-detail-list">
            <div><dt>Member ID</dt><dd><?= htmlspecialchars((string)($user['member_number'] ?: '—')); ?></dd></div>
            <div><dt>Membership</dt><dd><?= htmlspecialchars(v44_membership_label($user['membership_type'] ?? null, $role)); ?></dd></div>
            <div><dt>Portal Role</dt><dd><?= htmlspecialchars(ucfirst($role)); ?></dd></div>
            <div><dt>Email</dt><dd><?= htmlspecialchars((string)$user['email']); ?></dd></div>
            <div><dt>Phone</dt><dd><?= htmlspecialchars((string)($user['phone'] ?: '—')); ?></dd></div>
            <div><dt>Username</dt><dd><?= htmlspecialchars((string)($user['username'] ?: '—')); ?></dd></div>
            <div><dt>Date Joined</dt><dd><?= htmlspecialchars(date('d F Y', strtotime((string)$user['created_at']))); ?></dd></div>
            <div><dt>Last Login</dt><dd><?= $user['last_login_at'] ? htmlspecialchars(date('d F Y H:i', strtotime((string)$user['last_login_at']))) : 'Never'; ?></dd></div>
        </dl>
    </div>

    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Membership Status</span><h2>Registration & Portal Access</h2></div></div>
        <div class="erv-member-status-stack">
            <?php if ($isMember): ?>
            <article><span>Official Registration</span><strong><?= htmlspecialchars(v44_registration_label($user['registration_status'] ?? null)); ?></strong><small><?= !empty($user['registration_checked_at']) ? 'Last checked '.htmlspecialchars(date('d M Y H:i', strtotime((string)$user['registration_checked_at']))).(!empty($user['checker_name']) ? ' by '.htmlspecialchars(trim((string)$user['checker_name'])) : '') : 'Awaiting an administrator decision.'; ?></small></article>
            <?php endif; ?>
            <article><span>Portal Access</span><strong><?= htmlspecialchars($user['account_status'] === 'pending' ? 'Awaiting Approval' : ucfirst((string)$user['account_status'])); ?></strong><small><?php if ($user['account_status'] === 'pending'): ?><?= !empty($user['password_hash']) ? 'Password created. Access unlocks when the membership application is approved.' : 'Legacy account: password has not been created yet.'; ?><?php else: ?>Portal access is managed separately from official club registration.<?php endif; ?></small></article>
        </div>
        <div class="erv-member-profile-actions">
            <?php if ($isMember && ($user['registration_status'] ?? '') !== 'registered'): ?>
            <form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="set_registration_status"><input type="hidden" name="user_id" value="<?= (int)$user['id']; ?>"><input type="hidden" name="return_to_profile" value="1"><input type="hidden" name="registration_status" value="registered"><button class="erv-primary-button" type="submit">Confirm Registration</button></form>
            <?php endif; ?>
            <?php if ($isMember && ($user['registration_status'] ?? '') === 'registered'): ?>
            <form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="set_registration_status"><input type="hidden" name="user_id" value="<?= (int)$user['id']; ?>"><input type="hidden" name="return_to_profile" value="1"><input type="hidden" name="registration_status" value="not_registered"><button class="erv-secondary-button" type="submit">Mark Not Registered</button></form>
            <?php endif; ?>
            <?php if ((int)$user['id'] !== (int)($admin['id'] ?? 0)): ?>
                <?php if ($user['account_status'] === 'active'): ?><form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="suspend"><input type="hidden" name="user_id" value="<?= (int)$user['id']; ?>"><input type="hidden" name="return_to_profile" value="1"><button class="erv-secondary-button danger" type="submit">Suspend Account</button></form><?php endif; ?>
                <?php if ($user['account_status'] === 'suspended'): ?><form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="reactivate"><input type="hidden" name="user_id" value="<?= (int)$user['id']; ?>"><input type="hidden" name="return_to_profile" value="1"><button class="erv-primary-button" type="submit">Reactivate Account</button></form><?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($isPlayer): ?>
<section class="erv-panel erv-football-record-panel">
    <div class="erv-panel-header"><div><span>Player Registration</span><h2>Football Details</h2></div><strong class="erv-review-count">Player-selected</strong></div>
    <div class="erv-football-record-grid">
        <article><span>Category</span><strong><?= htmlspecialchars((string)($user['team'] ?: '—')); ?></strong></article>
        <article><span>Jersey Number</span><strong><?= $user['shirt_number'] !== null ? '#'.(int)$user['shirt_number'] : '—'; ?></strong></article>
        <article><span>Primary Position</span><strong><?= htmlspecialchars((string)($user['position'] ?: '—')); ?></strong></article>
        <article><span>Secondary Position</span><strong><?= htmlspecialchars((string)($user['secondary_position'] ?: '—')); ?></strong></article>
    </div>
    <div class="erv-module-note"><span>Protected Football Data</span><h3>These details are not edited from Admin account controls</h3><p>The player chose their Youth/Veteran category, jersey number and playing positions during registration. They remain visible here for verification without exposing quick controls that could accidentally change the player's football record.</p></div>
</section>
<?php endif; ?>

<?php if ($application): ?>
<section class="erv-panel">
    <div class="erv-panel-header"><div><span>Original Application</span><h2>Membership Application Details</h2></div><span class="erv-status <?= v44_status_class((string)$application['status']); ?>"><?= htmlspecialchars(ucfirst((string)$application['status'])); ?></span></div>
    <dl class="erv-detail-list">
        <div><dt>Date of Birth</dt><dd><?= htmlspecialchars(date('d F Y', strtotime((string)$application['date_of_birth']))); ?></dd></div>
        <div><dt>Residential Area</dt><dd><?= htmlspecialchars((string)$application['residential_area']); ?></dd></div>
        <div><dt>Preferred Contact</dt><dd><?= htmlspecialchars(ucfirst((string)$application['preferred_contact'])); ?></dd></div>
        <div><dt>Emergency Contact</dt><dd><?= htmlspecialchars(trim((string)$application['emergency_name'].' · '.(string)$application['emergency_relationship'].' · '.(string)$application['emergency_phone'])); ?></dd></div>
    </dl>
</section>
<?php endif; ?>

<section class="erv-panel" id="edit-details">
    <div class="erv-panel-header"><div><span>Admin Edit</span><h2>Basic Account Details</h2></div></div>
    <form class="erv-member-edit-form" action="<?= BASE_URL; ?>/admin/user-action.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="action" value="update_user_details">
        <input type="hidden" name="user_id" value="<?= (int)$user['id']; ?>">
        <input type="hidden" name="return_to_profile" value="1">
        <div class="erv-form-grid">
            <label>First Name<input type="text" name="first_name" value="<?= htmlspecialchars((string)$user['first_name']); ?>" maxlength="80" required></label>
            <label>Last Name<input type="text" name="last_name" value="<?= htmlspecialchars((string)$user['last_name']); ?>" maxlength="80" required></label>
            <label>Email Address<input type="email" name="email" value="<?= htmlspecialchars((string)$user['email']); ?>" maxlength="190" required></label>
            <label>Phone Number<input type="text" name="phone" value="<?= htmlspecialchars((string)($user['phone'] ?? '')); ?>" maxlength="40"></label>
            <label class="wide">Username<input type="text" name="username" value="<?= htmlspecialchars((string)($user['username'] ?? '')); ?>" maxlength="80"><small>Leave blank if this account signs in with email only.</small></label>
        </div>
        <button class="erv-primary-button" type="submit">Save Account Details</button>
    </form>
</section>
<?php endif; ?>
<?php
$content = ob_get_clean();
render_portal_page([
    'role' => 'admin',
    'active' => 'users.php',
    'title' => $user ? trim((string)$user['first_name'].' '.(string)$user['last_name']) : 'Member Profile',
    'eyebrow' => 'Members & Users',
    'description' => 'Review official registration, portal access, contact information and the member\'s registration-owned football record.',
    'content' => $content,
]);
