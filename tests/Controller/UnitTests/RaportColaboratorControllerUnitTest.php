<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\RaportColaboratorController;
use App\PDF\Service\PdfService;
use App\Repository\ConsultatieRepository;
use App\Repository\RaportColaboratorRepository;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class RaportColaboratorControllerUnitTest extends TestCase
{
    private AuthorizationCheckerInterface $authorizationChecker;
    private ResponseHelper $responseHelper;
    private EntityHelper $helper;
    private FilterBuilder $filterBuilder;
    private RaportColaboratorRepository $repo;
    private RaportColaboratorController $controller;

    protected function setUp(): void
    {
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->responseHelper->method('success')->willReturnCallback(
            static fn (array $data = [], ?string $message = null): JsonResponse => new JsonResponse(
                array_merge(['status' => Response::HTTP_OK, 'message' => $message ?? 'Successful operation'], $data),
                Response::HTTP_OK
            )
        );
        $this->helper = $this->createMock(EntityHelper::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->repo = $this->createMock(RaportColaboratorRepository::class);
        $this->controller = new RaportColaboratorController(
            $this->authorizationChecker,
            $this->responseHelper,
            $this->helper,
            $this->filterBuilder,
            $this->repo
        );
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(RaportColaboratorController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::saveRapoarteColaboratori
     */
    public function testSaveRaportWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->saveRapoarteColaboratori(new Request());
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::saveRapoarteColaboratori
     */
    public function testSaveRaport(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->repo->expects($this->once())
            ->method('saveRaportColaboratori')
            ->with(['id' => '10']);

        $response = $this->controller->saveRapoarteColaboratori(new Request([], ['formData' => 'id=10']));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::calculeazaPlataColaborator
     * @dataProvider addRaportDataProvider
     */
    public function testCalculeazaPlataColaborator(?array $report, ?int $totalDePlata): void
    {
        $this->repo->method('getRaportByFilters')->willReturn($report);
        $consultatieRepository = $this->createMock(ConsultatieRepository::class);
        $consultatieRepository->method('calculeazaPlataColaborator')->willReturn($totalDePlata);

        $response = $this->controller->calculeazaPlataColaborator(new Request(), $consultatieRepository);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
    }

    public function addRaportDataProvider(): iterable
    {
        yield [null, 10];
        yield [['id' => 10, 'stare' => 'neplatita'], 10];
        yield [['id' => 10, 'stare' => 'platita'], 10];
        yield [['id' => null, 'stare' => null], null];
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::platesteColaborator
     */
    public function testPlatesteColaboratorWithDeniedAccess(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->platesteColaborator(new Request());
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::platesteColaborator
     */
    public function testPlatesteColaborator(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->repo->expects($this->once())->method('platesteColaborator')->with([
            'raport_colaboratori_id' => '1',
        ]);

        $response = $this->controller->platesteColaborator(
            new Request([], ['formData' => 'raport_colaboratori_id=1'])
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::pdf
     */
    public function testCanGenerateRaportPdf(): void
    {
        $pdfService = $this->createMock(PdfService::class);
        $pdfService->expects($this->once())->method('printToPdf')->with(
            '1',
            'plata_colaborator.html.twig',
            ['orientation' => 'L', 'footer' => '{PAGENO}/{nb}']
        );

        $response = $this->controller->pdf(new Request([], ['id' => '1']), $pdfService);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::plataColaborator
     */
    public function testPlataColaboratorWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->plataColaborator(new Request());
    }

    /**
     * @covers \App\Controller\RaportColaboratorController::plataColaborator
     */
    public function testPlataColaborator(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->repo->expects($this->once())->method('platesteColaborator')->with([
            'raport_plateste_id' => '1',
            'raport_colaboratori_id' => '1',
        ]);

        $response = $this->controller->plataColaborator(
            new Request([], ['formData' => 'raport_plateste_id=1'])
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }
}