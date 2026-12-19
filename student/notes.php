
<?php
require_once __DIR__.'/../config/bootstrap.php';
require_login();

$pageTitle = 'Study Notes';
$q = trim($_GET['q'] ?? '');
$subject = trim($_GET['subject'] ?? '');

$studyNotes = [
    [
        'subject' => 'Data Structures',
        'title' => 'Arrays and Linked Lists',
        'description' => 'Understand arrays, indexing, nodes and linked list operations.',
        'content' => "ARRAYS\nAn array stores multiple values using indexes.\nExample: int numbers[5];\nAdvantages: Fast access using an index.\nDisadvantages: Inserting or deleting in the middle may require shifting elements.\n\nLINKED LISTS\nA linked list contains nodes. Each node stores data and a link to another node.\nAdvantages: Flexible insertion and deletion.\nDisadvantages: Random access is slower than arrays."
    ],
    [
        'subject' => 'Data Structures',
        'title' => 'Stacks and Queues',
        'description' => 'Learn LIFO, FIFO and their common operations.',
        'content' => "STACK\nStack follows LIFO: Last In, First Out.\nOperations:\nPush = Add an item.\nPop = Remove the top item.\nPeek = View the top item.\nExample: A stack of plates.\n\nQUEUE\nQueue follows FIFO: First In, First Out.\nOperations:\nEnqueue = Add an item.\nDequeue = Remove an item.\nExample: People standing in a line."
    ],
    [
        'subject' => 'Data Structures',
        'title' => 'Trees and Big-O Complexity',
        'description' => 'Revise tree terminology, searching and time complexity.',
        'content' => "TREES\nA tree is a hierarchical data structure.\nRoot = First node.\nParent = Node having children.\nChild = Node connected below another node.\nLeaf = Node with no children.\n\nBIG-O NOTATION\nO(1) = Constant time.\nO(log n) = Logarithmic time.\nO(n) = Linear time.\nO(n²) = Quadratic time.\n\nSEARCHING\nLinear search checks elements one by one.\nBinary search repeatedly divides sorted data into halves."
    ],
    [
        'subject' => 'Prompt Writing',
        'title' => 'Basics of Prompt Writing',
        'description' => 'Learn how to write clear and effective AI prompts.',
        'content' => "A prompt is an instruction given to an AI tool.\n\nA GOOD PROMPT INCLUDES:\n1. Role: Tell AI what role to perform.\n2. Context: Give background information.\n3. Task: Explain exactly what you need.\n4. Constraints: Mention language, length and tone.\n5. Output Format: Tell AI how to present the answer.\n\nEXAMPLE:\nAct as a programming teacher. Explain stacks in simple English with one example and a short quiz."
    ],
    [
        'subject' => 'Prompt Writing',
        'title' => 'Prompt Improvement Techniques',
        'description' => 'Learn context, examples, constraints and refinement.',
        'content' => "TECHNIQUES\n1. Be specific instead of using vague instructions.\n2. Provide relevant context.\n3. Mention the target audience.\n4. Specify the expected format.\n5. Give examples when necessary.\n6. Review and refine the AI response.\n\nWEAK PROMPT:\nExplain programming.\n\nBETTER PROMPT:\nExplain loops in Python in simple English. Include one example and three practice questions."
    ],
    [
        'subject' => 'Problem Solving',
        'title' => 'Problem Solving Steps',
        'description' => 'A simple method for solving programming problems.',
        'content' => "STEPS OF PROBLEM SOLVING\n1. Understand the problem.\n2. Identify input and expected output.\n3. Break the problem into smaller parts.\n4. Create an algorithm or pseudocode.\n5. Write the program.\n6. Test the solution.\n7. Fix errors and improve the solution.\n\nRemember: Understand first, then plan, code and test."
    ],
    [
        'subject' => 'Problem Solving',
        'title' => 'Algorithms, Pseudocode and Dry Run',
        'description' => 'Understand the planning and testing of algorithms.',
        'content' => "ALGORITHM\nA step-by-step procedure for solving a problem.\n\nPSEUDOCODE\nWriting program logic in simple English-like statements.\nExample:\nSTART\nINPUT number\nIF number > 0\nPRINT Positive\nELSE\nPRINT Not Positive\nEND IF\nSTOP\n\nDRY RUN\nManually execute an algorithm using sample input and track variable values. It helps identify logical errors."
    ],
    [
        'subject' => 'Programming Fundamentals',
        'title' => 'Variables, Conditions and Loops',
        'description' => 'Revise the basic building blocks of programming.',
        'content' => "VARIABLES\nVariables store information in a program.\nExamples: age, name, marks.\n\nDATA TYPES\nInteger = Whole numbers.\nFloat = Decimal numbers.\nString = Text.\nBoolean = True or False.\n\nCONDITIONS\nif, else-if and else are used for decisions.\n\nLOOPS\nFor loop: Repeats a known number of times.\nWhile loop: Repeats while a condition is true."
    ]
];

$uploadedNotes = [];

try {
    $sql = 'SELECT n.*, u.name AS uploader
            FROM notes n
            JOIN users u ON u.id = n.user_id
            WHERE (n.subject LIKE ? OR n.title LIKE ? OR n.description LIKE ?)';

    $args = ["%$q%", "%$q%", "%$q%"];

    if ($subject !== '') {
        $sql .= ' AND n.subject = ?';
        $args[] = $subject;
    }

    $sql .= ' ORDER BY n.created_at DESC';

    $st = $pdo->prepare($sql);
    $st->execute($args);
    $uploadedNotes = $st->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    $uploadedNotes = [];
}

$filteredNotes = array_filter($studyNotes, function($note) use ($q, $subject) {
    $matchesSubject = ($subject === '' || $note['subject'] === $subject);

    $searchText = strtolower(
        $note['subject'].' '.$note['title'].' '.$note['description'].' '.$note['content']
    );

    $matchesSearch = ($q === '' || strpos($searchText, strtolower($q)) !== false);

    return $matchesSubject && $matchesSearch;
});

$subjects = [
    'Data Structures',
    'Prompt Writing',
    'Problem Solving',
    'Programming Fundamentals'
];

require __DIR__.'/../includes/header.php';
?>

<div class="page-intro">
    <div>
        <span class="eyebrow">STUDY MATERIAL</span>
        <h2>Your Study Notes Library</h2>
        <p>Revise important concepts and prepare for your NSCT test.</p>
    </div>

    <?php if (is_teacher()): ?>
        <a class="btn primary" href="/ScholarSync/teacher/upload_notes.php">
            + Upload Notes
        </a>
    <?php endif; ?>
</div>

<form class="filter-bar" method="get">
    <input
        type="text"
        name="q"
        value="<?= h($q) ?>"
        placeholder="Search notes or topics..."
    >

    <select name="subject">
        <option value="">All Subjects</option>

        <?php foreach ($subjects as $v): ?>
            <option value="<?= h($v) ?>" <?= $subject === $v ? 'selected' : '' ?>>
                <?= h($v) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button class="btn dark" type="submit">Search</button>
</form>

<div class="section-heading">
    <div>
        <span class="eyebrow">READY-MADE MATERIAL</span>
        <h3>Preparation Notes</h3>
        <p class="muted">Click Read Notes to open the complete study material.</p>
    </div>
</div>

<div class="notes-grid">

    <?php foreach ($filteredNotes as $index => $note): ?>

        <article class="note-card">
            <div class="file-icon">📘</div>

            <span class="tag"><?= h($note['subject']) ?></span>

            <h3><?= h($note['title']) ?></h3>

            <p><?= h($note['description']) ?></p>

            <details class="topic-detail">
                <summary>Read Complete Notes</summary>
                <p style="white-space:pre-line"><?= h($note['content']) ?></p>
            </details>

        </article>

    <?php endforeach; ?>

</div>

<?php if (count($filteredNotes) === 0): ?>
    <div class="panel empty">
        No preparation notes found. Try another search.
    </div>
<?php endif; ?>

<?php if (count($uploadedNotes) > 0): ?>

    <div class="section-heading">
        <div>
            <span class="eyebrow">TEACHER MATERIAL</span>
            <h3>Uploaded Notes</h3>
        </div>
    </div>

    <div class="notes-grid">

        <?php foreach ($uploadedNotes as $x): ?>

            <article class="note-card">
                <div class="file-icon">PDF</div>

                <span class="tag"><?= h($x['subject']) ?></span>

                <h3><?= h($x['title']) ?></h3>

                <p><?= h($x['description']) ?></p>

                <div class="card-foot">
                    <small>By <?= h($x['uploader']) ?></small>

                    <a class="text-link"
                       href="/ScholarSync/<?= h($x['file_path']) ?>"
                       target="_blank">
                        Open / Download ↗
                    </a>
                </div>
            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<div class="panel prep-note">
    <b>Study Tip</b>
    <p class="muted">
        Read one topic at a time, understand its example and revise
        important definitions before attempting practice questions.
    </p>
</div>

<?php require __DIR__.'/../includes/footer.php'; ?>
