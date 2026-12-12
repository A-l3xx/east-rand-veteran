<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

/**
 * Roles supported by the private club portal.
 */
function portal_normalize_role(string $role): string
{
    $role = strtolower(trim($role));

    return match ($role) {
        'admin', 'administrator' => 'admin',
        'coach', 'head_coach', 'assistant_coach' => 'coach',
        'player', 'active_player' => 'player',
        'member', 'club_member', '' => 'member',
        default => 'member',
    };
}

function portal_valid_roles(): array
{
    return ['admin', 'coach', 'player', 'member'];
}

/**
 * Infer which portal a request belongs to.
 *
 * Role-specific pages resolve directly from their URL. Shared handlers such as
 * attendance/action.php can pass portal_role, return_to, or rely on the
 * referring portal page. This lets several role identities coexist safely in
 * one PHP session and therefore in one browser.
 */
function portal_role_from_path(string $path): ?string
{
    if ($path === '') {
        return null;
    }

    $path = parse_url($path, PHP_URL_PATH) ?: $path;
    $path = '/' . ltrim(str_replace('\\', '/', (string) $path), '/');

    if (preg_match('#/admin(?:/|$)#i', $path)) {
        return 'admin';
    }
    if (preg_match('#/coach(?:/|$)#i', $path)) {
        return 'coach';
    }
    if (preg_match('#/player(?:/|$)#i', $path)) {
        return 'player';
    }
    if (preg_match('#/portal/member(?:/|$)#i', $path)) {
        return 'member';
    }

    return null;
}

function portal_request_role(): ?string
{
    $explicit = (string) ($_POST['portal_role'] ?? $_GET['portal_role'] ?? '');
    if ($explicit !== '') {
        $role = portal_normalize_role($explicit);
        if (in_array($role, portal_valid_roles(), true)) {
            return $role;
        }
    }

    $returnTo = (string) ($_POST['return_to'] ?? $_GET['return_to'] ?? '');
    $role = portal_role_from_path($returnTo);
    if ($role !== null) {
        return $role;
    }

    foreach ([
        (string) ($_SERVER['SCRIPT_NAME'] ?? ''),
        (string) ($_SERVER['REQUEST_URI'] ?? ''),
        (string) ($_SERVER['HTTP_REFERER'] ?? ''),
    ] as $path) {
        $role = portal_role_from_path($path);
        if ($role !== null) {
            return $role;
        }
    }

    return null;
}

/**
 * Convert the old single-identity session into the V38 multi-role format.
 */
function portal_ensure_session_map(): void
{
    // V41: normalise every multi-role session container before any code writes
    // to a role offset. Older releases stored some of these values as scalars,
    // which causes PHP 8+ to throw "Cannot use a scalar value as an array".
    if (!isset($_SESSION['portal_users']) || !is_array($_SESSION['portal_users'])) {
        $_SESSION['portal_users'] = [];
    }

    if (!isset($_SESSION['portal_authenticated_at']) || !is_array($_SESSION['portal_authenticated_at'])) {
        $legacyAuthenticatedAt = $_SESSION['portal_authenticated_at'] ?? null;
        $_SESSION['portal_authenticated_at'] = [];

        // If an old single-role session left a timestamp behind, preserve it
        // once we know which legacy role it belonged to below.
        if (is_int($legacyAuthenticatedAt) || (is_string($legacyAuthenticatedAt) && ctype_digit($legacyAuthenticatedAt))) {
            $GLOBALS['ERV_LEGACY_AUTHENTICATED_AT'] = (int) $legacyAuthenticatedAt;
        }
    }

    if (isset($_SESSION['portal_user']) && is_array($_SESSION['portal_user'])) {
        $legacy = $_SESSION['portal_user'];
        $legacyRole = portal_normalize_role((string) ($legacy['role'] ?? 'member'));
        if (!isset($_SESSION['portal_users'][$legacyRole])) {
            $legacy['role'] = $legacyRole;
            $_SESSION['portal_users'][$legacyRole] = $legacy;
        }

        if (!isset($_SESSION['portal_authenticated_at'][$legacyRole])) {
            $_SESSION['portal_authenticated_at'][$legacyRole] = (int) ($GLOBALS['ERV_LEGACY_AUTHENTICATED_AT'] ?? time());
        }

        unset($_SESSION['portal_user']);
    }

    // Remove malformed entries left by interrupted/older sessions instead of
    // allowing them to break role discovery later in the request.
    foreach (array_keys($_SESSION['portal_users']) as $storedRole) {
        $normalisedRole = portal_normalize_role((string) $storedRole);
        $storedUser = $_SESSION['portal_users'][$storedRole] ?? null;

        if (!is_array($storedUser)) {
            unset($_SESSION['portal_users'][$storedRole]);
            continue;
        }

        if ($normalisedRole !== $storedRole) {
            $storedUser['role'] = $normalisedRole;
            if (!isset($_SESSION['portal_users'][$normalisedRole])) {
                $_SESSION['portal_users'][$normalisedRole] = $storedUser;
            }
            unset($_SESSION['portal_users'][$storedRole]);
        }
    }

    unset($GLOBALS['ERV_LEGACY_AUTHENTICATED_AT']);
}

function portal_signed_in_roles(): array
{
    portal_ensure_session_map();
    $roles = [];
    foreach (portal_valid_roles() as $role) {
        if (isset($_SESSION['portal_users'][$role]) && is_array($_SESSION['portal_users'][$role])) {
            $roles[$role] = $_SESSION['portal_users'][$role];
        }
    }
    return $roles;
}

function portal_current_role(): ?string
{
    if (isset($GLOBALS['ERV_CURRENT_PORTAL_ROLE'])) {
        $role = portal_normalize_role((string) $GLOBALS['ERV_CURRENT_PORTAL_ROLE']);
        if (in_array($role, portal_valid_roles(), true)) {
            return $role;
        }
    }

    $requestRole = portal_request_role();
    if ($requestRole !== null) {
        return $requestRole;
    }

    $active = (string) ($_SESSION['portal_active_role'] ?? '');
    if ($active !== '') {
        $role = portal_normalize_role($active);
        if (isset(portal_signed_in_roles()[$role])) {
            return $role;
        }
    }

    $signed = portal_signed_in_roles();
    return count($signed) === 1 ? (string) array_key_first($signed) : null;
}

function portal_user(?string $preferredRole = null): ?array
{
    portal_ensure_session_map();

    $role = null;
    if ($preferredRole !== null && trim($preferredRole) !== '') {
        $role = portal_normalize_role($preferredRole);
    } else {
        $role = portal_current_role();
    }

    if ($role !== null && isset($_SESSION['portal_users'][$role]) && is_array($_SESSION['portal_users'][$role])) {
        return $_SESSION['portal_users'][$role];
    }

    $signed = portal_signed_in_roles();
    if (count($signed) === 1) {
        return reset($signed) ?: null;
    }

    return null;
}

function portal_set_user(array $user): void
{
    portal_ensure_session_map();
    $role = portal_normalize_role((string) ($user['role'] ?? 'member'));
    $user['role'] = $role;
    $_SESSION['portal_users'][$role] = $user;
    $_SESSION['portal_active_role'] = $role;
    $_SESSION['portal_authenticated_at'][$role] = time();
    $GLOBALS['ERV_CURRENT_PORTAL_ROLE'] = $role;
}

function portal_logout_role(?string $role = null): ?string
{
    portal_ensure_session_map();
    $role = $role !== null && trim($role) !== '' ? portal_normalize_role($role) : portal_current_role();
    if ($role === null || !in_array($role, portal_valid_roles(), true)) {
        return null;
    }

    if (!isset($_SESSION['portal_users'][$role])) {
        return null;
    }

    unset($_SESSION['portal_users'][$role], $_SESSION['portal_authenticated_at'][$role]);

    $remaining = portal_signed_in_roles();
    if (($_SESSION['portal_active_role'] ?? null) === $role) {
        if ($remaining) {
            $_SESSION['portal_active_role'] = (string) array_key_first($remaining);
        } else {
            unset($_SESSION['portal_active_role']);
        }
    }

    if (empty($_SESSION['portal_users'])) {
        unset($_SESSION['portal_users']);
    }
    if (empty($_SESSION['portal_authenticated_at'])) {
        unset($_SESSION['portal_authenticated_at']);
    }

    if (($GLOBALS['ERV_CURRENT_PORTAL_ROLE'] ?? null) === $role) {
        unset($GLOBALS['ERV_CURRENT_PORTAL_ROLE']);
    }

    return $role;
}

/**
 * Sign out every portal identity in the current browser session without
 * deleting unrelated flash/session data until the caller has redirected.
 */
function portal_logout_all(): array
{
    portal_ensure_session_map();
    $roles = array_keys(portal_signed_in_roles());

    unset(
        $_SESSION['portal_users'],
        $_SESSION['portal_user'],
        $_SESSION['portal_active_role'],
        $_SESSION['portal_authenticated_at']
    );

    unset($GLOBALS['ERV_CURRENT_PORTAL_ROLE']);
    return $roles;
}

function portal_logged_in(?string $role = null): bool
{
    return portal_user($role) !== null;
}

function portal_role_home(string $role): string
{
    return match (portal_normalize_role($role)) {
        'admin' => BASE_URL . '/admin/dashboard.php',
        'coach' => BASE_URL . '/coach/dashboard.php',
        'player' => BASE_URL . '/player/dashboard.php',
        default => BASE_URL . '/portal/member/dashboard.php',
    };
}

/**
 * Refresh one authenticated role identity from MySQL without affecting any
 * other role that is signed in in the same browser.
 */
function portal_refresh_user_from_database(?string $preferredRole = null): ?array
{
    $sessionRole = $preferredRole !== null && trim($preferredRole) !== ''
        ? portal_normalize_role($preferredRole)
        : portal_current_role();

    $sessionUser = portal_user($sessionRole);
    if ($sessionUser === null) {
        return null;
    }

    $sessionRole = $sessionRole ?? portal_normalize_role((string) ($sessionUser['role'] ?? 'member'));
    $userId = (int) ($sessionUser['id'] ?? 0);
    if ($userId <= 0) {
        return $sessionUser;
    }

    try {
        require_once __DIR__ . '/../config/database.php';
        $pdo = database();
        $statement = $pdo->prepare(
            'SELECT id, first_name, last_name, email, username, role, member_number,
                    membership_type, team, position, secondary_position, shirt_number,
                    registration_status, account_status
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $fresh = $statement->fetch();

        if (!$fresh) {
            unset($_SESSION['portal_users'][$sessionRole], $_SESSION['portal_authenticated_at'][$sessionRole]);
            return null;
        }

        $freshRole = portal_normalize_role((string) ($fresh['role'] ?? 'member'));
        $fresh['role'] = $freshRole;

        if ($freshRole !== $sessionRole) {
            unset($_SESSION['portal_users'][$sessionRole], $_SESSION['portal_authenticated_at'][$sessionRole]);
        }
        $_SESSION['portal_users'][$freshRole] = $fresh;
        $_SESSION['portal_authenticated_at'][$freshRole] = $_SESSION['portal_authenticated_at'][$freshRole] ?? time();
        $GLOBALS['ERV_CURRENT_PORTAL_ROLE'] = $freshRole;

        return $fresh;
    } catch (Throwable $exception) {
        error_log('[Portal Session Refresh] ' . $exception->getMessage());
        $sessionUser['role'] = portal_normalize_role((string) ($sessionUser['role'] ?? 'member'));
        $_SESSION['portal_users'][$sessionRole] = $sessionUser;
        $GLOBALS['ERV_CURRENT_PORTAL_ROLE'] = $sessionRole;
        return $sessionUser;
    }
}

function portal_require_auth(?array $allowedRoles = null): void
{
    security_private_response();
    portal_ensure_session_map();

    $allowedRoles = $allowedRoles === null
        ? portal_valid_roles()
        : array_values(array_unique(array_map('portal_normalize_role', $allowedRoles)));

    $requestRole = portal_request_role();
    $signed = portal_signed_in_roles();
    $role = null;

    if ($requestRole !== null && in_array($requestRole, $allowedRoles, true) && isset($signed[$requestRole])) {
        $role = $requestRole;
    } elseif (count($allowedRoles) === 1 && isset($signed[$allowedRoles[0]])) {
        $role = $allowedRoles[0];
    } else {
        $active = portal_normalize_role((string) ($_SESSION['portal_active_role'] ?? ''));
        if (in_array($active, $allowedRoles, true) && isset($signed[$active])) {
            $role = $active;
        } else {
            foreach ($allowedRoles as $candidate) {
                if (isset($signed[$candidate])) {
                    $role = $candidate;
                    break;
                }
            }
        }
    }

    if ($role === null) {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $checkinPrefix = BASE_URL . '/attendance/check-in.php';
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && str_starts_with($requestUri, $checkinPrefix) && isset($_GET['token'])) {
            $_SESSION['portal_after_login'] = $requestUri;
        }
        $_SESSION['login_notice'] = 'Please log in with an approved club account to continue.';
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    $GLOBALS['ERV_CURRENT_PORTAL_ROLE'] = $role;
    $user = portal_refresh_user_from_database($role);

    if ($user === null) {
        $_SESSION['login_notice'] = 'Please log in with an approved club account to continue.';
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    $currentRole = portal_normalize_role((string) ($user['role'] ?? 'member'));

    if (($user['account_status'] ?? 'active') !== 'active') {
        portal_logout_role($currentRole);
        $_SESSION['login_error'] = 'This account is not currently active. Contact the club administrator.';
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    if (!in_array($currentRole, $allowedRoles, true)) {
        $_SESSION['portal_notice'] = 'Your account does not have permission to open that area. You have been returned to your ' . ucfirst($currentRole) . ' Portal.';
        header('Location: ' . portal_role_home($currentRole));
        exit;
    }

    $GLOBALS['ERV_CURRENT_PORTAL_ROLE'] = $currentRole;
}

function portal_flash(string $key): ?string
{
    $value = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);
    return is_string($value) ? $value : null;
}

function portal_initials(array $user): string
{
    $first = trim((string) ($user['first_name'] ?? 'M'));
    $last = trim((string) ($user['last_name'] ?? ''));
    return strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
}
