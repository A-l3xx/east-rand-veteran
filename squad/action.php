<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/match-prep.php';

portal_require_auth(['coach','player']);

function squad_redirect(string $role, string $returnTo = ''): never
{
    if ($returnTo !== '' && str_starts_with($returnTo, BASE_URL . '/')) {
        header('Location: ' . $returnTo);
        exit;
    }
    header('Location: ' . ($role === 'player' ? BASE_URL . '/player/fixtures.php' : BASE_URL . '/coach/squad-builder.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    squad_redirect((string) (portal_user()['role'] ?? 'player'));
}

$user = portal_user() ?? [];
$role = (string) ($user['role'] ?? 'player');
$actorId = (int) ($user['id'] ?? 0);
$returnTo = (string) ($_POST['return_to'] ?? '');

if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['portal_notice'] = 'Your secure form session expired. Please try again.';
    squad_redirect($role, $returnTo);
}

$action = (string) ($_POST['action'] ?? '');

try {
    $pdo = database();

    if ($action === 'update_availability') {
        if ($role !== 'player') throw new RuntimeException('Only player accounts can submit match availability.');
        $fixtureId = filter_var($_POST['fixture_id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['availability_status'] ?? '');
        $note = trim(substr((string) ($_POST['note'] ?? ''), 0, 500));
        if (!$fixtureId || !in_array($status, ['available','doubtful','unavailable'], true)) {
            throw new RuntimeException('Select a valid fixture and availability status.');
        }
        $fixture = match_get_fixture($pdo, (int) $fixtureId);
        if (!$fixture || ($fixture['status'] ?? '') !== 'scheduled') throw new RuntimeException('That fixture is no longer open for availability updates.');
        if (new DateTimeImmutable((string)$fixture['kickoff_at']) <= new DateTimeImmutable('now')) throw new RuntimeException('Availability can no longer be changed after kickoff.');

        $team = trim((string) ($user['team'] ?? ''));
        if ($team !== '' && strcasecmp($team, match_team_scope((string) $fixture['squad'])) !== 0) {
            throw new RuntimeException('That fixture is assigned to a different squad.');
        }

        $statement = $pdo->prepare(
            "INSERT INTO player_match_availability (fixture_id,player_id,availability_status,note,responded_at)
             VALUES (:fixture_id,:player_id,:status,:note,NOW())
             ON DUPLICATE KEY UPDATE availability_status=VALUES(availability_status),note=VALUES(note),responded_at=NOW(),updated_at=NOW()"
        );
        $statement->execute([
            'fixture_id' => $fixtureId,
            'player_id' => $actorId,
            'status' => $status,
            'note' => $note !== '' ? $note : null,
        ]);
        $_SESSION['portal_notice'] = 'Match availability updated for ' . match_opponent($fixture) . '.';
        squad_redirect($role, $returnTo);
    }

    if ($role !== 'coach') throw new RuntimeException('Coach access is required for squad and lineup management.');

    if ($action === 'create_plan') {
        $title = trim(substr((string) ($_POST['title'] ?? ''), 0, 160));
        $fixtureOneId = filter_var($_POST['fixture_one_id'] ?? null, FILTER_VALIDATE_INT);
        $fixtureTwoId = filter_var($_POST['fixture_two_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $coachNote = trim(substr((string) ($_POST['coach_note'] ?? ''), 0, 2000));
        if ($title === '' || !$fixtureOneId) throw new RuntimeException('Add a plan title and primary fixture.');
        if ($fixtureTwoId && (int) $fixtureTwoId === (int) $fixtureOneId) throw new RuntimeException('Choose two different fixtures.');

        $fixtureOne = match_get_fixture($pdo, (int) $fixtureOneId);
        $fixtureTwo = $fixtureTwoId ? match_get_fixture($pdo, (int) $fixtureTwoId) : null;
        if (!$fixtureOne || ($fixtureOne['status'] ?? '') !== 'scheduled' || new DateTimeImmutable((string)$fixtureOne['kickoff_at']) <= new DateTimeImmutable('now')) throw new RuntimeException('The primary fixture is not available for squad planning.');
        if ($fixtureTwoId && (!$fixtureTwo || ($fixtureTwo['status'] ?? '') !== 'scheduled' || new DateTimeImmutable((string)$fixtureTwo['kickoff_at']) <= new DateTimeImmutable('now'))) throw new RuntimeException('The second fixture is not available for squad planning.');
        if ($fixtureTwo && ($fixtureTwo['squad'] ?? '') !== ($fixtureOne['squad'] ?? '')) throw new RuntimeException('A two-match squad plan must use fixtures from the same squad.');

        $insert = $pdo->prepare(
            "INSERT INTO squad_plans (title,team,fixture_one_id,fixture_two_id,status,coach_note,created_by)
             VALUES (:title,:team,:fixture_one_id,:fixture_two_id,'draft',:coach_note,:created_by)"
        );
        $insert->execute([
            'title' => $title,
            'team' => match_team_scope((string) $fixtureOne['squad']),
            'fixture_one_id' => $fixtureOneId,
            'fixture_two_id' => $fixtureTwoId,
            'coach_note' => $coachNote !== '' ? $coachNote : null,
            'created_by' => $actorId ?: null,
        ]);
        $planId = (int) $pdo->lastInsertId();
        $_SESSION['portal_notice'] = 'Match squad plan created. Select players, leadership and standby options below.';
        squad_redirect($role, BASE_URL . '/coach/squad-builder.php?plan_id=' . $planId);
    }

    if (in_array($action, ['save_squad','confirm_squad'], true)) {
        $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$planId) throw new RuntimeException('Invalid squad plan.');
        $plan = match_plan($pdo, (int) $planId);
        if (!$plan || ($plan['status'] ?? '') === 'archived') throw new RuntimeException('That squad plan is not available for editing.');

        $selectionInput = is_array($_POST['selection'] ?? null) ? $_POST['selection'] : [];
        $captainId = filter_var($_POST['captain_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $viceId = filter_var($_POST['vice_captain_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        if ($captainId && $viceId && $captainId === $viceId) throw new RuntimeException('Captain and vice-captain must be different players.');

        $team = (string) $plan['team'];
        $playersStmt = $pdo->prepare("SELECT id FROM users WHERE role='player' AND account_status='active' AND (team=:team OR team IS NULL OR team='')");
        $playersStmt->execute(['team' => $team]);
        $eligible = array_map('intval', array_column($playersStmt->fetchAll(), 'id'));
        $eligibleMap = array_fill_keys($eligible, true);

        $chosen = [];
        foreach ($selectionInput as $playerIdRaw => $selectionStatusRaw) {
            $playerId = (int) $playerIdRaw;
            $selectionStatus = (string) $selectionStatusRaw;
            if (!isset($eligibleMap[$playerId])) continue;
            if (!in_array($selectionStatus, ['selected','standby'], true)) continue;
            $chosen[$playerId] = $selectionStatus;
        }

        $selectedIds = array_keys(array_filter($chosen, fn(string $s): bool => $s === 'selected'));
        if ($captainId && !in_array($captainId, $selectedIds, true)) throw new RuntimeException('Captain must be in the selected match squad.');
        if ($viceId && !in_array($viceId, $selectedIds, true)) throw new RuntimeException('Vice-captain must be in the selected match squad.');

        if ($action === 'confirm_squad') {
            $fixtures = match_plan_fixtures($pdo, $plan);
            $minimum = match_minimum_squad_size($fixtures);
            if (count($selectedIds) < $minimum) throw new RuntimeException("Select at least {$minimum} players before confirming this squad.");
            if (!$captainId || !$viceId) throw new RuntimeException('Choose both a captain and vice-captain before confirming the squad.');
            $fixtureIds = array_map(fn(array $fixture): int => (int)$fixture['id'], $fixtures);
            if ($fixtureIds) {
                $conditions = [];
                $params = ['plan_id' => $planId];
                foreach ($fixtureIds as $index => $fixtureId) {
                    $keyOne = 'fixture_one_' . $index;
                    $keyTwo = 'fixture_two_' . $index;
                    $conditions[] = "fixture_one_id=:{$keyOne} OR fixture_two_id=:{$keyTwo}";
                    $params[$keyOne] = $fixtureId;
                    $params[$keyTwo] = $fixtureId;
                }
                $check = $pdo->prepare("SELECT COUNT(*) FROM squad_plans WHERE id<>:plan_id AND status='confirmed' AND (" . implode(' OR ', $conditions) . ')');
                $check->execute($params);
                if ((int)$check->fetchColumn() > 0) throw new RuntimeException('One of these fixtures already belongs to another confirmed squad plan. Archive or revise that plan first.');
            }
        }

        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM lineups WHERE squad_plan_id=:plan_id')->execute(['plan_id' => $planId]);
        $pdo->prepare('DELETE FROM squad_plan_players WHERE squad_plan_id=:plan_id')->execute(['plan_id' => $planId]);
        $insert = $pdo->prepare('INSERT INTO squad_plan_players (squad_plan_id,player_id,selection_status) VALUES (:plan_id,:player_id,:selection_status)');
        foreach ($chosen as $playerId => $selectionStatus) {
            $insert->execute(['plan_id' => $planId, 'player_id' => $playerId, 'selection_status' => $selectionStatus]);
        }
        $newStatus = $action === 'confirm_squad' ? 'confirmed' : 'draft';
        $update = $pdo->prepare('UPDATE squad_plans SET captain_id=:captain_id,vice_captain_id=:vice_id,status=:status,updated_at=NOW() WHERE id=:id');
        $update->execute(['captain_id' => $captainId, 'vice_id' => $viceId, 'status' => $newStatus, 'id' => $planId]);
        $pdo->commit();
        $_SESSION['portal_notice'] = $newStatus === 'confirmed'
            ? 'Match squad confirmed. The lineup builder is now available.'
            : 'Draft squad saved. You can continue refining the selection.';
        squad_redirect($role, BASE_URL . '/coach/squad-builder.php?plan_id=' . $planId);
    }

    if ($action === 'archive_plan') {
        $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$planId) throw new RuntimeException('Invalid squad plan.');
        $pdo->prepare("UPDATE squad_plans SET status='archived',updated_at=NOW() WHERE id=:id")->execute(['id' => $planId]);
        $_SESSION['portal_notice'] = 'Squad plan archived.';
        squad_redirect($role, BASE_URL . '/coach/squad-builder.php');
    }

    if ($action === 'save_lineup') {
        $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
        $fixtureId = filter_var($_POST['fixture_id'] ?? null, FILTER_VALIDATE_INT);
        $formation = trim((string) ($_POST['formation'] ?? '4-3-3'));
        $mode = (string) ($_POST['save_mode'] ?? 'draft');
        $captainId = filter_var($_POST['captain_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $viceId = filter_var($_POST['vice_captain_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $coachNote = trim(substr((string) ($_POST['coach_note'] ?? ''), 0, 2000));
        if (!$planId || !$fixtureId || !in_array($mode, ['draft','confirmed'], true)) throw new RuntimeException('Invalid lineup request.');

        $plan = match_plan($pdo, (int) $planId);
        if (!$plan || ($plan['status'] ?? '') !== 'confirmed') throw new RuntimeException('Confirm the match squad before building a lineup.');
        $planFixtureIds = [(int) $plan['fixture_one_id']];
        if (!empty($plan['fixture_two_id'])) $planFixtureIds[] = (int) $plan['fixture_two_id'];
        if (!in_array((int) $fixtureId, $planFixtureIds, true)) throw new RuntimeException('That fixture does not belong to this squad plan.');
        $fixture = match_get_fixture($pdo, (int) $fixtureId);
        if (!$fixture) throw new RuntimeException('Fixture not found.');

        $formations = match_formations();
        if (!isset($formations[$formation])) throw new RuntimeException('Choose a supported formation.');
        if (($fixture['competition'] ?? '') === 'indoor' && $formation !== '2-2 (Indoor)') throw new RuntimeException('Indoor fixtures use the 2-2 indoor formation in this module.');
        if (($fixture['competition'] ?? '') !== 'indoor' && $formation === '2-2 (Indoor)') throw new RuntimeException('The 2-2 formation is reserved for indoor fixtures.');

        $selected = match_selected_players($pdo, (int) $planId);
        $selectedIds = array_map('intval', array_column(array_filter($selected, fn(array $p): bool => $p['selection_status'] === 'selected'), 'id'));
        $selectedMap = array_fill_keys($selectedIds, true);

        $starterInput = is_array($_POST['starter'] ?? null) ? $_POST['starter'] : [];
        $starters = [];
        $used = [];
        foreach (match_formation_slots($formation) as $order => $slot) {
            $playerId = (int) ($starterInput[$slot] ?? 0);
            if ($playerId === 0) {
                if ($mode === 'confirmed') throw new RuntimeException('Assign a player to every starting position before confirming the lineup.');
                continue;
            }
            if (!isset($selectedMap[$playerId])) throw new RuntimeException('Every starter must come from the confirmed match squad.');
            if (isset($used[$playerId])) throw new RuntimeException('A player cannot occupy more than one starting position.');
            $used[$playerId] = true;
            $starters[] = ['player_id' => $playerId, 'slot' => $slot, 'order' => $order + 1];
        }

        $subInput = is_array($_POST['substitutes'] ?? null) ? $_POST['substitutes'] : [];
        $subs = [];
        $subOrder = 1;
        foreach ($subInput as $playerIdRaw) {
            $playerId = (int) $playerIdRaw;
            if (!$playerId || !isset($selectedMap[$playerId]) || isset($used[$playerId])) continue;
            $used[$playerId] = true;
            $subs[] = ['player_id' => $playerId, 'order' => $subOrder++];
        }

        $starterIds = array_column($starters, 'player_id');
        if ($captainId && !isset($selectedMap[$captainId])) throw new RuntimeException('Match captain must come from the confirmed match squad.');
        if ($viceId && !isset($selectedMap[$viceId])) throw new RuntimeException('Match vice-captain must come from the confirmed match squad.');
        if ($captainId && $viceId && $captainId === $viceId) throw new RuntimeException('Captain and vice-captain must be different players.');
        if ($mode === 'confirmed') {
            if (!$captainId || !$viceId) throw new RuntimeException('Choose match captain and vice-captain before confirming the lineup.');
            if (!in_array($captainId, $starterIds, true)) throw new RuntimeException('Match captain must be in the starting lineup.');
            if (!in_array($viceId, $starterIds, true)) throw new RuntimeException('Match vice-captain must be in the starting lineup.');
        }

        $pdo->beginTransaction();
        $find = $pdo->prepare('SELECT id FROM lineups WHERE squad_plan_id=:plan_id AND fixture_id=:fixture_id LIMIT 1 FOR UPDATE');
        $find->execute(['plan_id' => $planId, 'fixture_id' => $fixtureId]);
        $lineupId = (int) ($find->fetchColumn() ?: 0);
        if ($lineupId) {
            $update = $pdo->prepare('UPDATE lineups SET formation=:formation,status=:status,captain_id=:captain_id,vice_captain_id=:vice_id,coach_note=:coach_note,updated_at=NOW() WHERE id=:id');
            $update->execute(['formation'=>$formation,'status'=>$mode,'captain_id'=>$captainId,'vice_id'=>$viceId,'coach_note'=>$coachNote !== '' ? $coachNote : null,'id'=>$lineupId]);
            $pdo->prepare('DELETE FROM lineup_players WHERE lineup_id=:id')->execute(['id' => $lineupId]);
        } else {
            $insertLineup = $pdo->prepare("INSERT INTO lineups (squad_plan_id,fixture_id,formation,status,captain_id,vice_captain_id,coach_note,created_by) VALUES (:plan_id,:fixture_id,:formation,:status,:captain_id,:vice_id,:coach_note,:created_by)");
            $insertLineup->execute(['plan_id'=>$planId,'fixture_id'=>$fixtureId,'formation'=>$formation,'status'=>$mode,'captain_id'=>$captainId,'vice_id'=>$viceId,'coach_note'=>$coachNote !== '' ? $coachNote : null,'created_by'=>$actorId ?: null]);
            $lineupId = (int) $pdo->lastInsertId();
        }
        $insertPlayer = $pdo->prepare('INSERT INTO lineup_players (lineup_id,player_id,lineup_role,slot_code,display_order) VALUES (:lineup_id,:player_id,:role,:slot,:display_order)');
        foreach ($starters as $starter) {
            $insertPlayer->execute(['lineup_id'=>$lineupId,'player_id'=>$starter['player_id'],'role'=>'starter','slot'=>$starter['slot'],'display_order'=>$starter['order']]);
        }
        foreach ($subs as $sub) {
            $insertPlayer->execute(['lineup_id'=>$lineupId,'player_id'=>$sub['player_id'],'role'=>'substitute','slot'=>null,'display_order'=>$sub['order']]);
        }
        $pdo->commit();
        $_SESSION['portal_notice'] = $mode === 'confirmed' ? 'Match-day lineup confirmed.' : 'Draft lineup saved.';
        squad_redirect($role, BASE_URL . '/coach/lineup.php?plan_id=' . $planId . '&fixture_id=' . $fixtureId);
    }

    throw new RuntimeException('Unsupported match preparation action.');
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[Squad Action] ' . $exception->getMessage());
    $_SESSION['portal_notice'] = $exception->getMessage();
    squad_redirect($role, $returnTo);
}
