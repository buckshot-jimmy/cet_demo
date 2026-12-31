<?php

namespace App\EventListener;

use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::TERMINATE)]
final readonly class DatabaseConnectionResetListener
{
    public function __construct(
        private Connection $connection
    ) {}

    public function __invoke(TerminateEvent $event): void
    {
        if ($this->connection->isConnected()) {
            $this->connection->close();
        }
    }
}
