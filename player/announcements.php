<?php

declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/member-experience.php';
$notices=[];$dbError=null;try{$notices=erv_member_announcements(database(),'player',30);}catch(Throwable $e){$dbError='Announcements will appear when the portal database is connected.';error_log('[Player Announcements] '.$e->getMessage());}
ob_start(); ?>
<section class="erv-panel"><div class="erv-panel-header"><div><span>Official Communication</span><h2>Player & Club Announcements</h2></div><span class="erv-review-count"><?= count($notices); ?> notices</span></div><?php if($dbError): ?><div class="erv-module-note"><span>Database</span><h3>Communications ready</h3><p><?= htmlspecialchars($dbError); ?></p></div><?php else: ?><div class="erv-announcement-feed"><?php if(!$notices): ?><div class="erv-empty-state"><strong>No announcements published.</strong><span>Official player and all-club notices will appear here.</span></div><?php endif; ?><?php foreach($notices as $n): ?><article><div class="erv-announcement-meta"><span><?= htmlspecialchars(strtoupper((string)$n['audience'])); ?></span><time><?= htmlspecialchars(date('d M Y · H:i',strtotime((string)$n['published_at']))); ?></time></div><h3><?= htmlspecialchars((string)$n['title']); ?></h3><p><?= nl2br(htmlspecialchars((string)$n['body'])); ?></p><small><?= trim((string)($n['publisher_name']??''))!==''?'Published by '.htmlspecialchars(trim((string)$n['publisher_name'])):'Official club notice'; ?></small></article><?php endforeach; ?></div><?php endif; ?></section>
<?php $content=ob_get_clean();render_portal_page(['role'=>'player','title'=>'Announcements','eyebrow'=>'Club Communications','description'=>'Official notices published to players and the wider club membership.','content'=>$content]);
