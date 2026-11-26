<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\ServiciuPretController;
use App\Repository\PretRepository;
use App\Repository\ServiciuRepository;
use App\Services\AdminService;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\TarifConstraints;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ServiciuPretControllerUnitTest extends TestCase
{
    private ValidatorInterface $validator;
    private TarifConstraints $tarifConstraint;
    private AdminService $adminService;
    private AuthorizationCheckerInterface $authorizationChecker;
    private EntityHelper $entityHelper;
    private FilterBuilder $filterBuilder;
    private ResponseHelper $responseHelper;
    private PretRepository $pretRepository;
    private ServiciuPretController $controller;
    private JsonResponse $responseSuccess;
    private JsonResponse $responseFail;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->tarifConstraint = $this->createMock(TarifConstraints::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->entityHelper = $this->createMock(EntityHelper::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->pretRepository = $this->createMock(PretRepository::class);
        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation', 'status' => Response::HTTP_OK],
            Response::HTTP_OK
        );
        $this->responseFail = new JsonResponse(
            ['message' => 'Failed operation. Some validation error', 'status' => Response::HTTP_BAD_REQUEST],
            Response::HTTP_BAD_REQUEST
        );
        $this->responseHelper->method('success')->willReturn($this->responseSuccess);
        $this->responseHelper->method('fail')->willReturn($this->responseFail);
        $this->controller = new ServiciuPretController(
            $this->validator,
            $this->tarifConstraint,
            $this->adminService,
            $this->authorizationChecker,
            $this->entityHelper,
            $this->filterBuilder,
            $this->responseHelper,
            $this->pretRepository
        );
    }

    /**
     * @covers \App\Controller\ServiciuPretController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(ServiciuPretController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\ServiciuPretController::stergePret
     */
    public function testCanDeletePretWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->stergePret(new Request([], ['id' => 10]));
    }

    /**
     * @covers \App\Controller\ServiciuPretController::stergePret
     */
    public function testCanDeletePret(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->pretRepository->expects($this->once())->method('deletePret')->with(123);

        $response = $this->controller->stergePret(new Request([], ['id' => 123]));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ServiciuPretController::salveazaServiciu
     */
    public function testCanSaveServiciuWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaServiciu(new Request(), $this->createMock(ServiciuRepository::class));
    }

    /**
     * @covers \App\Controller\ServiciuPretController::salveazaServiciu
     */
    public function testCanSaveServiciu(): void
    {
        $formData = [
            'add_denumire_serviciu' => 'test',
            'add_tip_serviciu' => 'test',
            'field' => 'test',
        ];
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $repo = $this->createMock(ServiciuRepository::class);
        $repo->expects($this->once())->method('saveServiciu')->with($formData);

        $response = $this->controller->salveazaServiciu(
            new Request([], ['form' => 'add_denumire_serviciu=test&add_tip_serviciu=test&field=test']),
            $repo
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ServiciuPretController::salveazaPret
     */
    public function testCanSavePretWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaPret(new Request());
    }

    /**
     * @covers \App\Controller\ServiciuPretController::salveazaPret
     */
    public function testCanSavePretWithValidationErrors(): void
    {
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Some validation error', null, [], '', 'name', null),
        ]);
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->validator->expects($this->once())->method('validate')->willReturn($violations);
        $this->adminService->expects($this->once())
            ->method('buildValidationErrors')
            ->with($violations)
            ->willReturn('Some validation error');
        $this->responseHelper->expects($this->once())
            ->method('fail')
            ->with('Some validation error')
            ->willReturn($this->responseFail);

        $response = $this->controller->salveazaPret(new Request([], ['form' => 'pret_id=10']));

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertSame('Failed operation. Some validation error', $data['message']);
    }

    /**
     * @covers \App\Controller\ServiciuPretController::salveazaPret
     */
    public function testCanSavePret(): void
    {
        $formData = ['pret_id' => '101'];
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->validator->method('validate')->willReturn(new ConstraintViolationList());
        $this->pretRepository->expects($this->once())->method('savePret')->with($formData);

        $response = $this->controller->salveazaPret(new Request([], ['form' => 'pret_id=101']));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }
}