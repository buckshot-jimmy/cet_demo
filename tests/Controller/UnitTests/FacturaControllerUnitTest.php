<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\FacturaController;
use App\Entity\Factura;
use App\PDF\Service\PdfService;
use App\Services\AdminService;
use App\Services\FacturaService;
use App\Services\FilterBuilder;
use App\Services\PacientService;
use App\Services\ResponseHelper;
use App\Validator\FacturaConstraints;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FacturaControllerUnitTest extends TestCase
{
    private AuthorizationCheckerInterface $authorizationChecker;
    private FacturaService $facturaService;
    private AdminService $adminService;
    private ValidatorInterface $validator;
    private FacturaConstraints $facturaConstraints;
    private PdfService $pdfService;
    private FilterBuilder $filterBuilder;
    private ResponseHelper $responseHelper;
    private PacientService $pacientService;
    private FacturaController $controller;
    private JsonResponse $responseSuccess;
    private JsonResponse $responseFail;

    protected function setUp(): void
    {
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->facturaService = $this->createMock(FacturaService::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->facturaConstraints = $this->createMock(FacturaConstraints::class);
        $this->pdfService = $this->createMock(PdfService::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->pacientService = $this->createMock(PacientService::class);
        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation', 'status' => Response::HTTP_OK],
            Response::HTTP_OK
        );
        $this->responseFail = new JsonResponse(
            ['message' => 'Failed operation. Some validation error', 'status' => Response::HTTP_BAD_REQUEST],
            Response::HTTP_BAD_REQUEST
        );
        $this->controller = new FacturaController(
            $this->authorizationChecker,
            $this->facturaService,
            $this->adminService,
            $this->validator,
            $this->facturaConstraints,
            $this->pdfService,
            $this->filterBuilder,
            $this->responseHelper,
            $this->pacientService
        );
    }

    /**
     * @covers \App\Controller\FacturaController::__construct
     */
    public function testItCanBuildController(): void
    {
        $this->assertInstanceOf(FacturaController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\FacturaController::facturi
     */
    public function testRendersFacturisWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(Factura::class))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->facturi();
    }

    /**
     * @covers \App\Controller\FacturaController::salveazaFactura
     */
    public function testSaveWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaFactura(new Request());
    }

    /**
     * @covers \App\Controller\FacturaController::salveazaFactura
     */
    public function testSaveInvoiceCanShowValidationErrors(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $invoice = new Factura();
        $this->facturaService->method('prepareInvoice')->willReturn($invoice);
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Some validation error', null, [], '', 'name', null),
        ]);
        $this->validator->expects($this->once())->method('validate')->willReturn($violations);
        $this->adminService->expects($this->once())
            ->method('buildValidationErrors')
            ->with($violations)
            ->willReturn('Some validation error');
        $this->responseHelper->method('fail')
            ->with('Some validation error')
            ->willReturn($this->responseFail);

        $response = $this->controller->salveazaFactura(new Request([], ['form' => 'mockData']));

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertSame('Failed operation. Some validation error', $data['message']);
    }

    /**
     * @covers \App\Controller\FacturaController::salveazaFactura
     */
    public function testItCanSaveFactura(): void
    {
        $invoice = new Factura();
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->facturaService->method('prepareInvoice')->willReturn($invoice);
        $this->validator->method('validate')->willReturn(new ConstraintViolationList());
        $this->facturaService->expects($this->once())->method('saveInvoice')->with($invoice);
        $this->responseHelper->method('success')->willReturn($this->responseSuccess);

        $response = $this->controller->salveazaFactura(new Request([], ['form' => 'invoiceData']));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\FacturaController::pdf
     */
    public function testCanGenerateInvoicePdf(): void
    {
        $this->pdfService->expects($this->once())->method('printToPdf')
            ->with('1', 'factura.html.twig');
        $this->responseHelper->method('success')->willReturn($this->responseSuccess);

        $response = $this->controller->pdf(new Request([], ['factura_id' => '1']));

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
    }

    /**
     * @covers \App\Controller\FacturaController::storneaza
     */
    public function testStorneazaWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->storneaza(new Request());
    }

    /**
     * @covers \App\Controller\FacturaController::consultatiiNefacturate
     */
    public function testRendersConsultatiiNefacturateWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->consultatiiNefacturate();
    }

    /**
     * @covers \App\Controller\FacturaController::consultatiiNefacturateList
     */
    public function testRendersConsultatiiNefacturateListWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->consultatiiNefacturateList(new Request());
    }
}