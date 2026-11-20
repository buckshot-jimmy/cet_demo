<?php

namespace App\Factory;

use App\Entity\Programare;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppointmentEmailFactory
{
    public function __construct(private TranslatorInterface $translator) {}

    public function createAppointmentEmail(Programare $programare): array
    {
        $medic = $programare->getPret()->getMedic();

        $emailData = [
            'recipient' => $programare->getPacient()->getEmail(),
            'subject' => $this->translator->trans('Consultation appointment'),
            'template' => 'emails/email_programare.html.twig',
            'templateParams' => [
                'data' => $programare->getData()->format('d-m-Y'),
                'ora' => $programare->getOra()->format('H:i'),
                'medic' => $medic->getNume() . ' ' . $medic->getPrenume(),
                'serviciu' => $programare->getPret()->getServiciu()->getDenumire(),
                'pret' => $programare->getPret()->getPret(),
                'programareId' => $programare->getId(),
            ]
        ];

        return $emailData;
    }
}