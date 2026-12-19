
<?php
$host = 'sql212.infinityfree.com';
$dbname = 'if0_43673682_scholarsync';
$dbuser = 'if0_43673682';
$dbpass = 'm12fp5TkfJbU';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed.');
}
