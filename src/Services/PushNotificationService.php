<?php

namespace App\Services;

use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

class PushNotificationService
{
    public function __construct(private HubInterface $mercureHub) {}

    public function pushNotificationToMercure($event)
    {

            $update = new Update($event);
        dump($_ENV['MERCURE_URL'] ?? null);
        dump($_SERVER['MERCURE_URL'] ?? null);
            $published = $this->mercureHub->publish($update);


        return $published;
    }
}