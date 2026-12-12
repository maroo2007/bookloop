<?php
// Copy this file to config/config.php and fill in your values.
// config/config.php is git-ignored.

// Database (XAMPP default: root with no password)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'bookloop');
define('DB_USER', 'root');
define('DB_PASS', '');

// Full URL of the public/ folder, no trailing slash.
// XAMPP example: http://localhost/bookloop/public
// PHP built-in server example: http://localhost:8000
define('BASE_URL', 'http://localhost:8000');

// Only emails ending with @ + this domain can register (case-insensitive).
define('UNIVERSITY_EMAIL_DOMAIN', 'ecu.edu.eg');

// SMTP for PHPMailer. Leave SMTP_HOST empty to write emails to storage/mail.log instead.
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_SECURE', 'tls'); // 'tls', 'ssl' or ''
define('MAIL_FROM', 'no-reply@bookloop.local');
define('MAIL_FROM_NAME', 'BookLoop');

// Uploads
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB per photo (NFR-10)
define('UPLOAD_MAX_PHOTOS', 5);
define('UPLOAD_MAX_SIDE', 1200);             // resize uploads to max 1200 px (NFR-2)

// Show PHP errors while developing. Set to false for the demo.
define('APP_DEBUG', false);

// Hosts without cron jobs (InfinityFree): true makes the site run cron.php itself,
// at most every 5 minutes, after a visitor's page is sent. Keep false when a real cron runs it.
define('WEB_CRON', false);

date_default_timezone_set('Africa/Cairo');
