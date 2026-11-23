<?php

namespace App\Message;

class SendInvoiceEmail
{
    public function __construct(private int $invoiceId, private $pdf, private $recipient) {}

    public function getInvoiceId(): int
    {
        return $this->invoiceId;
    }

    public function getPdfAttachment()
    {
        return $this->pdf;
    }

    public function getEmailRecipient()
    {
        return $this->recipient;
    }
}