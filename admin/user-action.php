<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

portal_require_auth(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['portal_notice'] = 'Your secure form session expired. Please try the action again.';
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$action = (string) ($_POST['action'] ?? '');
$applicationId = filter_var($_POST['application_id'] ?? null, FILTER_VALIDATE_INT);
$userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
$admin = portal_user() ?? [];
$adminId = (int) ($admin['id'] ?? 0);

function admin_users_redirect(): never
{
    $returnProfile = (string)($_POST['return_to_profile'] ?? '') === '1';
    $returnUserId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($returnProfile && $returnUserId) {
        header('Location: ' . BASE_URL . '/admin/user.php?id=' . (int)$returnUserId);
        exit;
    }
    header('Location: ' . BASE_URL . '/admin/users.php#member-register');
    exit;
}



try {
    $pdo = database();

    if ($action === 'approve') {
        if (!$applicationId) {
            throw new RuntimeException('Invalid application selected.');
        }

        $reviewNote = trim(substr((string) ($_POST['review_note'] ?? ''), 0, 2000));
        $pdo->beginTransaction();

        $select = $pdo->prepare('SELECT * FROM membership_applications WHERE id = :id FOR UPDATE');
        $select->execute(['id' => $applicationId]);
        $application = $select->fetch();

        if (!$application || ($application['status'] ?? '') !== 'pending') {
            throw new RuntimeException('This application is no longer awaiting review.');
        }

        $role = (($application['membership_type'] ?? '') === 'active_player') ? 'player' : 'member';
        $playerCategory = (string)($application['player_category'] ?? '');
        if ($role === 'player' && !in_array($playerCategory, ['youth', 'veteran'], true)) {
            throw new RuntimeException('This Active Player application does not include a Youth/Veteran category. Ask the applicant to submit the updated membership form before approval.');
        }
        $playerTeam = $role === 'player' ? ($playerCategory === 'youth' ? 'Youth Team' : 'Veteran Team') : null;
        $jerseyNumber = $role === 'player' ? (int)($application['jersey_number'] ?? 0) : 0;
        if ($role === 'player' && ($jerseyNumber < 1 || $jerseyNumber > 99)) {
            throw new RuntimeException('This Active Player application does not include a valid jersey number. Ask the applicant to update the membership form before approval.');
        }
        if ($role === 'player') {
            $numberCheck = $pdo->prepare("SELECT id FROM users WHERE role='player' AND account_status IN ('pending','active') AND LOWER(COALESCE(team,''))=LOWER(:team) AND shirt_number=:jersey AND email<>:email LIMIT 1");
            $numberCheck->execute(['team'=>$playerTeam,'jersey'=>$jerseyNumber,'email'=>$application['email']]);
            if ($numberCheck->fetch()) {
                throw new RuntimeException('Jersey number ' . $jerseyNumber . ' is already in use in the selected player category. Ask the applicant to choose another number.');
            }
        }

        $findUser = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1 FOR UPDATE');
        $findUser->execute(['email' => $application['email']]);
        $user = $findUser->fetch();

        if (!$user) {
            $insertUser = $pdo->prepare(
                'INSERT INTO users (first_name, last_name, email, phone, password_hash, role, membership_type, team, position, secondary_position, shirt_number, account_status)
                 VALUES (:first_name, :last_name, :email, :phone, NULL, :role, :membership_type, :team, :position, :secondary_position, :shirt_number, \'pending\')'
            );
            $insertUser->execute([
                'first_name' => $application['first_name'],
                'last_name' => $application['last_name'],
                'email' => $application['email'],
                'phone' => $application['phone'] ?? null,
                'role' => $role,
                'membership_type' => $application['membership_type'],
                'team' => $playerTeam,
                'position' => $role === 'player' ? ($application['preferred_position'] ?: null) : null,
                'secondary_position' => $role === 'player' ? ($application['secondary_position'] ?: null) : null,
                'shirt_number' => $role === 'player' ? $jerseyNumber : null,
            ]);
            $portalUserId = (int) $pdo->lastInsertId();
            $memberNumber = sprintf('ERV-%s-%05d', date('Y'), $portalUserId);
            $pdo->prepare('UPDATE users SET member_number = :member_number WHERE id = :id')
                ->execute(['member_number' => $memberNumber, 'id' => $portalUserId]);
            $accountStatus = 'pending';
            $hasPassword = false;
        } else {
            $portalUserId = (int) $user['id'];
            $accountStatus = (string) $user['account_status'];
            $hasPassword = trim((string)($user['password_hash'] ?? '')) !== '';

            if ($accountStatus !== 'active') {
                $pdo->prepare(
                    'UPDATE users SET first_name = :first_name, last_name = :last_name, phone = :phone, role = :role,
                     membership_type = :membership_type, team = :team, position = :position, secondary_position = :secondary_position, shirt_number = :shirt_number WHERE id = :id'
                )->execute([
                    'first_name' => $application['first_name'],
                    'last_name' => $application['last_name'],
                    'phone' => $application['phone'] ?? null,
                    'role' => $role,
                    'membership_type' => $application['membership_type'],
                    'team' => $playerTeam,
                    'position' => $role === 'player' ? ($application['preferred_position'] ?: null) : null,
                    'secondary_position' => $role === 'player' ? ($application['secondary_position'] ?: null) : null,
                    'shirt_number' => $role === 'player' ? $jerseyNumber : null,
                    'id' => $portalUserId,
                ]);
            }
        }

        $pdo->prepare(
            'UPDATE membership_applications
             SET status = \'approved\', review_note = :review_note, reviewed_by = :reviewed_by,
                 reviewed_at = NOW(), portal_user_id = :portal_user_id
             WHERE id = :id'
        )->execute([
            'review_note' => $reviewNote !== '' ? $reviewNote : null,
            'reviewed_by' => $adminId ?: null,
            'portal_user_id' => $portalUserId,
            'id' => $applicationId,
        ]);

        if ($accountStatus !== 'active' && $hasPassword) {
            $pdo->prepare("UPDATE users SET account_status = 'active' WHERE id = :id")
                ->execute(['id' => $portalUserId]);
            $accountStatus = 'active';
        }

        $pdo->commit();

        $_SESSION['portal_notice'] = $accountStatus === 'active'
            ? 'Application approved. The member can sign in immediately with the email and password they created when joining.'
            : 'Application approved, but this legacy account has no password yet. Ask the member to open Join, use the same membership details, and create their password.';
        admin_users_redirect();
    }

    if ($action === 'reject') {
        if (!$applicationId) {
            throw new RuntimeException('Invalid application selected.');
        }
        $reviewNote = trim(substr((string) ($_POST['review_note'] ?? ''), 0, 2000));
        if ($reviewNote === '') {
            throw new RuntimeException('Add a short review note before rejecting an application.');
        }

        $pendingAccount = $pdo->prepare("SELECT portal_user_id FROM membership_applications WHERE id = :id AND status = 'pending' LIMIT 1");
        $pendingAccount->execute(['id' => $applicationId]);
        $pendingAccountId = (int)($pendingAccount->fetchColumn() ?: 0);

        $statement = $pdo->prepare(
            "UPDATE membership_applications
             SET status = 'rejected', review_note = :review_note, reviewed_by = :reviewed_by, reviewed_at = NOW()
             WHERE id = :id AND status = 'pending'"
        );
        $statement->execute([
            'review_note' => $reviewNote,
            'reviewed_by' => $adminId ?: null,
            'id' => $applicationId,
        ]);

        if ($statement->rowCount() > 0 && $pendingAccountId > 0) {
            $pdo->prepare("DELETE FROM users WHERE id = :id AND account_status = 'pending'")
                ->execute(['id' => $pendingAccountId]);
        }

        $_SESSION['portal_notice'] = $statement->rowCount() > 0
            ? 'Application rejected. The pending portal account was removed so the person can apply again later.'
            : 'That application was already reviewed.';
        admin_users_redirect();
    }

    if ($action === 'set_registration_status') {
        if (!$userId) {
            throw new RuntimeException('Invalid member selected.');
        }

        $registrationStatus = (string)($_POST['registration_status'] ?? '');
        if (!in_array($registrationStatus, ['registered', 'not_registered'], true)) {
            throw new RuntimeException('Choose a valid registration status.');
        }

        $member = $pdo->prepare('SELECT id, first_name, last_name, membership_type, role FROM users WHERE id = :id LIMIT 1');
        $member->execute(['id' => $userId]);
        $memberRow = $member->fetch();
        if (!$memberRow) {
            throw new RuntimeException('The selected user account no longer exists.');
        }
        if (!in_array((string)($memberRow['membership_type'] ?? ''), ['active_player', 'non_playing_member'], true)) {
            throw new RuntimeException('Registration confirmation only applies to Active Players and Club Members.');
        }

        $statement = $pdo->prepare(
            'UPDATE users SET registration_status = :registration_status, registration_checked_by = :checked_by, registration_checked_at = NOW() WHERE id = :id'
        );
        $statement->execute([
            'registration_status' => $registrationStatus,
            'checked_by' => $adminId ?: null,
            'id' => $userId,
        ]);

        $name = trim((string)$memberRow['first_name'] . ' ' . (string)$memberRow['last_name']);
        $_SESSION['portal_notice'] = $registrationStatus === 'registered'
            ? $name . ' has been confirmed as a registered club member.'
            : $name . ' has been marked as not registered.';
        admin_users_redirect();
    }

    if ($action === 'change_role') {
        if (!$userId) {
            throw new RuntimeException('Invalid account selected.');
        }

        if ($userId === $adminId) {
            throw new RuntimeException('For safety, you cannot change your own administrator role while signed in.');
        }

        $newRole = portal_normalize_role((string) ($_POST['role'] ?? 'member'));
        if (!in_array($newRole, ['member', 'player', 'coach', 'admin'], true)) {
            throw new RuntimeException('Choose a valid portal role.');
        }

        $membershipType = match ($newRole) {
            'player' => 'active_player',
            'coach' => 'Coach',
            'admin' => 'Administrator',
            default => 'non_playing_member',
        };

        $statement = $pdo->prepare(
            "UPDATE users
             SET role = :role, membership_type = :membership_type,
                 registration_status = CASE WHEN :is_member = 1 THEN 'pending_confirmation' ELSE 'not_registered' END,
                 registration_checked_by = NULL, registration_checked_at = NULL
             WHERE id = :id"
        );
        $statement->execute([
            'role' => $newRole,
            'membership_type' => $membershipType,
            'is_member' => in_array($newRole, ['member','player'], true) ? 1 : 0,
            'id' => $userId,
        ]);

        $_SESSION['portal_notice'] = 'Portal role updated to ' . ucfirst($newRole) . '. The user will be routed to the correct portal on their next request/login.';
        admin_users_redirect();
    }

    if ($action === 'update_user_details') {
        if (!$userId) {
            throw new RuntimeException('Invalid account selected.');
        }

        $firstName = trim(substr((string)($_POST['first_name'] ?? ''), 0, 80));
        $lastName = trim(substr((string)($_POST['last_name'] ?? ''), 0, 80));
        $email = strtolower(trim(substr((string)($_POST['email'] ?? ''), 0, 190)));
        $phone = trim(substr((string)($_POST['phone'] ?? ''), 0, 40));
        $username = trim(substr((string)($_POST['username'] ?? ''), 0, 80));

        if ($firstName === '' || $lastName === '') {
            throw new RuntimeException('First name and last name are required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid email address.');
        }

        $duplicate = $pdo->prepare("SELECT id FROM users WHERE (email = :email OR username = :username) AND id <> :id LIMIT 1");
        $duplicate->execute(['email' => $email, 'username' => $username !== '' ? $username : null, 'id' => $userId]);
        if ($duplicate->fetch()) {
            throw new RuntimeException('That email address or username is already used by another account.');
        }

        $statement = $pdo->prepare(
            'UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, username = :username WHERE id = :id'
        );
        $statement->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'username' => $username !== '' ? $username : null,
            'id' => $userId,
        ]);

        $_SESSION['portal_notice'] = 'Account details updated successfully.';
        header('Location: ' . BASE_URL . '/admin/user.php?id=' . $userId);
        exit;
    }

    if ($action === 'suspend' || $action === 'reactivate') {
        if (!$userId) {
            throw new RuntimeException('Invalid account selected.');
        }
        if ($userId === $adminId) {
            throw new RuntimeException('You cannot suspend your own administrator account from this page.');
        }
        $newStatus = $action === 'suspend' ? 'suspended' : 'active';
        $pdo->prepare('UPDATE users SET account_status = :status WHERE id = :id')
            ->execute(['status' => $newStatus, 'id' => $userId]);
        $_SESSION['portal_notice'] = $action === 'suspend' ? 'Portal account suspended.' : 'Portal account reactivated.';
        admin_users_redirect();
    }

    throw new RuntimeException('Unsupported account action.');
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Admin User Action] ' . $exception->getMessage());
    $_SESSION['portal_notice'] = $exception->getMessage();
    admin_users_redirect();
}
