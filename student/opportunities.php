<?php
require_once __DIR__.'/../config/bootstrap.php';
require_login();
$pageTitle='Scholarships & internships';
$uid=(int)$_SESSION['user']['id'];

$pdo->exec("CREATE TABLE IF NOT EXISTS application_tracker (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(220) NOT NULL,
    organization VARCHAR(180) NOT NULL,
    type ENUM('scholarship','internship') NOT NULL,
    deadline DATE NULL,
    status ENUM('Saved','Applied','In Review','Accepted','Rejected') NOT NULL DEFAULT 'Saved',
    apply_url VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $action=$_POST['action']??'';
    if($action==='add' || $action==='save_listing'){
        $title=trim($_POST['title']??'');
        $org=trim($_POST['organization']??'');
        $type=$_POST['type']??'scholarship';
        $deadline=trim($_POST['deadline']??'');
        $deadline=$deadline!==''?$deadline:null;
        $url=trim($_POST['apply_url']??'');
        if($title!=='' && $org!=='' && in_array($type,['scholarship','internship'],true)){
            $st=$pdo->prepare('INSERT INTO application_tracker (user_id,title,organization,type,deadline,status,apply_url) VALUES (?,?,?,?,?,?,?)');
            $st->execute([$uid,$title,$org,$type,$deadline,'Saved',$url!==''?$url:null]);
            flash('Opportunity saved in your application tracker.');
        }else{
            flash('Please enter the opportunity title and organisation.','error');
        }
    }elseif($action==='status'){
        $status=$_POST['status']??'';
        if(in_array($status,['Saved','Applied','In Review','Accepted','Rejected'],true)){
            $st=$pdo->prepare('UPDATE application_tracker SET status=? WHERE id=? AND user_id=?');
            $st->execute([$status,(int)($_POST['id']??0),$uid]);
            flash('Application status updated.');
        }
    }elseif($action==='delete'){
        $st=$pdo->prepare('DELETE FROM application_tracker WHERE id=? AND user_id=?');
        $st->execute([(int)($_POST['id']??0),$uid]);
        flash('Application removed from your tracker.');
    }
    go('/ScholarSync/student/opportunities.php#tracker');
}

$type=$_GET['type']??'all';
$q=trim($_GET['q']??'');
$sql='SELECT * FROM opportunities WHERE (title LIKE ? OR organization LIKE ? OR description LIKE ?)';
$args=["%$q%","%$q%","%$q%"];
if(in_array($type,['scholarship','internship'],true)){
    $sql.=' AND type=?';
    $args[]=$type;
}
$sql.=' ORDER BY (deadline IS NULL),deadline ASC,created_at DESC';
$st=$pdo->prepare($sql);
$st->execute($args);
$items=$st->fetchAll();

$st=$pdo->prepare('SELECT * FROM application_tracker WHERE user_id=? ORDER BY deadline IS NULL,deadline ASC,created_at DESC');
$st->execute([$uid]);
$tracked=$st->fetchAll();

$officialOpportunities = [
 ['type'=>'scholarship','region'=>'Pakistan','title'=>'Chinese Government Scholarship 2027–28','organization'=>'HEC Pakistan · 61 seats','detail'=>'Bachelor’s, Master’s and PhD study in China. Check the HEC announcement for eligibility and the required CSC application too.','deadline'=>'05 Jan 2027','url'=>'https://www.hec.gov.pk/english/HECAnnouncements/Pages/CGS.aspx','source'=>'HEC official announcement'],
 ['type'=>'scholarship','region'=>'Pakistan','title'=>'US–Pakistan Knowledge Corridor PhD Scholarship','organization'=>'HEC Pakistan','detail'=>'PhD study opportunities at eligible US universities. Review the programme conditions and current application status on HEC.','deadline'=>'30 Mar 2027','url'=>'https://www.hec.gov.pk/english/scholarshipsgrants/US-Pakcorridor/Pages/How-to-Apply.aspx','source'=>'HEC programme page'],
 ['type'=>'scholarship','region'=>'Pakistan','title'=>'HEC Scholarships & Grants','organization'=>'Higher Education Commission Pakistan','detail'=>'Browse national and international scholarship announcements, eligibility criteria and application procedures.','deadline'=>'See official listing','url'=>'https://www.hec.gov.pk/english/scholarshipsgrants/pages/default.aspx','source'=>'HEC official portal'],
 ['type'=>'scholarship','region'=>'International','title'=>'DAAD Scholarship Database','organization'=>'German Academic Exchange Service','detail'=>'Search funding options for Pakistani students, graduates and researchers. Deadlines and eligibility vary by programme.','deadline'=>'Varies by programme','url'=>'https://www.daad.pk/en/find-funding/scholarship-database/','source'=>'DAAD Pakistan'],
 ['type'=>'scholarship','region'=>'International','title'=>'Erasmus Mundus Joint Masters','organization'=>'European Union · Erasmus+','detail'=>'Joint Master’s programmes; selected courses offer full scholarships for students from around the world.','deadline'=>'Varies by course','url'=>'https://erasmus-plus.ec.europa.eu/opportunities/individuals/students/erasmus-mundus-joint-masters','source'=>'European Commission'],
 ['type'=>'internship','region'=>'International','title'=>'UNICEF Internship Vacancies','organization'=>'UNICEF','detail'=>'Internships for eligible students and recent graduates. Open the live vacancy search to check current roles, locations and deadlines.','deadline'=>'See live vacancies','url'=>'https://jobs.unicef.org/en-us/Search/?pay-scale=internship&work-type=internship','source'=>'UNICEF Careers'],
 ['type'=>'internship','region'=>'International','title'=>'WHO Internship Programme','organization'=>'World Health Organization','detail'=>'Internships in public health and related technical or administrative areas. Specific vacancies have their own eligibility and deadlines.','deadline'=>'See current vacancies','url'=>'https://www.who.int/careers/internship-programme','source'=>'WHO Careers'],
 ['type'=>'internship','region'=>'International','title'=>'United Nations Internships','organization'=>'United Nations','detail'=>'Find UN internship openings by selecting “Internship” in the official UN careers portal.','deadline'=>'Varies by vacancy','url'=>'https://careers.un.org/','source'=>'United Nations Careers']
];
$directoryType=$_GET['directory_type']??'all';
$directoryRegion=$_GET['region']??'all';
$directorySearch=trim($_GET['directory_q']??'');
$visibleOpportunities=array_filter($officialOpportunities,function($o)use($directoryType,$directoryRegion,$directorySearch){
    $matchesType=$directoryType==='all'||$o['type']===$directoryType;
    $matchesRegion=$directoryRegion==='all'||$o['region']===$directoryRegion;
    $haystack=strtolower($o['title'].' '.$o['organization'].' '.$o['detail'].' '.$o['region']);
    $matchesSearch=$directorySearch===''||strpos($haystack,strtolower($directorySearch))!==false;
    return $matchesType&&$matchesRegion&&$matchesSearch;
});
require __DIR__.'/../includes/header.php';
?>
<div class="welcome-banner compact">
    <div><span class="eyebrow light">YOUR NEXT OPPORTUNITY</span><h2>Find a chance to grow.</h2><p>Explore verified official opportunity sources and manage every application in one place.</p></div>
    <div class="banner-art">✦</div>
</div>

<div class="panel" style="margin-bottom:20px">
    <div class="panel-head"><div><span class="eyebrow">LIVE OFFICIAL SOURCES</span><h3>Scholarships & internships</h3></div><span class="tag"><?=count($visibleOpportunities)?> opportunities</span></div>
    <p class="muted">Pakistan and international opportunities. Open the official source for the latest vacancy details, eligibility and closing date.</p>
    <form class="filter-bar" method="get" style="margin:16px 0">
        <input name="directory_q" value="<?=h($directorySearch)?>" placeholder="Search scholarships, internships...">
        <select name="directory_type"><option value="all">All types</option><option value="scholarship" <?=$directoryType==='scholarship'?'selected':''?>>Scholarships</option><option value="internship" <?=$directoryType==='internship'?'selected':''?>>Internships</option></select>
        <select name="region"><option value="all">All regions</option><option value="Pakistan" <?=$directoryRegion==='Pakistan'?'selected':''?>>Pakistan</option><option value="International" <?=$directoryRegion==='International'?'selected':''?>>International</option></select>
        <button class="btn dark" type="submit">Search</button>
    </form>
    <div class="opportunity-grid">
    <?php foreach($visibleOpportunities as $o): ?>
        <article class="op-card">
            <div class="op-top"><span class="tag <?=h($o['type'])?>"><?=ucfirst(h($o['type']))?></span><span class="muted small-text"><?=h($o['region'])?></span></div>
            <h3><?=h($o['title'])?></h3><b class="org"><?=h($o['organization'])?></b>
            <p><?=h($o['detail'])?></p>
            <div class="op-meta"><span>◷ Deadline: <b><?=h($o['deadline'])?></b></span></div>
            <p class="muted small-text">Source: <?=h($o['source'])?></p>
            <a class="btn primary full" href="<?=h($o['url'])?>" target="_blank" rel="noopener">View official opportunity ↗</a>
            <form method="post" style="margin-top:8px">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="save_listing">
                <input type="hidden" name="title" value="<?=h($o['title'])?>"><input type="hidden" name="organization" value="<?=h($o['organization'])?>">
                <input type="hidden" name="type" value="<?=h($o['type'])?>"><input type="hidden" name="apply_url" value="<?=h($o['url'])?>">
                <button class="btn dark full" type="submit">＋ Save to tracker</button>
            </form>
        </article>
    <?php endforeach; ?>
    </div>
    <?php if(!$visibleOpportunities): ?><p class="empty">No matching opportunities. Try another search or filter.</p><?php endif; ?>
    <p class="disclaimer">Listings link to official provider pages. Some are programme directories rather than individual vacancies; availability, eligibility and deadlines can change. Always confirm details on the provider’s website.</p>
</div>

<div class="panel" id="tracker" style="margin-bottom:20px">
    <div class="panel-head"><div><span class="eyebrow">YOUR APPLICATION JOURNEY</span><h3>My Application Tracker</h3></div><span class="tag"><?=count($tracked)?> tracked</span></div>
    <p class="muted">Save an opportunity above or add one manually, then update its progress.</p>
    <form method="post" class="form-panel" style="margin-top:14px">
        <input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="add">
        <label>Opportunity title</label><input name="title" required placeholder="e.g. Merit Scholarship">
        <label>Organisation</label><input name="organization" required placeholder="e.g. ABC Foundation">
        <label>Type</label><select name="type"><option value="scholarship">Scholarship</option><option value="internship">Internship</option></select>
        <label>Deadline</label><input type="date" name="deadline">
        <label>Application link (optional)</label><input type="url" name="apply_url" placeholder="https://...">
        <button class="btn primary" type="submit">＋ Add to my tracker</button>
    </form>
    <?php if(!$tracked): ?><p class="empty">No applications tracked yet. Save an opportunity above to start.</p><?php endif; ?>
    <?php foreach($tracked as $item): ?>
        <div class="assignment-row"><div class="round-icon">◈</div>
            <div class="grow"><b><?=h($item['title'])?></b><small><?=h($item['organization'])?> · <?=ucfirst(h($item['type']))?> · Deadline: <?=$item['deadline']?date('d M Y',strtotime($item['deadline'])):'Not set'?></small>
                <?php if(!empty($item['apply_url'])): ?><small><a class="text-link" href="<?=h($item['apply_url'])?>" target="_blank" rel="noopener">Open application ↗</a></small><?php endif; ?>
            </div>
            <form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$item['id']?>"><select name="status" onchange="this.form.submit()"><?php foreach(['Saved','Applied','In Review','Accepted','Rejected'] as $s): ?><option value="<?=$s?>" <?=$item['status']===$s?'selected':''?>><?=$s?></option><?php endforeach; ?></select></form>
            <form method="post" onsubmit="return confirm('Remove this application?')"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$item['id']?>"><button class="btn dark" type="submit">Remove</button></form>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel-head"><div><span class="eyebrow">COMMUNITY LISTINGS</span><h3>Opportunities shared by teachers</h3></div></div>
<form class="filter-bar" method="get"><input name="q" value="<?=h($q)?>" placeholder="Search by title, organisation..."><select name="type"><option value="all">All opportunities</option><option value="scholarship" <?=$type==='scholarship'?'selected':''?>>Scholarships</option><option value="internship" <?=$type==='internship'?'selected':''?>>Internships</option></select><button class="btn dark" type="submit">Filter</button></form>
<div class="opportunity-grid">
<?php foreach($items as $x): ?>
    <article class="op-card"><div class="op-top"><span class="tag <?=h($x['type'])?>"><?=ucfirst(h($x['type']))?></span><span class="muted small-text"><?=h($x['location']?:'Location not specified')?></span></div><h3><?=h($x['title'])?></h3><b class="org"><?=h($x['organization'])?></b><p><?=nl2br(h($x['description']))?></p><div class="op-meta"><span>◷ Deadline: <b><?=$x['deadline']?date('d M Y',strtotime($x['deadline'])):'Not specified'?></b></span><?php if($x['eligibility']): ?><span>✓ <?=h($x['eligibility'])?></span><?php endif; ?></div>
    <?php if(!empty($x['apply_url'])): ?><a class="btn primary full" href="<?=h($x['apply_url'])?>" target="_blank" rel="noopener">View application details ↗</a><?php endif; ?>
    <form method="post" style="margin-top:8px"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="save_listing"><input type="hidden" name="title" value="<?=h($x['title'])?>"><input type="hidden" name="organization" value="<?=h($x['organization'])?>"><input type="hidden" name="type" value="<?=h($x['type'])?>"><input type="hidden" name="deadline" value="<?=h($x['deadline']??'')?>"><input type="hidden" name="apply_url" value="<?=h($x['apply_url']??'')?>"><button class="btn dark full" type="submit">＋ Save to tracker</button></form>
    </article>
<?php endforeach; ?>
</div>
<?php if(!$items): ?><div class="panel empty">No teacher-posted opportunities yet.</div><?php endif; ?>
<?php require __DIR__.'/../includes/footer.php'; ?>
