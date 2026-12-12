<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';


function attendance_generate_access_credentials(PDO $pdo): array
{
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $check = $pdo->prepare('SELECT COUNT(*) FROM attendance_sessions WHERE checkin_code = :code');
        $check->execute(['code' => $code]);
    } while ((int) $check->fetchColumn() > 0);

    do {
        $token = bin2hex(random_bytes(16));
        $checkToken = $pdo->prepare('SELECT COUNT(*) FROM attendance_sessions WHERE checkin_token = :token');
        $checkToken->execute(['token' => $token]);
    } while ((int) $checkToken->fetchColumn() > 0);

    return [$code, $token];
}

function attendance_has_access_credentials(array $session): bool
{
    return trim((string) ($session['checkin_code'] ?? '')) !== ''
        && trim((string) ($session['checkin_token'] ?? '')) !== '';
}

function attendance_ensure_access_credentials(PDO $pdo, array $session): array
{
    if (($session['session_status'] ?? '') !== 'active' || attendance_has_access_credentials($session)) {
        return $session;
    }

    [$code, $token] = attendance_generate_access_credentials($pdo);
    $statement = $pdo->prepare(
        "UPDATE attendance_sessions
         SET checkin_code = :code, checkin_token = :token, updated_at = NOW()
         WHERE id = :id
           AND session_status = 'active'
           AND (checkin_code IS NULL OR checkin_code = '' OR checkin_token IS NULL OR checkin_token = '')"
    );
    $statement->execute([
        'code' => $code,
        'token' => $token,
        'id' => (int) ($session['id'] ?? 0),
    ]);

    $fresh = attendance_fetch_session($pdo, (int) ($session['id'] ?? 0));
    return $fresh ?: $session;
}

function attendance_status_class(string $status): string
{
    return match ($status) {
        'early' => 'green',
        'late' => 'amber',
        'absent' => 'red',
        'excused' => '',
        default => '',
    };
}

function attendance_session_type_label(string $type): string
{
    return match ($type) {
        'training' => 'Training',
        'match' => 'Match',
        'meeting' => 'Club Meeting',
        'tournament' => 'Tournament',
        default => 'Club Activity',
    };
}

function attendance_audience_label(string $audience): string
{
    return match ($audience) {
        'players' => 'Active Players only',
        'members' => 'Club Members only',
        default => 'Active Players & Club Members',
    };
}

function attendance_membership_key(array $user): string
{
    $value = strtolower(trim((string) ($user['membership_type'] ?? '')));
    $value = str_replace(['-', ' '], '_', $value);
    $value = preg_replace('/_+/', '_', $value) ?? $value;
    return trim($value, '_');
}

function attendance_effective_role(array $user): string
{
    $role = portal_normalize_role((string) ($user['role'] ?? 'member'));
    $membership = attendance_membership_key($user);

    // Older/imported records can say "Active Player" in membership_type while
    // still carrying the legacy Member portal role. Treat them as players for
    // attendance while the compatibility layer keeps the stored role normalized.
    if (in_array($membership, ['active_player', 'player'], true)) {
        return 'player';
    }

    return $role;
}

function attendance_team_key(string $team): string
{
    $value = strtolower(trim($team));
    $value = preg_replace('/\s+/', ' ', $value) ?? $value;

    return match ($value) {
        'veteran', 'veterans', 'veteran team', 'veteran squad' => 'veteran team',
        'youth', 'youths', 'youth team', 'youth squad', 'first', 'first team', 'first squad', 'senior team' => 'youth team',
        default => $value,
    };
}

function attendance_user_eligibility_reason(array $user, array $session): ?string
{
    if (($user['account_status'] ?? 'active') !== 'active') {
        return 'This account is not active.';
    }

    $role = attendance_effective_role($user);
    $audience = (string) ($session['audience'] ?? 'all');

    if (!in_array($role, ['member', 'player'], true)) {
        return 'Only active Player and Club Member accounts can be added to attendance.';
    }
    if ($audience === 'players' && $role !== 'player') {
        return 'This session is for Active Players only, but this account is currently a Club Member.';
    }
    if ($audience === 'members' && $role !== 'member') {
        return 'This session is for Club Members only, but this account is an Active Player.';
    }

    $teamScope = trim((string) ($session['team_scope'] ?? ''));
    if ($teamScope !== '' && $role === 'player') {
        $userTeam = trim((string) ($user['team'] ?? ''));

        if ($userTeam === '') {
            return 'This session is restricted to ' . $teamScope . ', but this Active Player does not have a Youth/Veteran category recorded.';
        }
        if (attendance_team_key($teamScope) !== attendance_team_key($userTeam)) {
            return 'This session is restricted to ' . $teamScope . ', but this Active Player is registered as ' . $userTeam . '.';
        }
    }

    return null;
}

function attendance_user_is_eligible(array $user, array $session): bool
{
    return attendance_user_eligibility_reason($user, $session) === null;
}

function attendance_status_options(): array
{
    return [
        'early' => 'Early',
        'late' => 'Late',
        'absent' => 'Absent',
        'excused' => 'Excused',
    ];
}

function attendance_rate_from_counts(int $early, int $late, int $absent): ?float
{
    $accountable = $early + $late + $absent;
    if ($accountable === 0) {
        return null;
    }

    return round((($early + $late) / $accountable) * 100, 1);
}

function attendance_fetch_session(PDO $pdo, int $sessionId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT * FROM attendance_sessions WHERE id = :id LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute(['id' => $sessionId]);
    $session = $statement->fetch();

    return $session ?: null;
}

function attendance_fetch_eligible_people(PDO $pdo, array $session): array
{
    $statement = $pdo->query(
        "SELECT id, first_name, last_name, role, member_number, membership_type, team, position, account_status
         FROM users
         WHERE account_status = 'active'
           AND role IN ('member', 'player')
         ORDER BY first_name, last_name"
    );

    return array_values(array_filter(
        $statement->fetchAll(),
        static fn(array $candidate): bool => attendance_user_is_eligible($candidate, $session)
    ));
}

function attendance_fetch_records_by_user(PDO $pdo, int $sessionId): array
{
    $statement = $pdo->prepare(
        'SELECT * FROM attendance_records WHERE session_id = :session_id ORDER BY updated_at DESC, id DESC'
    );
    $statement->execute(['session_id' => $sessionId]);

    $records = [];
    foreach ($statement->fetchAll() as $record) {
        $records[(int) $record['user_id']] = $record;
    }

    return $records;
}

function attendance_register_counts(array $people, array $records): array
{
    $counts = ['early' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0, 'missing' => 0];

    foreach ($people as $person) {
        $status = (string) ($records[(int) $person['id']]['status'] ?? 'missing');
        if (array_key_exists($status, $counts)) {
            $counts[$status]++;
        }
    }

    return $counts;
}

function attendance_register_snapshot(PDO $pdo, array $session): array
{
    $people = attendance_fetch_eligible_people($pdo, $session);
    $records = attendance_fetch_records_by_user($pdo, (int) $session['id']);

    return [
        'people' => $people,
        'records' => $records,
        'counts' => attendance_register_counts($people, $records),
    ];
}

function attendance_session_state(array $session, ?DateTimeImmutable $now = null): string
{
    $status = (string) ($session['session_status'] ?? 'active');
    if ($status === 'cancelled') return 'cancelled';
    if ($status === 'closed') return 'closed';

    $now ??= new DateTimeImmutable('now');
    $opens = new DateTimeImmutable((string) ($session['checkin_opens_at'] ?? $session['starts_at']));
    $closes = new DateTimeImmutable((string) ($session['checkin_closes_at'] ?? $session['starts_at']));

    if ($now < $opens) return 'scheduled';
    if ($now > $closes) return 'expired';
    return 'open';
}

function attendance_session_state_label(string $state): string
{
    return match ($state) {
        'open' => 'Check-in Open',
        'scheduled' => 'Scheduled',
        'expired' => 'Window Ended',
        'closed' => 'Closed',
        'cancelled' => 'Cancelled',
        default => ucfirst($state),
    };
}

function attendance_session_state_class(string $state): string
{
    return match ($state) {
        'open' => 'green',
        'scheduled' => 'amber',
        'expired', 'closed', 'cancelled' => 'red',
        default => '',
    };
}

function attendance_checkin_url(string $token): string
{
    $configured = rtrim((string) (getenv('APP_URL') ?: ''), '/');
    $path = '/attendance/check-in.php?token=' . urlencode($token);
    if ($configured !== '') return $configured . $path;

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host !== '' && preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) {
        $secure = function_exists('erv_request_is_https') ? erv_request_is_https() : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        return ($secure ? 'https://' : 'http://') . $host . BASE_URL . $path;
    }
    return BASE_URL . $path;
}

function attendance_summary(PDO $pdo, int $userId, ?string $from = null, ?string $to = null): array
{
    $where = ['ar.user_id = :user_id', "s.session_status <> 'cancelled'"];
    $params = ['user_id' => $userId];
    if ($from) { $where[] = 'DATE(s.starts_at) >= :from_date'; $params['from_date'] = $from; }
    if ($to) { $where[] = 'DATE(s.starts_at) <= :to_date'; $params['to_date'] = $to; }

    $sql = "SELECT
                COUNT(*) total,
                SUM(ar.status = 'early') early_count,
                SUM(ar.status = 'late') late_count,
                SUM(ar.status = 'absent') absent_count,
                SUM(ar.status = 'excused') excused_count
            FROM attendance_records ar
            JOIN attendance_sessions s ON s.id = ar.session_id
            WHERE " . implode(' AND ', $where);
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $row = $statement->fetch() ?: [];

    $early = (int) ($row['early_count'] ?? 0);
    $late = (int) ($row['late_count'] ?? 0);
    $absent = (int) ($row['absent_count'] ?? 0);
    $excused = (int) ($row['excused_count'] ?? 0);
    $accountable = $early + $late + $absent;

    return [
        'total' => (int) ($row['total'] ?? 0),
        'early' => $early,
        'late' => $late,
        'absent' => $absent,
        'excused' => $excused,
        'rate' => attendance_rate_from_counts($early, $late, $absent),
    ];
}

function attendance_record_self_checkin(PDO $pdo, array $user, array $session, string $note = 'Verified self check-in.'): array
{
    $eligibilityReason = attendance_user_eligibility_reason($user, $session);
    if ($eligibilityReason !== null) {
        throw new RuntimeException($eligibilityReason);
    }
    if (attendance_session_state($session) !== 'open') {
        throw new RuntimeException('Check-in is not open for this session.');
    }

    $userId = (int) ($user['id'] ?? 0);
    $sessionId = (int) ($session['id'] ?? 0);
    if ($userId <= 0 || $sessionId <= 0) {
        throw new RuntimeException('Invalid attendance account or session.');
    }

    $existingStmt = $pdo->prepare(
        'SELECT status, checked_in_at, source FROM attendance_records WHERE session_id=:session_id AND user_id=:user_id LIMIT 1'
    );
    $existingStmt->execute(['session_id' => $sessionId, 'user_id' => $userId]);
    $existing = $existingStmt->fetch() ?: null;

    // A successful check-in is final for that session. Re-scanning the QR or
    // re-entering the code must not turn an Early arrival into Late later on.
    if ($existing && !empty($existing['checked_in_at']) && in_array((string) $existing['status'], ['early','late'], true)) {
        return [
            'status' => (string) $existing['status'],
            'checked_in_at' => (string) $existing['checked_in_at'],
            'already_recorded' => true,
        ];
    }

    $now = new DateTimeImmutable('now');
    $lateAfter = new DateTimeImmutable((string) $session['late_after_at']);
    $status = $now > $lateAfter ? 'late' : 'early';

    $upsert = $pdo->prepare(
        "INSERT INTO attendance_records (session_id,user_id,status,checked_in_at,source,marked_by,note)
         VALUES (:session_id,:user_id,:status,NOW(),'self',NULL,:note)
         ON DUPLICATE KEY UPDATE
            status=VALUES(status),
            checked_in_at=VALUES(checked_in_at),
            source='self',
            marked_by=NULL,
            note=VALUES(note),
            updated_at=NOW()"
    );
    $upsert->execute([
        'session_id' => $sessionId,
        'user_id' => $userId,
        'status' => $status,
        'note' => $note,
    ]);

    return [
        'status' => $status,
        'checked_in_at' => $now->format('Y-m-d H:i:s'),
        'already_recorded' => false,
    ];
}

function attendance_record_manual_update(
    PDO $pdo,
    array $session,
    array $targetUser,
    string $status,
    ?string $note,
    string $source,
    ?int $markedBy
): void {
    if (($session['session_status'] ?? '') !== 'active') {
        throw new RuntimeException('This attendance register is finalized and read-only.');
    }

    $eligibilityReason = attendance_user_eligibility_reason($targetUser, $session);
    if ($eligibilityReason !== null) {
        throw new RuntimeException($eligibilityReason);
    }

    if (!array_key_exists($status, attendance_status_options())) {
        throw new RuntimeException('Select a valid attendance status.');
    }

    $sessionId = (int) ($session['id'] ?? 0);
    $userId = (int) ($targetUser['id'] ?? 0);
    if ($sessionId <= 0 || $userId <= 0) {
        throw new RuntimeException('Invalid attendance session or account.');
    }

    $existingStatement = $pdo->prepare(
        'SELECT checked_in_at FROM attendance_records WHERE session_id = :session_id AND user_id = :user_id LIMIT 1'
    );
    $existingStatement->execute(['session_id' => $sessionId, 'user_id' => $userId]);
    $existing = $existingStatement->fetch() ?: null;

    $isAttended = in_array($status, ['early', 'late'], true);
    $checkedInAt = null;
    if ($isAttended) {
        $checkedInAt = !empty($existing['checked_in_at'])
            ? (string) $existing['checked_in_at']
            : date('Y-m-d H:i:s');
    }

    $statement = $pdo->prepare(
        "INSERT INTO attendance_records (session_id, user_id, status, checked_in_at, source, marked_by, note)
         VALUES (:session_id, :user_id, :status, :checked_in_at, :source, :marked_by, :note)
         ON DUPLICATE KEY UPDATE
            status = VALUES(status),
            checked_in_at = VALUES(checked_in_at),
            source = VALUES(source),
            marked_by = VALUES(marked_by),
            note = VALUES(note),
            updated_at = NOW()"
    );
    $statement->execute([
        'session_id' => $sessionId,
        'user_id' => $userId,
        'status' => $status,
        'checked_in_at' => $checkedInAt,
        'source' => $source,
        'marked_by' => $markedBy,
        'note' => $note,
    ]);
}

function attendance_history(PDO $pdo, int $userId, int $limit = 60): array
{
    $limit = max(1, min(200, $limit));
    $statement = $pdo->prepare(
        "SELECT ar.status, ar.checked_in_at, ar.source, ar.note,
                s.id session_id, s.title, s.session_type, s.starts_at, s.venue
         FROM attendance_records ar
         JOIN attendance_sessions s ON s.id = ar.session_id
         WHERE ar.user_id = :user_id
         ORDER BY s.starts_at DESC
         LIMIT {$limit}"
    );
    $statement->execute(['user_id' => $userId]);
    return $statement->fetchAll();
}

function attendance_available_sessions(PDO $pdo, array $user): array
{
    $statement = $pdo->query(
        "SELECT s.*,
                (SELECT ar.status FROM attendance_records ar WHERE ar.session_id = s.id AND ar.user_id = " . (int) ($user['id'] ?? 0) . " LIMIT 1) user_status
         FROM attendance_sessions s
         WHERE s.session_status = 'active'
           AND s.checkin_closes_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
           AND s.checkin_opens_at <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
         ORDER BY s.starts_at ASC
         LIMIT 12"
    );
    return array_values(array_filter($statement->fetchAll(), fn(array $session): bool => attendance_user_is_eligible($user, $session)));
}

function attendance_date_filter(array $source): array
{
    $from = trim((string) ($source['from'] ?? ''));
    $to = trim((string) ($source['to'] ?? ''));
    $valid = static fn(string $date): bool => $date === '' || (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
    if (!$valid($from)) $from = '';
    if (!$valid($to)) $to = '';
    if ($from !== '' && $to !== '' && $from > $to) [$from, $to] = [$to, $from];
    return [$from ?: date('Y-m-d', strtotime('-60 days')), $to ?: date('Y-m-d')];
}
