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
            dump(get_class($this->mercureHub));
            dump($this->mercureHub->getUrl());
            dump($this->mercureHub->getPublicUrl());

            $published = $this->mercureHub->publish($update);


        return $published;
    }
}