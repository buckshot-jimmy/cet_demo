<?php

namespace App\MessageHandler;

use App\Entity\Programare;
use App\Factory\AppointmentEmailFactory;
use App\Message\SendAppointmentEmail;
use App\Repository\ProgramareRepository;
use App\Services\EmailService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SendAppointmentEmailHandler
{
    public function __construct(
        private EmailService $service,
        private AppointmentEmailFactory $factory,
        private ProgramareRepository $repo,
    ) {}

    public function __invoke(SendAppointmentEmail $message): void
    {
        $appointment = $this->repo->find($message->getAppointmentId());

        if (!$appointment instanceof Programare) {
            return;
        }

        $emailData = $this->factory->createAppointmentEmail($appointment);

        $this->service->sendEmail($emailData);
    }
}