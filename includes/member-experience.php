<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/match-prep.php';
require_once __DIR__ . '/attendance.php';

function erv_member_announcements(PDO $pdo, string $role, int $limit = 6): array
{
    $limit = max(1, min(20, $limit));
    $statement = $pdo->prepare(
        "SELECT a.*, CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) publisher_name
         FROM announcements a
         LEFT JOIN users u ON u.id=a.published_by
         WHERE a.audience='all' OR a.audience=:role
         ORDER BY a.published_at DESC
         LIMIT {$limit}"
    );
    $statement->execute(['role' => $role]);
    return $statement->fetchAll();
}

function erv_member_fines(PDO $pdo, int $userId, int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    $statement = $pdo->prepare(
        "SELECT * FROM fines WHERE user_id=:user_id ORDER BY issued_at DESC,id DESC LIMIT {$limit}"
    );
    $statement->execute(['user_id' => $userId]);
    return $statement->fetchAll();
}

function erv_member_fine_summary(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        "SELECT COUNT(*) total_count,
                SUM(status='unpaid') unpaid_count,
                COALESCE(SUM(CASE WHEN status='unpaid' THEN amount ELSE 0 END),0) outstanding,
                COALESCE(SUM(CASE WHEN status='paid' THEN amount ELSE 0 END),0) paid_total
         FROM fines WHERE user_id=:user_id"
    );
    $statement->execute(['user_id' => $userId]);
    $row = $statement->fetch() ?: [];
    return [
        'total_count' => (int)($row['total_count'] ?? 0),
        'unpaid_count' => (int)($row['unpaid_count'] ?? 0),
        'outstanding' => (float)($row['outstanding'] ?? 0),
        'paid_total' => (float)($row['paid_total'] ?? 0),
    ];
}

function erv_member_feedback(PDO $pdo, int $playerId, int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    $statement = $pdo->prepare(
        "SELECT cf.*, CONCAT(c.first_name,' ',c.last_name) coach_name
         FROM coach_feedback cf
         JOIN users c ON c.id=cf.coach_id
         WHERE cf.player_id=:player_id
         ORDER BY cf.created_at DESC
         LIMIT {$limit}"
    );
    $statement->execute(['player_id' => $playerId]);
    return $statement->fetchAll();
}

function erv_member_upcoming_sessions(PDO $pdo, array $user, int $limit = 8): array
{
    $role = (string)($user['role'] ?? 'member');
    $team = trim((string)($user['team'] ?? ''));
    $audience = $role === 'player' ? ['all','players'] : ['all','members'];
    $placeholders = implode(',', array_fill(0, count($audience), '?'));
    $sql = "SELECT s.*,
                   ar.status user_status,
                   ar.checked_in_at
            FROM attendance_sessions s
            LEFT JOIN attendance_records ar ON ar.session_id=s.id AND ar.user_id=?
            WHERE s.session_status='active'
              AND s.starts_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
              AND s.audience IN ({$placeholders})
              AND (s.team_scope IS NULL OR s.team_scope='' OR ?='' OR LOWER(s.team_scope)=LOWER(?))
            ORDER BY s.starts_at ASC
            LIMIT " . max(1, min(30, $limit));
    $statement = $pdo->prepare($sql);
    $statement->execute(array_merge([(int)($user['id'] ?? 0)], $audience, [$team, $team]));
    return $statement->fetchAll();
}

function erv_player_fixture_state(PDO $pdo, int $playerId, array $fixtures): array
{
    if (!$fixtures) return ['availability'=>[], 'selection'=>[]];
    $ids = array_map(static fn(array $f): int => (int)$f['id'], $fixtures);
    $ph = implode(',', array_fill(0, count($ids), '?'));

    $availability = [];
    $statement = $pdo->prepare("SELECT * FROM player_match_availability WHERE player_id=? AND fixture_id IN ({$ph})");
    $statement->execute(array_merge([$playerId], $ids));
    foreach ($statement->fetchAll() as $row) $availability[(int)$row['fixture_id']] = $row;

    $selection = [];
    $statement = $pdo->prepare(
        "SELECT f.id fixture_id, sp.id plan_id, sp.status plan_status, spp.selection_status,
                l.status lineup_status, lp.lineup_role, lp.slot_code
         FROM fixtures f
         JOIN squad_plans sp ON (sp.fixture_one_id=f.id OR sp.fixture_two_id=f.id) AND sp.status='confirmed'
         LEFT JOIN squad_plan_players spp ON spp.squad_plan_id=sp.id AND spp.player_id=?
         LEFT JOIN lineups l ON l.squad_plan_id=sp.id AND l.fixture_id=f.id AND l.status='confirmed'
         LEFT JOIN lineup_players lp ON lp.lineup_id=l.id AND lp.player_id=?
         WHERE f.id IN ({$ph})
         ORDER BY sp.updated_at DESC"
    );
    $statement->execute(array_merge([$playerId, $playerId], $ids));
    foreach ($statement->fetchAll() as $row) {
        $fixtureId = (int)$row['fixture_id'];
        if (!isset($selection[$fixtureId])) $selection[$fixtureId] = $row;
    }
    return ['availability'=>$availability, 'selection'=>$selection];
}

function erv_portal_money(float $amount): string
{
    return 'R' . number_format($amount, 2, '.', ' ');
}

function erv_portal_excerpt(string $text, int $length = 130): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
    $strlen = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    if ($strlen <= $length) return $text;
    $slice = function_exists('mb_substr') ? mb_substr($text, 0, $length - 1) : substr($text, 0, $length - 1);
    return rtrim($slice) . '…';
}
