<?php

namespace App\Tests\MessageHandler;

use App\Entity\Programare;
use App\Factory\AppointmentEmailFactory;
use App\Message\SendAppointmentEmail;
use App\MessageHandler\SendAppointmentEmailHandler;
use App\Repository\ProgramareRepository;
use App\Services\EmailService;
use PHPUnit\Framework\TestCase;

class SendAppointmentEmailHandlerTest extends TestCase
{
    /**
     * @covers \App\MessageHandler\SendAppointmentEmailHandler::__construct
     * @covers \App\MessageHandler\SendAppointmentEmailHandler::__invoke
     */
    public function testCreatesAndSendsEmailForFoundAppointment(): void
    {
        $appointment = $this->createMock(Programare::class);
        $emailData = ['recipient' => 'patient@example.com'];

        $repository = $this->createMock(ProgramareRepository::class);
        $repository->expects($this->once())
            ->method('find')
            ->with(42)
            ->willReturn($appointment);

        $factory = $this->createMock(AppointmentEmailFactory::class);
        $factory->expects($this->once())
            ->method('createAppointmentEmail')
            ->with($appointment)
            ->willReturn($emailData);

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())
            ->method('sendEmail')
            ->with($emailData);

        $handler = new SendAppointmentEmailHandler($emailService, $factory, $repository);

        $handler(new SendAppointmentEmail(42));
    }

    /**
     * @covers \App\MessageHandler\SendAppointmentEmailHandler::__invoke
     */
    public function testDoesNothingWhenAppointmentIsNotFound(): void
    {
        $repository = $this->createMock(ProgramareRepository::class);
        $repository->expects($this->once())
            ->method('find')
            ->with(42)
            ->willReturn(null);

        $factory = $this->createMock(AppointmentEmailFactory::class);
        $factory->expects($this->never())->method('createAppointmentEmail');

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('sendEmail');

        $handler = new SendAppointmentEmailHandler($emailService, $factory, $repository);

        $handler(new SendAppointmentEmail(42));
    }
}