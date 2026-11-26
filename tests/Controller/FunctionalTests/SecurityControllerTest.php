<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Entity\ResetPasswordRequest;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->container = static::getContainer();

        $this->entityManager = $this->container->get(EntityManagerInterface::class);
        $this->passwordHasher = $this->container->get(UserPasswordHasherInterface::class);
        $this->testUser = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('ciprianmarta.cm@gmail.com');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $user = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $this->testUser->getEmail()]);

        $user->setPassword(
            $this->passwordHasher->hashPassword($user, 'Admin_1')
        );

        $this->entityManager->flush();
    }


    /**
     * @covers \App\Controller\SecurityController::login
     */
    public function testRenderLoginPage()
    {
        $this->client->request('GET', '/');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertStringContainsString('Bun venit!', $response->getContent());
    }


    /**
     * @covers \App\Controller\SecurityController::login
     */
    public function testLoginShowsErrorWithWrongCredentials(): void
    {
        $crawler = $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Login')->form([
            'username' => 'test',
            'password' => 'wrong_password',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/');

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
    }



    /**
     * @covers \App\Controller\SecurityController::forgotPasswordEmail
     */
    public function testForgotPasswordEmailPageLoads(): void
    {
        $this->client->request('GET', '/security/forgot_password_email');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordEmail
     */
    public function testForgotPasswordEmailWithNonExistentEmailAddress(): void
    {
        $crawler = $this->client->request('GET', '/security/forgot_password_email');

        $form = $crawler->selectButton('Trimite')->form([
            'reset_password_request_form[email_forgot_password]' => 'none@email.com',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/security/forgot_password_email');

        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-danger', 'Utilizatorul nu a fost gasit.');
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordEmail
     */
    public function testForgotPasswordEmailWithInvalidForm(): void
    {
        $crawler = $this->client->request('GET', '/security/forgot_password_email');

        $form = $crawler->selectButton('Trimite')->form([
            'reset_password_request_form[email_forgot_password]' => 'invalid@email',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/security/forgot_password_email');

        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-danger', 'Introduceti o adresa de email valida.');

        $this->removeResetToken();
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordEmail
     */
    public function testSubmitForgotPasswordEmail(): void
    {
        $crawler = $this->client->request('GET', '/security/forgot_password_email');

        $form = $crawler->selectButton('Trimite')->form([
            'reset_password_request_form[email_forgot_password]' => $this->testUser->getEmail(),
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/');

        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', 'Email-ul a fost trimis.');

        $this->removeResetToken();
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordEmail
     */
    public function testSubmitResendForgotPasswordEmail(): void
    {
        $crawler = $this->client->request('GET', '/security/forgot_password_email');

        $form = $crawler->selectButton('Retrimite')->form([
            'reset_password_request_form[email_forgot_password]' => $this->testUser->getEmail(),
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/');

        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', 'Email-ul a fost trimis.');

        $this->removeResetToken();
    }


    /**
     * @covers \App\Controller\SecurityController::forgotPasswordReset
     */
    public function testRedirectWhenTokenProvided(): void
    {
        $this->client->request('GET', '/security/forgot_password_reset?token=123abc');

        $session = $this->client->getRequest()->getSession();
        $session->set('reset-password-token', '123abc');
        $session->save();

        $this->assertResponseRedirects('/security/forgot_password_reset');

        $this->assertEquals('123abc', $session->get('reset-password-token'));

        $this->removeResetToken();
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordReset
     */
    public function testRedirectWhenNoToken(): void
    {
        $this->client->request('GET', '/security/forgot_password_reset');

        $session = $this->client->getRequest()->getSession();
        $session->set('reset-password-token', null);
        $session->save();

        $this->assertResponseRedirects('/security/forgot_password_email');

        $this->assertNotEmpty($session->getFlashBag()->get('danger'));

        $this->removeResetToken();
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordReset
     */
    public function testSubmitValidForm(): void
    {
        $this->removeResetToken();

        $crawlerEmail = $this->client->request('GET', '/security/forgot_password_email');

        $this->client->enableProfiler();

        $formEmail = $crawlerEmail->selectButton('Trimite email')->form([
            'reset_password_request_form[email_forgot_password]' => $this->testUser->getEmail(),
        ]);
        $this->client->submit($formEmail);

        $mailerCollector = $this->client->getProfile()->getCollector('mailer');
        $messages = $mailerCollector->getEvents()->getMessages();

        $this->assertNotEmpty($messages, 'The password reset email was not sent.');

        $email = $messages[0];
        $html = $email->getHtmlBody();

        preg_match('/token=([A-Za-z0-9]+)/', $html, $matches);
        $token = $matches[1];

        $session = $this->client->getRequest()->getSession();
        $session->set('reset-password-token', $token);
        $session->save();

        $crawler = $this->client->request('GET', '/security/forgot_password_reset');

        $random = random_int(100000, 999999);
        $form = $crawler->selectButton('Confirma')->form([
            'change_password_form[new_password]' => 'Admin_1' . $random,
            'change_password_form[confirm_new_password]' => 'Admin_1' . $random,
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/');

        $this->assertNotEmpty($session->getFlashBag()->get('success'));

        $this->removeResetToken();
    }






    private function removeResetToken()
    {
        $resetToken = $this->entityManager->getRepository(ResetPasswordRequest::class)
            ->findOneBy(['user' => $this->testUser->getId()]);

        if ($resetToken) {
            $this->entityManager->remove($resetToken);
            $this->entityManager->flush();
        }
    }
}
