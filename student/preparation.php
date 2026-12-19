
<?php
require_once __DIR__.'/../config/bootstrap.php';
require_login();

$pageTitle = 'Test Preparation Hub';
require __DIR__.'/../includes/header.php';

$topics = [
    [
        'id' => 'ds',
        'name' => 'Data Structures',
        'level' => 'Core Topic',
        'desc' => 'Learn how data is organised and how common structures behave.',
        'items' => [
            ['Arrays', 'Store same-type items in indexed positions. Access by index is fast.'],
            ['Linked Lists', 'Nodes hold data and a link to the next node. Insertion can be easy, but random access is slower.'],
            ['Stacks', 'Follow LIFO: Last In, First Out. Operations include push, pop and peek.'],
            ['Queues', 'Follow FIFO: First In, First Out. Operations include enqueue and dequeue.'],
            ['Trees', 'Hierarchical structures made of nodes. Revise root, parent, child, leaf and tree traversal.'],
            ['Searching & Sorting', 'Understand linear search, binary search, bubble sort and selection sort.'],
            ['Complexity Basics', 'Big-O describes how time or space grows: O(1), O(log n), O(n) and O(n²).']
        ]
    ],
    [
        'id' => 'prompt',
        'name' => 'Prompt Writing',
        'level' => 'Practical Skill',
        'desc' => 'Write clear instructions for an AI tool and improve its responses.',
        'items' => [
            ['Role and Context', 'Tell the tool what role to take and provide useful background.'],
            ['Clear Task', 'Use a direct action verb and explain exactly what result you need.'],
            ['Constraints', 'Mention audience, language, length, tone and things to avoid.'],
            ['Output Format', 'Specify steps, tables, bullet points, code or other required formats.'],
            ['Examples and Refinement', 'Give examples when useful and ask for focused improvements.']
        ]
    ],
    [
        'id' => 'problem',
        'name' => 'Problem Solving',
        'level' => 'Core Skill',
        'desc' => 'Use a repeatable method instead of jumping straight into an answer.',
        'items' => [
            ['Understand the Problem', 'Identify input, expected output, rules and edge cases.'],
            ['Break It Down', 'Divide a large task into smaller steps.'],
            ['Plan Before Coding', 'Write pseudocode or draw a simple flowchart.'],
            ['Dry Run', 'Manually trace your steps using a small example.'],
            ['Test and Improve', 'Try normal, boundary and invalid inputs. Fix errors.']
        ]
    ],
    [
        'id' => 'logic',
        'name' => 'Logical & Analytical Reasoning',
        'level' => 'Additional Practice',
        'desc' => 'Build confidence with common reasoning question styles.',
        'items' => [
            ['Patterns and Sequences', 'Look for differences, multiplication and alternating patterns.'],
            ['Analogy and Classification', 'Identify relationships between items and find the odd one.'],
            ['Statements and Conclusions', 'Use only the information given. Avoid unsupported assumptions.'],
            ['Time Management', 'Skip difficult questions temporarily and return later.']
        ]
    ],
    [
        'id' => 'fundamentals',
        'name' => 'Programming Fundamentals',
        'level' => 'Additional Practice',
        'desc' => 'Revise the building blocks used when solving programming questions.',
        'items' => [
            ['Variables and Data Types', 'Understand integers, decimals, characters, strings and booleans.'],
            ['Conditions', 'Practise if, else-if and else statements.'],
            ['Loops', 'Understand for loops, while loops and stopping conditions.'],
            ['Functions', 'Review parameters, arguments and return values.']
        ]
    ]
];

$questions = [
    ['q'=>'Which data structure follows LIFO?', 'a'=>['Queue','Stack','Tree','Array'], 'correct'=>1, 'why'=>'A stack removes the most recently added item first.'],
    ['q'=>'Which operation adds an item to a queue?', 'a'=>['Push','Pop','Enqueue','Peek'], 'correct'=>2, 'why'=>'Enqueue inserts an item at the rear of a queue.'],
    ['q'=>'Binary search is normally applied to:', 'a'=>['Unsorted data','Sorted data','Only linked lists','Unordered trees'], 'correct'=>1, 'why'=>'Binary search requires ordered data.'],
    ['q'=>'Which prompt is clearer?', 'a'=>['Help me','Explain stacks in simple English with one example','Do everything','Write something'], 'correct'=>1, 'why'=>'A clear prompt states the task and expected detail.'],
    ['q'=>'What should you do before coding?', 'a'=>['Ignore input','Understand requirements and plan','Guess output','Skip testing'], 'correct'=>1, 'why'=>'Understanding requirements helps you choose a correct approach.'],
    ['q'=>'What is a dry run?', 'a'=>['Deleting code','Manually tracing an algorithm','Installing software','Sorting files'], 'correct'=>1, 'why'=>'A dry run tracks variables and decisions step by step.'],
    ['q'=>'Which Big-O describes one loop through n items?', 'a'=>['O(1)','O(log n)','O(n)','O(n²)'], 'correct'=>2, 'why'=>'A single pass takes work proportional to n.'],
    ['q'=>'What is a useful first step in a reasoning sequence?', 'a'=>['Choose randomly','Look for a pattern','Ignore earlier terms','Guess'], 'correct'=>1, 'why'=>'Look for differences, ratios and alternating rules.']
];
?>

<div class="welcome-banner prep-banner">
    <div>
        <span class="eyebrow light">PRACTISE WITH A PLAN</span>
        <h2>Prepare smarter, one topic at a time.</h2>
        <p>A focused preparation space for your NSCT test practice.</p>
        <a class="btn white" href="#self-check">Start Quick Quiz →</a>
    </div>
    <div class="banner-art">✎<span>⌘</span><i>✦</i></div>
</div>

<div class="section-heading">
    <div>
        <span class="eyebrow">PREPARATION TRACKS</span>
        <h3>Choose a Topic to Revise</h3>
        <p class="muted">Explore concepts and prepare for your test.</p>
    </div>
</div>

<div class="prep-grid">
    <?php foreach ($topics as $t): ?>
        <article class="panel prep-card" id="<?= h($t['id']) ?>">
            <div class="prep-card-top">
                <span class="tag"><?= h($t['level']) ?></span>
                <span class="prep-symbol">✦</span>
            </div>

            <h3><?= h($t['name']) ?></h3>
            <p class="muted"><?= h($t['desc']) ?></p>

            <div class="topic-list">
                <?php foreach ($t['items'] as $item): ?>
                    <details class="topic-detail">
                        <summary><?= h($item[0]) ?></summary>
                        <p><?= h($item[1]) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<div class="panel quiz-panel" id="self-check">
    <div class="panel-head">
        <div>
            <span class="eyebrow">CHECK YOUR UNDERSTANDING</span>
            <h3>Quick Practice Quiz</h3>
            <p class="muted">8 questions · Instant explanations · Try again anytime.</p>
        </div>
        <span class="tag">Self Practice</span>
    </div>

    <form id="prepQuiz">
        <?php foreach ($questions as $i => $q): ?>
            <fieldset class="quiz-question">
                <legend><b><?= ($i+1) ?>. <?= h($q['q']) ?></b></legend>

                <?php foreach ($q['a'] as $j => $answer): ?>
                    <label class="quiz-option">
                        <input type="radio" name="q<?= $i ?>" value="<?= $j ?>" required>
                        <span><?= h($answer) ?></span>
                    </label>
                <?php endforeach; ?>

                <div class="quiz-explain" id="explain<?= $i ?>" hidden></div>
            </fieldset>
        <?php endforeach; ?>

        <div class="quiz-actions">
            <button class="btn primary" type="submit">Check My Answers</button>
            <button class="btn secondary" type="reset" id="resetQuiz">Try Again</button>
            <strong id="quizScore" aria-live="polite"></strong>
        </div>
    </form>
</div>

<div class="panel prep-note">
    <b>Important About the NSCT Syllabus</b>
    <p class="muted">
        Data Structures, Prompt Writing and Problem Solving are included
        as main preparation tracks. Logical Reasoning and Programming
        Fundamentals are additional practice topics, not confirmed
        official test sections.
    </p>
</div>

<script>
const prepAnswers = <?= json_encode(array_map(
    fn($q) => ['correct'=>$q['correct'], 'why'=>$q['why']],
    $questions
), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;

const quiz = document.getElementById('prepQuiz');

quiz.addEventListener('submit', function(e) {
    e.preventDefault();

    let score = 0;

    prepAnswers.forEach((item, i) => {
        const selected = quiz.querySelector(
            'input[name="q'+i+'"]:checked'
        );

        const box = document.getElementById('explain'+i);
        box.hidden = false;

        if (selected && Number(selected.value) === item.correct) {
            score++;
            box.className = 'quiz-explain correct';
            box.textContent = 'Correct! ' + item.why;
        } else {
            box.className = 'quiz-explain incorrect';
            box.textContent = 'Review: ' + item.why;
        }
    });

    document.getElementById('quizScore').textContent =
        'Your score: ' + score + '/' + prepAnswers.length;
});

document.getElementById('resetQuiz').addEventListener('click', function() {
    document.querySelectorAll('.quiz-explain').forEach(x => {
        x.hidden = true;
        x.textContent = '';
    });

    document.getElementById('quizScore').textContent = '';
});
</script>

<?php require __DIR__.'/../includes/footer.php'; ?>
