<?php

namespace App\Message;

class SendAppointmentEmail
{
    public function __construct(private readonly int $appointmentId) {}

    public function getAppointmentId(): int
    {
        return $this->appointmentId;
    }
}