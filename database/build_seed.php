<?php
/**
 * Builds database/seed.sql and the sample cover photos in public/uploads/seed/.
 * Run once from the project root:  php database/build_seed.php
 * The output is committed, so the team only imports seed.sql.
 *
 * All people, books and sales here are SAMPLE DATA for the demo.
 */

$root = dirname(__DIR__);
$photoDir = $root . '/public/uploads/seed';
@mkdir($photoDir, 0777, true);

$fonts = [
    'black' => 'C:/Windows/Fonts/ariblk.ttf',
    'bold'  => 'C:/Windows/Fonts/arialbd.ttf',
    'hand'  => 'C:/Windows/Fonts/segoepr.ttf',
];
foreach ($fonts as $f) {
    if (!is_file($f)) {
        exit("Missing font $f (this script was written for Windows).\n");
    }
}

// Passwords for the demo accounts (README lists them).
$studentPw = 'Student123!';
$adminPw = 'Admin123!';

$users = [
    // id, name, email, phone, role, created
    [1, 'BookLoop Admin', 'admin@ecu.edu.eg', '01000000000', 'admin', '2024-08-20 09:00:00'],
    [2, 'Mariam Adel', 'mariam.adel@ecu.edu.eg', '01012345678', 'student', '2024-09-02 10:15:00'],
    [3, 'Omar Khaled', 'omar.khaled@ecu.edu.eg', '01123456789', 'student', '2024-09-03 12:40:00'],
    [4, 'Youssef Hassan', 'youssef.hassan@ecu.edu.eg', '01234567890', 'student', '2024-09-05 18:05:00'],
    [5, 'Nour El-Sayed', 'nour.elsayed@ecu.edu.eg', '01098765432', 'student', '2025-02-01 11:30:00'],
    [6, 'Salma Mahmoud', 'salma.mahmoud@ecu.edu.eg', '01555123456', 'student', '2025-09-10 09:45:00'],
    [7, 'Karim Fathy', 'karim.fathy@ecu.edu.eg', '01187654321', 'student', '2025-09-12 14:20:00'],
];

$points = [
    [1, 'Faculty library entrance', 'Main door of the central library, by the noticeboard.', 1],
    [2, 'Main cafeteria', 'Ground floor, the tables next to the juice counter.', 1],
    [3, 'Building B lobby', 'Next to the lifts, opposite the security desk.', 1],
    [4, 'Old engineering gate', 'Closed for renovation this term.', 0],
];

// id, owner, title, author, edition, code, condition, price, status, created, tint, photos
$books = [
    [1, 5, 'Linear Algebra and Its Applications', 'David C. Lay', '5th', 'MATH201', 'Fair', 220, 'Listed', '2024-09-10 16:00:00', 'lime', 2],
    [2, 2, 'Data Structures and Algorithms in Java', 'Michael T. Goodrich', '6th', 'CS201', 'Good', 350, 'Listed', '2026-11-28 13:10:00', 'sky', 2],
    [3, 7, 'Introduction to Algorithms', 'Thomas H. Cormen', '3rd', 'CS201', 'Good', 600, 'On hold', '2026-11-20 19:30:00', 'coral', 2],
    [4, 3, 'Data Structures Using C++', 'D. S. Malik', '2nd', 'CS201', 'Fair', 180, 'Listed', '2026-12-01 10:00:00', 'lilac', 1],
    [5, 4, 'Algorithms', 'Robert Sedgewick', '4th', 'CS201', 'New', 750, 'Listed', '2026-12-03 15:45:00', 'pink', 2],
    [6, 6, 'Data Structures and Algorithm Analysis in C++', 'Mark Allen Weiss', '4th', 'CS201', 'Poor', 0, 'Listed', '2026-12-05 09:20:00', 'sun', 1],
    [7, 5, 'Problem Solving with C++', 'Walter Savitch', '10th', 'CS201', 'Good', 280, 'Listed', '2026-12-08 17:00:00', 'sky', 1],
    [8, 2, 'Elementary Linear Algebra', 'Howard Anton', '11th', 'MATH201', 'Good', 300, 'Listed', '2026-11-15 11:00:00', 'pink', 1],
    [9, 7, 'Introduction to Linear Algebra', 'Gilbert Strang', '5th', 'MATH201', 'New', 450, 'Listed', '2026-12-09 12:30:00', 'lilac', 2],
    [10, 7, 'Physics for Scientists and Engineers', 'Raymond A. Serway', '9th', 'PHY101', 'Good', 400, 'Sold', '2026-10-25 14:00:00', 'coral', 1],
    [11, 4, 'Fundamentals of Physics', 'David Halliday', '10th', 'PHY101', 'Fair', 260, 'Listed', '2026-11-30 10:10:00', 'sun', 1],
    [12, 6, 'University Physics', 'Hugh D. Young', '14th', 'PHY101', 'Good', 380, 'Listed', '2026-12-06 13:00:00', 'lime', 1],
    [13, 6, 'Principles of Management', 'Ricky W. Griffin', '11th', 'BUS101', 'Good', 250, 'Sold', '2026-11-22 18:40:00', 'sky', 1],
    [14, 7, 'Marketing Management', 'Philip Kotler', '15th', 'BUS101', 'Fair', 200, 'Listed', '2026-11-26 16:20:00', 'pink', 1],
    [15, 3, 'Essentials of Management', 'Andrew J. DuBrin', '9th', 'BUS101', 'Poor', 90, 'Removed', '2026-10-10 12:00:00', 'lilac', 1],
];

// Sold books: book 10 was Omar's, bought by Karim (owner now Karim, not relisted yet = "My bought books").
// Book 13 was Mariam's, bought by Salma (owner now Salma, can be relisted).
// Book 1 went Omar -> Mariam -> Youssef -> Nour, each buyer relisting it: its passport has 3 entries.

// id, book, buyer, seller, point, pickup, count, status, created, expires
$holds = [
    [1, 1, 2, 3, 1, '2025-02-10 13:00:00', 0, 'Completed', '2025-02-09 10:00:00', '2025-02-11 10:00:00'],
    [2, 1, 4, 2, 2, '2025-09-21 11:30:00', 1, 'Completed', '2025-09-20 18:00:00', '2025-09-22 18:00:00'],
    [3, 1, 5, 4, 3, '2026-02-15 12:00:00', 0, 'Completed', '2026-02-14 20:00:00', '2026-02-16 20:00:00'],
    [4, 10, 7, 3, 1, '2026-11-03 14:00:00', 0, 'Completed', '2026-11-02 09:00:00', '2026-11-04 09:00:00'],
    [5, 13, 6, 2, 2, '2026-12-02 12:30:00', 0, 'Completed', '2026-12-01 16:00:00', '2026-12-03 16:00:00'],
    [6, 8, 4, 2, 3, '2026-11-17 10:00:00', 0, 'Expired', '2026-11-16 08:00:00', '2026-11-18 08:00:00'],
    [8, 11, 7, 4, 2, '2026-12-05 13:00:00', 0, 'Cancelled', '2026-12-04 11:00:00', '2026-12-06 11:00:00'],
];

// id, hold, price, note, sold_at
$sales = [
    [1, 1, 260, 'Chapter 4 has pencil notes. Erase them if they bug you.', '2025-02-10 13:20:00'],
    [2, 2, 240, 'Odd-numbered answers are in the back. Check your work with them.', '2025-09-21 11:45:00'],
    [3, 3, 230, 'Cover is taped but every page is there.', '2026-02-15 12:10:00'],
    [4, 4, 400, "Heavy one, bring a bag. There's a chapter 7 summary sheet inside.", '2026-11-03 14:15:00'],
    [5, 5, 250, null, '2026-12-02 12:40:00'],
];

// sale, role, stars, created
$ratings = [
    [1, 'buyer', 5, '2025-02-10 15:00:00'], [1, 'seller', 5, '2025-02-10 16:00:00'],
    [2, 'buyer', 4, '2025-09-21 13:00:00'], [2, 'seller', 5, '2025-09-21 14:00:00'],
    [3, 'buyer', 4, '2026-02-15 14:00:00'], [3, 'seller', 4, '2026-02-15 18:00:00'],
    [4, 'buyer', 5, '2026-11-03 16:00:00'], [4, 'seller', 4, '2026-11-03 19:00:00'],
    [5, 'buyer', 5, '2026-12-02 14:00:00'],
];

// Book 10 is Karim's now but stays Sold until he relists it; correct its owner to the buyer.
// (Relisting keeps owner = buyer; a bought-but-not-relisted book stays with the seller as owner.)
// Spec §5: "My bought books" = Completed holds as buyer, still Sold and not owned by them yet.
// So a Sold book keeps the SELLER as owner until the buyer relists it.
$books[9][1] = 3;   // book 10 owner: Omar (seller) until Karim relists
$books[12][1] = 2;  // book 13 owner: Mariam (seller) until Salma relists

// ---------------------------------------------------------------------------------
// Photos
$palette = [
    'lime' => [200, 244, 58], 'sky' => [78, 216, 245], 'lilac' => [199, 179, 255],
    'pink' => [255, 154, 219], 'coral' => [255, 94, 77], 'sun' => [255, 194, 58],
];
$deskColors = [[236, 232, 222], [226, 230, 238], [240, 228, 220], [228, 236, 226]];

function wrapText(string $text, string $font, int $size, int $max): array
{
    $words = explode(' ', $text);
    $lines = [];
    $line = '';
    foreach ($words as $w) {
        $try = $line === '' ? $w : "$line $w";
        $box = imagettfbbox($size, 0, $font, $try);
        if ($box[2] - $box[0] > $max && $line !== '') {
            $lines[] = $line;
            $line = $w;
        } else {
            $line = $try;
        }
    }
    if ($line !== '') {
        $lines[] = $line;
    }
    return $lines;
}

function textWidth(string $text, string $font, int $size): int
{
    $box = imagettfbbox($size, 0, $font, $text);
    return $box[2] - $box[0];
}

function makePhoto(array $book, int $n, array $palette, array $deskColors, array $fonts, string $file): void
{
    [$id, , $title, $author, $edition, $code, $cond] = $book;
    $tint = $book[10];
    $W = 900; $H = 1200;
    $img = imagecreatetruecolor($W, $H);
    $desk = $deskColors[($id + $n) % count($deskColors)];
    imagefill($img, 0, 0, imagecolorallocate($img, ...$desk));
    // Soft grain
    for ($i = 0; $i < 5000; $i++) {
        $c = imagecolorallocatealpha($img, 0, 0, 0, 122);
        imagesetpixel($img, mt_rand(0, $W - 1), mt_rand(0, $H - 1), $c);
    }

    $ink = imagecolorallocate($img, 18, 18, 18);
    $white = imagecolorallocate($img, 255, 255, 255);
    $navy = imagecolorallocate($img, 29, 26, 79);
    [$r, $g, $b] = $palette[$tint];
    $cover = imagecolorallocate($img, $r, $g, $b);
    $coverDark = imagecolorallocate($img, (int) ($r * 0.75), (int) ($g * 0.75), (int) ($b * 0.75));
    $shadow = imagecolorallocatealpha($img, 0, 0, 0, 95);

    // Book rectangle with a page edge and a shadow, slightly off-centre like a phone photo.
    $x1 = 150 + ($id % 3) * 10; $y1 = 140; $x2 = $W - 150; $y2 = $H - 150;
    imagefilledrectangle($img, $x1 + 22, $y1 + 26, $x2 + 22, $y2 + 26, $shadow);
    imagefilledrectangle($img, $x1 + 10, $y1 + 10, $x2 + 12, $y2 + 8, imagecolorallocate($img, 250, 246, 236));
    for ($k = 0; $k < 10; $k += 3) {
        imageline($img, $x2 + 2 + $k, $y1 + 14, $x2 + 2 + $k, $y2 + 4, imagecolorallocate($img, 210, 205, 190));
    }

    if ($n === 0) {
        // Front cover
        imagefilledrectangle($img, $x1, $y1, $x2, $y2, $cover);
        imagefilledrectangle($img, $x1, $y1, $x1 + 38, $y2, $coverDark);
        imagesetthickness($img, 6);
        imagerectangle($img, $x1, $y1, $x2, $y2, $ink);
        imagesetthickness($img, 1);

        // Title: shrink until every line (even one long word) fits inside the cover, max 4 lines.
        $textLeft = $x1 + 70;
        $maxW = $x2 - $textLeft - 44;
        $size = 56;
        do {
            $lines = wrapText($title, $fonts['black'], $size, $maxW);
            $widest = max(array_map(fn($l) => textWidth($l, $fonts['black'], $size), $lines));
            $size -= 2;
        } while (($widest > $maxW || count($lines) > 4) && $size > 20);
        $size += 2;
        $y = $y1 + 70 + $size;
        foreach ($lines as $line) {
            imagettftext($img, $size, 0, $textLeft, $y, $ink, $fonts['black'], $line);
            $y += (int) ($size * 1.28);
        }
        $authorSize = 26;
        while (textWidth($author, $fonts['bold'], $authorSize) > $maxW && $authorSize > 14) {
            $authorSize--;
        }
        imagettftext($img, $authorSize, 0, $textLeft + 2, $y + 16, $ink, $fonts['bold'], $author);
        if ($edition) {
            imagettftext($img, 20, 0, $textLeft + 2, $y + 56, $ink, $fonts['bold'], $edition . ' edition');
        }
        // Course-code sticker: the code always fits inside the circle.
        $r = 92;
        $cx = $x2 - $r - 28; $cy = $y2 - $r - 28;
        imagefilledellipse($img, $cx, $cy, $r * 2, $r * 2, $ink);
        $codeSize = 32;
        while (textWidth($code, $fonts['black'], $codeSize) > $r * 1.55 && $codeSize > 12) {
            $codeSize--;
        }
        $box = imagettfbbox($codeSize, 0, $fonts['black'], $code);
        imagettftext($img, $codeSize, 0, (int) ($cx - ($box[2] - $box[0]) / 2), (int) ($cy + ($box[1] - $box[7]) / 2), $white, $fonts['black'], $code);
    } else {
        // Back cover with a handwritten condition note, the kind of second photo sellers add.
        imagefilledrectangle($img, $x1, $y1, $x2, $y2, $coverDark);
        imagesetthickness($img, 6);
        imagerectangle($img, $x1, $y1, $x2, $y2, $ink);
        imagesetthickness($img, 1);
        $lines = wrapText('A clear, well-organised text used by students across the course. Worked examples in every chapter.', $fonts['bold'], 22, $x2 - $x1 - 140);
        $y = $y1 + 110;
        foreach ($lines as $line) {
            imagettftext($img, 22, 0, $x1 + 70, $y, $ink, $fonts['bold'], $line);
            $y += 34;
        }
        // Barcode
        $bx = $x1 + 70; $by = $y2 - 220;
        imagefilledrectangle($img, $bx - 10, $by - 10, $bx + 300, $by + 140, $white);
        for ($k = 0; $k < 60; $k++) {
            $w = mt_rand(1, 4);
            imagefilledrectangle($img, $bx + $k * 5, $by, $bx + $k * 5 + $w, $by + 100, $ink);
        }
        // Sticky note
        $nx = $x2 - 330; $ny = $y1 + 420;
        imagefilledrectangle($img, $nx + 8, $ny + 10, $nx + 268, $ny + 250, $shadow);
        imagefilledrectangle($img, $nx, $ny, $nx + 260, $ny + 240, imagecolorallocate($img, 255, 234, 150));
        imagettftext($img, 30, -4, $nx + 26, $ny + 70, $navy, $fonts['hand'], 'Condition:');
        imagettftext($img, 38, -4, $nx + 30, $ny + 140, $navy, $fonts['hand'], $cond);
        imagettftext($img, 22, -4, $nx + 30, $ny + 200, $navy, $fonts['hand'], 'see passport');
    }

    $label = imagecolorallocatealpha($img, 18, 18, 18, 60);
    imagettftext($img, 16, 0, 24, $H - 26, $label, $fonts['bold'], 'Sample photo');
    // Saved at 600x800: sharp on cards and the book page, and cheap to decode while scrolling.
    $small = imagescale($img, 600, 800, IMG_BICUBIC);
    imagejpeg($small, $file, 84);
    imagedestroy($small);
    imagedestroy($img);
}

mt_srand(2026);
$photoRows = [];
$photoId = 1;
foreach ($books as $book) {
    for ($n = 0; $n < $book[11]; $n++) {
        $name = sprintf('book-%02d-%d.jpg', $book[0], $n + 1);
        makePhoto($book, $n, $palette, $deskColors, $fonts, "$photoDir/$name");
        $photoRows[] = [$photoId++, $book[0], 'uploads/seed/' . $name];
    }
}

// ---------------------------------------------------------------------------------
// SQL
$q = fn($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string) $v) . "'");
$row = fn(array $vals) => '(' . implode(', ', array_map($q, $vals)) . ')';

$sql = [];
$sql[] = '-- BookLoop seed data (SAMPLE DATA for the demo). Generated by database/build_seed.php.';
$sql[] = '-- Logins: see README. Students: ' . $studentPw . '   Admin: ' . $adminPw;
$sql[] = 'USE bookloop;';
$sql[] = 'SET NAMES utf8mb4;';
$sql[] = 'SET FOREIGN_KEY_CHECKS = 0;';
foreach (['notifications', 'wishes', 'ratings', 'sales', 'holds', 'book_photos', 'books', 'pickup_points', 'users'] as $t) {
    $sql[] = "TRUNCATE TABLE $t;";
}
$sql[] = 'SET FOREIGN_KEY_CHECKS = 1;';
$sql[] = '';

$userRows = [];
foreach ($users as [$id, $name, $email, $phone, $role, $created]) {
    $hash = password_hash($role === 'admin' ? $adminPw : $studentPw, PASSWORD_DEFAULT);
    $userRows[] = $row([$id, $name, $email, $phone, $hash, $role, 0, $created]);
}
$sql[] = "INSERT INTO users (id, name, email, phone, password_hash, role, is_blocked, created_at) VALUES\n" . implode(",\n", $userRows) . ';';

$sql[] = "INSERT INTO pickup_points (id, name, description, is_active) VALUES\n" . implode(",\n", array_map($row, $points)) . ';';

$sql[] = "INSERT INTO books (id, owner_id, title, author, edition, course_code, book_condition, price, status, created_at) VALUES\n"
    . implode(",\n", array_map(fn($b) => $row(array_slice($b, 0, 10)), $books)) . ';';

$sql[] = "INSERT INTO book_photos (id, book_id, file_path) VALUES\n" . implode(",\n", array_map($row, $photoRows)) . ';';

$sql[] = "INSERT INTO holds (id, book_id, buyer_id, seller_id, pickup_point_id, pickup_time, reschedule_count, status, created_at, expires_at) VALUES\n"
    . implode(",\n", array_map($row, $holds)) . ';';

// The one Active hold is relative to the moment you import, so it is always live:
// created 5 hours ago, pickup tomorrow at 12:00, expires 48 h after creation.
$sql[] = "INSERT INTO holds (id, book_id, buyer_id, seller_id, pickup_point_id, pickup_time, reschedule_count, status, created_at, expires_at) VALUES\n"
    . "(7, 3, 6, 7, 1, DATE_ADD(CURDATE(), INTERVAL 36 HOUR), 0, 'Active', DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00'), INTERVAL 5 HOUR), DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00'), INTERVAL 43 HOUR));";

$sql[] = "INSERT INTO sales (id, hold_id, price, passport_note, sold_at) VALUES\n" . implode(",\n", array_map($row, $sales)) . ';';
$sql[] = "INSERT INTO ratings (sale_id, rater_role, stars, created_at) VALUES\n" . implode(",\n", array_map($row, $ratings)) . ';';

$sql[] = "INSERT INTO wishes (student_id, title, course_code, created_at) VALUES\n"
    . implode(",\n", [
        $row([7, null, 'CS305', '2026-12-07 20:15:00']),
        $row([6, 'Linear Algebra', 'MATH201', '2026-11-29 10:00:00']),
    ]) . ';';

$sql[] = "INSERT INTO notifications (user_id, message, is_read, created_at) VALUES\n"
    . implode(",\n", [
        "(7, CONCAT('Salma Mahmoud held Introduction to Algorithms. Pickup: Faculty library entrance, ', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 36 HOUR), '%e %b %Y, %H:%i')), 0, DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00'), INTERVAL 5 HOUR))",
        $row([6, 'A book matching your wish is listed: Introduction to Linear Algebra (MATH201)', 0, '2026-12-09 12:31:00']),
        $row([2, 'The hold on Elementary Linear Algebra expired. The book is Listed again', 1, '2026-11-18 08:05:00']),
        $row([4, 'The hold on Elementary Linear Algebra expired. The book is Listed again', 1, '2026-11-18 08:05:00']),
        $row([4, 'Karim Fathy cancelled the hold on Fundamentals of Physics', 1, '2026-12-04 15:30:00']),
        $row([2, 'Salma Mahmoud held Principles of Management. Pickup: Main cafeteria, 2 Dec 2026, 12:30', 1, '2026-12-01 16:00:00']),
    ]) . ';';

file_put_contents($root . '/database/seed.sql', implode("\n", $sql) . "\n");
echo 'Wrote database/seed.sql and ' . count($photoRows) . " photos in public/uploads/seed/\n";

// install_hosted.sql: tables + data in one file for hosts that create the database for you
// (InfinityFree, cPanel). No CREATE DATABASE / USE, and no TRUNCATE: the tables are dropped and
// created fresh, children first, so it imports even when phpMyAdmin keeps foreign key checks on.
$schema = file_get_contents($root . '/database/schema.sql');
$schema = preg_replace('/^(CREATE DATABASE|USE) [^;]*;\R/m', '', $schema);
$data = array_filter($sql, fn($line) => !preg_match('/^(USE |SET FOREIGN_KEY_CHECKS|TRUNCATE )/', $line));
$hosted = "-- BookLoop: tables + sample data in one file, for hosts that create the database for you\n"
    . "-- (InfinityFree, cPanel...). Select your database in phpMyAdmin, then Import this file.\n"
    . "-- Generated by database/build_seed.php. Import it again any time to reset the demo.\n"
    . "DROP TABLE IF EXISTS notifications, wishes, ratings, sales, holds, book_photos, books, pickup_points, users;\n\n"
    . trim($schema) . "\n\n" . implode("\n", $data) . "\n";
file_put_contents($root . '/database/install_hosted.sql', $hosted);
echo "Wrote database/install_hosted.sql\n";
