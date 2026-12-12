<?php

declare(strict_types=1);

require_once __DIR__ . '/match-prep.php';
require_once __DIR__ . '/member-experience.php';

function erv_coach_roster(PDO $pdo, int $days = 60): array
{
    $players = $pdo->query(
        "SELECT u.id,u.first_name,u.last_name,u.member_number,u.team,u.position,u.secondary_position,u.shirt_number,u.created_at,
                MAX(cf.created_at) last_feedback_at,
                COUNT(cf.id) feedback_count,
                ROUND(AVG(cf.rating),1) average_rating
         FROM users u
         LEFT JOIN coach_feedback cf ON cf.player_id=u.id
         WHERE u.role='player' AND u.account_status='active'
         GROUP BY u.id
         ORDER BY FIELD(u.team,'Youth Team','Veteran Team'),
                  FIELD(u.position,'Goalkeeper','Defender','Midfielder','Forward'),
                  u.first_name,u.last_name"
    )->fetchAll();

    $rates = match_player_attendance_rates($pdo, array_column($players, 'id'), $days);
    foreach ($players as &$player) {
        $rate = $rates[(int)$player['id']] ?? ['early'=>0,'late'=>0,'absent'=>0,'excused'=>0,'rate'=>null];
        $player['attendance'] = $rate;
    }
    unset($player);
    return $players;
}

function erv_coach_announcements(PDO $pdo, int $limit = 6): array
{
    return erv_member_announcements($pdo, 'coach', $limit);
}

function erv_coach_upcoming_sessions(PDO $pdo, int $limit = 6): array
{
    $limit = max(1, min(20, $limit));
    return $pdo->query(
        "SELECT s.*,
                COUNT(ar.id) record_count,
                SUM(ar.status='early') early_count,
                SUM(ar.status='late') late_count,
                SUM(ar.status='absent') absent_count
         FROM attendance_sessions s
         LEFT JOIN attendance_records ar ON ar.session_id=s.id
         WHERE s.session_status='active'
           AND s.audience IN ('all','players')
           AND s.starts_at >= DATE_SUB(NOW(), INTERVAL 3 HOUR)
         GROUP BY s.id
         ORDER BY s.starts_at ASC
         LIMIT {$limit}"
    )->fetchAll();
}

function erv_coach_fixture_availability(PDO $pdo, int $fixtureId): array
{
    $statement = $pdo->prepare(
        "SELECT COUNT(u.id) player_count,
                SUM(pma.availability_status='available') available_count,
                SUM(pma.availability_status='doubtful') doubtful_count,
                SUM(pma.availability_status='unavailable') unavailable_count,
                SUM(pma.id IS NULL) no_response_count
         FROM users u
         LEFT JOIN player_match_availability pma
           ON pma.player_id=u.id AND pma.fixture_id=:fixture_id
         WHERE u.role='player' AND u.account_status='active'"
    );
    $statement->execute(['fixture_id'=>$fixtureId]);
    $row = $statement->fetch() ?: [];
    return [
        'players'=>(int)($row['player_count']??0),
        'available'=>(int)($row['available_count']??0),
        'doubtful'=>(int)($row['doubtful_count']??0),
        'unavailable'=>(int)($row['unavailable_count']??0),
        'no_response'=>(int)($row['no_response_count']??0),
    ];
}

function erv_coach_feedback_recent(PDO $pdo, int $limit = 12): array
{
    $limit = max(1, min(50, $limit));
    return $pdo->query(
        "SELECT cf.*,CONCAT(p.first_name,' ',p.last_name) player_name,p.team,p.position,
                CONCAT(c.first_name,' ',c.last_name) coach_name
         FROM coach_feedback cf
         JOIN users p ON p.id=cf.player_id
         JOIN users c ON c.id=cf.coach_id
         ORDER BY cf.created_at DESC
         LIMIT {$limit}"
    )->fetchAll();
}

function erv_coach_rate_label(?float $rate): string
{
    if ($rate === null) return 'No data';
    if ($rate >= 85) return 'Strong';
    if ($rate >= 70) return 'Watch';
    return 'Needs attention';
}

function erv_coach_rate_class(?float $rate): string
{
    if ($rate === null) return '';
    if ($rate >= 85) return 'green';
    if ($rate >= 70) return 'amber';
    return 'red';
}
