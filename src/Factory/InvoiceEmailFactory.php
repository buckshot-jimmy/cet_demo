<?php

namespace App\Factory;

use Symfony\Contracts\Translation\TranslatorInterface;

class InvoiceEmailFactory
{
    public function __construct(private TranslatorInterface $translator) {}

    public function createInvoiceEmail($pdf, $recipient): array
    {
        $emailData = [
            'recipient' => $recipient,
            'subject' => $this->translator->trans('Invoice attached'),
            'template' => 'emails/email_factura.html.twig',
            'att' => [
                'doc' => $pdf,
                'name' => 'factura.pdf',
                'mime' => 'application/pdf'
            ]
        ];

        return $emailData;
    }
}