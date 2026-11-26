<?php

namespace App\Tests\Factory;

use App\Entity\Pacient;
use App\Entity\Pret;
use App\Entity\Programare;
use App\Entity\Serviciu;
use App\Entity\User;
use App\Factory\AppointmentEmailFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppointmentEmailFactoryTest extends TestCase
{
    /**
     * @covers \App\Factory\AppointmentEmailFactory::__construct
     * @covers \App\Factory\AppointmentEmailFactory::createAppointmentEmail
     */
    public function testCreatesAppointmentEmailData(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects($this->once())
            ->method('trans')
            ->with('Consultation appointment')
            ->willReturn('Translated appointment subject');

        $medic = $this->createMock(User::class);
        $medic->method('getNume')->willReturn('Ana');
        $medic->method('getPrenume')->willReturn('Popescu');

        $serviciu = $this->createMock(Serviciu::class);
        $serviciu->method('getDenumire')->willReturn('Consultation');

        $pret = $this->createMock(Pret::class);
        $pret->method('getMedic')->willReturn($medic);
        $pret->method('getServiciu')->willReturn($serviciu);
        $pret->method('getPret')->willReturn(250);

        $pacient = $this->createMock(Pacient::class);
        $pacient->method('getEmail')->willReturn('patient@example.com');

        $appointment = $this->createMock(Programare::class);
        $appointment->method('getId')->willReturn(42);
        $appointment->method('getPacient')->willReturn($pacient);
        $appointment->method('getPret')->willReturn($pret);
        $appointment->method('getData')->willReturn(new \DateTimeImmutable('2026-03-07'));
        $appointment->method('getOra')->willReturn(new \DateTimeImmutable('2026-03-07 14:35:00'));

        $factory = new AppointmentEmailFactory($translator);

        $this->assertSame([
            'recipient' => 'patient@example.com',
            'subject' => 'Translated appointment subject',
            'template' => 'emails/email_programare.html.twig',
            'templateParams' => [
                'data' => '07-03-2026',
                'ora' => '14:35',
                'medic' => 'Ana Popescu',
                'serviciu' => 'Consultation',
                'pret' => 250,
                'programareId' => 42,
            ],
        ], $factory->createAppointmentEmail($appointment));
    }
}