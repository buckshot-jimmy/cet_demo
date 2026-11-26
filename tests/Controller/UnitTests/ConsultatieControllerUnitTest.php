<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\ConsultatieController;
use App\DTO\ConsultatieDTO;
use App\Entity\Consultatie;
use App\PDF\Service\PdfService;
use App\Services\ConsultatieService;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class ConsultatieControllerUnitTest extends TestCase
{
    private ConsultatieService $consultationService;
    private AuthorizationCheckerInterface $authorizationChecker;
    private ResponseHelper $responseHelper;
    private EntityHelper $entityHelper;
    private FilterBuilder $filterBuilder;
    private CsrfTokenManagerInterface $csrfTokenManager;
    private ConsultatieController $controller;
    private ConsultatieDTO $dto;

    protected function setUp(): void
    {
        $this->consultationService = $this->createMock(ConsultatieService::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->responseHelper->method('success')->willReturnCallback(
            static fn (array $data = [], ?string $message = null): JsonResponse => new JsonResponse(
                array_merge(['status' => Response::HTTP_OK, 'message' => $message ?? 'Successful operation'], $data),
                Response::HTTP_OK
            )
        );
        $this->entityHelper = $this->createMock(EntityHelper::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $this->controller = new ConsultatieController(
            $this->consultationService,
            $this->authorizationChecker,
            $this->responseHelper,
            $this->entityHelper,
            $this->filterBuilder,
            $this->csrfTokenManager
        );
        $this->dto = new ConsultatieDTO(
            1, '1', 1, 'C', 10, 1, 'd', 'c', 't', 'ahc', 'app', '01-01-2026', 1, '23',
            false, false, false, false, 'MT', 'inv', 'tr', 'inv', 'trat', 'obs', 'ev', 'con', 'rez',
            'ob', 'rec', 'cc', 'cc', 'cc', 'cc', 'pc', 'pc', 'pc', 'pc', 'rc', 'rc', 1
        );
    }

    /**
     * @covers \App\Controller\ConsultatieController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(ConsultatieController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\ConsultatieController::stergeConsultatie
     */
    public function testConsultatiiAccessDeniedForDelete(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->stergeConsultatie(new Request([], ['id' => 10]));
    }

    /**
     * @covers \App\Controller\ConsultatieController::stergeConsultatie
     */
    public function testItCanDeleteConsultatie(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->consultationService->expects($this->once())->method('deleteConsultation')->with(123);

        $response = $this->controller->stergeConsultatie(new Request([], ['id' => 123]));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaConsultatie
     */
    public function testConsultatiiAccessDeniedForEditCons(): void
    {
        $this->csrfTokenManager->method('isTokenValid')->willReturn(true);
        $this->consultationService->method('findOneConsultationById')->with(10)->willReturn(new Consultatie());
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaConsultatie(new Request([], ['id' => 10]), $this->dto);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaConsultatie
     */
    public function testConsultatiiAccessDeniedForEditConsWithInvalidCsrfToken(): void
    {
        $this->csrfTokenManager->expects($this->once())
            ->method('isTokenValid')
            ->with($this->callback(static fn (CsrfToken $token): bool => 'consultatie_edit' === $token->getId()))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaConsultatie(new Request([], ['id' => 10, '_token' => 'invalid']), $this->dto);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaInvestigatie
     */
    public function testConsultatiiAccessDeniedForEditInvWithInvalidCsrfToken(): void
    {
        $this->csrfTokenManager->expects($this->once())
            ->method('isTokenValid')
            ->with($this->callback(static fn (CsrfToken $token): bool => 'investigatie_edit' === $token->getId()))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaInvestigatie(new Request([], ['id' => 10, '_token' => 'invalid']), $this->dto);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaInvestigatie
     */
    public function testConsultatiiAccessDeniedForEditAnotherMedicCons(): void
    {
        $this->csrfTokenManager->method('isTokenValid')->willReturn(true);
        $this->consultationService->method('findOneConsultationById')->with(10)->willReturn(new Consultatie());
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaInvestigatie(new Request([], ['id' => 10]), $this->dto);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaConsultatie
     */
    public function testItCanEditConsultatie(): void
    {
        $consultatie = new Consultatie();
        $this->csrfTokenManager->method('isTokenValid')->willReturn(true);
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->consultationService->expects($this->once())->method('findOneConsultationById')->with(10)->willReturn($consultatie);
        $this->consultationService->expects($this->once())->method('saveConsultation')->with($this->dto);

        $response = $this->controller->salveazaConsultatie(new Request([], ['id' => 10]), $this->dto);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaInvestigatie
     */
    public function testItCanEditInvestigatie(): void
    {
        $this->csrfTokenManager->method('isTokenValid')->willReturn(true);
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->consultationService->expects($this->once())
            ->method('findOneConsultationById')->with(10)->willReturn(new Consultatie());
        $this->consultationService->expects($this->once())->method('saveInvestigation')->with($this->dto);

        $response = $this->controller->salveazaInvestigatie(new Request([], ['id' => 10]), $this->dto);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaEvaluarePsihologica
     */
    public function testConsultatiiAccessDeniedForSaveEval(): void
    {
        $this->csrfTokenManager->method('isTokenValid')->willReturn(true);
        $this->consultationService->method('findOneConsultationById')->with(10)->willReturn(new Consultatie());
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaEvaluarePsihologica(new Request([], ['id' => 10]), $this->dto);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaEvaluarePsihologica
     */
    public function testConsultatiiAccessDeniedForSaveEvalInvalidCsrfToken(): void
    {
        $this->csrfTokenManager->expects($this->once())
            ->method('isTokenValid')
            ->with($this->callback(static fn (CsrfToken $token): bool => 'eval_psiho_edit' === $token->getId()))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaEvaluarePsihologica(new Request([], ['id' => 10]), $this->dto);
    }

    /**
     * @covers \App\Controller\ConsultatieController::salveazaEvaluarePsihologica
     */
    public function testItCanEditEvalPsiho(): void
    {
        $this->csrfTokenManager->method('isTokenValid')->willReturn(true);
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->consultationService->expects($this->once())
            ->method('findOneConsultationById')->with(10)->willReturn(new Consultatie());
        $this->consultationService->expects($this->once())->method('savePsihoEvaluation')->with($this->dto);

        $response = $this->controller->salveazaEvaluarePsihologica(new Request([], ['id' => 10]), $this->dto);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ConsultatieController::pdfServiciiFormulare
     */
    public function testItCanGeneratePDF(): void
    {
        $pdfService = $this->createMock(PdfService::class);
        $pdfService->expects($this->once())->method('printToPdf')->with(
            1,
            'buletin_investigatie.html.twig',
            ['orientation' => 'L', 'footer' => '{PAGENO}/{nb}']
        );

        $response = $this->controller->pdfServiciiFormulare(
            new Request([], ['id' => 1, 'template' => 'buletin_investigatie.html.twig']),
            $pdfService
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    /**
     * @covers \App\Controller\ConsultatieController::inchideDeschide
     */
    public function testConsultatiiAccessDeniedInchideDeschide(): void
    {
        $this->consultationService->method('findOneConsultationById')->with('10')->willReturn(new Consultatie());
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->inchideDeschide(new Request([], ['id' => '10']));
    }

    /**
     * @covers \App\Controller\ConsultatieController::inchideDeschide
     */
    public function testInchideDeschideCons(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->consultationService->expects($this->once())
            ->method('findOneConsultationById')->with(10)->willReturn(new Consultatie());
        $this->consultationService->expects($this->once())->method('openCloseConsultation')->with(10);

        $response = $this->controller->inchideDeschide(new Request([], ['id' => 10]));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }
}