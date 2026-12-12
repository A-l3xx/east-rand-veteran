<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

/**
 * Store a consistent login failure and return to the sign-in page.
 * Keeping this in one place prevents authentication branches from drifting.
 */
function portal_login_fail(string $message, string $identifier = '', bool $databaseIssue = false): never
{
    $_SESSION['login_error'] = $message;
    if ($identifier !== '') {
        $_SESSION['login_identifier'] = $identifier;
    }
    if ($databaseIssue) {
        $_SESSION['login_database_issue'] = true;
    } else {
        unset($_SESSION['login_database_issue']);
    }

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$identifier = strtolower(trim((string) ($_POST['identifier'] ?? $_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$token = (string) ($_POST['csrf_token'] ?? '');

if (!csrf_verify($token)) {
    portal_login_fail('Your session expired. Please try logging in again.', $identifier);
}

if ($identifier === '' || $password === '') {
    portal_login_fail('Enter your username or email address and password.', $identifier);
}

try {
    $pdo = database();
    $rate = security_login_rate_status($pdo, $identifier);
    if (!empty($rate['blocked'])) {
        portal_login_fail('Too many unsuccessful sign-in attempts. Please wait 15 minutes and try again.', $identifier);
    }

    $statement = $pdo->prepare(
        'SELECT id, first_name, last_name, email, username, password_hash, role, member_number, membership_type, team, position, secondary_position, shirt_number, account_status
         FROM users
         WHERE LOWER(email) = :email_identifier OR LOWER(username) = :username_identifier
         LIMIT 1'
    );
    $statement->execute([
        'email_identifier' => $identifier,
        'username_identifier' => $identifier,
    ]);
    $user = $statement->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        security_record_login_attempt($pdo, $identifier, false);
        portal_login_fail('The username/email or password is incorrect.', $identifier);
    }

    security_record_login_attempt($pdo, $identifier, true);
    if (security_password_needs_rehash((string)$user['password_hash'])) {
        $newHash = security_password_hash($password);
        $rehash = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $rehash->execute(['password_hash' => $newHash, 'id' => $user['id']]);
    }

    if (($user['account_status'] ?? '') !== 'active') {
        portal_login_fail('Your account is waiting for club approval. You can sign in as soon as your membership application is approved.', $identifier);
    }

    session_regenerate_id(true);

    unset($user['password_hash']);
    $user['role'] = portal_normalize_role((string) ($user['role'] ?? 'member'));

    // V38: keep one authenticated identity per portal role so Admin, Coach,
    // Player and Member accounts can stay signed in at the same time in one
    // browser. Logging in again only replaces the identity for that role.
    portal_set_user($user);

    $update = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $update->execute(['id' => $user['id']]);

    $afterLogin = (string) ($_SESSION['portal_after_login'] ?? '');
    unset($_SESSION['portal_after_login']);
    $checkinPrefix = BASE_URL . '/attendance/check-in.php';
    if (in_array((string)$user['role'], ['member','player'], true) && str_starts_with($afterLogin, $checkinPrefix)) {
        header('Location: ' . $afterLogin);
        exit;
    }

    header('Location: ' . portal_role_home((string) $user['role']));
    exit;
} catch (Throwable $exception) {
    error_log('[Portal Login] ' . $exception->getMessage());
    portal_login_fail(
        APP_ENV === 'development'
            ? $exception->getMessage()
            : 'The secure member portal is temporarily unavailable. Please try again later.',
        $identifier,
        $exception instanceof PDOException
    );
}
