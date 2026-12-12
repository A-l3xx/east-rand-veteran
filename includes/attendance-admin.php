<?php

declare(strict_types=1);

require_once __DIR__ . '/attendance.php';

function attendance_admin_sessions(PDO $pdo, int $limit = 60): array
{
    $limit = max(1, min(200, $limit));

    $sessions = $pdo->query(
        "SELECT s.*,
                COUNT(ar.id) AS record_count,
                COALESCE(SUM(ar.status = 'early'), 0) AS early_count,
                COALESCE(SUM(ar.status = 'late'), 0) AS late_count,
                COALESCE(SUM(ar.status = 'absent'), 0) AS absent_count,
                COALESCE(SUM(ar.status = 'excused'), 0) AS excused_count
         FROM attendance_sessions s
         LEFT JOIN attendance_records ar ON ar.session_id = s.id
         GROUP BY s.id
         ORDER BY s.starts_at DESC
         LIMIT {$limit}"
    )->fetchAll();

    foreach ($sessions as &$session) {
        if (($session['session_status'] ?? '') === 'active' && !attendance_has_access_credentials($session)) {
            $fresh = attendance_ensure_access_credentials($pdo, $session);
            $session['checkin_code'] = $fresh['checkin_code'] ?? $session['checkin_code'] ?? null;
            $session['checkin_token'] = $fresh['checkin_token'] ?? $session['checkin_token'] ?? null;
        }
    }
    unset($session);

    return $sessions;
}

function attendance_admin_people_report(PDO $pdo, string $from, string $to): array
{
    $statement = $pdo->prepare(
        "SELECT u.id, u.first_name, u.last_name, u.role, u.member_number, u.team,
                COALESCE(a.total, 0) AS total,
                COALESCE(a.early_count, 0) AS early_count,
                COALESCE(a.late_count, 0) AS late_count,
                COALESCE(a.absent_count, 0) AS absent_count,
                COALESCE(a.excused_count, 0) AS excused_count
         FROM users u
         LEFT JOIN (
             SELECT ar.user_id,
                    COUNT(*) AS total,
                    SUM(ar.status = 'early') AS early_count,
                    SUM(ar.status = 'late') AS late_count,
                    SUM(ar.status = 'absent') AS absent_count,
                    SUM(ar.status = 'excused') AS excused_count
             FROM attendance_records ar
             JOIN attendance_sessions s ON s.id = ar.session_id
             WHERE DATE(s.starts_at) BETWEEN :from_date AND :to_date
               AND s.session_status <> 'cancelled'
             GROUP BY ar.user_id
         ) a ON a.user_id = u.id
         WHERE u.account_status = 'active'
           AND u.role IN ('member', 'player')
         ORDER BY u.first_name, u.last_name"
    );
    $statement->execute(['from_date' => $from, 'to_date' => $to]);

    return $statement->fetchAll();
}

function attendance_admin_metrics(PDO $pdo, array $sessions, string $from, string $to): array
{
    $averageStatement = $pdo->prepare(
        "SELECT ROUND(
            100 * SUM(ar.status IN ('early', 'late')) /
            NULLIF(SUM(ar.status IN ('early', 'late', 'absent')), 0),
            1
         )
         FROM attendance_records ar
         JOIN attendance_sessions s ON s.id = ar.session_id
         WHERE DATE(s.starts_at) BETWEEN :from_date AND :to_date
           AND s.session_status <> 'cancelled'"
    );
    $averageStatement->execute(['from_date' => $from, 'to_date' => $to]);
    $average = $averageStatement->fetchColumn();

    return [
        'sessions' => count($sessions),
        'open' => count(array_filter(
            $sessions,
            static fn(array $session): bool => ($session['session_status'] ?? '') === 'active'
        )),
        'today' => (int) $pdo->query(
            "SELECT COUNT(*)
             FROM attendance_records
             WHERE DATE(checked_in_at) = CURDATE()
               AND status IN ('early', 'late')"
        )->fetchColumn(),
        'average' => $average === false || $average === null ? null : (float) $average,
    ];
}

function attendance_admin_load(PDO $pdo, string $from, string $to): array
{
    $sessions = attendance_admin_sessions($pdo);

    return [
        'sessions' => $sessions,
        'report' => attendance_admin_people_report($pdo, $from, $to),
        'metrics' => attendance_admin_metrics($pdo, $sessions, $from, $to),
    ];
}
