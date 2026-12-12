<?php
/**
 * Scheduled job (spec §13). Run every 5 minutes from the command line:
 *   Windows Task Scheduler: php C:\path\to\bookloop\cron.php
 *   Linux cron:             (every 5 min) php /path/to/bookloop/cron.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('cron.php runs from the command line only.');
}

require __DIR__ . '/config/config.php';
require __DIR__ . '/vendor/autoload.php';

use App\Models\Hold;
use App\Services\NotificationService;
use App\Services\UserNotifier;
use App\Services\WishMatcher;

$notifications = NotificationService::shared();
$notifications->attach(new UserNotifier());
$notifications->attach(new WishMatcher());

// UC-22: expire holds older than 48 hours (REQ-17, NFR-8).
$expired = 0;
foreach (Hold::findExpired() as $hold) {
    $hold->expire();
    $notifications->notify('hold.expired', ['hold' => $hold]);
    $expired++;
}

// UC-23: pickup reminders 2 hours before (REQ-28).
$reminded = 0;
foreach (Hold::findDueReminders() as $hold) {
    $notifications->notify('pickup.reminder', ['hold' => $hold]);
    $reminded++;
}

echo date('Y-m-d H:i:s') . " expired: $expired, reminders: $reminded" . PHP_EOL;
