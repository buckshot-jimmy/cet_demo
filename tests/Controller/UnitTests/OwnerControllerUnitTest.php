<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\OwnerController;
use App\Entity\Owner;
use App\Repository\ConsultatieRepository;
use App\Repository\OwnerRepository;
use App\Services\AdminService;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\FirmeConstraints;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class OwnerControllerUnitTest extends TestCase
{
    private OwnerRepository $repo;
    private ValidatorInterface $validator;
    private FirmeConstraints $ownerConstraint;
    private AdminService $adminService;
    private AuthorizationCheckerInterface $authorizationChecker;
    private FilterBuilder $filterBuilder;
    private ResponseHelper $responseHelper;
    private OwnerController $controller;
    private JsonResponse $responseSuccess;
    private JsonResponse $responseFail;

    protected function setUp(): void
    {
        $this->repo = $this->createMock(OwnerRepository::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->ownerConstraint = $this->createMock(FirmeConstraints::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation', 'status' => Response::HTTP_OK],
            Response::HTTP_OK
        );
        $this->responseFail = new JsonResponse(
            ['message' => 'Failed operation. Some validation error', 'status' => Response::HTTP_BAD_REQUEST],
            Response::HTTP_BAD_REQUEST
        );
        $this->controller = new OwnerController(
            $this->repo,
            $this->validator,
            $this->ownerConstraint,
            $this->adminService,
            $this->authorizationChecker,
            $this->filterBuilder,
            $this->responseHelper
        );
    }

    /**
     * @covers \App\Controller\OwnerController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(OwnerController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\OwnerController::owners
     */
    public function testRendersOwnersWithAccessDenied(): void
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(Owner::class))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->owners();
    }

    /**
     * @covers \App\Controller\OwnerController::salveazaOwner
     */
    public function testOwnersCanShowValidationErrorsFromEdit(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Some validation error', null, [], '', 'name', null),
        ]);
        $this->validator->expects($this->once())->method('validate')->willReturn($violations);
        $this->adminService->expects($this->once())
            ->method('buildValidationErrors')
            ->with($violations)
            ->willReturn('Some validation error');
        $this->responseHelper->expects($this->once())
            ->method('fail')
            ->with('Some validation error')
            ->willReturn($this->responseFail);

        $response = $this->controller->salveazaOwner(
            new Request([], ['form' => 'denumire=own&cui=101&adresa=adresa&serieFactura=F'])
        );

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertSame('Failed operation. Some validation error', $data['message']);
    }

    /**
     * @covers \App\Controller\OwnerController::salveazaOwner
     */
    public function testSaveWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaOwner(new Request());
    }

    /**
     * @covers \App\Controller\OwnerController::salveazaOwner
     */
    public function testItCanSaveOwner(): void
    {
        $owner = [
            'denumire' => 'own',
            'cui' => '101',
            'adresa' => 'adresa',
            'serieFactura' => 'F',
        ];
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->validator->method('validate')->willReturn(new ConstraintViolationList());
        $this->repo->expects($this->once())->method('saveOwner')->with($owner);
        $this->responseHelper->method('success')->willReturn($this->responseSuccess);

        $response = $this->controller->salveazaOwner(
            new Request([], ['form' => 'denumire=own&cui=101&adresa=adresa&serieFactura=F'])
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\OwnerController::getOwner
     */
    public function testGetOwnerWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->getOwner(new Request());
    }

    /**
     * @covers \App\Controller\OwnerController::sterge
     */
    public function testOwnerAccessDeniedForDelete(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->sterge(new Request([], ['id' => 10]), $this->createMock(ConsultatieRepository::class));
    }

    /**
     * @covers \App\Controller\OwnerController::sterge
     */
    public function testDeleteWithHasConsultationsOpenDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $consultatieRepository = $this->createMock(ConsultatieRepository::class);
        $consultatieRepository->method('ownerAreConsultatiiDeschise')->with(10)->willReturn(true);
        $this->responseHelper->expects($this->once())
            ->method('fail')
            ->with('Owner has open consultations')
            ->willReturn(new JsonResponse(
                ['message' => 'Owner has open consultations.', 'status' => Response::HTTP_BAD_REQUEST],
                Response::HTTP_BAD_REQUEST
            ));

        $response = $this->controller->sterge(new Request([], ['id' => 10]), $consultatieRepository);

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertSame('Owner has open consultations.', $data['message']);
    }

    /**
     * @covers \App\Controller\OwnerController::sterge
     */
    public function testPacientiCanBeDeleted(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->repo->expects($this->once())->method('deleteOwner')->with(10);
        $this->responseHelper->expects($this->once())->method('success')->willReturn($this->responseSuccess);
        $consultatieRepository = $this->createMock(ConsultatieRepository::class);
        $consultatieRepository->method('ownerAreConsultatiiDeschise')->with(10)->willReturn(false);

        $response = $this->controller->sterge(new Request([], ['id' => 10]), $consultatieRepository);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }
}