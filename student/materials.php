<?php
require_once __DIR__.'/../config/bootstrap.php';
require_login();
$pageTitle='Study Material Library';
$allowed=['pdf','ppt','pptx','doc','docx'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(isset($_POST['delete_id'])){
  $q=$pdo->prepare('SELECT id,user_id,file_path FROM study_materials WHERE id=?');$q->execute([(int)$_POST['delete_id']]);$m=$q->fetch();
  if($m && (is_teacher() || (int)$m['user_id']===(int)$_SESSION['user']['id'])){if(is_file(__DIR__.'/../'.$m['file_path']))unlink(__DIR__.'/../'.$m['file_path']);$pdo->prepare('DELETE FROM study_materials WHERE id=?')->execute([$m['id']]);flash('Material deleted.');}
  go('/ScholarSync/student/materials.php');
 }
 $title=trim($_POST['title']??'');$subject=trim($_POST['subject']??'');
 if(!$title||!$subject||empty($_FILES['material']['name'])){flash('Please complete all fields and choose a file.','error');go('/ScholarSync/student/materials.php');}
 $ext=strtolower(pathinfo($_FILES['material']['name'],PATHINFO_EXTENSION));
 if(!in_array($ext,$allowed,true)||$_FILES['material']['error']!==UPLOAD_ERR_OK||$_FILES['material']['size']>10485760){flash('Use PDF, PPT, PPTX, DOC or DOCX up to 10 MB.','error');go('/ScholarSync/student/materials.php');}
 $name=bin2hex(random_bytes(16)).'.'.$ext;$dir=__DIR__.'/../uploads/materials/';
 if(!is_dir($dir))mkdir($dir,0755,true);
 if(move_uploaded_file($_FILES['material']['tmp_name'],$dir.$name)){$path='uploads/materials/'.$name;$q=$pdo->prepare('INSERT INTO study_materials(user_id,title,subject,file_path,original_name) VALUES(?,?,?,?,?)');$q->execute([$_SESSION['user']['id'],$title,$subject,$path,basename($_FILES['material']['name'])]);flash('Study material uploaded successfully.');}else{flash('Upload failed. Check folder permissions.','error');}
 go('/ScholarSync/student/materials.php');
}
$q=trim($_GET['q']??'');$sql='SELECT m.*,u.name AS uploader FROM study_materials m JOIN users u ON u.id=m.user_id';$args=[];
if($q!==''){$sql.=' WHERE m.title LIKE ? OR m.subject LIKE ?';$args=['%'.$q.'%','%'.$q.'%'];}$sql.=' ORDER BY m.created_at DESC';$st=$pdo->prepare($sql);$st->execute($args);$items=$st->fetchAll();
require __DIR__.'/../includes/header.php';
?>
<div class="panel"><div class="panel-head"><div><span class="eyebrow">YOUR KNOWLEDGE VAULT</span><h3>Share and organize learning resources</h3></div><span class="tag">PDF · PPT · DOC</span></div>
<form method="get" class="search-form"><input name="q" value="<?=h($q)?>" placeholder="Search by title or subject"><button class="btn primary">Search</button></form>
<form method="post" enctype="multipart/form-data" class="form-panel" style="margin:18px 0;padding:18px"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><h3>＋ Add study material</h3><label>Material title</label><input name="title" required maxlength="200" placeholder="e.g. Data Structures Notes"><label>Subject</label><input name="subject" required maxlength="120" placeholder="e.g. Computer Science"><label>Choose file (max 10 MB)</label><input type="file" name="material" required accept=".pdf,.ppt,.pptx,.doc,.docx"><button class="btn primary" style="margin-top:14px">Upload material</button></form>
<?php if(!$items):?><p class="empty">No study materials found. Upload your first resource above.</p><?php endif;?>
<?php foreach($items as $m):?><div class="assignment-row"><div class="round-icon">▤</div><div class="grow"><b><?=h($m['title'])?></b><small><?=h($m['subject'])?> · Uploaded by <?=h($m['uploader'])?> · <?=h($m['original_name'])?></small></div><a class="btn primary" href="/ScholarSync/<?=h($m['file_path'])?>" target="_blank" rel="noopener">Open / Download</a><?php if(is_teacher()||(int)$m['user_id']===(int)$_SESSION['user']['id']):?><form method="post" onsubmit="return confirm('Delete this material?')"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="delete_id" value="<?=$m['id']?>"><button class="btn dark">Delete</button></form><?php endif;?></div><?php endforeach;?></div>
<?php require __DIR__.'/../includes/footer.php';?>