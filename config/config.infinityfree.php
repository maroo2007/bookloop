<?php
// Settings for InfinityFree. Rename this file to config.php on the server
// (the deploy zip already does that) and fill in the 5 values marked FILL.
// All of them are in the InfinityFree control panel > MySQL Databases.

define('DB_HOST', 'FILL');   // e.g. sql123.infinityfree.com ("MySQL Hostname")
define('DB_PORT', 3306);
define('DB_NAME', 'FILL');   // e.g. if0_12345678_bookloop ("MySQL Database Name")
define('DB_USER', 'FILL');   // e.g. if0_12345678 ("MySQL Username")
define('DB_PASS', 'FILL');   // your vPanel / hosting account password ("MySQL Password")

// Your site address, no trailing slash. e.g. https://bookloop.infinityfreeapp.com
define('BASE_URL', 'FILL');

define('UNIVERSITY_EMAIL_DOMAIN', 'ecu.edu.eg');

// No SMTP on the free plan: emails are written to storage/mail.log.
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_SECURE', 'tls');
define('MAIL_FROM', 'no-reply@bookloop.local');
define('MAIL_FROM_NAME', 'BookLoop');

define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);
define('UPLOAD_MAX_PHOTOS', 5);
define('UPLOAD_MAX_SIDE', 1200);

define('APP_DEBUG', false);

// InfinityFree has no cron jobs: the site runs cron.php itself every 5 minutes.
define('WEB_CRON', true);

date_default_timezone_set('Africa/Cairo');
