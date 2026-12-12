<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

function portal_nav_for(string $role): array
{
    return match ($role) {
        'admin' => [
            ['Dashboard', 'dashboard.php', 'dashboard'],
            ['Members & Users', 'users.php', 'users'],
            ['Players', 'players.php', 'players'],
            ['Teams', 'teams.php', 'teams'],
            ['Attendance', 'attendance.php', 'attendance'],
            ['Attendance Reports', 'reports.php', 'reports'],
            ['Fixtures', 'fixtures.php', 'calendar'],
            ['Results', 'results.php', 'results'],
            ['Tournaments', 'tournament.php', 'trophy'],
            ['Fines', 'fines.php', 'wallet'],
            ['Gallery', 'gallery.php', 'gallery'],
            ['Sponsors', 'sponsors.php', 'handshake'],
            ['Announcements', 'announcements.php', 'megaphone'],
            ['Enquiries', 'enquiries.php', 'mail'],
            ['Club Settings', 'settings.php', 'settings'],
        ],
        'coach' => [
            ['Overview', 'dashboard.php', 'dashboard'],
            ['Players', 'players.php', 'players'],
            ['Attendance', 'attendance.php', 'attendance'],
            ['Reports', 'reports.php', 'reports'],
            ['Announcements', 'announcements.php', 'megaphone'],
            ['My Profile', 'profile.php', 'profile'],
        ],
        'player' => [
            ['Overview', 'dashboard.php', 'dashboard'],
            ['Fixtures & Availability', 'fixtures.php', 'calendar'],
            ['Attendance', 'attendance.php', 'attendance'],
            ['Tournaments', 'tournaments.php', 'trophy'],
            ['Club Activities', 'activities.php', 'activities'],
            ['Announcements', 'announcements.php', 'megaphone'],
            ['Payments & Fines', 'fines.php', 'wallet'],
            ['My Profile', 'profile.php', 'profile'],
        ],
        'member' => [
            ['Overview', 'dashboard.php', 'dashboard'],
            ['Club Activities', 'activities.php', 'activities'],
            ['Fixtures', 'fixtures.php', 'calendar'],
            ['Tournaments', 'tournaments.php', 'trophy'],
            ['Attendance', 'attendance.php', 'attendance'],
            ['Announcements', 'announcements.php', 'megaphone'],
            ['Payments & Fines', 'payments.php', 'wallet'],
            ['My Profile', 'profile.php', 'profile'],
        ],
        default => [],
    };
}

function portal_icon_svg(string $icon): string
{
    $paths = match ($icon) {
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'players' => '<circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/><path d="M9 12.5 7.5 16l4.5 2 4.5-2-1.5-3.5"/>',
        'teams' => '<path d="M4 20v-7a8 8 0 0 1 16 0v7"/><path d="M8 20v-6h8v6"/><path d="M12 3v5"/>',
        'attendance' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16.5 8.5"/>',
        'reports' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'results' => '<path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4v2a4 4 0 0 0 4 4M17 6h3v2a4 4 0 0 1-4 4"/>',
        'trophy' => '<path d="M8 21h8M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M5 6H3v2a4 4 0 0 0 4 4M19 6h2v2a4 4 0 0 1-4 4"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M16 14h3"/>',
        'gallery' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20"/>',
        'handshake' => '<path d="m8 12 3 3a2 2 0 0 0 3 0l4-4"/><path d="m3 8 4-4 5 3 5-3 4 4-3 3"/><path d="m6 11-3 3 5 5 3-3"/>',
        'megaphone' => '<path d="M3 11v2h4l10 5V6L7 11z"/><path d="M7 13l2 6h3"/><path d="M20 9v6"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1V21H9.6v-.1A1.7 1.7 0 0 0 8.5 19.4a1.7 1.7 0 0 0-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-.6-1 1.7 1.7 0 0 0-1-.4H3V9.6h.1A1.7 1.7 0 0 0 4.6 8.5a1.7 1.7 0 0 0-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-.6 1.7 1.7 0 0 0 .4-1V3h4v.1A1.7 1.7 0 0 0 15.5 4.6a1.7 1.7 0 0 0 1.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.4 9c.13.36.34.7.6 1 .28.27.63.4 1 .4h.1v4H21a1.7 1.7 0 0 0-1.6.6z"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'activities' => '<path d="M5 21V4"/><path d="M5 5h12l-2 4 2 4H5"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>',
        'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>',
        default => '<circle cx="12" cy="12" r="8"/>',
    };

    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
}

function render_portal_page(array $config): void
{
    $role = (string) ($config['role'] ?? 'member');
    portal_require_auth([$role]);
    $user = portal_user() ?? [];
    $title = (string) ($config['title'] ?? 'Portal');
    $eyebrow = (string) ($config['eyebrow'] ?? ucfirst($role) . ' Portal');
    $description = (string) ($config['description'] ?? '');
    $content = (string) ($config['content'] ?? '');
    $active = (string)($config['active'] ?? basename($_SERVER['PHP_SELF'] ?? 'dashboard.php'));
    $styles = array_values(array_filter((array) ($config['styles'] ?? []), 'is_string'));
    $scripts = array_values(array_filter((array) ($config['scripts'] ?? []), 'is_string'));
    $nav = portal_nav_for($role);
    $notice = portal_flash('portal_notice');
    $roleLabel = match ($role) {
        'admin' => 'Club Administration',
        'coach' => 'Technical Team',
        'player' => 'Player Portal',
        default => 'Member Portal',
    };
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#090909">
    <title><?= htmlspecialchars($title); ?> | <?= htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/css/portal.css">
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/portal-v52.css')); ?>">
    <?php foreach ($styles as $style): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset($style)); ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/portal-responsive.css')); ?>">
</head>
<body class="erv-portal-body">
<div class="erv-portal-layout">
    <aside class="erv-portal-sidebar" id="ervPortalSidebar">
        <a class="erv-portal-brand" href="<?= htmlspecialchars(portal_role_home($role)); ?>">
            <img src="<?= BASE_URL; ?>/assets/images/logo.png" alt="East Rand Veteran crest">
            <span><strong class="erv-brand-lockup"><span class="erv-brand-east">East Rand</span> <span class="erv-brand-veteran">Veteran</span></strong><small><?= htmlspecialchars($roleLabel); ?></small></span>
        </a>

        <nav class="erv-portal-nav" aria-label="Portal navigation">
            <?php foreach ($nav as [$label, $href, $icon]): ?>
                <a href="<?= htmlspecialchars($href); ?>" class="<?= $active === $href ? 'active' : ''; ?>">
                    <span class="erv-nav-icon"><?= portal_icon_svg($icon); ?></span>
                    <span><?= htmlspecialchars($label); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="erv-portal-sidebar-bottom">
            <?php if ($role !== 'coach'): ?>
                <a href="<?= BASE_URL; ?>/index.php"><span class="erv-nav-icon"><?= portal_icon_svg('globe'); ?></span><span>Public Website</span></a>
            <?php endif; ?>
            <form class="erv-logout-form" action="<?= BASE_URL; ?>/auth/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="portal_role" value="<?= htmlspecialchars($role); ?>">
                <button class="erv-logout erv-logout-button" type="submit"><span class="erv-nav-icon"><?= portal_icon_svg('logout'); ?></span><span>Secure Logout</span></button>
            </form>
        </div>
    </aside>

    <div class="erv-portal-main">
        <header class="erv-portal-topbar">
            <button class="erv-portal-menu" type="button" id="ervPortalMenu" aria-label="Open portal navigation">Menu</button>
            <div class="erv-topbar-context">
                <span><?= htmlspecialchars($eyebrow); ?></span>
                <strong><?= date('l, d F Y'); ?></strong>
            </div>
            <div class="erv-user-chip">
                <span class="erv-user-avatar"><?= htmlspecialchars(portal_initials($user)); ?></span>
                <span><strong><?= htmlspecialchars(trim(($user['first_name'] ?? 'Member') . ' ' . ($user['last_name'] ?? ''))); ?></strong><small><?= htmlspecialchars(ucfirst($role)); ?></small></span>
            </div>
        </header>

        <main class="erv-portal-content">
            <?php if ($notice): ?><div class="erv-portal-alert"><?= htmlspecialchars($notice); ?></div><?php endif; ?>
            <section class="erv-page-heading">
                <div><span><?= htmlspecialchars($eyebrow); ?></span><h1><?= htmlspecialchars($title); ?></h1><p><?= htmlspecialchars($description); ?></p></div>
                <div class="erv-account-state"><i></i><span>Approved account</span></div>
            </section>
            <?= $content; ?>
        </main>
    </div>
</div>
<div class="erv-portal-overlay" id="ervPortalOverlay"></div>
<script>
(() => {
    const sidebar = document.getElementById('ervPortalSidebar');
    const button = document.getElementById('ervPortalMenu');
    const overlay = document.getElementById('ervPortalOverlay');
    const close = () => { sidebar?.classList.remove('open'); overlay?.classList.remove('open'); };
    button?.addEventListener('click', () => { sidebar?.classList.toggle('open'); overlay?.classList.toggle('open'); });
    overlay?.addEventListener('click', close);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
})();
</script>
<?php foreach ($scripts as $script): ?>
<script src="<?= htmlspecialchars(erv_asset($script)); ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
