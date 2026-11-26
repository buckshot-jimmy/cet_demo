<?php

namespace App\Tests\Services;

use App\Repository\UserRepository;
use App\Services\EmailService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Mailer\MailerInterface;
use Twig\Environment;

class EmailServiceTest extends KernelTestCase
{
    protected function setUp(): void
    {
        $this->mailer = $this->createMock(MailerInterface::class);
        $this->twig = $this->createMock(Environment::class);

        $this->service = new EmailService(
            $this->mailer,
            $this->twig,
        );

        $this->testUser = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('ciprianmarta.cm@gmail.com');
    }

    /**
     * @covers \App\Services\EmailService::__construct
     */
    public function testCanBuildService()
    {
        $this->assertInstanceOf(EmailService::class, $this->service);
    }

    /**
     * @covers \App\Services\EmailService::sendEmail
     */
    public function testSendEmailWithException()
    {
        $this->twig->method('render')
            ->willReturn('<html lang="en">Email</html>');

        $this->mailer->expects($this->once())->method('send')
            ->willThrowException(new \Exception('Failed sending email'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed sending email');

        $this->service->sendEmail([
            'recipient' => 'test@test.com', 'subject' => 'subject', 'template' => 't', 'templateParams' => ['a' => 'b'],
        ]);
    }

    /**
     * @covers \App\Services\EmailService::sendEmail
     */
    public function testSendEmailSuccess()
    {
        $this->mailer->expects($this->once())->method('send');

        $att = [
            'doc' => 'doc',
            'name' => 'name',
            'mime' => 'application/pdf',
        ];

        $this->service->sendEmail([
            'recipient' => 'test@test.com', 'subject' => 'subject', 'template' => 't',
            'templateParams' => ['a' => 'b'], 'att' => $att,
        ]);
    }
}
