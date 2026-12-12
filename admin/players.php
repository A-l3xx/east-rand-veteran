<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/portal-ui.php';
require_once __DIR__.'/../includes/csrf.php';
require_once __DIR__.'/../config/database.php';
portal_require_auth(['admin']);

$players=[];$dbError=null;
try{
    $players=database()->query("SELECT id,first_name,last_name,member_number,team,position,secondary_position,shirt_number,bio,public_profile,account_status,updated_at FROM users WHERE role='player' ORDER BY FIELD(team,'Youth Team','Veteran Team'),account_status,first_name,last_name")->fetchAll();
}catch(Throwable $e){$dbError=$e->getMessage();}
ob_start();
?>
<?php if($dbError):?><div class="erv-portal-alert"><?=htmlspecialchars($dbError)?></div><?php endif;?>
<section class="erv-panel">
    <div class="erv-panel-header"><div><span>Football Records</span><h2>Player Directory</h2></div><strong><?=count($players)?> records</strong></div>
    <div class="erv-module-note"><span>Registration ownership</span><h3>Football identity comes from the player's application.</h3><p>Admin can maintain public-profile details, but Youth/Veteran category, jersey number and playing positions are selected by the player during registration and saved automatically when approved.</p></div>
    <div class="erv-table-wrap"><table class="erv-table">
        <thead><tr><th>Player</th><th>Member No.</th><th>Category</th><th>Jersey</th><th>Positions</th><th>Public Bio</th><th>Public</th><th>Update</th></tr></thead>
        <tbody>
        <?php if(!$players):?><tr><td colspan="8">No approved player records yet. Approved Active Player applications will appear here.</td></tr><?php endif;?>
        <?php foreach($players as $p):?>
            <tr>
                <td><strong><?=htmlspecialchars($p['first_name'].' '.$p['last_name'])?></strong><br><small><?=htmlspecialchars(ucfirst($p['account_status']))?></small></td>
                <td><?=htmlspecialchars((string)($p['member_number']??'—'))?></td>
                <td><span class="erv-status"><?=htmlspecialchars((string)($p['team']?:'Not recorded'))?></span></td>
                <td><strong>#<?=htmlspecialchars((string)($p['shirt_number']??'—'))?></strong><br><small>Selected at registration</small></td>
                <td><strong><?=htmlspecialchars((string)($p['position']??'—'))?></strong><?php if(!empty($p['secondary_position'])):?><br><small>Secondary: <?=htmlspecialchars((string)$p['secondary_position'])?></small><?php endif;?></td>
                <td><input name="bio" form="player-<?=(int)$p['id']?>" value="<?=htmlspecialchars((string)($p['bio']??''))?>" placeholder="Short public player bio"></td>
                <td><label><input type="checkbox" name="public_profile" form="player-<?=(int)$p['id']?>" value="1" <?=$p['public_profile']?'checked':''?>> Show</label></td>
                <td><form id="player-<?=(int)$p['id']?>" method="post" action="content-action.php"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrf_token())?>"><input type="hidden" name="action" value="update_player"><input type="hidden" name="user_id" value="<?=(int)$p['id']?>"><input type="hidden" name="return_to" value="<?=BASE_URL?>/admin/players.php"><button class="erv-primary-button">Save</button></form></td>
            </tr>
        <?php endforeach;?>
        </tbody>
    </table></div>
</section>
<?php
$content=ob_get_clean();
render_portal_page(['role'=>'admin','title'=>'Players','eyebrow'=>'Player Records','description'=>'Manage public player profile details while preserving the category, jersey number and positions selected during registration.','content'=>$content]);
