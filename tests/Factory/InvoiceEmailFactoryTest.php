<?php

namespace App\Tests\Factory;

use App\Factory\InvoiceEmailFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class InvoiceEmailFactoryTest extends TestCase
{
    /**
     * @covers \App\Factory\InvoiceEmailFactory::__construct
     * @covers \App\Factory\InvoiceEmailFactory::createInvoiceEmail
     */
    public function testCreatesInvoiceEmailDataWithPdfAttachment(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects($this->once())
            ->method('trans')
            ->with('Invoice attached')
            ->willReturn('Translated invoice subject');

        $pdf = '%PDF-1.7 invoice contents';
        $recipient = 'patient@example.com';
        $factory = new InvoiceEmailFactory($translator);

        $this->assertSame([
            'recipient' => $recipient,
            'subject' => 'Translated invoice subject',
            'template' => 'emails/email_factura.html.twig',
            'att' => [
                'doc' => $pdf,
                'name' => 'factura.pdf',
                'mime' => 'application/pdf',
            ],
        ], $factory->createInvoiceEmail($pdf, $recipient));
    }
}