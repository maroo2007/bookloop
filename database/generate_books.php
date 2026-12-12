<?php
/**
 * NFR-1 load test: adds 5,000 extra Listed books (no photos) owned by the seeded students.
 *   php database/generate_books.php          adds 5000
 *   php database/generate_books.php 20000    adds 20000
 *   php database/generate_books.php --remove removes them again
 * The generated books all have "[load test]" in the author so they are easy to find and delete.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}
require dirname(__DIR__) . '/config/config.php';
require dirname(__DIR__) . '/vendor/autoload.php';

$pdo = App\Core\Database::getInstance()->getConnection();

if (($argv[1] ?? '') === '--remove') {
    $n = $pdo->exec("DELETE FROM books WHERE author LIKE '%[load test]%'");
    echo "Removed $n load-test books\n";
    exit;
}

$count = max(1, (int) ($argv[1] ?? 5000));
$owners = $pdo->query("SELECT id FROM users WHERE role = 'student' AND is_blocked = 0")->fetchAll(PDO::FETCH_COLUMN);
if (!$owners) {
    exit("Import seed.sql first.\n");
}

$subjects = ['Calculus', 'Discrete Mathematics', 'Operating Systems', 'Computer Networks', 'Databases', 'Thermodynamics',
    'Organic Chemistry', 'Microeconomics', 'Accounting', 'Statistics', 'Signals and Systems', 'Digital Logic',
    'Software Engineering', 'Marketing', 'Physics', 'Linear Algebra', 'Data Structures', 'Circuit Analysis'];
$codes = ['CS', 'MATH', 'PHY', 'BUS', 'ECE', 'CHEM', 'ECON', 'ACC', 'STAT', 'ME'];
$conditions = ['New', 'Good', 'Fair', 'Poor'];
$authors = ['A. Hassan', 'M. Saleh', 'J. Smith', 'R. Brown', 'S. Ibrahim', 'L. Chen', 'K. Patel', 'N. Farouk'];

$stmt = $pdo->prepare('INSERT INTO books (owner_id, title, author, edition, course_code, book_condition, price, status, created_at)
                       VALUES (?, ?, ?, ?, ?, ?, ?, \'Listed\', ?)');
$pdo->beginTransaction();
$start = microtime(true);
for ($i = 0; $i < $count; $i++) {
    $subject = $subjects[array_rand($subjects)];
    $stmt->execute([
        $owners[array_rand($owners)],
        $subject . ' ' . ['Essentials', 'Fundamentals', 'An Introduction', 'Principles', 'In Practice'][mt_rand(0, 4)] . ' Vol. ' . mt_rand(1, 3),
        $authors[array_rand($authors)] . ' [load test]',
        mt_rand(1, 12) . 'th',
        $codes[array_rand($codes)] . mt_rand(100, 499),
        $conditions[array_rand($conditions)],
        mt_rand(0, 400) * 5,
        date('Y-m-d H:i:s', time() - mt_rand(0, 365 * 86400)),
    ]);
}
$pdo->commit();
printf("Added %d books in %.1f s. Now search for CS201 and time it (NFR-1: under 2 s).\n", $count, microtime(true) - $start);
