<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\PacientController;
use App\Entity\Consultatie;
use App\Entity\Pacient;
use App\Entity\Programare;
use App\Entity\User;
use App\Repository\ConsultatieRepository;
use App\Repository\PacientRepository;
use App\Services\FilterBuilder;
use App\Services\NomenclatoareService;
use App\Services\PacientService;
use App\Services\PushNotificationService;
use App\Services\ResponseHelper;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;

class PacientControllerUnitTest extends TestCase
{
    private EntityManagerInterface $em;
    private TranslatorInterface $translator;
    private AuthorizationCheckerInterface $authorizationChecker;
    private PacientService $pacientService;
    private ResponseHelper $responseHelper;
    private PacientRepository $pacientiRepo;
    private ConsultatieRepository $consRepo;
    private FormInterface $formMock;
    private Pacient $pacient;
    private User $testMedic;
    private PacientController $controller;
    private PacientController $controllerMock;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->translator = $this->createMock(TranslatorInterface::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->pacientService = $this->createMock(PacientService::class);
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
        $filterBuilder = $this->createMock(FilterBuilder::class);
        $this->pacientiRepo = $this->createMock(PacientRepository::class);
        $this->consRepo = $this->createMock(ConsultatieRepository::class);
        $this->formMock = $this->createMock(FormInterface::class);
        $this->pacient = new Pacient();
        $this->pacient->setId(10);
        $this->testMedic = $this->createMock(User::class);

        $this->controller = new PacientController(
            $this->em,
            $this->translator,
            $this->authorizationChecker,
            $this->pacientService,
            $this->responseHelper,
            $filterBuilder,
            $this->pacientiRepo
        );
        $this->controllerMock = $this->getMockBuilder(PacientController::class)
            ->setConstructorArgs([
                $this->em,
                $this->translator,
                $this->authorizationChecker,
                $this->pacientService,
                $this->responseHelper,
                $filterBuilder,
                $this->pacientiRepo,
            ])
            ->onlyMethods(['getUser'])
            ->getMock();
    }

    /**
     * @covers \App\Controller\PacientController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(PacientController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\PacientController::sterge
     */
    public function testPacientiAccessDeniedForDelete(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->sterge(new Request([], ['id' => 10]));
    }

    /**
     * @covers \App\Controller\PacientController::salveazaPacient
     */
    public function testPacientiAccessDeniedForEdit(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaPacient(new Request(), $this->createMock(NomenclatoareService::class));
    }

    /**
     * @covers \App\Controller\PacientController::sterge
     */
    public function testPacientiDeleteWithPacientHasConsultationOrAppointment(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->pacientiRepo->method('find')->with(10)->willReturn($this->pacient);
        $this->pacient->addConsultatii(new Consultatie());
        $this->pacient->addProgramari(new Programare());
        $this->translator->method('trans')
            ->with('Patient has consultations or appointments.')
            ->willReturn('Patient has consultations or appointments.');

        $response = $this->controller->sterge(new Request([], ['id' => 10]));

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertSame('Failed operation. Patient has consultations or appointments.', $data['message']);
    }

    /**
     * @covers \App\Controller\PacientController::sterge
     */
    public function testPacientiCanBeDeleted(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->pacientiRepo->method('find')->with(10)->willReturn($this->pacient);
        $this->pacientiRepo->expects($this->once())->method('deletePacient')->with(10);

        $response = $this->controller->sterge(new Request([], ['id' => 10]));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\PacientController::salveazaPacient
     */
    public function testPacientiCanShowValidationErrorsFromEdit(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->pacientService->expects($this->once())->method('getPacientForRequest')->willReturn($this->pacient);
        $this->pacientService->expects($this->once())->method('createPacientForm')->willReturn($this->formMock);
        $formErrors = $this->createMock(FormErrorIterator::class);
        $this->formMock->expects($this->once())->method('handleRequest')->willReturnSelf();
        $this->formMock->expects($this->once())->method('isSubmitted')->willReturn(true);
        $this->formMock->expects($this->once())->method('isValid')->willReturn(false);
        $this->formMock->expects($this->once())->method('getErrors')->with(true)->willReturn($formErrors);
        $this->pacientService->method('buildFormValidationErrors')->with($formErrors)->willReturn('Invalid form');

        $response = $this->controller->salveazaPacient(
            new Request([], $this->getValidPacientFormData(['nume' => ''])),
            $this->getNomenclatoareService()
        );

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertStringContainsString('Failed operation.', $data['message']);
    }

    /**
     * @covers \App\Controller\PacientController::salveazaPacient
     */
    public function testPacientiCanBeEdited(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->pacientService->expects($this->once())->method('getPacientForRequest')->willReturn($this->pacient);
        $this->pacientService->expects($this->once())->method('createPacientForm')->willReturn($this->formMock);
        $this->formMock->expects($this->once())->method('handleRequest')->willReturnSelf();
        $this->formMock->expects($this->once())->method('isSubmitted')->willReturn(true);
        $this->formMock->expects($this->once())->method('isValid')->willReturn(true);
        $this->pacientiRepo->expects($this->once())->method('savePacient')->with($this->pacient, $this->testMedic);
        $this->controllerMock->method('getUser')->willReturn($this->testMedic);

        $response = $this->controllerMock->salveazaPacient(
            new Request([], $this->getValidPacientFormData(['pacient_id' => 10, 'nume' => 'NOU'])),
            $this->getNomenclatoareService()
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\PacientController::deschideStergeConsultatii
     */
    public function testDeschideStergeConsultatiiFromPacienti(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->em->method('getRepository')->with(Consultatie::class)->willReturn($this->consRepo);
        $this->consRepo->expects($this->once())
            ->method('deschideStergeConsultatii')
            ->with(10, 10, [], null)
            ->willReturn([]);
        $push = $this->createMock(PushNotificationService::class);
        $push->expects($this->once())->method('pushNotificationToMercure')->with('deschide_sterge_consultatii');

        $response = $this->controller->deschideStergeConsultatii(
            new Request([], ['pacientId' => 10, 'programareId' => 10]),
            $push
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\PacientController::deschideStergeConsultatii
     */
    public function testDeschideStergeConsultatiiFromPacientiWithAccessDeniedException(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->deschideStergeConsultatii(
            new Request([], ['pacientId' => 10]),
            $this->createMock(PushNotificationService::class)
        );
    }

    /**
     * @covers \App\Controller\PacientController::incaseazaConsultatii
     */
    public function testIncaseasaConsultatie(): void
    {
        $this->em->method('getRepository')->with(Consultatie::class)->willReturn($this->consRepo);
        $this->consRepo->expects($this->once())->method('incaseazaConsultatii')->with([10]);

        $response = $this->controller->incaseazaConsultatii(new Request([], ['consultatii' => [10]]));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\PacientController::inchideToateConsInvPacient
     */
    public function testInchideToateConsInvPacientWithDeniedAccess(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->inchideToateConsInvPacient(new Request([], ['id' => 10]));
    }

    /**
     * @covers \App\Controller\PacientController::inchideToateConsInvPacient
     */
    public function testInchideToateConsInvPacient(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->em->method('getRepository')->with(Consultatie::class)->willReturn($this->consRepo);
        $this->consRepo->expects($this->once())->method('inchideToateConsInvPacient')->with(10);

        $response = $this->controller->inchideToateConsInvPacient(new Request([], ['id' => 10]));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\PacientController::verificaUnicitateCnp
     */
    public function testItCanCheckUnicitateCnpWithDuplicateExceptionThrown(): void
    {
        $this->pacientiRepo->method('findOneBy')->with(['cnp' => '1234567890123'])->willReturn($this->pacient);
        $this->translator->method('trans')->with('Exists')->willReturn('Exists');
        $this->expectException(BadRequestHttpException::class);

        $this->controller->verificaUnicitateCnp(new Request([], ['cnp' => '1234567890123']));
    }

    /**
     * @covers \App\Controller\PacientController::verificaUnicitateCnp
     */
    public function testItCanCheckUnicitateCnp(): void
    {
        $this->pacientiRepo->method('findOneBy')->with(['cnp' => '1234567890123'])->willReturn(null);

        $response = $this->controller->verificaUnicitateCnp(new Request([], ['cnp' => '1234567890123']));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    private function getNomenclatoareService(): NomenclatoareService
    {
        $service = $this->createMock(NomenclatoareService::class);
        $service->method('getTari')->willReturn(['Romania', 'Albania']);
        $service->method('getJudete')->willReturn(['Alba', 'Cluj']);
        $service->method('getStariCivile')->willReturn([0 => 'Necasatorit', 1 => 'Casatorit']);

        return $service;
    }

    private function getValidPacientFormData(array $overrides = []): array
    {
        return array_merge([
            'nume' => 'TEST',
            'prenume' => 'PACIENT',
            'tara' => 'Albania',
            'cnp' => 'ABC123',
            'ci' => 'XB',
            'ciEliberat' => 'City',
            'varsta' => '',
            'judet' => '',
            'localitate' => 'Localitate',
            'adresa' => 'Adresa',
            'telefon' => '0711111111',
            'telefon2' => '',
            'email' => '',
            'ocupatie' => '',
            'locMunca' => '',
            'stareCivila' => '0',
            'observatii' => '',
            'pacient_id' => '',
        ], $overrides);
    }
}