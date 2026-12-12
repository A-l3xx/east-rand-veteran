<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/attendance.php';

function match_team_label(string $squad): string
{
    return match ($squad) {
        'youth-team', 'first-team' => 'Youth Team',
        'veteran-team' => 'Veteran Team',
        default => ucwords(str_replace('-', ' ', $squad)),
    };
}

function match_team_scope(string $squad): string
{
    return match ($squad) {
        'youth-team', 'first-team' => 'Youth Team',
        'veteran-team' => 'Veteran Team',
        default => match_team_label($squad),
    };
}

function match_competition_label(string $competition): string
{
    return match ($competition) {
        'league' => 'Four-Team Club League',
        'external' => 'External Tournament',
        'indoor' => 'Indoor Tournament',
        'friendly' => 'Friendly',
        default => ucwords(str_replace('-', ' ', $competition)),
    };
}

function match_opponent(array $fixture): string
{
    $club = 'East Rand Veteran';
    $home = trim((string) ($fixture['home_team'] ?? ''));
    $away = trim((string) ($fixture['away_team'] ?? ''));

    if (strcasecmp($home, $club) === 0) return $away;
    if (strcasecmp($away, $club) === 0) return $home;
    return $home . ' vs ' . $away;
}

function match_home_away(array $fixture): string
{
    $club = 'East Rand Veteran';
    if (strcasecmp(trim((string) ($fixture['home_team'] ?? '')), $club) === 0) return 'Home';
    if (strcasecmp(trim((string) ($fixture['away_team'] ?? '')), $club) === 0) return 'Away';
    return 'Neutral';
}

function match_fixture_label(array $fixture): string
{
    $kickoff = strtotime((string) ($fixture['kickoff_at'] ?? ''));
    return ($kickoff ? date('d M Y · H:i', $kickoff) : 'Date TBC')
        . ' · ' . match_opponent($fixture)
        . ' · ' . match_home_away($fixture);
}

function match_upcoming_fixtures(PDO $pdo, int $limit = 30): array
{
    $limit = max(1, min(100, $limit));
    return $pdo->query(
        "SELECT * FROM fixtures
         WHERE status='scheduled' AND kickoff_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR)
         ORDER BY kickoff_at ASC
         LIMIT {$limit}"
    )->fetchAll();
}

function match_get_fixture(PDO $pdo, int $fixtureId): ?array
{
    $statement = $pdo->prepare('SELECT * FROM fixtures WHERE id=:id LIMIT 1');
    $statement->execute(['id' => $fixtureId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function match_availability_label(?string $status): string
{
    return match ($status) {
        'available' => 'Available',
        'doubtful' => 'Doubtful',
        'unavailable' => 'Unavailable',
        default => 'No Response',
    };
}

function match_availability_class(?string $status): string
{
    return match ($status) {
        'available' => 'green',
        'doubtful' => 'amber',
        'unavailable' => 'red',
        default => '',
    };
}

function match_plan_status_class(string $status): string
{
    return match ($status) {
        'confirmed' => 'green',
        'archived' => '',
        default => 'amber',
    };
}

function match_minimum_squad_size(array $fixtures): int
{
    foreach ($fixtures as $fixture) {
        if (($fixture['competition'] ?? '') !== 'indoor') return 11;
    }
    return 5;
}

function match_formations(): array
{
    return [
        '4-3-3' => ['GK', 'RB', 'RCB', 'LCB', 'LB', 'RCM', 'CM', 'LCM', 'RW', 'ST', 'LW'],
        '4-2-3-1' => ['GK', 'RB', 'RCB', 'LCB', 'LB', 'RDM', 'LDM', 'RAM', 'CAM', 'LAM', 'ST'],
        '4-4-2' => ['GK', 'RB', 'RCB', 'LCB', 'LB', 'RM', 'RCM', 'LCM', 'LM', 'RST', 'LST'],
        '3-5-2' => ['GK', 'RCB', 'CB', 'LCB', 'RWB', 'RCM', 'CM', 'LCM', 'LWB', 'RST', 'LST'],
        '3-4-3' => ['GK', 'RCB', 'CB', 'LCB', 'RM', 'RCM', 'LCM', 'LM', 'RW', 'ST', 'LW'],
        '2-2 (Indoor)' => ['GK', 'RD', 'LD', 'RM', 'LM'],
    ];
}

function match_formation_slots(string $formation): array
{
    $formations = match_formations();
    return $formations[$formation] ?? $formations['4-3-3'];
}

function match_formation_rows(string $formation): array
{
    return match ($formation) {
        '4-2-3-1' => [['ST'], ['LAM','CAM','RAM'], ['LDM','RDM'], ['LB','LCB','RCB','RB'], ['GK']],
        '4-4-2' => [['LST','RST'], ['LM','LCM','RCM','RM'], ['LB','LCB','RCB','RB'], ['GK']],
        '3-5-2' => [['LST','RST'], ['LWB','LCM','CM','RCM','RWB'], ['LCB','CB','RCB'], ['GK']],
        '3-4-3' => [['LW','ST','RW'], ['LM','LCM','RCM','RM'], ['LCB','CB','RCB'], ['GK']],
        '2-2 (Indoor)' => [['LM','RM'], ['LD','RD'], ['GK']],
        default => [['LW','ST','RW'], ['LCM','CM','RCM'], ['LB','LCB','RCB','RB'], ['GK']],
    };
}

function match_slot_group(string $slot): string
{
    if ($slot === 'GK') return 'goalkeeper';
    if (preg_match('/(?:CB|LB|RB|WB|RD|LD)$/', $slot)) return 'defender';
    if (preg_match('/(?:CM|DM|AM|RM|LM)$/', $slot)) return 'midfielder';
    return 'forward';
}

function match_player_attendance_rates(PDO $pdo, array $playerIds, int $days = 60): array
{
    $ids = array_values(array_unique(array_map('intval', $playerIds)));
    if (!$ids) return [];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $days = max(7, min(365, $days));
    $sql = "SELECT ar.user_id,
                   SUM(ar.status='early') early_count,
                   SUM(ar.status='late') late_count,
                   SUM(ar.status='absent') absent_count,
                   SUM(ar.status='excused') excused_count
            FROM attendance_records ar
            JOIN attendance_sessions s ON s.id=ar.session_id
            WHERE ar.user_id IN ({$placeholders})
              AND s.session_status <> 'cancelled'
              AND s.starts_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
            GROUP BY ar.user_id";
    $statement = $pdo->prepare($sql);
    $statement->execute($ids);
    $rates = [];
    foreach ($statement->fetchAll() as $row) {
        $early = (int) $row['early_count'];
        $late = (int) $row['late_count'];
        $absent = (int) $row['absent_count'];
        $accountable = $early + $late + $absent;
        $rates[(int) $row['user_id']] = [
            'early' => $early,
            'late' => $late,
            'absent' => $absent,
            'excused' => (int) $row['excused_count'],
            'rate' => $accountable > 0 ? round((($early + $late) / $accountable) * 100, 1) : null,
        ];
    }
    return $rates;
}

function match_plan(PDO $pdo, int $planId): ?array
{
    $statement = $pdo->prepare(
        "SELECT sp.*, f1.kickoff_at fixture_one_kickoff, f1.home_team fixture_one_home, f1.away_team fixture_one_away,
                f1.competition fixture_one_competition, f1.squad fixture_one_squad, f1.venue fixture_one_venue,
                f2.kickoff_at fixture_two_kickoff, f2.home_team fixture_two_home, f2.away_team fixture_two_away,
                f2.competition fixture_two_competition, f2.squad fixture_two_squad, f2.venue fixture_two_venue,
                CONCAT(c.first_name,' ',c.last_name) captain_name,
                CONCAT(v.first_name,' ',v.last_name) vice_captain_name
         FROM squad_plans sp
         JOIN fixtures f1 ON f1.id=sp.fixture_one_id
         LEFT JOIN fixtures f2 ON f2.id=sp.fixture_two_id
         LEFT JOIN users c ON c.id=sp.captain_id
         LEFT JOIN users v ON v.id=sp.vice_captain_id
         WHERE sp.id=:id LIMIT 1"
    );
    $statement->execute(['id' => $planId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function match_plan_fixtures(PDO $pdo, array $plan): array
{
    $ids = [(int) ($plan['fixture_one_id'] ?? 0)];
    if (!empty($plan['fixture_two_id'])) $ids[] = (int) $plan['fixture_two_id'];
    $fixtures = [];
    foreach ($ids as $id) {
        if ($id > 0 && ($fixture = match_get_fixture($pdo, $id))) $fixtures[] = $fixture;
    }
    return $fixtures;
}

function match_selected_players(PDO $pdo, int $planId): array
{
    $statement = $pdo->prepare(
        "SELECT u.id,u.first_name,u.last_name,u.member_number,u.team,u.position,spp.selection_status,spp.coach_note
         FROM squad_plan_players spp
         JOIN users u ON u.id=spp.player_id
         WHERE spp.squad_plan_id=:plan_id
         ORDER BY FIELD(spp.selection_status,'selected','standby'),u.first_name,u.last_name"
    );
    $statement->execute(['plan_id' => $planId]);
    return $statement->fetchAll();
}

function match_lineup(PDO $pdo, int $planId, int $fixtureId): ?array
{
    $statement = $pdo->prepare(
        "SELECT l.*, CONCAT(c.first_name,' ',c.last_name) captain_name,
                CONCAT(v.first_name,' ',v.last_name) vice_captain_name
         FROM lineups l
         LEFT JOIN users c ON c.id=l.captain_id
         LEFT JOIN users v ON v.id=l.vice_captain_id
         WHERE l.squad_plan_id=:plan_id AND l.fixture_id=:fixture_id LIMIT 1"
    );
    $statement->execute(['plan_id' => $planId, 'fixture_id' => $fixtureId]);
    $row = $statement->fetch();
    if (!$row) return null;

    $players = $pdo->prepare(
        "SELECT lp.*,u.first_name,u.last_name,u.position
         FROM lineup_players lp JOIN users u ON u.id=lp.player_id
         WHERE lp.lineup_id=:lineup_id
         ORDER BY lp.display_order ASC, u.first_name ASC"
    );
    $players->execute(['lineup_id' => $row['id']]);
    $row['players'] = $players->fetchAll();
    return $row;
}
