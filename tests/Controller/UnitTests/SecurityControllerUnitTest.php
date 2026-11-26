<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\SecurityController;
use App\Entity\Role;
use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use App\Repository\MesajAdminRepository;
use App\Repository\UserRepository;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\EmailService;
use App\Services\NomenclatoareService;
use App\Services\ResponseHelper;
use App\Validator\UserConstraints;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class SecurityControllerUnitTest extends TestCase
{
    private EntityManagerInterface $em;
    private RequestStack $requestStack;
    private AdminService $adminService;
    private TranslatorInterface $translator;
    private UserConstraints $userConstraint;
    private ValidatorInterface $validator;
    private MesajAdminRepository $mesajAdminRepo;
    private ResponseHelper $responseHelper;
    private SecurityController $controller;
    private SecurityController $controllerMock;
    private AuthService $authService;
    private Session $session;
    private User $user;
    private Role $role;
    private FormInterface $form;
    private FormInterface $passwordField;
    private FormInterface $confirmPasswordField;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->requestStack = $this->createMock(RequestStack::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->translator = $this->createMock(TranslatorInterface::class);
        $this->userConstraint = $this->createMock(UserConstraints::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->mesajAdminRepo = $this->createMock(MesajAdminRepository::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->responseHelper->method('success')->willReturnCallback(
            static fn (array $data = [], ?string $message = null): JsonResponse => new JsonResponse(
                array_merge(['status' => Response::HTTP_OK, 'message' => $message ?? 'Successful operation'], $data),
                Response::HTTP_OK
            )
        );
        $this->responseHelper->method('fail')->willReturnCallback(
            static fn (string $message = ''): JsonResponse => new JsonResponse(
                ['status' => Response::HTTP_BAD_REQUEST, 'message' => 'Failed operation. ' . $message],
                Response::HTTP_BAD_REQUEST
            )
        );
        $this->controller = new SecurityController(
            $this->em,
            $this->requestStack,
            $this->adminService,
            $this->translator,
            $this->userConstraint,
            $this->validator,
            $this->mesajAdminRepo,
            $this->responseHelper
        );
        $this->controllerMock = $this->getMockBuilder(SecurityController::class)
            ->setConstructorArgs([
                $this->em,
                $this->requestStack,
                $this->adminService,
                $this->translator,
                $this->userConstraint,
                $this->validator,
                $this->mesajAdminRepo,
                $this->responseHelper,
            ])
            ->onlyMethods(['getUser', 'render', 'createForm', 'addFlash', 'redirectToRoute', 'isCsrfTokenValid'])
            ->getMock();
        $this->authService = $this->createMock(AuthService::class);
        $this->session = new Session(new MockArraySessionStorage());
        $this->user = $this->createMock(User::class);
        $this->role = $this->createMock(Role::class);
        $this->passwordField = $this->createMock(FormInterface::class);
        $this->confirmPasswordField = $this->createMock(FormInterface::class);
        $this->form = $this->createMock(FormInterface::class);
    }

    /**
     * @covers \App\Controller\SecurityController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(SecurityController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\SecurityController::login
     */
    public function testRenderLoginPageWithLastAuthenticationError(): void
    {
        $authenticationUtils = $this->createMock(AuthenticationUtils::class);
        $authenticationUtils->method('getLastAuthenticationError')->willReturn(null);
        $authenticationUtils->method('getLastUsername')->willReturn('test');
        $this->controllerMock->expects($this->once())
            ->method('render')
            ->with('@security/login.html.twig', ['last_username' => 'test', 'error' => null])
            ->willReturn(new Response('Bun venit!', Response::HTTP_OK));

        $response = $this->controllerMock->login($authenticationUtils);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertStringContainsString('Bun venit!', $response->getContent());
    }

    /**
     * @covers \App\Controller\SecurityController::logout
     */
    public function testLogoutIsIntercepted(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('This method can be blank - it will be intercepted by the logout key');

        $this->controller->logout(new Request());
    }

    /**
     * @covers \App\Controller\SecurityController::dashboard
     */
    public function testDashboardRendersAndSetsSessionInfo(): void
    {
        $session = $this->createMock(SessionInterface::class);
        $this->requestStack->method('getSession')->willReturn($session);
        $nomenclatures = [
            'roluri' => ['roluri'],
            'specialitati' => ['specialitati'],
            'titulaturi' => ['titulaturi'],
        ];
        $userData = ['id' => 123];
        $services = ['vs' => 10];
        $totals = ['valoriCabinet' => ['vc' => 1], 'consultatiiPacientiMedic' => ['vm' => 2]];
        $this->adminService->method('getNomenclatoareMedicale')->willReturn($nomenclatures);
        $this->adminService->method('getLoggedUserData')->with($this->user)->willReturn($userData);
        $this->adminService->method('getValoriGrafice')->with($userData)->willReturn($services);
        $this->adminService->method('getTotaluriPacienti')->with($userData)->willReturn($totals);
        $this->adminService->expects($this->once())->method('setSessionInfo')->with(
            $session,
            [
                'loggedUserData' => $userData,
                'roluri' => $nomenclatures['roluri'],
                'specialitati' => $nomenclatures['specialitati'],
                'titulaturi' => $nomenclatures['titulaturi'],
                'informare' => '',
            ]
        );
        $this->mesajAdminRepo->method('getMesajAdmin')->willReturn('');
        $this->controllerMock->method('getUser')->willReturn($this->user);
        $this->controllerMock->expects($this->once())
            ->method('render')
            ->with('@templates/main/index.html.twig', $this->callback(
                static fn (array $data): bool => ['vc' => 1] === $data['valoriCabinet']
                    && ['vm' => 2] === $data['consultatiiPacientiMedic']
                    && ['vs' => 10] === $data['valoriMedic']
                    && isset($data['luna'])
            ))
            ->willReturn(new Response('OK', Response::HTTP_OK));
        $service = $this->createMock(NomenclatoareService::class);
        $service->method('getLunileAnului')->willReturn(array_fill(0, 13, 'luna'));

        $response = $this->controllerMock->dashboard($service);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('OK', $response->getContent());
    }

    /**
     * @covers \App\Controller\SecurityController::salveazaInformare
     */
    public function testSalveazaInformare(): void
    {
        $session = $this->createMock(SessionInterface::class);
        $this->requestStack->method('getSession')->willReturn($session);
        $this->mesajAdminRepo->expects($this->once())->method('saveMesaj')->with('mesaj info', '1');
        $this->adminService->expects($this->once())->method('setSessionInfo')
            ->with($session, ['informare' => 'mesaj info']);

        $response = $this->controller->salveazaInformare(
            new Request([], ['mesaj' => 'mesaj info', 'activ' => '1'])
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\SecurityController::getInformare
     */
    public function testCanGetInformare(): void
    {
        $this->mesajAdminRepo->expects($this->once())->method('getMesajAdmin')->willReturn('Informare');

        $response = $this->controller->getInformare();

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(true, $data['activ']);
        $this->assertSame('Informare', $data['message']);
    }

    /**
     * @covers \App\Controller\SecurityController::salveazaNouaParola
     */
    public function testCanSaveNewPasswordWithException(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Passwords are not equal');

        $this->controller->salveazaNouaParola(
            new Request([], ['parola' => 'p', 'parolaConfirmata' => 'x']),
            $this->createMock(UserRepository::class)
        );
    }

    /**
     * @covers \App\Controller\SecurityController::salveazaNouaParola
     */
    public function testCanSaveNewPasswordWithValidationErrors(): void
    {
        $this->user->method('getId')->willReturn(7);
        $this->user->method('getRole')->willReturn($this->role);
        $this->role->method('getDenumire')->willReturn('ADMIN');
        $errors = new ConstraintViolationList([
            new ConstraintViolation('Some validation error', null, [], '', 'name', null),
        ]);
        $this->validator->expects($this->once())->method('validate')->willReturn($errors);
        $this->adminService->expects($this->once())->method('buildValidationErrors')
            ->with($errors)->willReturn('Some validation error');
        $this->responseHelper->expects($this->once())->method('fail')
            ->with('Some validation error')->willReturnCallback(
                static fn (string $message): JsonResponse => new JsonResponse(
                    ['status' => Response::HTTP_BAD_REQUEST, 'message' => 'Failed operation. ' . $message],
                    Response::HTTP_BAD_REQUEST
                )
            );
        $this->controllerMock->method('getUser')->willReturn($this->user);

        $response = $this->controllerMock->salveazaNouaParola(
            new Request([], ['parola' => 'p', 'parolaConfirmata' => 'p']),
            $this->createMock(UserRepository::class)
        );

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame('Failed operation. Some validation error', $data['message']);
    }

    /**
     * @covers \App\Controller\SecurityController::salveazaNouaParola
     */
    public function testCanSaveNewPassword(): void
    {
        $this->user->method('getId')->willReturn(7);
        $this->user->method('getRole')->willReturn($this->role);
        $this->role->method('getDenumire')->willReturn('ADMIN');
        $this->validator->method('validate')->willReturn(new ConstraintViolationList());
        $repo = $this->createMock(UserRepository::class);
        $repo->expects($this->once())->method('saveFirstTimeNewPassword')->with([
            'password' => 'p',
            'passConf' => 'p',
            'user_id' => 7,
        ]);
        $this->controllerMock->method('getUser')->willReturn($this->user);

        $response = $this->controllerMock->salveazaNouaParola(
            new Request([], ['parola' => 'p', 'parolaConfirmata' => 'p']),
            $repo
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordEmail
     */
    public function testForgotPasswordEmailWithAlreadyRequestedReset(): void
    {
        $emailField = $this->createMock(FormInterface::class);
        $this->controllerMock->expects($this->once())->method('createForm')
            ->with(ResetPasswordRequestFormType::class)->willReturn($this->form);
        $this->form->method('handleRequest')->willReturnSelf();
        $this->form->method('isSubmitted')->willReturn(true);
        $this->form->method('isValid')->willReturn(true);
        $this->form->method('get')->with('email_forgot_password')->willReturn($emailField);
        $emailField->method('getData')->willReturn('john@example.com');
        $user = $this->createMock(User::class);
        $repo = $this->createMock(UserRepository::class);
        $repo->expects($this->once())->method('findOneBy')->with(['email' => 'john@example.com'])->willReturn($user);
        $this->authService->expects($this->once())->method('generateResetToken')->with($user)->willReturn(null);
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('sendEmail');
        $this->translator->expects($this->once())->method('trans')
            ->with('You have already requested a password reset')->willReturn('Already requested');
        $this->controllerMock->expects($this->once())->method('addFlash')->with('danger', 'Already requested');
        $this->controllerMock->expects($this->once())->method('redirectToRoute')
            ->with('app_login')->willReturn(new RedirectResponse('/login'));

        $response = $this->controllerMock->forgotPasswordEmail(
            Request::create('/security/forgot_password_email', 'POST'),
            $emailService,
            $this->authService,
            $repo
        );

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordReset
     */
    public function testSubmitPasswordsMismatch(): void
    {
        $request = new Request();
        $request->setSession($this->session);
        $this->session->set('reset-password-token', 'valid_token');
        $this->authService->method('validateResetTokenAndGetUser')->with('valid_token')->willReturn($this->user);
        $this->controllerMock->method('createForm')->with(ChangePasswordFormType::class)->willReturn($this->form);
        $this->form->method('handleRequest')->willReturnSelf();
        $this->form->method('isSubmitted')->willReturn(true);
        $this->form->method('get')->willReturnMap([
            ['new_password', $this->passwordField],
            ['confirm_new_password', $this->confirmPasswordField],
        ]);
        $this->passwordField->method('getData')->willReturn('Admin_3');
        $this->confirmPasswordField->method('getData')->willReturn('Admin_4');
        $this->translator->method('trans')->with('Passwords are not equal')->willReturn('Passwords differ');
        $this->controllerMock->expects($this->once())->method('addFlash')->with('danger', 'Passwords differ');
        $this->form->method('createView')->willReturn(new FormView());
        $this->controllerMock->expects($this->once())->method('render')
            ->with('reset_password/forgot_password_reset.html.twig', $this->arrayHasKey('resetForm'))
            ->willReturn(new Response('Passwords differ', Response::HTTP_OK));

        $response = $this->controllerMock->forgotPasswordReset($request, $this->authService);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertStringContainsString('Passwords differ', $response->getContent());
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordReset
     */
    public function testSubmitPasswordsWithValidationErrors(): void
    {
        $request = new Request();
        $request->setSession($this->session);
        $this->session->set('reset-password-token', 'valid_token');
        $this->user->method('getId')->willReturn(7);
        $this->user->method('getRole')->willReturn($this->role);
        $this->role->method('getDenumire')->willReturn('ADMIN');
        $this->authService->method('validateResetTokenAndGetUser')->willReturn($this->user);
        $this->controllerMock->method('createForm')->with(ChangePasswordFormType::class)->willReturn($this->form);
        $this->form->method('handleRequest')->willReturnSelf();
        $this->form->method('isSubmitted')->willReturn(true);
        $this->form->method('get')->willReturnMap([
            ['new_password', $this->passwordField],
            ['confirm_new_password', $this->confirmPasswordField],
        ]);
        $this->passwordField->method('getData')->willReturn('12');
        $this->confirmPasswordField->method('getData')->willReturn('12');
        $errors = new ConstraintViolationList([
            new ConstraintViolation('Weak password', null, [], null, 'password', '12'),
        ]);
        $this->validator->expects($this->once())->method('validate')->willReturn($errors);
        $this->adminService->expects($this->once())->method('buildValidationErrors')
            ->with($errors)->willReturn('Weak password');
        $this->translator->method('trans')->willReturnArgument(0);
        $this->controllerMock->expects($this->once())->method('addFlash')->with('danger', 'Weak password');
        $this->form->method('createView')->willReturn(new FormView());
        $this->controllerMock->expects($this->once())->method('render')
            ->with('reset_password/forgot_password_reset.html.twig', $this->arrayHasKey('resetForm'))
            ->willReturn(new Response('Weak password', Response::HTTP_OK));

        $response = $this->controllerMock->forgotPasswordReset($request, $this->authService);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertStringContainsString('Weak password', $response->getContent());
    }

    /**
     * @covers \App\Controller\SecurityController::forgotPasswordReset
     */
    public function testSubmitPasswordsWithInvalidToken(): void
    {
        $request = new Request();
        $request->setSession($this->session);
        $this->session->set('reset-password-token', 'invalid_token');
        $this->authService->method('validateResetTokenAndGetUser')->with('invalid_token')->willReturn(null);
        $this->translator->method('trans')->with('Invalid reset link')->willReturn('Invalid link');
        $this->controllerMock->expects($this->once())->method('addFlash')->with('danger', 'Invalid link');
        $this->controllerMock->expects($this->once())->method('redirectToRoute')
            ->with('app_login')->willReturn(new RedirectResponse('/'));

        $response = $this->controllerMock->forgotPasswordReset($request, $this->authService);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
        $this->assertNull($this->session->get('reset-password-token'));
    }

    /**
     * @covers \App\Controller\SecurityController::resendTwoFactorCode
     */
    public function testResendTwoFactorCodeWithInvalidCsrfToken(): void
    {
        $request = new Request([], ['_token' => 'invalid']);
        $this->controllerMock->method('isCsrfTokenValid')->with('2fa_resend', 'invalid')->willReturn(false);
        $this->translator->method('trans')->with('Invalid 2FA request')->willReturn('Invalid request');
        $this->controllerMock->expects($this->once())->method('addFlash')->with('danger', 'Invalid request');
        $this->controllerMock->expects($this->once())->method('redirectToRoute')
            ->with('2fa_login')->willReturn(new RedirectResponse('/2fa'));
        $this->authService->expects($this->never())->method('resendTwoFactorCode');

        $response = $this->controllerMock->resendTwoFactorCode($request, $this->authService);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\SecurityController::resendTwoFactorCode
     */
    public function testResendTwoFactorCodeWithInvalidUserType(): void
    {
        $request = new Request([], ['_token' => 'valid']);
        $this->controllerMock->method('isCsrfTokenValid')->willReturn(true);
        $this->controllerMock->method('getUser')->willReturn(null);
        $this->translator->method('trans')->willReturnArgument(0);
        $this->controllerMock->expects($this->once())->method('addFlash')->with(
            'danger',
            '2FA code is invalid. Please login again or request a new code.'
        );
        $this->controllerMock->expects($this->once())->method('redirectToRoute')
            ->with('app_login')->willReturn(new RedirectResponse('/'));
        $service = $this->createMock(AuthService::class);
        $service->expects($this->never())->method('resendTwoFactorCode');

        $response = $this->controllerMock->resendTwoFactorCode($request, $service);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\SecurityController::resendTwoFactorCode
     */
    public function testResendTwoFactorCodeWithServiceFailure(): void
    {
        $this->resendTwoFactorCode(false, 'danger', 'Could not send a new 2FA token. Please try again');
    }

    /**
     * @covers \App\Controller\SecurityController::resendTwoFactorCode
     */
    public function testResendTwoFactorCodeWithServiceSuccess(): void
    {
        $this->resendTwoFactorCode(true, 'success', 'A new 2FA token was sent to your email');
    }

    /**
     * @covers \App\Controller\SecurityController::cancelTwoFactor
     */
    public function testCancelTwoFactorInvalidCsrf(): void
    {
        $this->controllerMock->method('isCsrfTokenValid')->willReturn(false);
        $this->controllerMock->method('redirectToRoute')->with('2fa_login')
            ->willReturn(new RedirectResponse('/2fa/login'));

        $response = $this->controllerMock->cancelTwoFactor(new Request([], ['_token' => 'invalid']),
            $this->createMock(TokenStorageInterface::class));

        $this->assertSame('/2fa/login', $response->getTargetUrl());
    }

    /**
     * @covers \App\Controller\SecurityController::cancelTwoFactor
     */
    public function testCancelTwoFactorValidCsrfWithSession(): void
    {
        $request = new Request([], ['_token' => 'good']);
        $session = $this->createMock(SessionInterface::class);
        $session->expects($this->once())->method('invalidate');
        $request->setSession($session);
        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage->expects($this->once())->method('setToken')->with(null);
        $this->controllerMock->method('isCsrfTokenValid')->willReturn(true);
        $this->controllerMock->method('redirectToRoute')->with('app_login')->willReturn(new RedirectResponse('/login'));

        $response = $this->controllerMock->cancelTwoFactor($request, $tokenStorage);

        $this->assertSame('/login', $response->getTargetUrl());
    }

    /**
     * @covers \App\Controller\SecurityController::cancelTwoFactor
     */
    public function testCancelTwoFactorValidCsrfWithoutSession(): void
    {
        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage->expects($this->once())->method('setToken')->with(null);
        $this->controllerMock->method('isCsrfTokenValid')->willReturn(true);
        $this->controllerMock->method('redirectToRoute')->with('app_login')->willReturn(new RedirectResponse('/login'));

        $response = $this->controllerMock->cancelTwoFactor(new Request([], ['_token' => 'good']), $tokenStorage);

        $this->assertSame('/login', $response->getTargetUrl());
    }

    private function resendTwoFactorCode(bool $result, string $flashType, string $message): void
    {
        $request = new Request([], ['_token' => 'valid']);
        $user = $this->createMock(User::class);
        $this->controllerMock->method('isCsrfTokenValid')->willReturn(true);
        $this->controllerMock->method('getUser')->willReturn($user);
        $this->authService->expects($this->once())->method('resendTwoFactorCode')->with($user)->willReturn($result);
        $this->translator->method('trans')->with($message)->willReturn($message);
        $this->controllerMock->expects($this->once())->method('addFlash')->with($flashType, $message);
        $this->controllerMock->expects($this->once())->method('redirectToRoute')
            ->with('2fa_login')->willReturn(new RedirectResponse('/2fa'));

        $response = $this->controllerMock->resendTwoFactorCode($request, $this->authService);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    }
}