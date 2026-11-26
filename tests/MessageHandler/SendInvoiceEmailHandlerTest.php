<?php

namespace App\Tests\MessageHandler;

use App\Entity\Factura;
use App\Factory\InvoiceEmailFactory;
use App\Message\SendInvoiceEmail;
use App\MessageHandler\SendInvoiceEmailHandler;
use App\Repository\FacturaRepository;
use App\Services\EmailService;
use PHPUnit\Framework\TestCase;

class SendInvoiceEmailHandlerTest extends TestCase
{
    /**
     * @covers \App\MessageHandler\SendInvoiceEmailHandler::__construct
     * @covers \App\MessageHandler\SendInvoiceEmailHandler::__invoke
     */
    public function testCreatesAndSendsEmailForFoundInvoice(): void
    {
        $invoice = $this->createMock(Factura::class);
        $emailData = ['recipient' => 'patient@example.com'];
        $pdf = '%PDF-1.7 invoice contents';
        $recipient = 'patient@example.com';

        $repository = $this->createMock(FacturaRepository::class);
        $repository->expects($this->once())
            ->method('find')
            ->with(75)
            ->willReturn($invoice);

        $factory = $this->createMock(InvoiceEmailFactory::class);
        $factory->expects($this->once())
            ->method('createInvoiceEmail')
            ->with($pdf, $recipient)
            ->willReturn($emailData);

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())
            ->method('sendEmail')
            ->with($emailData);

        $handler = new SendInvoiceEmailHandler($emailService, $factory, $repository);

        $handler(new SendInvoiceEmail(75, $pdf, $recipient));
    }

    /**
     * @covers \App\MessageHandler\SendInvoiceEmailHandler::__invoke
     */
    public function testDoesNothingWhenInvoiceIsNotFound(): void
    {
        $repository = $this->createMock(FacturaRepository::class);
        $repository->expects($this->once())
            ->method('find')
            ->with(75)
            ->willReturn(null);

        $factory = $this->createMock(InvoiceEmailFactory::class);
        $factory->expects($this->never())->method('createInvoiceEmail');

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('sendEmail');

        $handler = new SendInvoiceEmailHandler($emailService, $factory, $repository);

        $handler(new SendInvoiceEmail(75, '%PDF-1.7 invoice contents', 'patient@example.com'));
    }
}