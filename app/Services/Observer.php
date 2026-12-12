<?php
namespace App\Services;

/**
 * «interface» Observer pattern: reacts to events raised through NotificationService.
 */
interface Observer
{
    public function update(string $event, array $data): void;
}
