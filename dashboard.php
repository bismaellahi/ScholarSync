
<?php
require_once __DIR__.'/config/bootstrap.php';
require_login();

$pageTitle = 'Good '.(date('H')<12?'morning':(date('H')<18?'afternoon':'evening')).', '.$_SESSION['user']['name'];

// 8 ready-made notes + teacher uploaded notes
$readyMadeNotes = 8;
$uploadedNotes = (int)$pdo->query('SELECT COUNT(*) FROM notes')->fetchColumn();
$n = $readyMadeNotes + $uploadedNotes;

$o = $pdo->query(
    "SELECT COUNT(*) FROM opportunities WHERE deadline>=CURDATE() OR deadline IS NULL"
)->fetchColumn();

$s = $pdo->prepare(
    'SELECT COUNT(*) FROM schedule_events WHERE user_id IS NULL OR user_id=?'
);
$s->execute([$_SESSION['user']['id']]);
$events = $s->fetchColumn();

$latest = $pdo->query(
    'SELECT * FROM opportunities ORDER BY created_at DESC LIMIT 4'
)->fetchAll();

$up = $pdo->prepare(
    'SELECT * FROM schedule_events
     WHERE (user_id IS NULL OR user_id=?)
     AND event_date>=CURDATE()
     ORDER BY event_date,event_time LIMIT 5'
);
$up->execute([$_SESSION['user']['id']]);
$upcoming = $up->fetchAll();

require __DIR__.'/includes/header.php';
?>

<div class="welcome-banner">
    <div>
        <span class="eyebrow light">YOUR NEXT STEP STARTS HERE</span>
        <h2>Make your goals happen.</h2>
        <p>Stay organised, discover opportunities and keep learning at your pace.</p>
        <a class="btn white" href="student/opportunities.php">
            Explore opportunities <span>→</span>
        </a>
    </div>
    <div class="banner-art">✦<span>✧</span><i>✳</i></div>
</div>

<div class="quick-launch">
    <a href="student/assignments.php"><span>✓</span><b>Assignments</b><small>Track your tasks</small></a>
    <a href="student/materials.php"><span>▤</span><b>Study library</b><small>Share resources</small></a>
    <a href="student/schedule.php"><span>◷</span><b>Study planner</b><small>Plan your week</small></a>
    <a href="student/preparation.php"><span>✎</span><b>NSCT preparation</b><small>Practice & learn</small></a>
</div>

<div class="stats-grid">

    <div class="stat-card">
        <div class="stat-icon purple">▤</div>
        <span class="muted">Study resources</span>
        <strong><?= $n ?></strong>
        <small>Notes available</small>
    </div>

    <div class="stat-card">
        <div class="stat-icon peach">✦</div>
        <span class="muted">Open opportunities</span>
        <strong><?= $o ?></strong>
        <small>Scholarships & internships</small>
    </div>

    <div class="stat-card">
        <div class="stat-icon mint">▦</div>
        <span class="muted">Upcoming schedule</span>
        <strong><?= $events ?></strong>
        <small>Events and study sessions</small>
    </div>

</div>

<div class="two-col">

    <div class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">FRESH FINDS</span>
                <h3>Latest opportunities</h3>
            </div>
            <a class="text-link" href="student/opportunities.php">View all →</a>
        </div>

        <?php if (!$latest): ?>
            <p class="empty">No opportunities posted yet.</p>
        <?php endif; ?>

        <?php foreach ($latest as $x): ?>
            <div class="list-row">
                <div class="round-icon">✦</div>
                <div class="grow">
                    <b><?= h($x['title']) ?></b>
                    <small><?= h($x['organization']) ?> · <?= h($x['type']) ?></small>
                </div>
                <span class="tag">
                    <?= $x['deadline'] ? 'Due '.date('d M',strtotime($x['deadline'])) : 'Open' ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">STAY ON TRACK</span>
                <h3>Coming up</h3>
            </div>
            <a class="text-link" href="student/schedule.php">Full schedule →</a>
        </div>

        <?php if (!$upcoming): ?>
            <p class="empty">Nothing scheduled yet. Add a study session or event.</p>
        <?php endif; ?>

        <?php foreach ($upcoming as $e): ?>
            <div class="event-row">
                <div class="event-date">
                    <b><?= date('d',strtotime($e['event_date'])) ?></b>
                    <small><?= date('M',strtotime($e['event_date'])) ?></small>
                </div>
                <div class="grow">
                    <b><?= h($e['title']) ?></b>
                    <small>
                        <?= h($e['event_time'] ?: 'All day') ?> · <?= h($e['category']) ?>
                    </small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?php require __DIR__.'/includes/footer.php'; ?>
