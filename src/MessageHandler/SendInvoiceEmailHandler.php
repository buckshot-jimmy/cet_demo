<?php

namespace App\MessageHandler;

use App\Entity\Factura;
use App\Factory\InvoiceEmailFactory;
use App\Message\SendInvoiceEmail;
use App\Repository\FacturaRepository;
use App\Services\EmailService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class SendInvoiceEmailHandler
{
    public function __construct(
        private EmailService $service,
        private InvoiceEmailFactory $factory,
        private FacturaRepository $repo,
    ) {}

    public function __invoke(SendInvoiceEmail $message): void
    {
        $invoice = $this->repo->find($message->getInvoiceId());
        $attach = $message->getPdfAttachment();
        $recipient = $message->getEmailRecipient();

        if (!$invoice instanceof Factura) {
            return;
        }

        $emailData = $this->factory->createInvoiceEmail($attach, $recipient);

        $this->service->sendEmail($emailData);
    }
}