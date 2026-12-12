<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../config/database.php';

portal_require_auth(['admin']);

function back(string $fallback): never {
    $to=(string)($_POST['return_to']??'');
    if($to==='' || !str_starts_with($to, BASE_URL.'/admin/')) $to=BASE_URL.'/admin/'.$fallback;
    header('Location: '.$to); exit;
}
function val(string $k): string { return trim((string)($_POST[$k]??'')); }
function intv(string $k): ?int { $v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT); return $v===false?null:(int)$v; }
function nullable(string $v): ?string { return $v===''?null:$v; }

if($_SERVER['REQUEST_METHOD']!=='POST') back('dashboard.php');
if(!csrf_verify((string)($_POST['csrf_token']??''))){$_SESSION['portal_notice']='Your secure form session expired. Please try again.';back('dashboard.php');}
$action=val('action');
$user=portal_user()??[]; $adminId=(int)($user['id']??0);
try{
    $pdo=database();
    switch($action){
        case 'update_player':
            $id=intv('user_id'); if(!$id) throw new RuntimeException('Choose a valid player.');
            $bio=val('bio'); $public=isset($_POST['public_profile'])?1:0;
            $st=$pdo->prepare("UPDATE users SET bio=:bio,public_profile=:public WHERE id=:id AND role='player'");
            $st->execute(['bio'=>nullable($bio),'public'=>$public,'id'=>$id]);
            $_SESSION['portal_notice']='Player record updated.'; back('players.php');
        case 'update_team':
            $id=intv('team_id');$name=val('name');if(!$id||$name==='')throw new RuntimeException('Team name is required.');
            $pdo->prepare('UPDATE teams SET name=:n,description=:d,image_path=:i,is_public=:p,sort_order=:o WHERE id=:id')->execute(['n'=>$name,'d'=>nullable(val('description')),'i'=>nullable(val('image_path')),'p'=>isset($_POST['is_public'])?1:0,'o'=>intv('sort_order')??0,'id'=>$id]);
            $_SESSION['portal_notice']='Team record updated.';back('teams.php');
        case 'assign_role':
            $key=val('role_key'); $uid=intv('user_id');
            if(!in_array($key,['club_captain','club_vice_captain','head_coach','assistant_coach','chairperson','deputy_chairperson','secretary','treasurer','team_manager'],true)) throw new RuntimeException('Invalid club role.');
            $st=$pdo->prepare('UPDATE club_roles SET user_id=:uid WHERE role_key=:k'); $st->execute(['uid'=>$uid?:null,'k'=>$key]);
            $_SESSION['portal_notice']='Club leadership assignment updated.'; back('teams.php');
        case 'update_result':
            $id=intv('fixture_id'); $hs=intv('home_score'); $as=intv('away_score');
            if(!$id || $hs===null || $as===null || $hs<0 || $as<0) throw new RuntimeException('Enter a valid score.');
            $st=$pdo->prepare("UPDATE fixtures SET home_score=:h,away_score=:a,status='completed' WHERE id=:id");$st->execute(['h'=>$hs,'a'=>$as,'id'=>$id]);
            $_SESSION['portal_notice']='Match result saved and published.'; back('results.php');
        case 'clear_result':
            $id=intv('fixture_id'); if(!$id) throw new RuntimeException('Invalid fixture.');
            $pdo->prepare("UPDATE fixtures SET home_score=NULL,away_score=NULL,status='scheduled' WHERE id=:id")->execute(['id'=>$id]);
            $_SESSION['portal_notice']='Result cleared and fixture returned to scheduled.'; back('results.php');
        case 'create_fine':
            $uid=intv('user_id'); $reason=val('reason'); $amount=(float)($_POST['amount']??0); $issued=val('issued_at');
            if(!$uid||$reason===''||$amount<=0||$issued==='') throw new RuntimeException('Complete the fine details.');
            $st=$pdo->prepare("INSERT INTO fines(user_id,reason,amount,status,issued_at,created_by) VALUES(:u,:r,:a,'unpaid',:d,:c)");$st->execute(['u'=>$uid,'r'=>$reason,'a'=>$amount,'d'=>$issued,'c'=>$adminId]);
            $_SESSION['portal_notice']='Fine issued.'; back('fines.php');
        case 'fine_status':
            $id=intv('fine_id'); $status=val('status'); if(!$id||!in_array($status,['unpaid','paid','waived'],true)) throw new RuntimeException('Invalid fine status.');
            $paid=$status==='paid'?date('Y-m-d H:i:s'):null; $pdo->prepare('UPDATE fines SET status=:s,paid_at=:p WHERE id=:id')->execute(['s'=>$status,'p'=>$paid,'id'=>$id]);
            $_SESSION['portal_notice']='Fine status updated.'; back('fines.php');
        case 'create_sponsor':
            $name=val('name'); $tier=val('tier'); if($name==='') throw new RuntimeException('Sponsor name is required.');
            $allowed=['principal','club','community','kit','transport','matchday','tournament','media','other']; if(!in_array($tier,$allowed,true))$tier='other';
            $st=$pdo->prepare("INSERT INTO sponsors(name,tier,website_url,logo_path,description,start_date,end_date,status,is_public,sort_order) VALUES(:n,:t,:w,:l,:d,:sd,:ed,:s,:p,:o)");
            $st->execute(['n'=>$name,'t'=>$tier,'w'=>nullable(val('website_url')),'l'=>nullable(val('logo_path')),'d'=>nullable(val('description')),'sd'=>nullable(val('start_date')),'ed'=>nullable(val('end_date')),'s'=>val('status')?:'active','p'=>isset($_POST['is_public'])?1:0,'o'=>intv('sort_order')??0]);
            $_SESSION['portal_notice']='Sponsor record created.'; back('sponsors.php');
        case 'sponsor_status':
            $id=intv('sponsor_id'); if(!$id)throw new RuntimeException('Invalid sponsor.');
            $status=val('status');if(!in_array($status,['prospect','active','expired','inactive'],true))throw new RuntimeException('Invalid status.');
            $pdo->prepare('UPDATE sponsors SET status=:s,is_public=:p WHERE id=:id')->execute(['s'=>$status,'p'=>isset($_POST['is_public'])?1:0,'id'=>$id]);
            $_SESSION['portal_notice']='Sponsor updated.';back('sponsors.php');
        case 'create_media':
            $title=val('title');$path=val('file_path');if($title===''||$path==='')throw new RuntimeException('Media title and file path are required.');
            $type=val('media_type');$cat=val('category');if(!in_array($type,['image','video'],true))$type='image';if(!in_array($cat,['matches','training','tournaments','community','other'],true))$cat='other';
            $st=$pdo->prepare("INSERT INTO media_items(media_type,category,title,caption,file_path,thumbnail_path,media_date,status,is_public,uploaded_by) VALUES(:mt,:c,:t,:cp,:f,:th,:d,:s,:p,:u)");
            $st->execute(['mt'=>$type,'c'=>$cat,'t'=>$title,'cp'=>nullable(val('caption')),'f'=>$path,'th'=>nullable(val('thumbnail_path')),'d'=>nullable(val('media_date')),'s'=>val('status')?:'published','p'=>isset($_POST['is_public'])?1:0,'u'=>$adminId]);
            $_SESSION['portal_notice']='Media record created.';back('gallery.php');
        case 'media_status':
            $id=intv('media_id');$status=val('status');if(!$id||!in_array($status,['draft','published','archived'],true))throw new RuntimeException('Invalid media status.');
            $pdo->prepare('UPDATE media_items SET status=:s,is_public=:p WHERE id=:id')->execute(['s'=>$status,'p'=>isset($_POST['is_public'])?1:0,'id'=>$id]);
            $_SESSION['portal_notice']='Media record updated.';back('gallery.php');
        case 'save_competition':
            $key=val('competition_key');$name=val('name');$type=val('competition_type'); if($key===''||$name==='')throw new RuntimeException('Competition key and name are required.');
            if(!preg_match('/^[a-z0-9-]+$/',$key))throw new RuntimeException('Competition key may only contain lowercase letters, numbers and hyphens.');
            if(!in_array($type,['league','external','indoor','friendly','other'],true))$type='other';
            $sql="INSERT INTO competitions(competition_key,name,competition_type,season,start_date,end_date,venue,format_label,squad_size,status,description,is_public,sort_order)
                  VALUES(:k,:n,:t,:season,:sd,:ed,:v,:f,:ss,:st,:d,:p,:o)
                  ON DUPLICATE KEY UPDATE name=VALUES(name),competition_type=VALUES(competition_type),season=VALUES(season),start_date=VALUES(start_date),end_date=VALUES(end_date),venue=VALUES(venue),format_label=VALUES(format_label),squad_size=VALUES(squad_size),status=VALUES(status),description=VALUES(description),is_public=VALUES(is_public),sort_order=VALUES(sort_order)";
            $pdo->prepare($sql)->execute(['k'=>$key,'n'=>$name,'t'=>$type,'season'=>nullable(val('season')),'sd'=>nullable(val('start_date')),'ed'=>nullable(val('end_date')),'v'=>nullable(val('venue')),'f'=>nullable(val('format_label')),'ss'=>intv('squad_size'),'st'=>val('status')?:'upcoming','d'=>nullable(val('description')),'p'=>isset($_POST['is_public'])?1:0,'o'=>intv('sort_order')??0]);
            $_SESSION['portal_notice']='Competition saved.';back('tournament.php');
        case 'save_entry':
            $cid=intv('competition_id');$name=val('team_name'); if(!$cid||$name==='')throw new RuntimeException('Competition and team are required.');
            $p=max(0,intv('played')??0);$w=max(0,intv('won')??0);$d=max(0,intv('drawn')??0);$l=max(0,intv('lost')??0);$gf=max(0,intv('goals_for')??0);$ga=max(0,intv('goals_against')??0);$pts=max(0,intv('points')??($w*3+$d));
            $sql="INSERT INTO competition_entries(competition_id,team_name,played,won,drawn,lost,goals_for,goals_against,points,sort_order) VALUES(:c,:n,:p,:w,:d,:l,:gf,:ga,:pts,:o) ON DUPLICATE KEY UPDATE played=VALUES(played),won=VALUES(won),drawn=VALUES(drawn),lost=VALUES(lost),goals_for=VALUES(goals_for),goals_against=VALUES(goals_against),points=VALUES(points),sort_order=VALUES(sort_order)";
            $pdo->prepare($sql)->execute(['c'=>$cid,'n'=>$name,'p'=>$p,'w'=>$w,'d'=>$d,'l'=>$l,'gf'=>$gf,'ga'=>$ga,'pts'=>$pts,'o'=>intv('sort_order')??0]);
            $_SESSION['portal_notice']='Competition entry saved.';back('tournament.php');
        case 'save_competition_match':
            $cid=intv('competition_id');$home=val('home_team');$away=val('away_team');$kick=val('kickoff_at');if(!$cid||$home===''||$away===''||$kick==='')throw new RuntimeException('Complete the competition match details.');
            $dt=DateTimeImmutable::createFromFormat('Y-m-d\TH:i',$kick);if(!$dt)throw new RuntimeException('Invalid kickoff date/time.');
            $pdo->prepare("INSERT INTO competition_matches(competition_id,stage,home_team,away_team,kickoff_at,venue,status,sort_order) VALUES(:c,:s,:h,:a,:k,:v,'scheduled',:o)")->execute(['c'=>$cid,'s'=>nullable(val('stage')),'h'=>$home,'a'=>$away,'k'=>$dt->format('Y-m-d H:i:s'),'v'=>nullable(val('venue')),'o'=>intv('sort_order')??0]);
            $_SESSION['portal_notice']='Competition match saved.';back('tournament.php');
        case 'publish_announcement':
            $title=val('title');$body=val('body');$aud=val('audience');if($title===''||$body==='')throw new RuntimeException('Title and message are required.');if(!in_array($aud,['all','member','player','coach','admin'],true))$aud='all';
            $pdo->prepare('INSERT INTO announcements(title,body,audience,published_by) VALUES(:t,:b,:a,:u)')->execute(['t'=>$title,'b'=>$body,'a'=>$aud,'u'=>$adminId]);
            $_SESSION['portal_notice']='Announcement published.';back('announcements.php');
        case 'enquiry_status':
            $id=intv('enquiry_id');$status=val('status');if(!$id||!in_array($status,['new','in_progress','resolved','closed'],true))throw new RuntimeException('Invalid enquiry status.');
            $pdo->prepare('UPDATE contact_enquiries SET status=:s,admin_note=:n,assigned_to=:u WHERE id=:id')->execute(['s'=>$status,'n'=>nullable(val('admin_note')),'u'=>$adminId,'id'=>$id]);
            $_SESSION['portal_notice']='Enquiry updated.';back('enquiries.php');
        case 'save_settings':
            $keys=['club_name','club_slogan','home_ground','club_address','public_phone','public_email','current_season'];
            $st=$pdo->prepare("INSERT INTO club_settings(setting_key,setting_value,updated_by) VALUES(:k,:v,:u) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by)");
            foreach($keys as $k)$st->execute(['k'=>$k,'v'=>val($k),'u'=>$adminId]);
            $_SESSION['portal_notice']='Club settings saved.';back('settings.php');
        default: throw new RuntimeException('Unsupported administration action.');
    }
}catch(Throwable $e){error_log('[Admin Content Action] '.$e->getMessage());$_SESSION['portal_notice']=$e->getMessage();back('dashboard.php');}
