
<?php
require_once __DIR__.'/config/bootstrap.php';
require_login();

$userName = $_SESSION['user']['name'];
$userId = (int)$_SESSION['user']['id'];

$hour = (int)date('H');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

$pageTitle = $greeting.', '.$userName;
$today = date('Y-m-d');

$readyMadeNotes = 8;
$uploadedNotes = (int)$pdo->query('SELECT COUNT(*) FROM notes')->fetchColumn();
$totalNotes = $readyMadeNotes + $uploadedNotes;

$materialCount = (int)$pdo->query('SELECT COUNT(*) FROM study_materials')->fetchColumn();

$opportunitiesCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM opportunities
     WHERE deadline >= CURDATE() OR deadline IS NULL"
)->fetchColumn();

$s = $pdo->prepare(
    'SELECT COUNT(*) FROM schedule_events
     WHERE user_id IS NULL OR user_id=?'
);
$s->execute([$userId]);
$totalEvents = (int)$s->fetchColumn();

$todayEvents = $pdo->prepare(
    'SELECT COUNT(*) FROM schedule_events
     WHERE (user_id IS NULL OR user_id=?)
     AND event_date=?'
);
$todayEvents->execute([$userId, $today]);
$todayEventsCount = (int)$todayEvents->fetchColumn();

$latest = $pdo->query(
    'SELECT * FROM opportunities
     ORDER BY created_at DESC LIMIT 4'
)->fetchAll();

$up = $pdo->prepare(
    'SELECT * FROM schedule_events
     WHERE (user_id IS NULL OR user_id=?)
     AND event_date>=CURDATE()
     ORDER BY event_date,event_time LIMIT 4'
);
$up->execute([$userId]);
$upcoming = $up->fetchAll();

$assignments = [];
$dueThisWeek = 0;
$overdueCount = 0;
$totalAssignments = 0;

try {
    $a = $pdo->prepare(
        'SELECT title, subject, due_date
         FROM assignments
         WHERE user_id=?
         ORDER BY
         CASE WHEN due_date < CURDATE() THEN 0 ELSE 1 END,
         due_date ASC
         LIMIT 4'
    );
    $a->execute([$userId]);
    $assignments = $a->fetchAll();

    $count = $pdo->prepare(
        'SELECT COUNT(*) FROM assignments
         WHERE user_id=?
         AND due_date BETWEEN CURDATE()
         AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)'
    );
    $count->execute([$userId]);
    $dueThisWeek = (int)$count->fetchColumn();

    $overdue = $pdo->prepare(
        'SELECT COUNT(*) FROM assignments
         WHERE user_id=? AND due_date<CURDATE()'
    );
    $overdue->execute([$userId]);
    $overdueCount = (int)$overdue->fetchColumn();

    $total = $pdo->prepare(
        'SELECT COUNT(*) FROM assignments WHERE user_id=?'
    );
    $total->execute([$userId]);
    $totalAssignments = (int)$total->fetchColumn();

} catch (PDOException $e) {
    $assignments = [];
}

$dailyGoal = 120;
$todayStudyMinutes = 0;
$weekStudyData = [];
$studyStreak = 0;
$quizAttempts = 0;
$bestQuizScore = 0;
$averageQuizScore = 0;
$quizChartData = [];

try {
    $goalQuery = $pdo->prepare(
        'SELECT daily_goal FROM study_goals WHERE user_id=? LIMIT 1'
    );
    $goalQuery->execute([$userId]);
    $savedGoal = $goalQuery->fetchColumn();

    if ($savedGoal !== false) {
        $dailyGoal = max(1, (int)$savedGoal);
    }

    $todayQuery = $pdo->prepare(
        'SELECT COALESCE(SUM(minutes),0)
         FROM study_logs
         WHERE user_id=? AND study_date=?'
    );
    $todayQuery->execute([$userId, $today]);
    $todayStudyMinutes = (int)$todayQuery->fetchColumn();

    $weekQuery = $pdo->prepare(
        'SELECT study_date, SUM(minutes) AS total_minutes
         FROM study_logs
         WHERE user_id=?
         AND study_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()
         GROUP BY study_date'
    );
    $weekQuery->execute([$userId]);
    $weekRows = $weekQuery->fetchAll(PDO::FETCH_KEY_PAIR);

    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $weekStudyData[] = [
            'day' => date('D', strtotime($date)),
            'minutes' => (int)($weekRows[$date] ?? 0)
        ];
    }

    $streakQuery = $pdo->prepare(
        'SELECT DISTINCT study_date
         FROM study_logs
         WHERE user_id=?
         AND study_date<=CURDATE()
         ORDER BY study_date DESC'
    );
    $streakQuery->execute([$userId]);
    $streakDates = $streakQuery->fetchAll(PDO::FETCH_COLUMN);

    $expectedDate = $today;

    if (!in_array($expectedDate, $streakDates, true)) {
        $expectedDate = date('Y-m-d', strtotime('-1 day'));
    }

    foreach ($streakDates as $streakDate) {
        if ($streakDate === $expectedDate) {
            $studyStreak++;
            $expectedDate = date('Y-m-d', strtotime($expectedDate.' -1 day'));
        } elseif ($streakDate < $expectedDate) {
            break;
        }
    }

    $quizSummary = $pdo->prepare(
        'SELECT COUNT(*) AS attempts,
                COALESCE(MAX(percentage),0) AS best_score,
                COALESCE(AVG(percentage),0) AS average_score
         FROM quiz_attempts
         WHERE user_id=?'
    );
    $quizSummary->execute([$userId]);
    $quizStats = $quizSummary->fetch(PDO::FETCH_ASSOC);

    $quizAttempts = (int)$quizStats['attempts'];
    $bestQuizScore = (int)$quizStats['best_score'];
    $averageQuizScore = (int)round($quizStats['average_score']);

    $quizQuery = $pdo->prepare(
        'SELECT percentage, created_at
         FROM quiz_attempts
         WHERE user_id=?
         ORDER BY created_at DESC
         LIMIT 7'
    );
    $quizQuery->execute([$userId]);
    $quizRows = array_reverse($quizQuery->fetchAll(PDO::FETCH_ASSOC));

    foreach ($quizRows as $quizRow) {
        $quizChartData[] = [
            'score' => (int)$quizRow['percentage'],
            'date' => date('d M', strtotime($quizRow['created_at']))
        ];
    }

} catch (PDOException $e) {
    $weekStudyData = [];
    for ($i = 6; $i >= 0; $i--) {
        $weekStudyData[] = [
            'day' => date('D', strtotime("-$i days")),
            'minutes' => 0
        ];
    }
}

$goalProgress = min(100, (int)round(($todayStudyMinutes / max(1, $dailyGoal)) * 100));
$weekMaximum = 1;

foreach ($weekStudyData as $dayData) {
    $weekMaximum = max($weekMaximum, $dayData['minutes']);
}

require __DIR__.'/includes/header.php';
?>

<style>
.ss-new-dashboard{display:flex;flex-direction:column;gap:22px;padding-bottom:25px}
.ss-new-dashboard *{box-sizing:border-box}
.ss-hero{position:relative;overflow:hidden;min-height:245px;padding:32px;display:flex;align-items:center;justify-content:space-between;border-radius:24px;color:white;background:linear-gradient(120deg,#17152f,#30215e 55%,#17415e);border:1px solid rgba(180,160,255,.18)}
.ss-hero-content{position:relative;z-index:2;max-width:570px}
.ss-hero .eyebrow{color:#c5b7ff;letter-spacing:2px;font-size:10px;font-weight:800}
.ss-hero h1{color:white;font-size:36px;line-height:1.2;margin:8px 0}
.ss-hero .ss-greeting{color:#c5b7ff;font-size:15px;margin:18px 0 0}
.ss-hero-text{color:#d2cde8;font-size:14px;margin:10px 0 20px}
.ss-hero-actions{display:flex;gap:10px;flex-wrap:wrap}
.ss-hero-btn{display:inline-flex;align-items:center;justify-content:center;padding:11px 17px;border-radius:11px;text-decoration:none;font-size:13px;font-weight:700;transition:.2s}
.ss-hero-btn.primary{color:white;background:linear-gradient(120deg,#8261ec,#5a73e8)}
.ss-hero-btn.secondary{color:white;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.07)}
.ss-hero-btn:hover{transform:translateY(-2px)}
.ss-hero-art{position:relative;width:190px;height:190px;flex-shrink:0;display:flex;align-items:center;justify-content:center}
.ss-hero-orbit{position:absolute;border:1px solid rgba(220,210,255,.22);border-radius:50%}
.ss-hero-orbit.one{width:175px;height:175px}
.ss-hero-orbit.two{width:130px;height:130px}
.ss-hero-orbit.three{width:85px;height:85px}
.ss-hero-star{width:65px;height:65px;border-radius:20px;display:flex;align-items:center;justify-content:center;font-size:35px;color:white;background:linear-gradient(145deg,#a58aff,#547ce8);box-shadow:0 0 45px rgba(143,115,255,.6)}
.ss-hero-dot{position:absolute;width:12px;height:12px;border-radius:50%;background:#8fe5ff;box-shadow:0 0 15px #8fe5ff}
.ss-hero-dot.d1{top:20px;right:38px}
.ss-hero-dot.d2{bottom:25px;left:25px;background:#d2aaff}
.ss-dashboard-search{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;background:rgba(100,90,160,.09);border:1px solid rgba(150,130,230,.16)}
.ss-dashboard-search span{font-size:21px;color:#a99aff}
.ss-dashboard-search input{flex:1;min-width:0;border:0!important;outline:none!important;background:transparent!important;box-shadow:none!important}
.ss-dashboard-search small{color:var(--muted,#999);font-size:10px;letter-spacing:1px}
.ss-dashboard-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}
.ss-dash-stat{display:block;min-width:0;padding:19px;border-radius:17px;text-decoration:none;background:linear-gradient(145deg,rgba(48,42,84,.48),rgba(25,29,53,.65));border:1px solid rgba(150,130,230,.17);transition:.2s}
.ss-dash-stat:hover{transform:translateY(-4px);border-color:rgba(170,145,255,.5);box-shadow:0 12px 28px rgba(0,0,0,.15)}
.ss-stat-icon{width:43px;height:43px;display:flex;align-items:center;justify-content:center;border-radius:13px;font-size:21px}
.ss-stat-purple{background:rgba(147,112,255,.17);color:#bba7ff}
.ss-stat-cyan{background:rgba(63,200,220,.14);color:#73e4ef}
.ss-stat-blue{background:rgba(86,138,255,.16);color:#91b5ff}
.ss-stat-gold{background:rgba(235,185,85,.14);color:#f2cb78}
.ss-stat-head{display:flex;justify-content:space-between;align-items:center}
.ss-stat-arrow{color:#a99aff;font-size:17px}
.ss-stat-label{display:block;margin-top:15px;font-size:12px;color:var(--muted,#aaa)}
.ss-dash-stat strong{display:block;font-size:30px;margin-top:3px;color:var(--text,#fff)}
.ss-dash-stat small{display:block;color:var(--muted,#aaa);font-size:11px;margin-top:3px}
.ss-quick-section h3{margin:0 0 13px;font-size:17px}
.ss-quick-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.ss-quick-link{display:flex;align-items:center;gap:11px;padding:14px;border-radius:14px;text-decoration:none;border:1px solid rgba(150,130,230,.15);background:rgba(100,90,160,.08);transition:.2s;min-width:0}
.ss-quick-link:hover{background:rgba(120,100,210,.16);transform:translateY(-2px)}
.ss-quick-icon{flex-shrink:0;width:37px;height:37px;display:flex;align-items:center;justify-content:center;border-radius:11px;background:rgba(140,115,255,.15);color:#c3b1ff;font-size:17px}
.ss-quick-link b{display:block;font-size:12px}
.ss-quick-link small{display:block;color:var(--muted,#aaa);font-size:10px;margin-top:3px}
.ss-dashboard-columns{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
.ss-dash-panel{min-width:0;padding:21px;border-radius:19px;border:1px solid rgba(150,130,230,.16);background:linear-gradient(145deg,rgba(43,39,76,.37),rgba(23,29,52,.52))}
.ss-dash-panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:17px}
.ss-dash-heading{display:flex;align-items:center;gap:11px;min-width:0}
.ss-dash-heading-icon{width:40px;height:40px;flex-shrink:0;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:19px;color:#c5b3ff;background:rgba(140,110,255,.15)}
.ss-dash-heading h2{font-size:16px;margin:0}
.ss-dash-heading p{font-size:11px;color:var(--muted,#aaa);margin:4px 0 0}
.ss-dash-view{white-space:nowrap;font-size:12px;font-weight:700;color:#b6a5ff;text-decoration:none}
.ss-dash-view:hover{color:#fff}
.ss-dash-list{display:flex;flex-direction:column;gap:10px}
.ss-dash-item{display:flex;align-items:center;gap:11px;padding:12px;border-radius:12px;background:rgba(110,100,160,.07);border:1px solid rgba(150,130,230,.1)}
.ss-dash-item-icon{width:34px;height:34px;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:10px;color:#bcaaff;background:rgba(140,110,255,.14)}
.ss-dash-item-content{flex:1;min-width:0}
.ss-dash-item-content b{display:block;font-size:12px;overflow-wrap:anywhere}
.ss-dash-item-content small{display:block;color:var(--muted,#aaa);font-size:10px;margin-top:5px;line-height:1.5}
.ss-dash-pill{flex-shrink:0;padding:5px 8px;font-size:10px;border-radius:20px;background:rgba(100,160,230,.13);color:#a9ceff}
.ss-dash-pill.overdue{background:rgba(240,90,110,.14);color:#ff9ba8}
.ss-dash-pill.today{background:rgba(235,180,80,.14);color:#f4ce81}
.ss-dash-empty{text-align:center;padding:25px 10px;border:1px dashed rgba(150,130,230,.2);border-radius:13px}
.ss-dash-empty span{font-size:27px;color:#a995ff}
.ss-dash-empty p{font-size:13px;margin:7px 0 4px}
.ss-dash-empty small{font-size:11px;color:var(--muted,#aaa)}
.ss-event-date{width:42px;height:46px;flex-shrink:0;border-radius:11px;background:rgba(90,155,220,.12);display:flex;flex-direction:column;align-items:center;justify-content:center}
.ss-event-date b{font-size:17px;color:#a8d5ff}
.ss-event-date small{font-size:9px;color:var(--muted,#aaa)}
.ss-dashboard-footer{padding:23px 25px;display:flex;align-items:center;justify-content:space-between;gap:15px;border-radius:19px;background:linear-gradient(110deg,rgba(95,70,170,.24),rgba(35,100,135,.2));border:1px solid rgba(150,130,230,.17)}
.ss-dashboard-footer h2{font-size:18px;margin:5px 0}
.ss-dashboard-footer p{font-size:12px;color:var(--muted,#aaa);margin:0}
.ss-dashboard-footer a{padding:11px 16px;border-radius:11px;background:linear-gradient(120deg,#8261ec,#5476e5);color:#fff;font-size:12px;font-weight:700;text-decoration:none;white-space:nowrap}
.ss-progress-grid{display:grid;grid-template-columns:1.1fr 1.4fr 1.2fr;gap:15px}
.ss-progress-card{padding:21px;border-radius:19px;border:1px solid rgba(150,130,230,.18);background:linear-gradient(145deg,rgba(43,39,76,.5),rgba(23,29,52,.7));min-width:0;position:relative;overflow:hidden}
.ss-progress-card h3{font-size:14px;margin:0 0 5px}
.ss-progress-card .sub{font-size:11px;color:var(--muted,#aaa)}
.ss-goal-content{display:flex;align-items:center;gap:17px;margin-top:18px}
.ss-goal-ring{width:112px;height:112px;border-radius:50%;display:grid;place-items:center;flex-shrink:0;background:conic-gradient(#9c7aff <?=$goalProgress?>%,rgba(150,130,230,.15) <?=$goalProgress?>%)}
.ss-goal-ring-inner{width:88px;height:88px;border-radius:50%;background:#211d3b;display:flex;flex-direction:column;align-items:center;justify-content:center}
.ss-goal-ring-inner strong{font-size:23px;color:#fff}
.ss-goal-ring-inner small{font-size:9px;color:#b9acd9}
.ss-goal-details strong{font-size:19px;display:block;color:#fff}
.ss-goal-details small{font-size:10px;color:var(--muted,#aaa);display:block;margin-top:4px}
.ss-progress-mini{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-top:18px}
.ss-mini-box{padding:11px;border-radius:11px;background:rgba(130,110,210,.1)}
.ss-mini-box strong{font-size:19px;display:block;color:#fff}
.ss-mini-box small{font-size:10px;color:var(--muted,#aaa)}
.ss-week-chart{height:145px;display:flex;align-items:flex-end;justify-content:space-around;gap:9px;margin-top:20px;padding:0 4px}
.ss-week-column{height:100%;flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:8px;min-width:0}
.ss-week-bar-area{height:112px;width:100%;display:flex;align-items:flex-end;justify-content:center}
.ss-week-bar{width:min(28px,75%);min-height:3px;border-radius:7px 7px 3px 3px;background:linear-gradient(180deg,#8fe5ff,#8063e9);box-shadow:0 0 12px rgba(130,110,255,.25);animation:ssGrow .8s ease both;transition:.3s}
.ss-week-bar:hover{filter:brightness(1.3)}
.ss-week-column small{font-size:9px;color:var(--muted,#aaa)}
.ss-week-column b{font-size:9px;color:#c6b8ff}
.ss-quiz-summary{display:flex;gap:15px;align-items:center;margin-top:15px}
.ss-quiz-score{font-size:34px;font-weight:800;color:#bca8ff}
.ss-quiz-summary small{display:block;color:var(--muted,#aaa);font-size:10px}
.ss-quiz-chart{height:112px;display:flex;align-items:flex-end;gap:9px;margin-top:15px}
.ss-quiz-column{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:6px;min-width:0}
.ss-quiz-bar-area{height:82px;width:100%;display:flex;align-items:flex-end;justify-content:center}
.ss-quiz-bar{width:min(25px,75%);min-height:3px;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,#69e5d0,#5d81ed);animation:ssGrow .8s ease both}
.ss-quiz-column small{font-size:9px;color:var(--muted,#aaa)}
.ss-quiz-column b{font-size:9px;color:#9ce8d9}
.ss-achievements{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.ss-achievement{padding:15px;border-radius:15px;background:rgba(100,90,160,.09);border:1px solid rgba(150,130,230,.15);display:flex;align-items:center;gap:11px;transition:.2s}
.ss-achievement:hover{transform:translateY(-3px);border-color:rgba(170,145,255,.5)}
.ss-achievement-icon{width:39px;height:39px;flex-shrink:0;border-radius:12px;display:grid;place-items:center;font-size:19px;background:rgba(150,120,255,.16)}
.ss-achievement b{font-size:11px;display:block}
.ss-achievement small{font-size:9px;color:var(--muted,#aaa);display:block;margin-top:4px}
@keyframes ssGrow{from{height:0;opacity:.3}to{opacity:1}}
@media(max-width:1000px){.ss-dashboard-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ss-quick-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.ss-progress-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ss-achievements{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){.ss-dashboard-columns{grid-template-columns:1fr}.ss-hero{padding:23px}.ss-hero h1{font-size:29px}.ss-hero-art{width:110px;height:110px}.ss-hero-orbit.one{width:105px;height:105px}.ss-hero-orbit.two{width:78px;height:78px}.ss-hero-orbit.three{width:52px;height:52px}.ss-hero-star{width:45px;height:45px;font-size:25px;border-radius:14px}.ss-quick-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ss-dashboard-footer{align-items:flex-start;flex-direction:column}}
@media(max-width:550px){.ss-progress-grid{grid-template-columns:1fr}.ss-achievements{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:440px){.ss-hero-art{display:none}.ss-dashboard-stats{gap:10px}.ss-dash-stat{padding:14px}.ss-dash-stat strong{font-size:25px}.ss-dash-panel{padding:15px}.ss-quick-grid{gap:8px}.ss-quick-link{padding:10px}.ss-quick-icon{width:32px;height:32px}.ss-dash-pill{font-size:9px}}
</style>

<div class="ss-new-dashboard">

    <section class="ss-hero">
        <div class="ss-hero-content">
            <span class="eyebrow">YOUR PERSONAL LEARNING SPACE</span>
            <p class="ss-greeting"><?=h($greeting)?> 👋</p>
            <h1><?=h($userName)?></h1>
            <p class="ss-hero-text">Your learning journey continues. Check your tasks, explore new opportunities and keep moving forward.</p>
            <div class="ss-hero-actions">
                <a href="student/materials.php" class="ss-hero-btn primary">Explore Study Library →</a>
                <a href="student/assignments.php" class="ss-hero-btn secondary">My Assignments</a>
            </div>
        </div>
        <div class="ss-hero-art">
            <div class="ss-hero-orbit one"></div>
            <div class="ss-hero-orbit two"></div>
            <div class="ss-hero-orbit three"></div>
            <div class="ss-hero-star">✦</div>
            <div class="ss-hero-dot d1"></div>
            <div class="ss-hero-dot d2"></div>
        </div>
    </section>

    <div class="ss-dashboard-search">
        <span>⌕</span>
        <input type="text" id="ssDashboardSearch" placeholder="Search your dashboard...">
        <small>QUICK SEARCH</small>
    </div>

    <section class="ss-dashboard-stats">
        <a href="student/notes.php" class="ss-dash-stat">
            <div class="ss-stat-head"><div class="ss-stat-icon ss-stat-purple">▤</div><span class="ss-stat-arrow">↗</span></div>
            <span class="ss-stat-label">Study Notes</span>
            <strong><?=$totalNotes?></strong>
            <small>Topic-wise notes available</small>
        </a>
        <a href="student/materials.php" class="ss-dash-stat">
            <div class="ss-stat-head"><div class="ss-stat-icon ss-stat-cyan">▧</div><span class="ss-stat-arrow">↗</span></div>
            <span class="ss-stat-label">Study Materials</span>
            <strong><?=$materialCount?></strong>
            <small>Uploaded learning resources</small>
        </a>
        <a href="student/opportunities.php" class="ss-dash-stat">
            <div class="ss-stat-head"><div class="ss-stat-icon ss-stat-gold">✦</div><span class="ss-stat-arrow">↗</span></div>
            <span class="ss-stat-label">Open Opportunities</span>
            <strong><?=$opportunitiesCount?></strong>
            <small>Scholarships & internships</small>
        </a>
        <a href="student/schedule.php" class="ss-dash-stat">
            <div class="ss-stat-head"><div class="ss-stat-icon ss-stat-blue">▦</div><span class="ss-stat-arrow">↗</span></div>
            <span class="ss-stat-label">Schedule Events</span>
            <strong><?=$totalEvents?></strong>
            <small><?=$todayEventsCount?> events scheduled today</small>
        </a>
    </section>

    <section class="ss-progress-grid">
        <div class="ss-progress-card">
            <h3>Today's Study Goal 🎯</h3>
            <span class="sub">Your daily learning progress</span>
            <div class="ss-goal-content">
                <div class="ss-goal-ring">
                    <div class="ss-goal-ring-inner">
                        <strong><?=$goalProgress?>%</strong>
                        <small>COMPLETED</small>
                    </div>
                </div>
                <div class="ss-goal-details">
                    <strong><?=$todayStudyMinutes?> min</strong>
                    <small>Studied today</small>
                    <small>Goal: <?=$dailyGoal?> minutes</small>
                    <small><?=max(0,$dailyGoal-$todayStudyMinutes)?> min remaining</small>
                </div>
            </div>
        </div>

        <div class="ss-progress-card">
            <h3>Weekly Study Activity 📊</h3>
            <span class="sub">Your study minutes over the last 7 days</span>
            <div class="ss-week-chart">
                <?php foreach ($weekStudyData as $day): ?>
                    <?php $barHeight = $day['minutes'] > 0 ? max(5,($day['minutes']/$weekMaximum)*100) : 3; ?>
                    <div class="ss-week-column">
                        <div class="ss-week-bar-area">
                            <div class="ss-week-bar" style="height:<?=$barHeight?>%" title="<?=$day['minutes']?> minutes"></div>
                        </div>
                        <b><?=$day['minutes']?></b>
                        <small><?=h($day['day'])?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ss-progress-card">
            <h3>NSCT Test Performance 🏆</h3>
            <span class="sub">Your quiz performance overview</span>
            <div class="ss-quiz-summary">
                <div class="ss-quiz-score"><?=$bestQuizScore?>%</div>
                <div>
                    <b>Best Score</b>
                    <small><?=$quizAttempts?> quizzes attempted</small>
                    <small>Average: <?=$averageQuizScore?>%</small>
                </div>
            </div>
            <div class="ss-quiz-chart">
                <?php if (!$quizChartData): ?>
                    <div style="width:100%;text-align:center;color:var(--muted,#aaa);font-size:11px;padding:25px 0">Complete a quiz to see your progress.</div>
                <?php else: ?>
                    <?php foreach ($quizChartData as $quiz): ?>
                        <div class="ss-quiz-column">
                            <div class="ss-quiz-bar-area">
                                <div class="ss-quiz-bar" style="height:<?=max(3,$quiz['score'])?>%" title="<?=$quiz['score']?>%"></div>
                            </div>
                            <b><?=$quiz['score']?>%</b>
                            <small><?=h($quiz['date'])?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section>
        <h3 style="margin:0 0 13px;font-size:17px">Your Achievements ✨</h3>
        <div class="ss-achievements">
            <div class="ss-achievement">
                <div class="ss-achievement-icon">🔥</div>
                <div><b><?=$studyStreak?> Day Streak</b><small>Keep your study routine going</small></div>
            </div>
            <div class="ss-achievement">
                <div class="ss-achievement-icon">⏱️</div>
                <div><b><?=$todayStudyMinutes?> Minutes</b><small>Study time today</small></div>
            </div>
            <div class="ss-achievement">
                <div class="ss-achievement-icon">📝</div>
                <div><b><?=$quizAttempts?> Quizzes</b><small>NSCT practice attempts</small></div>
            </div>
            <div class="ss-achievement">
                <div class="ss-achievement-icon">🌟</div>
                <div><b><?=$bestQuizScore?>% Best Score</b><small>Your highest quiz result</small></div>
            </div>
        </div>
    </section>

    <section class="ss-quick-section">
        <h3>Quick Access</h3>
        <div class="ss-quick-grid">
            <a href="student/notes.php" class="ss-quick-link"><span class="ss-quick-icon">▤</span><span><b>Study Notes</b><small>Read topic notes</small></span></a>
            <a href="student/materials.php" class="ss-quick-link"><span class="ss-quick-icon">▧</span><span><b>Material Library</b><small>PDFs and documents</small></span></a>
            <a href="student/preparation.php" class="ss-quick-link"><span class="ss-quick-icon">✎</span><span><b>Test Preparation</b><small>Practice MCQs</small></span></a>
            <a href="student/opportunities.php" class="ss-quick-link"><span class="ss-quick-icon">✦</span><span><b>Opportunities</b><small>Explore openings</small></span></a>
            <a href="student/schedule.php" class="ss-quick-link"><span class="ss-quick-icon">◷</span><span><b>My Schedule</b><small>Plan your day</small></span></a>
        </div>
    </section>

    <section class="ss-dashboard-columns">
        <div class="ss-dash-panel">
            <div class="ss-dash-panel-head">
                <div class="ss-dash-heading">
                    <div class="ss-dash-heading-icon">✓</div>
                    <div><h2>Assignments & Deadlines</h2><p><?=$dueThisWeek?> due this week · <?=$overdueCount?> overdue</p></div>
                </div>
                <a href="student/assignments.php" class="ss-dash-view">View all →</a>
            </div>
            <div class="ss-dash-list">
                <?php if (!$assignments): ?>
                    <div class="ss-dash-empty"><span>✧</span><p>All clear for now!</p><small>Your assignments will appear here.</small></div>
                <?php endif; ?>
                <?php foreach ($assignments as $a): ?>
                    <?php
                    $dueStatus = '';
                    $dueClass = '';
                    if (!empty($a['due_date'])) {
                        if ($a['due_date'] < $today) {
                            $dueStatus = 'Overdue';
                            $dueClass = 'overdue';
                        } elseif ($a['due_date'] === $today) {
                            $dueStatus = 'Due Today';
                            $dueClass = 'today';
                        } else {
                            $dueStatus = 'Upcoming';
                        }
                    }
                    ?>
                    <div class="ss-dash-item">
                        <div class="ss-dash-item-icon">✓</div>
                        <div class="ss-dash-item-content">
                            <b><?=h($a['title'])?></b>
                            <small><?=h($a['subject'] ?: 'General')?> · <?=$a['due_date'] ? 'Due '.date('d M Y',strtotime($a['due_date'])) : 'No deadline'?></small>
                        </div>
                        <?php if ($dueStatus): ?><span class="ss-dash-pill <?=$dueClass?>"><?=h($dueStatus)?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top:16px;padding:12px;border-radius:12px;background:rgba(120,100,200,.08)">
                <div style="display:flex;justify-content:space-between;gap:10px;font-size:11px">
                    <span>Stay consistent with your goals</span><b><?=$totalAssignments?> assignments</b>
                </div>
                <div style="height:5px;background:rgba(150,130,230,.15);border-radius:10px;margin-top:10px"></div>
                <small style="display:block;color:var(--muted,#aaa);margin-top:7px;font-size:10px">Keep checking your deadlines and completing your tasks.</small>
            </div>
        </div>

        <div class="ss-dash-panel">
            <div class="ss-dash-panel-head">
                <div class="ss-dash-heading">
                    <div class="ss-dash-heading-icon">▦</div>
                    <div><h2>Upcoming Schedule</h2><p><?=date('l, d M Y')?></p></div>
                </div>
                <a href="student/schedule.php" class="ss-dash-view">Calendar →</a>
            </div>
            <div class="ss-dash-list">
                <?php if (!$upcoming): ?>
                    <div class="ss-dash-empty"><span>◷</span><p>Nothing scheduled yet.</p><small>Add a study session or event.</small></div>
                <?php endif; ?>
                <?php foreach ($upcoming as $e): ?>
                    <div class="ss-dash-item">
                        <div class="ss-event-date"><b><?=date('d',strtotime($e['event_date']))?></b><small><?=date('M',strtotime($e['event_date']))?></small></div>
                        <div class="ss-dash-item-content">
                            <b><?=h($e['title'])?></b>
                            <small><?=h($e['event_time'] ?: 'All day')?> · <?=h($e['category'])?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ss-dash-panel">
            <div class="ss-dash-panel-head">
                <div class="ss-dash-heading">
                    <div class="ss-dash-heading-icon">✦</div>
                    <div><h2>Latest Opportunities</h2><p>Discover your next opportunity</p></div>
                </div>
                <a href="student/opportunities.php" class="ss-dash-view">Explore →</a>
            </div>
            <div class="ss-dash-list">
                <?php if (!$latest): ?>
                    <div class="ss-dash-empty"><span>✧</span><p>No teacher opportunities posted yet.</p><small>New community listings will appear here.</small></div>
                <?php endif; ?>
                <?php foreach ($latest as $x): ?>
                    <div class="ss-dash-item">
                        <div class="ss-dash-item-icon">✦</div>
                        <div class="ss-dash-item-content">
                            <b><?=h($x['title'])?></b>
                            <small><?=h($x['organization'])?> · <?=h(ucfirst($x['type']))?></small>
                            <small><?=$x['deadline'] ? 'Deadline: '.date('d M Y',strtotime($x['deadline'])) : 'No deadline specified'?></small>
                        </div>
                        <span class="ss-dash-pill"><?=h(ucfirst($x['type']))?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ss-dash-panel">
            <div class="ss-dash-panel-head">
                <div class="ss-dash-heading">
                    <div class="ss-dash-heading-icon">▤</div>
                    <div><h2>Your Study Space</h2><p>Everything you need to learn</p></div>
                </div>
                <a href="student/materials.php" class="ss-dash-view">Open library →</a>
            </div>
            <div class="ss-dash-list">
                <a href="student/notes.php" class="ss-dash-item" style="text-decoration:none;color:inherit">
                    <div class="ss-dash-item-icon">📖</div>
                    <div class="ss-dash-item-content"><b>Study Notes</b><small><?=$totalNotes?> topic-wise learning notes</small></div>
                    <span class="ss-dash-pill"><?=$totalNotes?></span>
                </a>
                <a href="student/materials.php" class="ss-dash-item" style="text-decoration:none;color:inherit">
                    <div class="ss-dash-item-icon">📁</div>
                    <div class="ss-dash-item-content"><b>Study Materials Library</b><small><?=$materialCount?> uploaded resources</small></div>
                    <span class="ss-dash-pill"><?=$materialCount?></span>
                </a>
                <a href="student/preparation.php" class="ss-dash-item" style="text-decoration:none;color:inherit">
                    <div class="ss-dash-item-icon">✎</div>
                    <div class="ss-dash-item-content"><b>Test Preparation</b><small>Practice concepts and MCQs</small></div>
                    <span class="ss-dash-pill">Practice</span>
                </a>
                <a href="student/assignments.php" class="ss-dash-item" style="text-decoration:none;color:inherit">
                    <div class="ss-dash-item-icon">✓</div>
                    <div class="ss-dash-item-content"><b>Assignments</b><small><?=$totalAssignments?> tasks in your assignment list</small></div>
                    <span class="ss-dash-pill"><?=$totalAssignments?></span>
                </a>
            </div>
        </div>
    </section>

    <section class="ss-dashboard-footer">
        <div>
            <span class="eyebrow">✦ A LITTLE PROGRESS EVERY DAY</span>
            <h2>Your future is built one step at a time.</h2>
            <p>Keep learning, keep growing and make every opportunity count.</p>
        </div>
        <a href="student/preparation.php">Start Practising →</a>
    </section>

</div>

<script>
(function(){
    const search = document.getElementById('ssDashboardSearch');
    if (!search) return;

    search.addEventListener('input', function(){
        const query = this.value.toLowerCase().trim();

        document.querySelectorAll('.ss-new-dashboard .ss-dash-item').forEach(function(item){
            item.style.display = item.innerText.toLowerCase().includes(query) ? '' : 'none';
        });

        document.querySelectorAll('.ss-new-dashboard .ss-quick-link, .ss-new-dashboard .ss-dash-stat').forEach(function(item){
            item.style.display = item.innerText.toLowerCase().includes(query) ? '' : 'none';
        });
    });
})();
</script>

<?php require __DIR__.'/includes/footer.php'; ?>
