<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/portal-ui.php';
require_once __DIR__ . '/attendance.php';

function attendance_report_filters(array $source): array
{
    [$from, $to] = attendance_date_filter($source);
    $team = trim((string)($source['team'] ?? ''));
    if (!in_array($team, ['', 'Youth Team', 'Veteran Team'], true)) $team = '';

    $status = strtolower(trim((string)($source['status'] ?? '')));
    if (!in_array($status, ['', 'early', 'late', 'absent', 'excused'], true)) $status = '';

    $q = trim((string)($source['q'] ?? ''));
    if (strlen($q) > 100) $q = substr($q, 0, 100);

    $sessionId = max(0, (int)($source['session_id'] ?? 0));

    return compact('from', 'to', 'team', 'status', 'q', 'sessionId');
}

function attendance_report_role_sql(string $role): string
{
    if ($role === 'coach') {
        return "(u.role='player' OR LOWER(REPLACE(REPLACE(TRIM(COALESCE(u.membership_type,'')), '-', '_'), ' ', '_')) IN ('active_player','player'))";
    }
    return "u.role IN ('member','player')";
}

function attendance_report_query_parts(string $role, array $filters): array
{
    $where = [
        "DATE(s.starts_at) BETWEEN :from_date AND :to_date",
        "s.session_status <> 'cancelled'",
        attendance_report_role_sql($role),
    ];
    $params = [
        'from_date' => $filters['from'],
        'to_date' => $filters['to'],
    ];

    if ($filters['team'] !== '') {
        $where[] = 'u.team = :team';
        $params['team'] = $filters['team'];
    }
    if ($filters['status'] !== '') {
        $where[] = 'ar.status = :status';
        $params['status'] = $filters['status'];
    }
    if ($filters['sessionId'] > 0) {
        $where[] = 's.id = :session_id';
        $params['session_id'] = $filters['sessionId'];
    }
    if ($filters['q'] !== '') {
        $where[] = "(CONCAT_WS(' ',u.first_name,u.last_name) LIKE :search_name OR u.member_number LIKE :search_member OR s.title LIKE :search_session)";
        $search = '%' . $filters['q'] . '%';
        $params['search_name'] = $search;
        $params['search_member'] = $search;
        $params['search_session'] = $search;
    }

    return [implode(' AND ', $where), $params];
}

function attendance_report_url(string $path, array $filters, array $extra = []): string
{
    $query = [
        'from' => $filters['from'],
        'to' => $filters['to'],
    ];
    foreach (['team','status','q'] as $key) {
        if (($filters[$key] ?? '') !== '') $query[$key] = $filters[$key];
    }
    if (($filters['sessionId'] ?? 0) > 0) $query['session_id'] = (int)$filters['sessionId'];
    $query = array_merge($query, $extra);
    return $path . '?' . http_build_query($query);
}

function render_attendance_reports_page(string $role): void
{
    if (!in_array($role, ['admin', 'coach'], true)) {
        http_response_code(403);
        exit('Unsupported report role.');
    }

    portal_require_auth([$role]);
    $filters = attendance_report_filters($_GET);
    $rows = $people = $sessions = [];
    $dbError = null;
    $metrics = ['records'=>0,'early'=>0,'late'=>0,'absent'=>0,'excused'=>0,'rate'=>null];

    try {
        $pdo = database();
        [$whereSql, $params] = attendance_report_query_parts($role, $filters);

        $sessionWhere = $role === 'coach' ? "WHERE audience IN ('all','players')" : '';
        $sessionStmt = $pdo->query("SELECT id,title,starts_at,session_status FROM attendance_sessions {$sessionWhere} ORDER BY starts_at DESC LIMIT 200");
        $sessions = $sessionStmt->fetchAll();

        $metricStmt = $pdo->prepare(
            "SELECT COUNT(*) records,
                    COALESCE(SUM(ar.status='early'),0) early_count,
                    COALESCE(SUM(ar.status='late'),0) late_count,
                    COALESCE(SUM(ar.status='absent'),0) absent_count,
                    COALESCE(SUM(ar.status='excused'),0) excused_count
             FROM attendance_records ar
             JOIN attendance_sessions s ON s.id=ar.session_id
             JOIN users u ON u.id=ar.user_id
             WHERE {$whereSql}"
        );
        $metricStmt->execute($params);
        $m = $metricStmt->fetch() ?: [];
        $metrics['records'] = (int)($m['records'] ?? 0);
        $metrics['early'] = (int)($m['early_count'] ?? 0);
        $metrics['late'] = (int)($m['late_count'] ?? 0);
        $metrics['absent'] = (int)($m['absent_count'] ?? 0);
        $metrics['excused'] = (int)($m['excused_count'] ?? 0);
        $accountable = $metrics['early'] + $metrics['late'] + $metrics['absent'];
        $metrics['rate'] = $accountable > 0 ? round(100 * (($metrics['early'] + $metrics['late']) / $accountable), 1) : null;

        $peopleStmt = $pdo->prepare(
            "SELECT u.id,u.first_name,u.last_name,u.member_number,u.role,u.team,u.position,
                    COUNT(*) records,
                    COALESCE(SUM(ar.status='early'),0) early_count,
                    COALESCE(SUM(ar.status='late'),0) late_count,
                    COALESCE(SUM(ar.status='absent'),0) absent_count,
                    COALESCE(SUM(ar.status='excused'),0) excused_count
             FROM attendance_records ar
             JOIN attendance_sessions s ON s.id=ar.session_id
             JOIN users u ON u.id=ar.user_id
             WHERE {$whereSql}
             GROUP BY u.id,u.first_name,u.last_name,u.member_number,u.role,u.team,u.position
             ORDER BY u.first_name,u.last_name"
        );
        $peopleStmt->execute($params);
        $people = $peopleStmt->fetchAll();

        $detailStmt = $pdo->prepare(
            "SELECT ar.status,ar.checked_in_at,ar.source,ar.note,
                    s.id session_id,s.title,s.session_type,s.starts_at,s.venue,
                    u.id user_id,u.member_number,u.first_name,u.last_name,u.role,u.team,u.position
             FROM attendance_records ar
             JOIN attendance_sessions s ON s.id=ar.session_id
             JOIN users u ON u.id=ar.user_id
             WHERE {$whereSql}
             ORDER BY s.starts_at DESC,u.last_name,u.first_name
             LIMIT 1000"
        );
        $detailStmt->execute($params);
        $rows = $detailStmt->fetchAll();
    } catch (Throwable $e) {
        $dbError = 'Attendance reports are unavailable. Confirm the attendance database migrations have been imported.';
        error_log('[Attendance Reports] ' . $e->getMessage());
    }

    $pagePath = $role === 'admin' ? 'reports.php' : 'reports.php';
    $resetPath = BASE_URL . '/' . $role . '/' . $pagePath;
    $exportUrl = attendance_report_url(BASE_URL . '/attendance/export.php', $filters, ['portal_role'=>$role]);

    ob_start();
    ?>
    <?php if ($dbError): ?>
        <section class="erv-panel"><div class="erv-module-note"><span>Reports</span><h3>Attendance reports unavailable</h3><p><?= htmlspecialchars($dbError); ?></p></div></section>
    <?php else: ?>
        <section class="erv-kpi-grid">
            <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Attendance Rate</span><span class="erv-kpi-badge">Filtered</span></div><strong><?= $metrics['rate'] === null ? '—' : number_format((float)$metrics['rate'],1) . '%'; ?></strong><p>Early + Late divided by accountable attendance records.</p></article>
            <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Early</span><span class="erv-kpi-badge">On Time</span></div><strong><?= $metrics['early']; ?></strong><p>Check-ins recorded before the late threshold.</p></article>
            <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Late</span><span class="erv-kpi-badge">After Threshold</span></div><strong><?= $metrics['late']; ?></strong><p>Valid check-ins recorded after the late threshold.</p></article>
            <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Absent</span><span class="erv-kpi-badge">Missed</span></div><strong><?= $metrics['absent']; ?></strong><p>Finalized attendance records marked absent.</p></article>
        </section>

        <section class="erv-panel erv-space-top">
            <div class="erv-panel-header"><div><span>Report Filters</span><h2>Attendance History</h2></div><span class="erv-review-count"><?= $metrics['records']; ?> records</span></div>
            <form class="erv-report-filter erv-report-filter-advanced" method="get">
                <label>From<input type="date" name="from" value="<?= htmlspecialchars($filters['from']); ?>"></label>
                <label>To<input type="date" name="to" value="<?= htmlspecialchars($filters['to']); ?>"></label>
                <label>Team<select name="team"><option value="">All Teams</option><option value="Youth Team" <?= $filters['team']==='Youth Team'?'selected':''; ?>>Youth Team</option><option value="Veteran Team" <?= $filters['team']==='Veteran Team'?'selected':''; ?>>Veteran Team</option></select></label>
                <label>Status<select name="status"><option value="">All Statuses</option><?php foreach (['early','late','absent','excused'] as $status): ?><option value="<?= $status; ?>" <?= $filters['status']===$status?'selected':''; ?>><?= ucfirst($status); ?></option><?php endforeach; ?></select></label>
                <label>Session<select name="session_id"><option value="0">All Sessions</option><?php foreach ($sessions as $session): ?><option value="<?= (int)$session['id']; ?>" <?= $filters['sessionId']===(int)$session['id']?'selected':''; ?>><?= htmlspecialchars(date('d M Y',strtotime((string)$session['starts_at'])) . ' · ' . (string)$session['title']); ?></option><?php endforeach; ?></select></label>
                <label class="erv-report-search">Search<input type="search" name="q" value="<?= htmlspecialchars($filters['q']); ?>" placeholder="Name, member number or session"></label>
                <button class="erv-secondary-button" type="submit">Apply Filters</button>
                <a class="erv-filter-reset" href="<?= htmlspecialchars($resetPath); ?>">Reset</a>
                <a class="erv-export-link" href="<?= htmlspecialchars($exportUrl); ?>">Export Filtered CSV</a>
            </form>
        </section>

        <section class="erv-panel erv-space-top">
            <div class="erv-panel-header"><div><span>Performance Summary</span><h2><?= $role === 'coach' ? 'Active Players' : 'Players & Members'; ?></h2></div><span class="erv-review-count"><?= count($people); ?> people</span></div>
            <div class="erv-table-wrap"><table class="erv-table"><thead><tr><th>Person</th><th>Team / Position</th><th>Records</th><th>Early</th><th>Late</th><th>Absent</th><th>Excused</th><th>Rate</th></tr></thead><tbody>
            <?php if (!$people): ?><tr><td colspan="8">No attendance records match the selected filters.</td></tr><?php endif; ?>
            <?php foreach ($people as $person): $accountable=(int)$person['early_count']+(int)$person['late_count']+(int)$person['absent_count']; $rate=$accountable?round(100*((int)$person['early_count']+(int)$person['late_count'])/$accountable,1):null; ?>
                <tr>
                    <td><strong><?= htmlspecialchars(trim((string)$person['first_name'].' '.(string)$person['last_name'])); ?></strong><br><small><?= htmlspecialchars((string)($person['member_number'] ?: ucfirst((string)$person['role']))); ?></small></td>
                    <td><?= htmlspecialchars((string)($person['team'] ?: '—')); ?><br><small><?= htmlspecialchars((string)($person['position'] ?: '—')); ?></small></td>
                    <td><?= (int)$person['records']; ?></td><td><?= (int)$person['early_count']; ?></td><td><?= (int)$person['late_count']; ?></td><td><?= (int)$person['absent_count']; ?></td><td><?= (int)$person['excused_count']; ?></td>
                    <td><strong><?= $rate===null?'—':number_format($rate,1).'%'; ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </section>

        <section class="erv-panel erv-space-top">
            <div class="erv-panel-header"><div><span>Detailed History</span><h2>Attendance Records</h2></div><span class="erv-review-count"><?= count($rows); ?> shown</span></div>
            <div class="erv-table-wrap"><table class="erv-table"><thead><tr><th>Date / Session</th><th>Person</th><th>Team</th><th>Status</th><th>Check-in</th><th>Source</th><th>Note</th></tr></thead><tbody>
            <?php if (!$rows): ?><tr><td colspan="7">No detailed attendance records match the selected filters.</td></tr><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><strong><?= htmlspecialchars(date('d M Y · H:i',strtotime((string)$row['starts_at']))); ?></strong><br><small><?= htmlspecialchars((string)$row['title']); ?> · <?= htmlspecialchars(attendance_session_type_label((string)$row['session_type'])); ?></small></td>
                    <td><strong><?= htmlspecialchars(trim((string)$row['first_name'].' '.(string)$row['last_name'])); ?></strong><br><small><?= htmlspecialchars((string)($row['member_number'] ?: ucfirst((string)$row['role']))); ?></small></td>
                    <td><?= htmlspecialchars((string)($row['team'] ?: '—')); ?><br><small><?= htmlspecialchars((string)($row['position'] ?: '—')); ?></small></td>
                    <td><span class="erv-status <?= htmlspecialchars(attendance_status_class((string)$row['status'])); ?>"><?= htmlspecialchars(ucfirst((string)$row['status'])); ?></span></td>
                    <td><?= !empty($row['checked_in_at']) ? htmlspecialchars(date('H:i:s',strtotime((string)$row['checked_in_at']))) : '—'; ?></td>
                    <td><?= htmlspecialchars(ucfirst((string)($row['source'] ?: '—'))); ?></td>
                    <td><small><?= htmlspecialchars((string)($row['note'] ?: '—')); ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </section>
    <?php endif; ?>
    <?php
    $content = ob_get_clean();
    render_portal_page([
        'role' => $role,
        'title' => 'Attendance Reports',
        'eyebrow' => $role === 'admin' ? 'Club Operations' : 'Technical Team',
        'description' => 'Review attendance history, compare attendance rates, filter records and export the selected report to CSV.',
        'active' => 'reports.php',
        'content' => $content,
    ]);
}
