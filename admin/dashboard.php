<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/portal-ui.php';

portal_require_auth(['admin']);

$totalUsers = null;
$registeredMembers = null;
$registeredPlayers = null;
$registeredClubMembers = null;
$pendingRegistrationConfirmations = null;
$pendingApplications = null;
$activeAccounts = null;
$todayAttendance = null;
$outstandingFines = null;
$newEnquiries = null;
$publishedMedia = null;
$activeSponsors = null;

try {
    $pdo = database();
    $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $registeredMembers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='registered' AND membership_type IN ('active_player','non_playing_member')")->fetchColumn();
    $registeredPlayers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='registered' AND membership_type='active_player'")->fetchColumn();
    $registeredClubMembers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='registered' AND membership_type='non_playing_member'")->fetchColumn();
    $pendingRegistrationConfirmations = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE registration_status='pending_confirmation' AND membership_type IN ('active_player','non_playing_member')")->fetchColumn();
    $pendingApplications = (int) $pdo->query("SELECT COUNT(*) FROM membership_applications WHERE status = 'pending'")->fetchColumn();
    $activeAccounts = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE account_status = 'active'")->fetchColumn();
    $todayAttendance = (int) $pdo->query("SELECT COUNT(*) FROM attendance_records WHERE DATE(checked_in_at) = CURDATE() AND status IN ('early','late')")->fetchColumn();
    $outstandingFines = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM fines WHERE status = 'unpaid'")->fetchColumn();
    $newEnquiries = (int) $pdo->query("SELECT COUNT(*) FROM contact_enquiries WHERE status='new'")->fetchColumn();
    $publishedMedia = (int) $pdo->query("SELECT COUNT(*) FROM media_items WHERE status='published' AND is_public=1")->fetchColumn();
    $activeSponsors = (int) $pdo->query("SELECT COUNT(*) FROM sponsors WHERE status='active' AND is_public=1")->fetchColumn();
} catch (Throwable $exception) {
    error_log('[Admin Dashboard Metrics] ' . $exception->getMessage());
}

ob_start();
?>
<section class="erv-kpi-grid">
    <a class="erv-kpi erv-kpi-link" href="users.php#member-register"><div class="erv-kpi-top"><span class="erv-kpi-label">Total Users</span><span class="erv-kpi-badge">View All</span></div><strong><?= $totalUsers === null ? '—' : $totalUsers; ?></strong><p>All portal users, including members, players, coaches and administrators.</p></a>
    <a class="erv-kpi erv-kpi-link" href="users.php?registration=registered#member-register"><div class="erv-kpi-top"><span class="erv-kpi-label">Registered Members</span><span class="erv-kpi-badge">Open Register</span></div><strong><?= $registeredMembers === null ? '—' : $registeredMembers; ?></strong><p>Club members whose registration has been confirmed by an administrator.</p></a>
    <a class="erv-kpi erv-kpi-link" href="users.php?membership=active_player&registration=registered#member-register"><div class="erv-kpi-top"><span class="erv-kpi-label">Playing Membership</span><span class="erv-kpi-badge">Active Players</span></div><strong><?= $registeredPlayers === null ? '—' : $registeredPlayers; ?></strong><p>Confirmed registered Youth and Veteran Active Players.</p></a>
    <a class="erv-kpi erv-kpi-link" href="users.php?membership=non_playing_member&registration=registered#member-register"><div class="erv-kpi-top"><span class="erv-kpi-label">Club Membership</span><span class="erv-kpi-badge">Club Members</span></div><strong><?= $registeredClubMembers === null ? '—' : $registeredClubMembers; ?></strong><p>Confirmed registered non-playing Club Members.</p></a>
</section>
<section class="erv-kpi-grid">
    <a class="erv-kpi erv-kpi-link" href="users.php?registration=pending_confirmation#member-register"><div class="erv-kpi-top"><span class="erv-kpi-label">Awaiting Registration Confirmation</span><span class="erv-kpi-badge">Action Required</span></div><strong><?= $pendingRegistrationConfirmations === null ? '—' : $pendingRegistrationConfirmations; ?></strong><p>Approved player/member accounts still waiting for a registration decision.</p></a>
    <a class="erv-kpi erv-kpi-link" href="users.php"><div class="erv-kpi-top"><span class="erv-kpi-label">Pending Applications</span><span class="erv-kpi-badge">Review</span></div><strong><?= $pendingApplications === null ? '—' : $pendingApplications; ?></strong><p>Public membership applications awaiting an admin decision.</p></a>
    <a class="erv-kpi erv-kpi-link" href="users.php?account=active#member-register"><div class="erv-kpi-top"><span class="erv-kpi-label">Active Accounts</span><span class="erv-kpi-badge">Portal</span></div><strong><?= $activeAccounts === null ? '—' : $activeAccounts; ?></strong><p>Users with active portal access. Portal access is separate from registration confirmation.</p></a>
    <a class="erv-kpi erv-kpi-link" href="attendance.php"><div class="erv-kpi-top"><span class="erv-kpi-label">Attendance</span><span class="erv-kpi-badge">Open Register</span></div><strong><?= $todayAttendance === null ? '—' : $todayAttendance; ?></strong><p>Members and players checked in today. Open the attendance control centre.</p></a>
</section>
<section class="erv-kpi-grid">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Outstanding Fines</span><span class="erv-kpi-badge">Finance</span></div><strong><?= $outstandingFines === null ? '—' : 'R' . number_format($outstandingFines, 2); ?></strong><p>Current unpaid club fines recorded in MySQL.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">New Enquiries</span><span class="erv-kpi-badge">Website</span></div><strong><?= $newEnquiries === null ? '—' : $newEnquiries; ?></strong><p>Public contact requests awaiting follow-up.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Published Media</span><span class="erv-kpi-badge">Gallery</span></div><strong><?= $publishedMedia === null ? '—' : $publishedMedia; ?></strong><p>Media records currently visible on the public website.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Active Sponsors</span><span class="erv-kpi-badge">Partners</span></div><strong><?= $activeSponsors === null ? '—' : $activeSponsors; ?></strong><p>Confirmed partners currently visible publicly.</p></article>
</section>
<section class="erv-dashboard-grid">
    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Operations</span><h2>Admin Action Centre</h2></div><a class="erv-panel-link" href="users.php">Review applications →</a></div>
        <div class="erv-quick-grid">
            <a class="erv-quick" href="users.php#member-register"><span>Registration</span><strong>Confirm Member Registration</strong><p>Mark Active Players and Club Members as Registered or Not Registered.</p></a>
            <a class="erv-quick" href="users.php"><span>Membership</span><strong>Review & Approve</strong><p>Approve or reject applications. Approved users can sign in with the password they created when joining.</p></a>
            <a class="erv-quick" href="attendance.php"><span>Attendance</span><strong>Attendance Register</strong><p>Create sessions and review player/member attendance.</p></a>
            <a class="erv-quick" href="fixtures.php"><span>Match Centre</span><strong>Manage Fixtures</strong><p>Publish club fixtures, venues, times and results.</p></a>
            <a class="erv-quick" href="fines.php"><span>Club Finance</span><strong>Manage Fines</strong><p>Issue, waive and reconcile member fines.</p></a>
            <a class="erv-quick" href="tournament.php"><span>Competition</span><strong>Tournaments</strong><p>Manage league, external and indoor competitions.</p></a>
            <a class="erv-quick" href="gallery.php"><span>Media</span><strong>Club Gallery</strong><p>Publish approved club photos and media collections.</p></a>
            <a class="erv-quick" href="announcements.php"><span>Communication</span><strong>Announcements</strong><p>Publish targeted messages to members, players and coaches.</p></a>
            <a class="erv-quick" href="enquiries.php"><span>Website</span><strong>Enquiries</strong><p>Review and follow up public contact submissions.</p></a>
            <a class="erv-quick" href="settings.php"><span>Configuration</span><strong>Club Settings</strong><p>Manage public club name, venue, contact details and season.</p></a>
        </div>
    </div>
    <div class="erv-panel">
        <div class="erv-panel-header"><div><span>Membership Workflow</span><h2>Account Approval</h2></div></div>
        <div class="erv-list">
            <div class="erv-list-item"><div class="erv-list-date"><strong>01</strong><span>Step</span></div><div class="erv-list-copy"><strong>Account & Application Created</strong><span>The Join form stores the membership application and a securely hashed password in a pending portal account.</span></div><span class="erv-status amber">Pending</span></div>
            <div class="erv-list-item"><div class="erv-list-date"><strong>02</strong><span>Step</span></div><div class="erv-list-copy"><strong>Administrator Review</strong><span>Admin approves as Player/Member or rejects with a recorded reason.</span></div><span class="erv-status">Review</span></div>
            <div class="erv-list-item"><div class="erv-list-date"><strong>03</strong><span>Step</span></div><div class="erv-list-copy"><strong>Portal Access Unlocks</strong><span>Approval activates the pending account. The member signs in immediately with the email and password chosen during Join.</span></div><span class="erv-status">Portal</span></div>
            <div class="erv-list-item"><div class="erv-list-date"><strong>04</strong><span>Step</span></div><div class="erv-list-copy"><strong>Registration Confirmation</strong><span>Admin confirms whether the Active Player or Club Member is officially registered with the club.</span></div><span class="erv-status green">Registered</span></div>
        </div>
        <div class="erv-module-note"><span>Access Control</span><h3>Password first, approval before access</h3><p>Applicants create their password when joining, but the account remains locked until an administrator approves the membership. Club registration confirmation remains a separate administrator decision.</p></div>
    </div>
</section>
<?php
$content = ob_get_clean();
render_portal_page(['role'=>'admin','title'=>'Administration Dashboard','eyebrow'=>'Club Operations','description'=>'Control membership approval, access, attendance, competitions, fines, media and public club records from one secure workspace.','content'=>$content]);
