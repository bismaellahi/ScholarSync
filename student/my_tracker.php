<?php
require_once __DIR__.'/../config/bootstrap.php';
require_login();
$pageTitle='Application Tracker';
$uid=(int)$_SESSION['user']['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $action=$_POST['action']??'';
    if($action==='add'){
        $title=trim($_POST['title']??'');$org=trim($_POST['organization']??'');
        $type=$_POST['type']??'scholarship';$deadline=$_POST['deadline']?:null;
        if($title!=='' && $org!=='' && in_array($type,['scholarship','internship'],true)){
            $st=$pdo->prepare('INSERT INTO application_tracker(user_id,title,organization,type,deadline,status,apply_url) VALUES(?,?,?,?,?,?,?)');
            $st->execute([$uid,$title,$org,$type,$deadline,'Saved',trim($_POST['apply_url']??'')]);
            flash('Opportunity added to your tracker.');
        }else flash('Please enter the title and organisation.','error');
    }elseif($action==='status'){
        $st=$pdo->prepare('UPDATE application_tracker SET status=? WHERE id=? AND user_id=?');
        if(in_array($_POST['status']??'', ['Saved','Applied','In Review','Accepted','Rejected'],true))$st->execute([$_POST['status'],(int)$_POST['id'],$uid]);
        flash('Application status updated.');
    }elseif($action==='delete'){
        $st=$pdo->prepare('DELETE FROM application_tracker WHERE id=? AND user_id=?');
        $st->execute([(int)$_POST['id'],$uid]);flash('Tracker item removed.');
    }
    go('/ScholarSync/student/application_tracker.php');
}
$st=$pdo->prepare('SELECT * FROM application_tracker WHERE user_id=? ORDER BY deadline IS NULL,deadline ASC,created_at DESC');
$st->execute([$uid]);$items=$st->fetchAll();
require __DIR__.'/../includes/header.php';
?>
<div class="page-intro"><div><span class="eyebrow">YOUR NEXT BIG MOVE</span><h2>Application Tracker</h2><p>Keep scholarship and internship applications organised from saving to decision.</p></div></div>
<div class="form-panel"><h3>＋ Add an opportunity</h3><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="add"><label>Opportunity title</label><input name="title" required><label>Organisation</label><input name="organization" required><label>Type</label><select name="type"><option value="scholarship">Scholarship</option><option value="internship">Internship</option></select><label>Deadline</label><input type="date" name="deadline"><label>Application link (optional)</label><input type="url" name="apply_url" placeholder="https://..."><button class="btn primary">Add to my tracker</button></form></div>
<div class="panel" style="margin-top:20px"><div class="panel-head"><div><span class="eyebrow">APPLICATION JOURNEY</span><h3>My saved applications</h3></div><span class="tag"><?=count($items)?> tracked</span></div>
<?php if(!$items):?><p class="empty">No applications tracked yet. Add your first scholarship or internship above.</p><?php endif;?>
<?php foreach($items as $item):?><div class="assignment-row"><div class="round-icon">◈</div><div class="grow"><b><?=h($item['title'])?></b><small><?=h($item['organization'])?> · <?=ucfirst(h($item['type']))?> · Deadline: <?=$item['deadline']?date('d M Y',strtotime($item['deadline'])):'Not set'?></small><?php if($item['apply_url']):?><small><a class="text-link" href="<?=h($item['apply_url'])?>" target="_blank" rel="noopener">Open application ↗</a></small><?php endif;?></div><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$item['id']?>"><select name="status" onchange="this.form.submit()"><?php foreach(['Saved','Applied','In Review','Accepted','Rejected'] as $status):?><option <?=$item['status']===$status?'selected':''?>><?=$status?></option><?php endforeach;?></select></form><form method="post" onsubmit="return confirm('Remove this tracker item?')"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$item['id']?>"><button class="btn dark">Remove</button></form></div><?php endforeach;?></div>
<?php require __DIR__.'/../includes/footer.php';?>