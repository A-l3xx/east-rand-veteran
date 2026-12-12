<?php

declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/portal-ui.php';
require_once __DIR__ . '/../includes/coach-experience.php';
portal_require_auth(['coach']);
$notices=[];$dbError=null;try{$notices=erv_coach_announcements(database(),30);}catch(Throwable $e){$dbError='Coach announcements will appear when the database is connected.';error_log('[Coach Announcements] '.$e->getMessage());}
ob_start(); ?>
<section class="erv-panel"><div class="erv-panel-header"><div><span>Technical Communication</span><h2>Coach & Club Announcements</h2></div><span class="erv-review-count"><?= count($notices); ?> notices</span></div><?php if($dbError): ?><div class="erv-module-note"><span>Database</span><h3>Communications ready</h3><p><?= htmlspecialchars($dbError); ?></p></div><?php else: ?><div class="erv-announcement-feed"><?php if(!$notices): ?><div class="erv-empty-state"><strong>No coach announcements published.</strong><span>All-club and coach-specific notices from administrators will appear here.</span></div><?php endif; ?><?php foreach($notices as $n): ?><article><div class="erv-announcement-meta"><span><?= htmlspecialchars(strtoupper((string)$n['audience'])); ?></span><time><?= htmlspecialchars(date('d M Y · H:i',strtotime((string)$n['published_at']))); ?></time></div><h3><?= htmlspecialchars((string)$n['title']); ?></h3><p><?= nl2br(htmlspecialchars((string)$n['body'])); ?></p><small><?= trim((string)($n['publisher_name']??''))!==''?'Published by '.htmlspecialchars(trim((string)$n['publisher_name'])):'Official club notice'; ?></small></article><?php endforeach; ?></div><?php endif; ?></section>
<?php $content=ob_get_clean();render_portal_page(['role'=>'coach','title'=>'Announcements','eyebrow'=>'Technical Communication','description'=>'Official club notices for the technical team, including all-club messages and coach-specific communication.','content'=>$content]);
