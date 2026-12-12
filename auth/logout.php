<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// Never let a browser/proxy cache an authenticated logout response.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

if ($isPost && !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['login_error'] = 'Your logout request expired. Please try again.';
    session_write_close();
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$logoutAll = $isPost
    ? ((string) ($_POST['logout_all'] ?? '') === '1')
    : ((string) ($_GET['all'] ?? '') === '1');

if ($logoutAll) {
    $roles = portal_logout_all();

    // Rotate the identifier after authentication state has been removed.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['login_notice'] = $roles
        ? 'You have logged out.'
        : 'You are already logged out.';

    session_write_close();
    header('Location: ' . BASE_URL . '/login.php?logged_out=all');
    exit;
}

$requestedRole = strtolower(trim((string) ($_POST['portal_role'] ?? $_GET['role'] ?? '')));
$roleAliases = [
    'admin' => 'admin',
    'administrator' => 'admin',
    'coach' => 'coach',
    'head_coach' => 'coach',
    'assistant_coach' => 'coach',
    'player' => 'player',
    'active_player' => 'player',
    'member' => 'member',
    'club_member' => 'member',
];

$validRequestedRole = $requestedRole !== '' ? ($roleAliases[$requestedRole] ?? null) : null;
$loggedOutRole = ($requestedRole !== '' && $validRequestedRole === null)
    ? null
    : portal_logout_role($validRequestedRole);

if (session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
}

if ($loggedOutRole !== null) {
    $_SESSION['login_notice'] = 'You have logged out.';
} else {
    $_SESSION['login_notice'] = 'You are already logged out.';
}

session_write_close();
header('Location: ' . BASE_URL . '/login.php?logged_out=' . urlencode($loggedOutRole ?? 'none'));
exit;
