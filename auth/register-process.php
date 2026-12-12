<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/account-registration.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/join.php');
    exit;
}

function join_value(string $key, int $maxLength = 5000): string
{
    return substr(trim((string)($_POST[$key] ?? '')), 0, $maxLength);
}

function join_fail(string $message): never
{
    $_SESSION['join_error'] = $message;
    $old = $_POST;
    unset($old['password'], $old['password_confirm'], $old['csrf_token']);
    $_SESSION['join_old'] = $old;
    header('Location: ' . BASE_URL . '/join.php#membership-application');
    exit;
}

if (!csrf_verify((string)($_POST['csrf_token'] ?? ''))) {
    join_fail('Your application session expired. Please review the form and submit it again.');
}

$membershipType = join_value('membership_type', 40);
$firstName = join_value('first_name', 80);
$lastName = join_value('last_name', 80);
$dateOfBirth = join_value('date_of_birth', 10);
$residentialArea = join_value('residential_area', 120);
$phone = join_value('phone', 40);
$email = strtolower(join_value('email', 190));
$preferredContact = join_value('preferred_contact', 20);
$password = (string)($_POST['password'] ?? '');
$passwordConfirm = (string)($_POST['password_confirm'] ?? '');
$playerCategory = join_value('player_category', 20);
$preferredPosition = join_value('preferred_position', 80);
$secondaryPosition = join_value('secondary_position', 80);
$jerseyRaw = join_value('jersey_number', 3);
$jerseyNumber = ctype_digit($jerseyRaw) ? (int)$jerseyRaw : 0;
$playingExperience = join_value('playing_experience', 80);
$playerAvailability = join_value('player_availability', 80);
$footballBackground = join_value('football_background', 4000);
$memberInterest = join_value('member_interest', 100);
$memberSkills = join_value('member_skills', 4000);
$emergencyName = join_value('emergency_name', 160);
$emergencyRelationship = join_value('emergency_relationship', 100);
$emergencyPhone = join_value('emergency_phone', 40);

$allowedMemberships = ['active_player', 'non_playing_member'];
$allowedContact = ['phone', 'whatsapp', 'email'];
$allowedPlayerCategories = ['youth', 'veteran'];
$allowedPositions = ['GK','CB','LB','RB','LWB','RWB','CDM','CM','CAM','LM','RM','LW','RW','CF','ST'];

if (!in_array($membershipType, $allowedMemberships, true)) {
    join_fail('Choose a valid membership pathway before submitting your application.');
}
if ($firstName === '' || $lastName === '' || $residentialArea === '' || $phone === '' || $emergencyName === '' || $emergencyRelationship === '' || $emergencyPhone === '') {
    join_fail('Please complete all required personal, contact and emergency-contact fields.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    join_fail('Enter a valid email address.');
}

$date = DateTimeImmutable::createFromFormat('Y-m-d', $dateOfBirth);
if (!$date || $date->format('Y-m-d') !== $dateOfBirth || $date > new DateTimeImmutable('today')) {
    join_fail('Enter a valid date of birth.');
}
if (!in_array($preferredContact, $allowedContact, true)) {
    join_fail('Choose a valid preferred contact method.');
}

$passwordError = account_password_error($password, $passwordConfirm);
if ($passwordError !== null) {
    join_fail($passwordError);
}

if ($membershipType === 'active_player' && !in_array($playerCategory, $allowedPlayerCategories, true)) {
    join_fail('Active Player applications must choose either Youth or Veteran as the player category.');
}
if ($membershipType === 'active_player' && (!in_array($preferredPosition, $allowedPositions, true) || $playingExperience === '' || $playerAvailability === '')) {
    join_fail('Active Player applications must include a valid playing position, playing experience and current availability.');
}
if ($membershipType === 'active_player' && $secondaryPosition !== '' && !in_array($secondaryPosition, $allowedPositions, true)) {
    join_fail('Choose a valid secondary playing position or leave it blank.');
}
if ($membershipType === 'active_player' && $secondaryPosition !== '' && $secondaryPosition === $preferredPosition) {
    join_fail('Your secondary position must be different from your primary position.');
}
if ($membershipType === 'active_player' && ($jerseyNumber < 1 || $jerseyNumber > 99)) {
    join_fail('Active Players must choose a jersey number from 1 to 99.');
}
if ($membershipType === 'non_playing_member' && $memberInterest === '') {
    join_fail('Club Member applications must include an area of interest.');
}

$accountData = [
    'membership_type' => $membershipType,
    'first_name' => $firstName,
    'last_name' => $lastName,
    'email' => $email,
    'phone' => $phone,
    'password' => $password,
    'player_category' => $playerCategory,
    'preferred_position' => $preferredPosition,
    'secondary_position' => $secondaryPosition,
    'jersey_number' => $jerseyNumber,
];

try {
    $pdo = database();
    $pdo->beginTransaction();

    $existingUserStatement = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1 FOR UPDATE');
    $existingUserStatement->execute(['email' => $email]);
    $existingUser = $existingUserStatement->fetch() ?: null;

    if ($existingUser && ($existingUser['account_status'] ?? '') === 'active') {
        throw new RuntimeException('An active portal account already exists for this email address. Use the Login page instead.');
    }

    $existingApplicationStatement = $pdo->prepare(
        "SELECT * FROM membership_applications
         WHERE email = :email AND status IN ('pending','approved')
         ORDER BY id DESC LIMIT 1 FOR UPDATE"
    );
    $existingApplicationStatement->execute(['email' => $email]);
    $application = $existingApplicationStatement->fetch() ?: null;

    if ($application && !account_identity_matches_application($application, $lastName, $dateOfBirth, $phone)) {
        throw new RuntimeException('A membership application already exists for this email address. Contact club administration if this is your email.');
    }

    if ($application && ($application['status'] ?? '') === 'pending' && $existingUser && trim((string)($existingUser['password_hash'] ?? '')) !== '') {
        throw new RuntimeException('Your account and membership application are already waiting for club approval. Keep the password you created and sign in after approval.');
    }

    // Legacy approved applications may not have a password because older
    // versions created passwords through activation links. Let the approved
    // member create a password here without changing the membership details
    // that were already approved by the administrator.
    if ($application && ($application['status'] ?? '') === 'approved') {
        $approvedAccountData = [
            'membership_type' => (string)$application['membership_type'],
            'first_name' => (string)$application['first_name'],
            'last_name' => (string)$application['last_name'],
            'email' => (string)$application['email'],
            'phone' => (string)($application['phone'] ?? ''),
            'password' => $password,
            'player_category' => (string)($application['player_category'] ?? ''),
            'preferred_position' => (string)($application['preferred_position'] ?? ''),
            'secondary_position' => (string)($application['secondary_position'] ?? ''),
            'jersey_number' => (int)($application['jersey_number'] ?? 0),
        ];

        $portalUserId = account_save_pending_user($pdo, $approvedAccountData, $existingUser);
        $pdo->prepare("UPDATE users SET account_status='active' WHERE id=:id")
            ->execute(['id' => $portalUserId]);
        $pdo->prepare('UPDATE membership_applications SET portal_user_id=:portal_user_id WHERE id=:id')
            ->execute(['portal_user_id' => $portalUserId, 'id' => (int)$application['id']]);
        $pdo->commit();

        $_SESSION['login_notice'] = 'Your password has been created. Your membership is already approved, so you can sign in now.';
        $_SESSION['login_identifier'] = $email;
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    if ($membershipType === 'active_player') {
        $teamName = account_team_for_player_category($membershipType, $playerCategory);
        $numberInUse = $pdo->prepare(
            "SELECT id FROM users
             WHERE role='player' AND account_status IN ('pending','active')
               AND LOWER(COALESCE(team,'')) = LOWER(:team)
               AND shirt_number = :jersey
               AND email <> :email
             LIMIT 1"
        );
        $numberInUse->execute(['team' => $teamName, 'jersey' => $jerseyNumber, 'email' => $email]);
        if ($numberInUse->fetch()) {
            throw new RuntimeException('Jersey number ' . $jerseyNumber . ' is already in use in the ' . ($playerCategory === 'youth' ? 'Youth' : 'Veteran') . ' category. Please choose another number.');
        }

        $pendingNumber = $pdo->prepare(
            "SELECT id FROM membership_applications
             WHERE membership_type='active_player' AND status IN ('pending','approved')
               AND player_category=:category AND jersey_number=:jersey AND email<>:email
             LIMIT 1"
        );
        $pendingNumber->execute(['category' => $playerCategory, 'jersey' => $jerseyNumber, 'email' => $email]);
        if ($pendingNumber->fetch()) {
            throw new RuntimeException('Jersey number ' . $jerseyNumber . ' has already been selected by another applicant. Please choose another number.');
        }
    }

    $portalUserId = account_save_pending_user($pdo, $accountData, $existingUser);

    if ($application) {
        $updateApplication = $pdo->prepare(
            'UPDATE membership_applications SET
                membership_type=:membership_type, first_name=:first_name, last_name=:last_name,
                date_of_birth=:date_of_birth, residential_area=:residential_area, phone=:phone,
                preferred_contact=:preferred_contact, player_category=:player_category,
                preferred_position=:preferred_position, secondary_position=:secondary_position,
                jersey_number=:jersey_number, playing_experience=:playing_experience,
                player_availability=:player_availability, football_background=:football_background,
                member_interest=:member_interest, member_skills=:member_skills,
                emergency_name=:emergency_name, emergency_relationship=:emergency_relationship,
                emergency_phone=:emergency_phone, portal_user_id=:portal_user_id, updated_at=NOW()
             WHERE id=:id'
        );
        $updateApplication->execute([
            'membership_type' => $membershipType,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => $dateOfBirth,
            'residential_area' => $residentialArea,
            'phone' => $phone,
            'preferred_contact' => $preferredContact,
            'player_category' => $membershipType === 'active_player' ? $playerCategory : null,
            'preferred_position' => $membershipType === 'active_player' ? $preferredPosition : null,
            'secondary_position' => $membershipType === 'active_player' && $secondaryPosition !== '' ? $secondaryPosition : null,
            'jersey_number' => $membershipType === 'active_player' ? $jerseyNumber : null,
            'playing_experience' => $membershipType === 'active_player' ? $playingExperience : null,
            'player_availability' => $membershipType === 'active_player' ? $playerAvailability : null,
            'football_background' => $membershipType === 'active_player' && $footballBackground !== '' ? $footballBackground : null,
            'member_interest' => $membershipType === 'non_playing_member' ? $memberInterest : null,
            'member_skills' => $membershipType === 'non_playing_member' && $memberSkills !== '' ? $memberSkills : null,
            'emergency_name' => $emergencyName,
            'emergency_relationship' => $emergencyRelationship,
            'emergency_phone' => $emergencyPhone,
            'portal_user_id' => $portalUserId,
            'id' => (int)$application['id'],
        ]);

        $pdo->commit();
        $_SESSION['join_success'] = 'Your application and portal password have been saved. Your account is waiting for club approval. Once approved, sign in with this email and password.';
        header('Location: ' . BASE_URL . '/join.php#membership-application');
        exit;
    }

    $insertApplication = $pdo->prepare(
        'INSERT INTO membership_applications (
            membership_type, first_name, last_name, date_of_birth, residential_area,
            phone, email, preferred_contact, player_category, preferred_position,
            secondary_position, jersey_number, playing_experience, player_availability,
            football_background, member_interest, member_skills, emergency_name,
            emergency_relationship, emergency_phone, portal_user_id
        ) VALUES (
            :membership_type, :first_name, :last_name, :date_of_birth, :residential_area,
            :phone, :email, :preferred_contact, :player_category, :preferred_position,
            :secondary_position, :jersey_number, :playing_experience, :player_availability,
            :football_background, :member_interest, :member_skills, :emergency_name,
            :emergency_relationship, :emergency_phone, :portal_user_id
        )'
    );
    $insertApplication->execute([
        'membership_type' => $membershipType,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'date_of_birth' => $dateOfBirth,
        'residential_area' => $residentialArea,
        'phone' => $phone,
        'email' => $email,
        'preferred_contact' => $preferredContact,
        'player_category' => $membershipType === 'active_player' ? $playerCategory : null,
        'preferred_position' => $membershipType === 'active_player' ? $preferredPosition : null,
        'secondary_position' => $membershipType === 'active_player' && $secondaryPosition !== '' ? $secondaryPosition : null,
        'jersey_number' => $membershipType === 'active_player' ? $jerseyNumber : null,
        'playing_experience' => $membershipType === 'active_player' ? $playingExperience : null,
        'player_availability' => $membershipType === 'active_player' ? $playerAvailability : null,
        'football_background' => $membershipType === 'active_player' && $footballBackground !== '' ? $footballBackground : null,
        'member_interest' => $membershipType === 'non_playing_member' ? $memberInterest : null,
        'member_skills' => $membershipType === 'non_playing_member' && $memberSkills !== '' ? $memberSkills : null,
        'emergency_name' => $emergencyName,
        'emergency_relationship' => $emergencyRelationship,
        'emergency_phone' => $emergencyPhone,
        'portal_user_id' => $portalUserId,
    ]);

    $pdo->commit();
    $_SESSION['join_success'] = 'Account created and membership application submitted. Your portal access will unlock after club approval. Keep the password you chose—you will use it to sign in.';
    header('Location: ' . BASE_URL . '/join.php#membership-application');
    exit;
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Membership Application] ' . $exception->getMessage());

    $safeMessage = $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'The membership database is not available right now. Please try again after the club portal database has been configured.';
    join_fail($safeMessage);
}
