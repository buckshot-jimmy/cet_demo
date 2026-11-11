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
        dump($this->mercureHub);
            $published = $this->mercureHub->publish($update);


        return $published;
    }
}