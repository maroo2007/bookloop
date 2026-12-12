<?php
namespace App\Services;

/**
 * Subject of the Observer pattern. index.php and cron.php attach UserNotifier
 * and WishMatcher once; controllers only call notify().
 */
class NotificationService
{
    private static ?NotificationService $shared = null;

    /** @var Observer[] */
    private array $observers = [];

    /** The service set up by index.php / cron.php for this request. */
    public static function shared(): NotificationService
    {
        return self::$shared ??= new NotificationService();
    }

    public function attach(Observer $observer): void
    {
        $this->observers[spl_object_id($observer)] = $observer;
    }

    public function detach(Observer $observer): void
    {
        unset($this->observers[spl_object_id($observer)]);
    }

    public function notify(string $event, array $data): void
    {
        foreach ($this->observers as $observer) {
            $observer->update($event, $data);
        }
    }
}
