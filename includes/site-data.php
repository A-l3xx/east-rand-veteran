<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/match-prep.php';

function erv_try_database(): ?PDO
{
    try {
        $pdo = database();

        // Public pages must remain available even while a hosted database is
        // being created/imported. If the connection succeeds but the current
        // schema is incomplete, fall back to the website's built-in public
        // defaults instead of allowing a missing-table exception to cause an
        // HTTP 500 response.
        $publicTables = [
            'users',
            'fixtures',
            'teams',
            'club_roles',
            'club_settings',
            'sponsors',
            'media_items',
            'competitions',
            'competition_entries',
            'competition_matches',
        ];

        foreach ($publicTables as $table) {
            if (!database_table_exists($pdo, $table)) {
                error_log('[ERV Site Data] Public schema incomplete: missing table ' . $table);
                return null;
            }
        }

        return $pdo;
    } catch (Throwable $e) {
        error_log('[ERV Site Data] ' . $e->getMessage());
        return null;
    }
}

function erv_setting(PDO $pdo, string $key, string $default = ''): string
{
    try {
        $st=$pdo->prepare('SELECT setting_value FROM club_settings WHERE setting_key=:k LIMIT 1');
        $st->execute(['k'=>$key]);
        $v=$st->fetchColumn();
        return is_string($v) && $v!=='' ? $v : $default;
    } catch (Throwable $e) { return $default; }
}

function erv_team_label(string $key): string
{
    return match($key){'youth-team','first-team'=>'Youth Team','veteran-team'=>'Veteran Team',default=>ucwords(str_replace('-',' ',$key))};
}

function erv_comp_label(string $key): string
{
    return match($key){'league'=>'Four-Team Club League','external'=>'External Tournament','indoor'=>'Indoor Tournament','friendly'=>'Friendly',default=>ucwords(str_replace('-',' ',$key))};
}

function erv_opponent_code(string $name): string
{
    $words=preg_split('/\s+/',trim($name)) ?: [];
    $code=''; foreach(array_slice($words,0,3) as $w){$code.=strtoupper(substr($w,0,1));}
    return $code!==''?$code:'OPP';
}

function erv_public_fixtures(PDO $pdo, int $limit=100, bool $upcomingOnly=true): array
{
    $where=$upcomingOnly ? "status IN ('scheduled','postponed') AND kickoff_at>=DATE_SUB(NOW(), INTERVAL 1 DAY)" : "1=1";
    $st=$pdo->query("SELECT * FROM fixtures WHERE {$where} ORDER BY kickoff_at ASC LIMIT ".max(1,min(250,$limit)));
    $rows=$st->fetchAll(); $out=[];
    foreach($rows as $r){
        $ts=strtotime((string)$r['kickoff_at']); $home=(string)$r['home_team']; $away=(string)$r['away_team'];
        $opp=strcasecmp($home,'East Rand Veteran')===0?$away:$home;
        $out[]=$r+[
            'date_iso'=>date('Y-m-d',$ts),'date'=>date('d F Y',$ts),'day'=>date('d',$ts),'month'=>date('M',$ts),'time'=>date('H:i',$ts),
            'team_key'=>(string)$r['squad'],'team_label'=>erv_team_label((string)$r['squad']),
            'competition_key'=>(string)$r['competition'],'competition'=>erv_comp_label((string)$r['competition']),
            'location_type'=>strcasecmp($home,'East Rand Veteran')===0?'Home':(strcasecmp($away,'East Rand Veteran')===0?'Away':'Neutral'),
            'opponent_code'=>erv_opponent_code($opp)
        ];
    }
    return $out;
}

function erv_public_results(PDO $pdo, int $limit=100): array
{
    $st=$pdo->query("SELECT * FROM fixtures WHERE status='completed' AND home_score IS NOT NULL AND away_score IS NOT NULL ORDER BY kickoff_at DESC LIMIT ".max(1,min(250,$limit)));
    $rows=$st->fetchAll(); $out=[];
    foreach($rows as $r){
        $ts=strtotime((string)$r['kickoff_at']); $home=(string)$r['home_team']; $away=(string)$r['away_team'];
        $clubHome=strcasecmp($home,'East Rand Veteran')===0; $gf=$clubHome?(int)$r['home_score']:(int)$r['away_score']; $ga=$clubHome?(int)$r['away_score']:(int)$r['home_score'];
        $opp=$clubHome?$away:$home;
        $out[]=$r+[
            'date_iso'=>date('Y-m-d',$ts),'date'=>date('d F Y',$ts),'day'=>date('d',$ts),'month'=>date('M',$ts),
            'team_key'=>(string)$r['squad'],'team_label'=>erv_team_label((string)$r['squad']),
            'competition_key'=>(string)$r['competition'],'competition'=>erv_comp_label((string)$r['competition']),
            'opponent_code'=>erv_opponent_code($opp),'result'=>$gf>$ga?'win':($gf===$ga?'draw':'loss')
        ];
    }
    return $out;
}

function erv_public_players(PDO $pdo, string $team): array
{
    $st=$pdo->prepare("SELECT id,first_name,last_name,member_number,team,position,shirt_number,bio FROM users WHERE role='player' AND account_status='active' AND public_profile=1 AND team=:team ORDER BY COALESCE(shirt_number,999), first_name,last_name");
    $st->execute(['team'=>$team]); return $st->fetchAll();
}

function erv_club_roles(PDO $pdo): array
{
    $rows=$pdo->query("SELECT cr.role_key,cr.title,u.id,u.first_name,u.last_name,u.team,u.position FROM club_roles cr LEFT JOIN users u ON u.id=cr.user_id ORDER BY cr.sort_order,cr.id")->fetchAll();
    $out=[]; foreach($rows as $r){$out[(string)$r['role_key']]=$r;} return $out;
}

function erv_public_sponsors(PDO $pdo, int $limit=50): array
{
    $st=$pdo->query("SELECT * FROM sponsors WHERE status='active' AND is_public=1 AND (start_date IS NULL OR start_date<=CURDATE()) AND (end_date IS NULL OR end_date>=CURDATE()) ORDER BY sort_order,id LIMIT ".max(1,min(100,$limit)));
    return $st->fetchAll();
}

function erv_public_media(PDO $pdo, int $limit=60): array
{
    $st=$pdo->query("SELECT * FROM media_items WHERE status='published' AND is_public=1 ORDER BY media_date DESC,created_at DESC LIMIT ".max(1,min(100,$limit)));
    return $st->fetchAll();
}

function erv_public_competitions(PDO $pdo): array
{
    $rows=$pdo->query("SELECT * FROM competitions WHERE is_public=1 ORDER BY sort_order,id")->fetchAll();
    $out=[]; foreach($rows as $r){$out[(string)$r['competition_key']]=$r;} return $out;
}

function erv_competition_entries(PDO $pdo, int $competitionId): array
{
    $st=$pdo->prepare('SELECT * FROM competition_entries WHERE competition_id=:id ORDER BY sort_order,id'); $st->execute(['id'=>$competitionId]); return $st->fetchAll();
}

function erv_contact_summary(PDO $pdo): array
{
    $row=$pdo->query("SELECT COUNT(*) total,SUM(status='new') new_count,SUM(status='in_progress') in_progress_count FROM contact_enquiries")->fetch()?:[];
    return ['total'=>(int)($row['total']??0),'new'=>(int)($row['new_count']??0),'in_progress'=>(int)($row['in_progress_count']??0)];
}

function erv_competition_matches(PDO $pdo, int $competitionId): array
{
    $st=$pdo->prepare('SELECT * FROM competition_matches WHERE competition_id=:id ORDER BY kickoff_at,sort_order,id');
    $st->execute(['id'=>$competitionId]); return $st->fetchAll();
}

function erv_public_team_records(PDO $pdo): array
{
    $rows=$pdo->query('SELECT * FROM teams WHERE is_public=1 ORDER BY sort_order,id')->fetchAll();
    $out=[]; foreach($rows as $r)$out[(string)$r['team_key']]=$r; return $out;
}
