<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../includes/attendance-reports.php';

portal_require_auth(['admin','coach']);
$user = portal_user() ?? [];
$role = (string) ($user['role'] ?? 'coach');
$filters = attendance_report_filters($_GET);

try {
    $pdo = database();
    [$whereSql, $params] = attendance_report_query_parts($role, $filters);
    $statement = $pdo->prepare(
        "SELECT s.title,s.session_type,s.starts_at,s.venue,u.member_number,u.first_name,u.last_name,u.role,u.team,u.position,
                ar.status,ar.checked_in_at,ar.source,ar.note
         FROM attendance_records ar
         JOIN attendance_sessions s ON s.id=ar.session_id
         JOIN users u ON u.id=ar.user_id
         WHERE {$whereSql}
         ORDER BY s.starts_at DESC,u.last_name,u.first_name"
    );
    $statement->execute($params);
    $rows = $statement->fetchAll();

    $filename = 'east-rand-veteran-attendance-' . $filters['from'] . '-to-' . $filters['to'] . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $out = fopen('php://output','wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out,['Session','Type','Session Date','Venue','Member Number','First Name','Last Name','Role','Team','Position','Status','Checked In','Source','Note']);
    foreach($rows as $row){
        fputcsv($out,[$row['title'],attendance_session_type_label((string)$row['session_type']),$row['starts_at'],$row['venue'],$row['member_number'],$row['first_name'],$row['last_name'],$row['role'],$row['team'],$row['position'],$row['status'],$row['checked_in_at'],$row['source'],$row['note']]);
    }
    fclose($out);
    exit;
} catch(Throwable $exception){
    error_log('[Attendance CSV Export V49] '.$exception->getMessage());
    $_SESSION['portal_notice']='Attendance export could not be generated because the database is unavailable.';
    header('Location: '.($role==='admin'?BASE_URL.'/admin/reports.php':BASE_URL.'/coach/reports.php'));
    exit;
}
