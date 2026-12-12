<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/coach-experience.php';

portal_require_auth(['coach']);
$players = [];
$dbError = null;
try {
    $players = erv_coach_roster(database(), 60);
} catch (Throwable $e) {
    $dbError = 'Player data will populate when the database is connected.';
    error_log('[Coach Players V35] ' . $e->getMessage());
}

$team = trim((string)($_GET['team'] ?? ''));
$position = trim((string)($_GET['position'] ?? ''));
$allowedTeams = ['', 'Youth Team', 'Veteran Team'];
if (!in_array($team, $allowedTeams, true)) $team = '';

$filtered = array_values(array_filter($players, static function($p) use ($team, $position) {
    $playerTeam = trim((string)($p['team'] ?? ''));
    if ($team !== '' && strcasecmp($playerTeam, $team) !== 0) return false;
    if ($position !== '' && strcasecmp((string)($p['position'] ?? ''), $position) !== 0) return false;
    return true;
}));
$youthCount = count(array_filter($players, static fn($p) => strcasecmp(trim((string)($p['team'] ?? '')), 'Youth Team') === 0));
$veteranCount = count(array_filter($players, static fn($p) => strcasecmp(trim((string)($p['team'] ?? '')), 'Veteran Team') === 0));

ob_start();
?>
<section class="erv-panel erv-coach-filter-panel">
    <form method="get" class="erv-coach-filter">
        <label>Player category
            <select name="team"><option value="">All categories</option><option value="Youth Team" <?= $team === 'Youth Team' ? 'selected' : ''; ?>>Youth</option><option value="Veteran Team" <?= $team === 'Veteran Team' ? 'selected' : ''; ?>>Veteran</option></select>
        </label>
        <label>Position
            <select name="position"><option value="">All positions</option><?php foreach (['GK','CB','LB','RB','LWB','RWB','CDM','CM','CAM','LM','RM','LW','RW','CF','ST'] as $p): ?><option <?= $position === $p ? 'selected' : ''; ?>><?= htmlspecialchars($p); ?></option><?php endforeach; ?></select>
        </label>
        <button class="erv-secondary-button" type="submit">Apply Filter</button>
        <a class="erv-text-button" href="players.php">Reset</a>
    </form>
</section>

<section class="erv-kpi-grid erv-space-top">
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Active Players</span><span class="erv-kpi-badge">Roster</span></div><strong><?= count($players); ?></strong><p>Approved Active Player accounts.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Youth</span><span class="erv-kpi-badge">Registration</span></div><strong><?= $youthCount; ?></strong><p>Players who selected Youth during registration.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Veteran</span><span class="erv-kpi-badge">Registration</span></div><strong><?= $veteranCount; ?></strong><p>Players who selected Veteran during registration.</p></article>
    <article class="erv-kpi"><div class="erv-kpi-top"><span class="erv-kpi-label">Shown</span><span class="erv-kpi-badge">Current Filter</span></div><strong><?= count($filtered); ?></strong><p>Players matching the selected filters.</p></article>
</section>

<section class="erv-panel">
    <div class="erv-panel-header"><div><span>Football Roster</span><h2>Players</h2></div><span class="erv-review-count"><?= count($filtered); ?> shown</span></div>
    <?php if ($dbError): ?>
        <div class="erv-module-note"><span>Database</span><h3>Roster module ready</h3><p><?= htmlspecialchars($dbError); ?></p></div>
    <?php else: ?>
        <div class="erv-player-grid">
            <?php if (!$filtered): ?><div class="erv-empty-state"><strong>No players match this filter.</strong><span>Adjust the category or position filter.</span></div><?php endif; ?>
            <?php foreach ($filtered as $p): $rate = $p['attendance']['rate'] ?? null; ?>
                <article class="erv-player-card">
                    <div class="erv-player-card-top">
                        <div class="erv-profile-avatar-large small"><?= htmlspecialchars(strtoupper(substr((string)$p['first_name'],0,1) . substr((string)$p['last_name'],0,1))); ?></div>
                        <div>
                            <span>#<?= htmlspecialchars((string)($p['shirt_number'] ?: '—')); ?> · <?= htmlspecialchars((string)($p['position'] ?: 'Position not provided')); ?></span>
                            <h3><?= htmlspecialchars(trim((string)$p['first_name'] . ' ' . (string)$p['last_name'])); ?></h3>
                            <p><?= htmlspecialchars((string)($p['team'] ?: 'Category not recorded')); ?> · <?= htmlspecialchars((string)($p['member_number'] ?: 'No member number')); ?></p>
                        </div>
                    </div>
                    <div class="erv-player-metrics">
                        <div><span>Attendance</span><strong><?= $rate === null ? '—' : number_format((float)$rate,1) . '%'; ?></strong><small class="erv-status <?= erv_coach_rate_class($rate === null ? null : (float)$rate); ?>"><?= htmlspecialchars(erv_coach_rate_label($rate === null ? null : (float)$rate)); ?></small></div>
                        <div><span>Category</span><strong style="font-size:1rem"><?= htmlspecialchars((string)($p['team'] ?: 'Not recorded')); ?></strong><small>Player selected at registration</small></div>
                        <div><span>Jersey / Positions</span><strong style="font-size:1rem">#<?= htmlspecialchars((string)($p['shirt_number'] ?: '—')); ?> · <?= htmlspecialchars((string)($p['position'] ?: '—')); ?></strong><small><?= htmlspecialchars((string)($p['secondary_position'] ? 'Secondary: '.$p['secondary_position'] : 'No secondary position')); ?></small></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="erv-module-note"><span>Responsibility</span><h3>The player chooses Youth or Veteran.</h3><p>The player category, jersey number and playing positions come from the approved membership application. The Coach reviews the roster and attendance but does not assign or change a player's Youth/Veteran category.</p></div>
</section>
<?php
$content = ob_get_clean();
render_portal_page([
    'role' => 'coach',
    'title' => 'Players',
    'eyebrow' => 'Technical Team',
    'description' => 'Review approved Youth and Veteran players, jersey numbers, positions and attendance.',
    'content' => $content,
]);
