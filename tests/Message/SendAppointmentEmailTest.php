<?php

namespace App\Tests\Message;

use App\Message\SendAppointmentEmail;
use PHPUnit\Framework\TestCase;

class SendAppointmentEmailTest extends TestCase
{
    /**
     * @covers \App\Message\SendAppointmentEmail::__construct
     * @covers \App\Message\SendAppointmentEmail::getAppointmentId
     */
    public function testStoresAndReturnsAppointmentId(): void
    {
        $message = new SendAppointmentEmail(42);

        $this->assertSame(42, $message->getAppointmentId());
    }
}