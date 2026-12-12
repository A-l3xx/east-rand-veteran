<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/attendance.php';

portal_require_auth(['admin', 'coach', 'member', 'player']);

function attendance_redirect_for_role(string $role, string $fallback = ''): never
{
    if ($fallback !== '' && str_starts_with($fallback, BASE_URL . '/')) {
        header('Location: ' . $fallback);
        exit;
    }
    $target = match ($role) {
        'admin' => BASE_URL . '/admin/attendance.php',
        'coach' => BASE_URL . '/coach/attendance.php',
        'player' => BASE_URL . '/player/attendance.php',
        default => BASE_URL . '/portal/member/attendance.php',
    };
    header('Location: ' . $target);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    attendance_redirect_for_role((string) (portal_user()['role'] ?? 'member'));
}

$user = portal_user() ?? [];
$role = (string) ($user['role'] ?? 'member');
$actorId = (int) ($user['id'] ?? 0);
$returnTo = (string) ($_POST['return_to'] ?? '');

if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['portal_notice'] = 'Your secure form session expired. Please try again.';
    attendance_redirect_for_role($role, $returnTo);
}

$action = (string) ($_POST['action'] ?? '');

try {
    $pdo = database();

    if ($action === 'create_session') {
        if (!in_array($role, ['admin', 'coach'], true)) throw new RuntimeException('You do not have permission to create attendance sessions.');

        $title = trim(substr((string) ($_POST['title'] ?? ''), 0, 160));
        $type = (string) ($_POST['session_type'] ?? 'training');
        $audience = (string) ($_POST['audience'] ?? 'players');
        $teamScope = trim(substr((string) ($_POST['team_scope'] ?? ''), 0, 100));
        $venue = trim(substr((string) ($_POST['venue'] ?? ''), 0, 190));
        $startsRaw = trim((string) ($_POST['starts_at'] ?? ''));
        $opensRaw = trim((string) ($_POST['checkin_opens_at'] ?? ''));
        $lateRaw = trim((string) ($_POST['late_after_at'] ?? ''));
        $closesRaw = trim((string) ($_POST['checkin_closes_at'] ?? ''));
        $notes = trim(substr((string) ($_POST['notes'] ?? ''), 0, 1000));

        if ($title === '' || $venue === '' || $startsRaw === '') throw new RuntimeException('Add a session title, venue and start time.');
        if (!in_array($type, ['training','match','meeting','tournament','other'], true)) throw new RuntimeException('Invalid session type.');
        if (!in_array($audience, ['all','players','members'], true)) throw new RuntimeException('Invalid attendance audience.');

        $starts = new DateTimeImmutable($startsRaw);
        $opens = $opensRaw !== '' ? new DateTimeImmutable($opensRaw) : $starts->modify('-30 minutes');
        $late = $lateRaw !== '' ? new DateTimeImmutable($lateRaw) : $starts->modify('+10 minutes');
        $closes = $closesRaw !== '' ? new DateTimeImmutable($closesRaw) : $starts->modify('+90 minutes');
        if ($opens >= $closes) throw new RuntimeException('The check-in closing time must be after the opening time.');
        if ($late < $opens || $late > $closes) throw new RuntimeException('The late threshold must fall inside the check-in window.');

        [$code, $token] = attendance_generate_access_credentials($pdo);

        $insert = $pdo->prepare(
            "INSERT INTO attendance_sessions
             (title, session_type, audience, team_scope, starts_at, venue, checkin_code, checkin_token,
              checkin_opens_at, late_after_at, checkin_closes_at, notes, session_status, created_by)
             VALUES (:title,:session_type,:audience,:team_scope,:starts_at,:venue,:code,:token,:opens_at,:late_at,:closes_at,:notes,'active',:created_by)"
        );
        $insert->execute([
            'title' => $title,
            'session_type' => $type,
            'audience' => $audience,
            'team_scope' => $teamScope !== '' ? $teamScope : null,
            'starts_at' => $starts->format('Y-m-d H:i:s'),
            'venue' => $venue,
            'code' => $code,
            'token' => $token,
            'opens_at' => $opens->format('Y-m-d H:i:s'),
            'late_at' => $late->format('Y-m-d H:i:s'),
            'closes_at' => $closes->format('Y-m-d H:i:s'),
            'notes' => $notes !== '' ? $notes : null,
            'created_by' => $actorId ?: null,
        ]);
        $_SESSION['portal_notice'] = 'Attendance session created. The secure check-in code and QR link are ready.';
        attendance_redirect_for_role($role, $returnTo);
    }

    if ($action === 'regenerate_access') {
        if (!in_array($role, ['admin', 'coach'], true)) throw new RuntimeException('You do not have permission to generate attendance access.');
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$sessionId) throw new RuntimeException('Invalid attendance session.');

        $sessionStmt = $pdo->prepare('SELECT id,audience,session_status FROM attendance_sessions WHERE id=:id LIMIT 1');
        $sessionStmt->execute(['id' => $sessionId]);
        $session = $sessionStmt->fetch();
        if (!$session) throw new RuntimeException('Attendance session not found.');
        if (($session['session_status'] ?? '') !== 'active') throw new RuntimeException('Only an active attendance session can receive a new code and QR.');
        if ($role === 'coach' && !in_array((string)($session['audience'] ?? ''), ['all', 'players'], true)) {
            throw new RuntimeException('This attendance session is not available in the Coach Portal.');
        }

        [$code, $token] = attendance_generate_access_credentials($pdo);
        $update = $pdo->prepare('UPDATE attendance_sessions SET checkin_code=:code, checkin_token=:token, updated_at=NOW() WHERE id=:id');
        $update->execute(['code' => $code, 'token' => $token, 'id' => $sessionId]);

        $_SESSION['portal_notice'] = 'A new attendance code and QR code were generated. Previous code and QR links for this session are no longer valid.';
        attendance_redirect_for_role($role, $returnTo);
    }

    if (in_array($action, ['close_session','cancel_session'], true)) {
        if (!in_array($role, ['admin','coach'], true)) throw new RuntimeException('You do not have permission to manage attendance sessions.');
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$sessionId) throw new RuntimeException('Invalid attendance session.');

        if ($action === 'close_session') {
            $pdo->beginTransaction();
            $session = attendance_fetch_session($pdo, (int) $sessionId, true);
            if (!$session) throw new RuntimeException('Attendance session not found.');
            if (($session['session_status'] ?? '') !== 'active') throw new RuntimeException('This attendance register has already been finalized and cannot be reopened.');

            $activePlayerSql = "(u.role='player' OR LOWER(REPLACE(REPLACE(TRIM(COALESCE(u.membership_type,'')), '-', '_'), ' ', '_')) IN ('active_player','player'))";
            $clubMemberSql = "(u.role='member' AND LOWER(REPLACE(REPLACE(TRIM(COALESCE(u.membership_type,'')), '-', '_'), ' ', '_')) NOT IN ('active_player','player'))";
            $eligibility = "u.account_status='active' AND (" . $activePlayerSql . " OR " . $clubMemberSql . ")";
            if (($session['audience'] ?? 'all') === 'players') $eligibility .= " AND " . $activePlayerSql;
            if (($session['audience'] ?? 'all') === 'members') $eligibility .= " AND " . $clubMemberSql;
            if (!empty($session['team_scope'])) {
                $scope = $pdo->quote((string) $session['team_scope']);
                // Category-scoped sessions require the player's approved registration category.
                $eligibility .= " AND (" . $clubMemberSql . " OR (" . $activePlayerSql . " AND NULLIF(TRIM(COALESCE(u.team,'')),'') IS NOT NULL AND LOWER(TRIM(u.team))=LOWER(TRIM(" . $scope . "))))";
            }

            $sql = "INSERT INTO attendance_records (session_id,user_id,status,source,marked_by,note)
                    SELECT :session_id,u.id,'absent','system',:marked_by,'Automatically marked absent when the attendance register was closed.'
                    FROM users u
                    WHERE {$eligibility}
                      AND NOT EXISTS (SELECT 1 FROM attendance_records ar WHERE ar.session_id=:session_id_check AND ar.user_id=u.id)";
            $mark = $pdo->prepare($sql);
            $mark->execute(['session_id' => $sessionId, 'marked_by' => $actorId ?: null, 'session_id_check' => $sessionId]);
            $pdo->prepare("UPDATE attendance_sessions SET session_status='closed', updated_at=NOW() WHERE id=:id")
                ->execute(['id' => $sessionId]);
            $pdo->commit();
            $_SESSION['portal_notice'] = 'Attendance register closed. Eligible people without a record were marked absent.';
        } else {
            $statusCheck = $pdo->prepare('SELECT session_status FROM attendance_sessions WHERE id=:id LIMIT 1');
            $statusCheck->execute(['id' => $sessionId]);
            $currentStatus = (string)($statusCheck->fetchColumn() ?: '');
            if ($currentStatus === 'closed') throw new RuntimeException('A finalized attendance register cannot be cancelled, reopened or changed.');
            if ($currentStatus !== 'active') throw new RuntimeException('This attendance session is not active.');
            $pdo->prepare("UPDATE attendance_sessions SET session_status='cancelled', updated_at=NOW() WHERE id=:id")
                ->execute(['id' => $sessionId]);
            $_SESSION['portal_notice'] = 'Attendance session cancelled.';
        }
        attendance_redirect_for_role($role, $returnTo);
    }

    if ($action === 'mark_attendance') {
        if (!in_array($role, ['admin','coach'], true)) throw new RuntimeException('You do not have permission to edit the attendance register.');
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        $targetUserId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? '');
        $note = trim(substr((string) ($_POST['note'] ?? ''), 0, 500));
        if (!$sessionId || !$targetUserId || !array_key_exists($status, attendance_status_options())) {
            throw new RuntimeException('Select a valid person, session and attendance status.');
        }

        $session = attendance_fetch_session($pdo, (int) $sessionId);
        $userStmt = $pdo->prepare("SELECT id,role,membership_type,team,account_status FROM users WHERE id=:id AND account_status='active' LIMIT 1");
        $userStmt->execute(['id' => $targetUserId]);
        $target = $userStmt->fetch();
        if (!$session) throw new RuntimeException('Attendance session not found.');
        if (!$target) throw new RuntimeException('That account is not active or no longer exists.');

        attendance_record_manual_update(
            $pdo,
            $session,
            $target,
            $status,
            $note !== '' ? $note : null,
            $role === 'admin' ? 'admin' : 'coach',
            $actorId ?: null
        );
        $_SESSION['portal_notice'] = 'Attendance register updated.';
        attendance_redirect_for_role($role, $returnTo);
    }

    if ($action === 'self_checkin') {
        if (!in_array($role, ['member','player'], true)) throw new RuntimeException('Only member and player accounts use self check-in.');
        $token = trim((string) ($_POST['token'] ?? ''));
        $code = strtoupper(trim((string) ($_POST['checkin_code'] ?? '')));
        if ($token === '' && $code === '') throw new RuntimeException('Enter the attendance code or scan the session QR link.');

        if ($token !== '') {
            $statement = $pdo->prepare('SELECT * FROM attendance_sessions WHERE checkin_token=:token LIMIT 1');
            $statement->execute(['token' => $token]);
        } else {
            $statement = $pdo->prepare('SELECT * FROM attendance_sessions WHERE checkin_code=:code ORDER BY starts_at DESC LIMIT 1');
            $statement->execute(['code' => $code]);
        }
        $session = $statement->fetch();
        if (!$session) throw new RuntimeException('That attendance code or QR session is invalid.');
        $result = attendance_record_self_checkin($pdo, $user, $session);
        $status = (string) $result['status'];
        $_SESSION['portal_notice'] = ($result['already_recorded'] ?? false)
            ? 'Attendance was already recorded for ' . (string) $session['title'] . '. Status: ' . ucfirst($status) . '.'
            : 'Attendance recorded automatically for ' . (string) $session['title'] . '. Status: ' . ucfirst($status) . '.';
        attendance_redirect_for_role($role, $returnTo);
    }

    throw new RuntimeException('Unsupported attendance action.');
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[Attendance Action] ' . $exception->getMessage());
    $_SESSION['portal_notice'] = $exception->getMessage();
    attendance_redirect_for_role($role, $returnTo);
}
