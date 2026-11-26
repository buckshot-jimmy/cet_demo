<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\ProgramareController;
use App\Entity\Programare;
use App\Entity\User;
use App\Message\SendAppointmentEmail;
use App\Repository\ProgramareRepository;
use App\Services\AdminService;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\ProgramareConstraints;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProgramareControllerUnitTest extends TestCase
{
    private TranslatorInterface $translator;
    private ValidatorInterface $validator;
    private ProgramareConstraints $constraint;
    private AdminService $adminService;
    private AuthorizationCheckerInterface $authorizationChecker;
    private EntityHelper $helper;
    private FilterBuilder $filterBuilder;
    private ResponseHelper $responseHelper;
    private ProgramareRepository $repo;
    private User $testMedic;
    private ProgramareController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->translator = $this->createMock(TranslatorInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->constraint = $this->createMock(ProgramareConstraints::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->helper = $this->createMock(EntityHelper::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->responseHelper->method('success')->willReturnCallback(
            static fn (array $data = [], ?string $message = null): JsonResponse => new JsonResponse(
                array_merge([
                    'status' => Response::HTTP_OK,
                    'message' => $message ?? 'Successful operation',
                ], $data),
                Response::HTTP_OK
            )
        );
        $this->responseHelper->method('fail')->willReturnCallback(
            static fn (string $message = ''): JsonResponse => new JsonResponse(
                [
                    'status' => Response::HTTP_BAD_REQUEST,
                    'message' => 'Failed operation. ' . $message,
                ],
                Response::HTTP_BAD_REQUEST
            )
        );
        $this->repo = $this->createMock(ProgramareRepository::class);
        $this->testMedic = $this->createMock(User::class);

        $this->controller = $this->createController();
    }

    /**
     * @covers \App\Controller\ProgramareController::__construct
     */
    public function testCanBuildController(): void
    {
        self::assertInstanceOf(ProgramareController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\ProgramareController::adaugaProgramare
     */
    public function testAddProgramareThrowsWhenAccessIsDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);

        $this->expectException(AccessDeniedException::class);

        $this->controller->adaugaProgramare(
            new Request([], ['form' => 'programare_id=']),
            $this->createMock(MessageBusInterface::class)
        );
    }

    /**
     * @covers \App\Controller\ProgramareController::adaugaProgramare
     */
    public function testAddProgramareReturnsValidationErrors(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);

        $violation = new ConstraintViolation('Some validation error', null, [], '', 'name', null);
        $violations = new ConstraintViolationList([$violation]);

        $this->validator->expects(self::once())
            ->method('validate')
            ->willReturn($violations);

        $this->adminService->expects(self::once())
            ->method('buildValidationErrors')
            ->with($violations)
            ->willReturn('Some validation error');

        $this->repo->expects(self::once())
            ->method('findOneBy')
            ->with(['id' => '10'])
            ->willReturn(new Programare());

        $response = $this->controller->adaugaProgramare(
            new Request([], ['form' => 'programare_id=10']),
            $this->createMock(MessageBusInterface::class)
        );

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertSame(
            [
                'status' => Response::HTTP_BAD_REQUEST,
                'message' => 'Failed operation. Some validation error',
            ],
            json_decode($response->getContent(), true)
        );
    }

    /**
     * @covers \App\Controller\ProgramareController::adaugaProgramare
     */
    public function testEditProgramareDispatchesAppointmentEmail(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->repo->expects(self::once())
            ->method('findOneBy')
            ->with(['id' => '10'])
            ->willReturn(new Programare());

        $programare = [
            'programare_id' => '10',
            'programare_pacient' => '10',
            'programare_pret_serviciu' => '10',
            'programare_data' => '2026-01-01',
            'programare_ora' => '09:00',
        ];
        $form = 'programare_id=10&programare_pacient=10&programare_pret_serviciu=10&programare_data=2026-01-01&' .
            'programare_ora=09:00';

        $this->repo->expects(self::once())
            ->method('saveProgramare')
            ->with($programare, $this->testMedic)
            ->willReturn(10);
        $this->validator->method('validate')->willReturn(new ConstraintViolationList());

        $controller = $this->createControllerMock(['getUser']);
        $controller->method('getUser')->willReturn($this->testMedic);

        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(self::once())
            ->method('dispatch')
            ->with($this->callback(
                static fn (SendAppointmentEmail $message): bool => 10 === $message->getAppointmentId()
            ))
            ->willReturn(new Envelope(new SendAppointmentEmail(10)));

        $response = $controller->adaugaProgramare(new Request([], ['form' => $form]), $messageBus);
        $data = json_decode($response->getContent(), true);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(Response::HTTP_OK, $data['status']);
        self::assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ProgramareController::anuleazaProgramare
     */
    public function testCancelProgramareThrowsWhenAccessIsDenied(): void
    {
        $this->repo->expects(self::once())
            ->method('findOneBy')
            ->with(['id' => 10])
            ->willReturn(new Programare());
        $this->authorizationChecker->method('isGranted')->willReturn(false);

        $this->expectException(AccessDeniedException::class);

        $this->controller->anuleazaProgramare(new Request([], ['id' => 10]));
    }

    /**
     * @covers \App\Controller\ProgramareController::anuleazaProgramare
     */
    public function testCancelProgramareCancelsAppointment(): void
    {
        $this->repo->expects(self::once())
            ->method('findOneBy')
            ->with(['id' => 123])
            ->willReturn(new Programare());
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->repo->expects(self::once())
            ->method('cancelProgramare')
            ->with(123);

        $response = $this->controller->anuleazaProgramare(new Request([], ['id' => 123]));
        $data = json_decode($response->getContent(), true);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(Response::HTTP_OK, $data['status']);
        self::assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ProgramareController::pacientAnuleazaProgramare
     */
    public function testPatientCancellationWithInvalidTokenRedirectsWithFlash(): void
    {
        $form = $this->createMock(FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(true);

        $controller = $this->createControllerMock(['createForm', 'isCsrfTokenValid', 'addFlash', 'redirect']);
        $controller->method('createForm')->willReturn($form);
        $controller->method('isCsrfTokenValid')->willReturn(false);
        $controller->expects(self::once())->method('addFlash');
        $controller->method('redirect')->willReturn(new RedirectResponse('/some-page', 302));

        $response = $controller->pacientAnuleazaProgramare($this->createPatientCancellationRequest());

        self::assertSame(302, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\ProgramareController::pacientAnuleazaProgramare
     */
    public function testPatientCancellationWithValidTokenCancelsAppointment(): void
    {
        $this->repo->expects(self::once())
            ->method('cancelProgramare')
            ->with(10);

        $form = $this->createMock(FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(true);

        $controller = $this->createControllerMock(['createForm', 'isCsrfTokenValid', 'addFlash', 'redirect']);
        $controller->method('createForm')->willReturn($form);
        $controller->method('isCsrfTokenValid')->willReturn(true);
        $controller->expects(self::once())
            ->method('addFlash')
            ->with('success', $this->anything());
        $controller->method('redirect')->willReturn(new RedirectResponse('/some-page', 302));

        $response = $controller->pacientAnuleazaProgramare($this->createPatientCancellationRequest());

        self::assertSame(302, $response->getStatusCode());
    }

    private function createController(): ProgramareController
    {
        return new ProgramareController(
            $this->helper,
            $this->translator,
            $this->validator,
            $this->constraint,
            $this->adminService,
            $this->authorizationChecker,
            $this->filterBuilder,
            $this->responseHelper,
            $this->repo
        );
    }

    private function createControllerMock(array $methods): ProgramareController
    {
        return $this->getMockBuilder(ProgramareController::class)
            ->setConstructorArgs([
                $this->helper,
                $this->translator,
                $this->validator,
                $this->constraint,
                $this->adminService,
                $this->authorizationChecker,
                $this->filterBuilder,
                $this->responseHelper,
                $this->repo,
            ])
            ->onlyMethods($methods)
            ->getMock();
    }

    private function createPatientCancellationRequest(): Request
    {
        return new Request(
            [],
            [
                'programareId' => 10,
                'patient_cancel_appointment_form' => ['_token' => 'valid-token'],
            ],
            [],
            [],
            [],
            ['HTTP_REFERER' => '/some-page']
        );
    }
}