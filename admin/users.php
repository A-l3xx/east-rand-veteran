<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/portal-ui.php';

portal_require_auth(['admin']);
$admin = portal_user() ?? [];

$search = trim((string)($_GET['q'] ?? ''));
$membershipFilter = (string)($_GET['membership'] ?? 'all');
$registrationFilter = (string)($_GET['registration'] ?? 'all');
$accountFilter = (string)($_GET['account'] ?? 'all');
$teamFilter = (string)($_GET['team'] ?? 'all');

$allowedMembershipFilters = ['all','active_player','non_playing_member','staff'];
$allowedRegistrationFilters = ['all','registered','pending_confirmation','not_registered'];
$allowedAccountFilters = ['all','active','pending','suspended'];
$allowedTeamFilters = ['all','Youth Team','Veteran Team'];
if (!in_array($membershipFilter, $allowedMembershipFilters, true)) $membershipFilter = 'all';
if (!in_array($registrationFilter, $allowedRegistrationFilters, true)) $registrationFilter = 'all';
if (!in_array($accountFilter, $allowedAccountFilters, true)) $accountFilter = 'all';
if (!in_array($teamFilter, $allowedTeamFilters, true)) $teamFilter = 'all';

$applications = [];
$accounts = [];
$dbError = null;
$stats = ['pending' => 0, 'approved' => 0, 'active' => 0, 'suspended' => 0, 'users' => 0, 'registered' => 0, 'registered_players' => 0, 'registered_members' => 0, 'registration_pending' => 0];
try {
    $pdo = database();

    $applications = $pdo->query(
        "SELECT a.*, CONCAT(COALESCE(r.first_name,''), ' ', COALESCE(r.last_name,'')) AS reviewer_name
         FROM membership_applications a
         LEFT JOIN users r ON r.id = a.reviewed_by
         ORDER BY CASE a.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END, a.created_at DESC
         LIMIT 100"
    )->fetchAll();

    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = "(CONCAT(first_name,' ',last_name) LIKE :search_name OR email LIKE :search_email OR phone LIKE :search_phone OR username LIKE :search_username OR member_number LIKE :search_member)";
        $needle = '%' . $search . '%';
        $params['search_name'] = $needle;
        $params['search_email'] = $needle;
        $params['search_phone'] = $needle;
        $params['search_username'] = $needle;
        $params['search_member'] = $needle;
    }
    if ($membershipFilter === 'active_player' || $membershipFilter === 'non_playing_member') {
        $where[] = 'membership_type = :membership';
        $params['membership'] = $membershipFilter;
    } elseif ($membershipFilter === 'staff') {
        $where[] = "role IN ('admin','coach')";
    }
    if ($registrationFilter !== 'all') {
        $where[] = 'registration_status = :registration';
        $params['registration'] = $registrationFilter;
    }
    if ($accountFilter !== 'all') {
        $where[] = 'account_status = :account_status';
        $params['account_status'] = $accountFilter;
    }
    if ($teamFilter !== 'all') {
        $where[] = 'team = :team';
        $params['team'] = $teamFilter;
    }
    $accountSql = "SELECT id, first_name, last_name, email, phone, username, role, member_number, membership_type, registration_status, registration_checked_at, account_status, team, position, secondary_position, shirt_number, last_login_at, created_at, (password_hash IS NOT NULL AND password_hash <> '') AS has_password FROM users";
    if ($where) $accountSql .= ' WHERE ' . implode(' AND ', $where);
    $accountSql .= ' ORDER BY created_at DESC LIMIT 250';
    $accountStatement = $pdo->prepare($accountSql);
    $accountStatement->execute($params);
    $accounts = $accountStatement->fetchAll();

    $applicationCounts = $pdo->query("SELECT status, COUNT(*) total FROM membership_applications GROUP BY status")->fetchAll();
    foreach ($applicationCounts as $row) {
        if (($row['status'] ?? '') === 'pending') $stats['pending'] = (int) $row['total'];
        if (($row['status'] ?? '') === 'approved') $stats['approved'] = (int) $row['total'];
    }
    $accountCounts = $pdo->query("SELECT account_status, COUNT(*) total FROM users GROUP BY account_status")->fetchAll();
    foreach ($accountCounts as $row) {
        if (($row['account_status'] ?? '') === 'active') $stats['active'] = (int) $row['total'];
        if (($row['account_status'] ?? '') === 'suspended') $stats['suspended'] = (int) $row['total'];
    }
    $stats['users'] = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['registered'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='registered' AND membership_type IN ('active_player','non_playing_member')")->fetchColumn();
    $stats['registered_players'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='registered' AND membership_type='active_player'")->fetchColumn();
    $stats['registered_members'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='registered' AND membership_type='non_playing_member'")->fetchColumn();
    $stats['registration_pending'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='pending_confirmation' AND membership_type IN ('active_player','non_playing_member')")->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Admin Users] ' . $exception->getMessage());
    $dbError = 'The membership database could not be loaded. Check the database connection or run Database Setup & Repair.';
}

function application_membership_label(string $type): string
{
    return $type === 'active_player' ? 'Active Player' : 'Club Member';
}

function application_player_category_label(?string $category): string
{
    return match ($category) {
        'youth' => 'Youth',
        'veteran' => 'Veteran',
        default => 'Not provided',
    };
}

function application_status_class(string $status): string
{
    return match ($status) {
        'approved', 'active', 'registered' => 'green',
        'pending', 'pending_confirmation' => 'amber',
        'rejected', 'suspended', 'not_registered' => 'red',
        default => '',
    };
}

function account_membership_label(?string $type, string $role): string
{
    if ($type === 'active_player') return 'Playing Membership';
    if ($type === 'non_playing_member') return 'Club Membership';
    return in_array($role, ['coach','admin'], true) ? 'Staff / System' : 'Not assigned';
}

function registration_status_label(string $status): string
{
    return match ($status) {
        'registered' => 'Registered',
        'not_registered' => 'Not Registered',
        default => 'Awaiting Confirmation',
    };
}

ob_start();
?>

<?php if ($dbError): ?>
<section class="erv-panel"><div class="erv-module-note"><span>Database Setup Required</span><h3>Approval workflow is ready, but MySQL is not connected</h3><p><?= htmlspecialchars($dbError); ?></p></div></section>
<?php else: ?>
<section class="erv-kpi-grid">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Total Users</span><span class="erv-kpi-badge">System</span></div><strong><?= $stats['users']; ?></strong><p>Every account in the system, including members, players, coaches and administrators.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Registered Members</span><span class="erv-kpi-badge">Confirmed</span></div><strong><?= $stats['registered']; ?></strong><p>All confirmed Playing Membership and Club Membership records.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Playing Membership</span><span class="erv-kpi-badge">Registered</span></div><strong><?= $stats['registered_players']; ?></strong><p>Confirmed Youth and Veteran Active Players.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Club Membership</span><span class="erv-kpi-badge">Registered</span></div><strong><?= $stats['registered_members']; ?></strong><p>Confirmed non-playing Club Members.</p></article>
</section>
<section class="erv-kpi-grid">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Awaiting Registration Confirmation</span><span class="erv-kpi-badge">Action</span></div><strong><?= $stats['registration_pending']; ?></strong><p>Approved member records awaiting an administrator decision.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Awaiting Application Review</span><span class="erv-kpi-badge">Applications</span></div><strong><?= $stats['pending']; ?></strong><p>Membership applications requiring an administrator decision.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Active Accounts</span><span class="erv-kpi-badge">Portal</span></div><strong><?= $stats['active']; ?></strong><p>Users currently allowed to access their private portal.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Suspended Accounts</span><span class="erv-kpi-badge">Access</span></div><strong><?= $stats['suspended']; ?></strong><p>Portal accounts currently blocked from private access.</p></article>
</section>

<section class="erv-panel erv-review-panel">
    <div class="erv-panel-header">
        <div><span>Membership Applications</span><h2>Admin Review Queue</h2></div>
        <strong class="erv-review-count"><?= $stats['pending']; ?> pending</strong>
    </div>

    <?php if (!$applications): ?>
        <div class="erv-empty-state"><strong>No applications yet.</strong><span>New submissions from Join the Club will appear here automatically.</span></div>
    <?php else: ?>
        <div class="erv-application-list">
        <?php foreach ($applications as $application):
            $status = (string) $application['status'];
            $isPending = $status === 'pending';
            $defaultRole = $application['membership_type'] === 'active_player' ? 'player' : 'member';
        ?>
            <article class="erv-application-card">
                <div class="erv-application-summary">
                    <div class="erv-applicant-avatar"><?= htmlspecialchars(strtoupper(substr((string) $application['first_name'], 0, 1) . substr((string) $application['last_name'], 0, 1))); ?></div>
                    <div class="erv-application-identity">
                        <span>#<?= (int) $application['id']; ?> · <?= htmlspecialchars(date('d M Y', strtotime((string) $application['created_at']))); ?></span>
                        <h3><?= htmlspecialchars(trim($application['first_name'] . ' ' . $application['last_name'])); ?></h3>
                        <p><?= htmlspecialchars($application['email']); ?> · <?= htmlspecialchars($application['phone']); ?> · <?= htmlspecialchars($application['residential_area']); ?></p>
                    </div>
                    <div class="erv-application-tags">
                        <span class="erv-status <?= application_status_class($status); ?>"><?= htmlspecialchars($status); ?></span>
                        <span class="erv-status"><?= htmlspecialchars(application_membership_label((string) $application['membership_type'])); ?></span>
                        <?php if ($application['membership_type'] === 'active_player'): ?><span class="erv-status"><?= htmlspecialchars(application_player_category_label($application['player_category'] ?? null)); ?></span><?php endif; ?>
                    </div>
                </div>

                <details class="erv-application-details"<?= $isPending ? ' open' : ''; ?>>
                    <summary>Review application details</summary>
                    <div class="erv-application-detail-grid">
                        <div><span>Date of Birth</span><strong><?= htmlspecialchars(date('d F Y', strtotime((string) $application['date_of_birth']))); ?></strong></div>
                        <div><span>Preferred Contact</span><strong><?= htmlspecialchars(ucfirst((string) $application['preferred_contact'])); ?></strong></div>
                        <?php if ($application['membership_type'] === 'active_player'): ?>
                            <div><span>Player Category</span><strong><?= htmlspecialchars(application_player_category_label($application['player_category'] ?? null)); ?></strong></div>
                            <div><span>Jersey Number</span><strong>#<?= htmlspecialchars((string)($application['jersey_number'] ?? '—')); ?></strong></div>
                            <div><span>Primary Position</span><strong><?= htmlspecialchars((string)($application['preferred_position'] ?: 'Not provided')); ?></strong></div>
                            <div><span>Secondary Position</span><strong><?= htmlspecialchars((string)($application['secondary_position'] ?: 'Not provided')); ?></strong></div>
                            <div><span>Experience</span><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) $application['playing_experience']))); ?></strong></div>
                            <div><span>Availability</span><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) $application['player_availability']))); ?></strong></div>
                            <div class="wide"><span>Football Background</span><strong><?= htmlspecialchars($application['football_background'] ?: 'Not provided'); ?></strong></div>
                        <?php else: ?>
                            <div><span>Area of Interest</span><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) $application['member_interest']))); ?></strong></div>
                            <div class="wide"><span>Skills / Contribution</span><strong><?= htmlspecialchars($application['member_skills'] ?: 'Not provided'); ?></strong></div>
                        <?php endif; ?>
                        <div><span>Emergency Contact</span><strong><?= htmlspecialchars($application['emergency_name']); ?></strong></div>
                        <div><span>Relationship</span><strong><?= htmlspecialchars($application['emergency_relationship']); ?></strong></div>
                        <div><span>Emergency Number</span><strong><?= htmlspecialchars($application['emergency_phone']); ?></strong></div>
                        <?php if (!$isPending): ?>
                            <div class="wide"><span>Review Record</span><strong><?= htmlspecialchars($application['review_note'] ?: 'No review note'); ?><?php if ($application['reviewed_at']): ?> · <?= htmlspecialchars(date('d M Y H:i', strtotime((string) $application['reviewed_at']))); ?><?php endif; ?></strong></div>
                        <?php endif; ?>
                    </div>

                    <?php if ($isPending): ?>
                    <div class="erv-review-actions">
                        <form action="<?= BASE_URL; ?>/admin/user-action.php" method="post" class="erv-review-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                            <input type="hidden" name="application_id" value="<?= (int) $application['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <label class="wide">Approval Note (optional)
                                <textarea name="review_note" rows="2" placeholder="Induction, verification or membership note"></textarea>
                            </label>
                            <button class="erv-action-button approve" type="submit">Approve & Create Account</button>
                        </form>

                        <form action="<?= BASE_URL; ?>/admin/user-action.php" method="post" class="erv-review-form reject-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                            <input type="hidden" name="application_id" value="<?= (int) $application['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <label class="wide">Rejection Note *
                                <textarea name="review_note" rows="2" placeholder="Record why this application was not approved" required></textarea>
                            </label>
                            <button class="erv-action-button reject" type="submit">Reject Application</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </details>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="erv-panel erv-account-panel" id="member-register">
    <div class="erv-panel-header"><div><span>Members & Users</span><h2>Official Membership Register</h2></div><strong class="erv-review-count"><?= count($accounts); ?> shown · <?= $stats['registration_pending']; ?> awaiting confirmation</strong></div>
    <div class="erv-module-note"><span>Membership Control</span><h3>Registration and portal access are separate decisions</h3><p>Confirm whether Active Players and Club Members are officially registered, while portal status independently controls whether the account can sign in. Player category, jersey number and positions come from the player's registration and are read-only here.</p></div>

    <form class="erv-member-filter" method="get" action="users.php#member-register">
        <label>Search
            <input type="search" name="q" value="<?= htmlspecialchars($search); ?>" placeholder="Name, email, phone, username or member ID">
        </label>
        <label>Membership
            <select name="membership">
                <option value="all" <?= $membershipFilter === 'all' ? 'selected' : ''; ?>>All users</option>
                <option value="active_player" <?= $membershipFilter === 'active_player' ? 'selected' : ''; ?>>Active Players</option>
                <option value="non_playing_member" <?= $membershipFilter === 'non_playing_member' ? 'selected' : ''; ?>>Club Members</option>
                <option value="staff" <?= $membershipFilter === 'staff' ? 'selected' : ''; ?>>Staff / System</option>
            </select>
        </label>
        <label>Registration
            <select name="registration">
                <option value="all" <?= $registrationFilter === 'all' ? 'selected' : ''; ?>>All statuses</option>
                <option value="registered" <?= $registrationFilter === 'registered' ? 'selected' : ''; ?>>Registered</option>
                <option value="pending_confirmation" <?= $registrationFilter === 'pending_confirmation' ? 'selected' : ''; ?>>Awaiting Confirmation</option>
                <option value="not_registered" <?= $registrationFilter === 'not_registered' ? 'selected' : ''; ?>>Not Registered</option>
            </select>
        </label>
        <label>Portal status
            <select name="account">
                <option value="all" <?= $accountFilter === 'all' ? 'selected' : ''; ?>>All statuses</option>
                <option value="active" <?= $accountFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="pending" <?= $accountFilter === 'pending' ? 'selected' : ''; ?>>Awaiting approval</option>
                <option value="suspended" <?= $accountFilter === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
            </select>
        </label>
        <label>Player category
            <select name="team">
                <option value="all" <?= $teamFilter === 'all' ? 'selected' : ''; ?>>All categories</option>
                <option value="Youth Team" <?= $teamFilter === 'Youth Team' ? 'selected' : ''; ?>>Youth</option>
                <option value="Veteran Team" <?= $teamFilter === 'Veteran Team' ? 'selected' : ''; ?>>Veteran</option>
            </select>
        </label>
        <div class="erv-member-filter-actions"><button class="erv-secondary-button" type="submit">Apply Filters</button><a class="erv-text-button" href="users.php#member-register">Reset</a></div>
    </form>

    <div class="erv-table-wrap">
        <table class="erv-table erv-members-table">
            <thead><tr><th>Member</th><th>Membership</th><th>Football Details</th><th>Registration</th><th>Portal</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$accounts): ?>
                <tr><td colspan="7"><div class="erv-empty-state compact"><strong>No matching users.</strong><span>Change or reset the filters to view other accounts.</span></div></td></tr>
            <?php else: foreach ($accounts as $account):
                $accountRole = portal_normalize_role((string)$account['role']);
                $isClubMemberAccount = in_array((string)($account['membership_type'] ?? ''), ['active_player','non_playing_member'], true);
                $isPlayerAccount = (string)($account['membership_type'] ?? '') === 'active_player';
            ?>
                <tr>
                    <td>
                        <div class="erv-member-identity"><span class="erv-member-avatar"><?= htmlspecialchars(strtoupper(substr((string)$account['first_name'],0,1).substr((string)$account['last_name'],0,1))); ?></span><div><strong><?= htmlspecialchars(trim($account['first_name'].' '.$account['last_name'])); ?></strong><small><?= htmlspecialchars($account['member_number'] ?: 'No member ID'); ?></small><small><?= htmlspecialchars($account['email']); ?><?= !empty($account['phone']) ? ' · '.htmlspecialchars((string)$account['phone']) : ''; ?></small></div></div>
                    </td>
                    <td><span class="erv-status"><?= htmlspecialchars(account_membership_label($account['membership_type'] ?? null, $accountRole)); ?></span><?php if ($isPlayerAccount): ?><small class="erv-table-subline"><?= htmlspecialchars($account['team'] ?: 'Category not set'); ?></small><?php endif; ?></td>
                    <td>
                        <?php if ($isPlayerAccount): ?>
                            <div class="erv-football-compact"><strong>#<?= $account['shirt_number'] !== null ? (int)$account['shirt_number'] : '—'; ?></strong><span><?= htmlspecialchars((string)($account['position'] ?: 'Position not set')); ?></span><?php if (!empty($account['secondary_position'])): ?><small>Secondary: <?= htmlspecialchars((string)$account['secondary_position']); ?></small><?php endif; ?></div>
                        <?php else: ?><span class="erv-muted-dash">—</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$isClubMemberAccount): ?><span class="erv-status">Not Applicable</span>
                        <?php else: ?>
                            <span class="erv-status <?= application_status_class((string)($account['registration_status'] ?? 'pending_confirmation')); ?>"><?= htmlspecialchars(registration_status_label((string)($account['registration_status'] ?? 'pending_confirmation'))); ?></span>
                            <?php if (!empty($account['registration_checked_at'])): ?><small class="erv-table-subline">Checked <?= htmlspecialchars(date('d M Y H:i', strtotime((string)$account['registration_checked_at']))); ?></small><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td><span class="erv-status <?= application_status_class((string)$account['account_status']); ?>"><?= htmlspecialchars($account['account_status'] === 'pending' ? 'Awaiting Approval' : ucfirst((string)$account['account_status'])); ?></span><small class="erv-table-subline"><?= htmlspecialchars(ucfirst($accountRole)); ?> portal<?php if ($account['account_status'] === 'pending'): ?> · <?= !empty($account['has_password']) ? 'password ready' : 'password not set'; ?><?php endif; ?></small></td>
                    <td><?= htmlspecialchars(date('d M Y', strtotime((string)$account['created_at']))); ?><small class="erv-table-subline"><?= $account['last_login_at'] ? 'Last login '.htmlspecialchars(date('d M Y', strtotime((string)$account['last_login_at']))) : 'Never logged in'; ?></small></td>
                    <td>
                        <div class="erv-member-actions">
                            <a class="erv-member-action primary" href="user.php?id=<?= (int)$account['id']; ?>">View Profile</a>
                            <a class="erv-member-action" href="user.php?id=<?= (int)$account['id']; ?>#edit-details">Edit Details</a>
                            <?php if ($isClubMemberAccount && ($account['registration_status'] ?? '') !== 'registered'): ?>
                                <form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="set_registration_status"><input type="hidden" name="user_id" value="<?= (int)$account['id']; ?>"><input type="hidden" name="registration_status" value="registered"><button type="submit">Confirm Registration</button></form>
                            <?php endif; ?>
                            <?php if ($isClubMemberAccount && ($account['registration_status'] ?? '') === 'registered'): ?>
                                <form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="set_registration_status"><input type="hidden" name="user_id" value="<?= (int)$account['id']; ?>"><input type="hidden" name="registration_status" value="not_registered"><button class="danger" type="submit">Mark Not Registered</button></form>
                            <?php endif; ?>
                            <?php if ((int)$account['id'] !== (int)($admin['id'] ?? 0)): ?>
                                <?php if ($account['account_status'] === 'active'): ?><form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="suspend"><input type="hidden" name="user_id" value="<?= (int)$account['id']; ?>"><button class="danger" type="submit">Suspend Account</button></form><?php endif; ?>
                                <?php if ($account['account_status'] === 'suspended'): ?><form action="<?= BASE_URL; ?>/admin/user-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>"><input type="hidden" name="action" value="reactivate"><input type="hidden" name="user_id" value="<?= (int)$account['id']; ?>"><button type="submit">Reactivate</button></form><?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="erv-module-note"><span>Football Data Protection</span><h3>Player-selected football details are displayed, not reassigned</h3><p>Youth/Veteran category, jersey number, primary position and secondary position are registration-owned details. The Admin register displays them for verification but does not provide quick controls that could accidentally overwrite a player's football profile.</p></div>
</section>

<?php endif; ?>

<?php
$content = ob_get_clean();
render_portal_page([
    'role' => 'admin',
    'title' => 'Members & Users',
    'eyebrow' => 'Membership Approval',
    'description' => 'Review applications, confirm official club registration for Active Players and Club Members, and manage portal access separately.',
    'content' => $content,
]);
