<?php

namespace App\Tests\Message;

use App\Message\SendInvoiceEmail;
use PHPUnit\Framework\TestCase;

class SendInvoiceEmailTest extends TestCase
{
    /**
     * @covers \App\Message\SendInvoiceEmail::__construct
     * @covers \App\Message\SendInvoiceEmail::getInvoiceId
     * @covers \App\Message\SendInvoiceEmail::getPdfAttachment
     * @covers \App\Message\SendInvoiceEmail::getEmailRecipient
     */
    public function testStoresAndReturnsInvoiceEmailDetails(): void
    {
        $pdf = '%PDF-1.7 invoice contents';
        $recipient = 'patient@example.com';
        $message = new SendInvoiceEmail(75, $pdf, $recipient);

        $this->assertSame(75, $message->getInvoiceId());
        $this->assertSame($pdf, $message->getPdfAttachment());
        $this->assertSame($recipient, $message->getEmailRecipient());
    }
}