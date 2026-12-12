<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';

/**
 * Shared account-registration rules.
 *
 * New members choose their password during Join. The account is created in a
 * pending state immediately and becomes usable only after an administrator
 * approves the membership application.
 */
function account_password_error(string $password, string $confirmPassword): ?string
{
    if ($password !== $confirmPassword) {
        return 'The passwords do not match.';
    }

    $length = strlen($password);
    if ($length < 12) {
        return 'Choose a password with at least 12 characters.';
    }

    if ($length > 72) {
        return 'Choose a password shorter than 73 characters.';
    }

    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Use at least one letter and one number in your password.';
    }

    return null;
}

function account_role_for_membership(string $membershipType): string
{
    return $membershipType === 'active_player' ? 'player' : 'member';
}

function account_team_for_player_category(string $membershipType, string $playerCategory): ?string
{
    if ($membershipType !== 'active_player') {
        return null;
    }

    return $playerCategory === 'youth' ? 'Youth Team' : 'Veteran Team';
}

function account_identity_matches_application(array $application, string $lastName, string $dateOfBirth, string $phone): bool
{
    $normalizePhone = static fn(string $value): string => preg_replace('/\D+/', '', $value) ?? '';

    return strcasecmp(trim((string)($application['last_name'] ?? '')), trim($lastName)) === 0
        && (string)($application['date_of_birth'] ?? '') === $dateOfBirth
        && $normalizePhone((string)($application['phone'] ?? '')) === $normalizePhone($phone);
}

/**
 * Create or update the pending portal account that belongs to an application.
 * Returns the user id. Existing active accounts are never overwritten.
 */
function account_save_pending_user(PDO $pdo, array $data, ?array $existingUser = null): int
{
    $role = account_role_for_membership((string)$data['membership_type']);
    $team = account_team_for_player_category((string)$data['membership_type'], (string)($data['player_category'] ?? ''));
    $passwordHash = security_password_hash((string)$data['password']);

    if (!$existingUser) {
        $insert = $pdo->prepare(
            "INSERT INTO users (
                first_name, last_name, email, phone, password_hash, role, membership_type,
                team, position, secondary_position, shirt_number, account_status
             ) VALUES (
                :first_name, :last_name, :email, :phone, :password_hash, :role, :membership_type,
                :team, :position, :secondary_position, :shirt_number, 'pending'
             )"
        );
        $insert->execute([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'password_hash' => $passwordHash,
            'role' => $role,
            'membership_type' => $data['membership_type'],
            'team' => $team,
            'position' => $role === 'player' ? ($data['preferred_position'] ?: null) : null,
            'secondary_position' => $role === 'player' ? ($data['secondary_position'] ?: null) : null,
            'shirt_number' => $role === 'player' ? (int)$data['jersey_number'] : null,
        ]);

        $userId = (int)$pdo->lastInsertId();
        $memberNumber = sprintf('ERV-%s-%05d', date('Y'), $userId);
        $pdo->prepare('UPDATE users SET member_number = :member_number WHERE id = :id')
            ->execute(['member_number' => $memberNumber, 'id' => $userId]);

        return $userId;
    }

    $existingStatus = (string)($existingUser['account_status'] ?? '');
    if ($existingStatus !== 'pending') {
        throw new RuntimeException($existingStatus === 'active'
            ? 'An active portal account already exists for this email address. Sign in instead.'
            : 'This email belongs to an existing portal account. Contact club administration for help.');
    }

    $userId = (int)$existingUser['id'];
    $update = $pdo->prepare(
        "UPDATE users SET
            first_name = :first_name,
            last_name = :last_name,
            phone = :phone,
            password_hash = :password_hash,
            role = :role,
            membership_type = :membership_type,
            team = :team,
            position = :position,
            secondary_position = :secondary_position,
            shirt_number = :shirt_number
         WHERE id = :id"
    );
    $update->execute([
        'first_name' => $data['first_name'],
        'last_name' => $data['last_name'],
        'phone' => $data['phone'] ?: null,
        'password_hash' => $passwordHash,
        'role' => $role,
        'membership_type' => $data['membership_type'],
        'team' => $team,
        'position' => $role === 'player' ? ($data['preferred_position'] ?: null) : null,
        'secondary_position' => $role === 'player' ? ($data['secondary_position'] ?: null) : null,
        'shirt_number' => $role === 'player' ? (int)$data['jersey_number'] : null,
        'id' => $userId,
    ]);

    return $userId;
}
