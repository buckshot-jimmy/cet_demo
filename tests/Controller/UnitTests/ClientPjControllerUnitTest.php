<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\ClientPjController;
use App\Entity\PersoanaJuridica;
use App\Repository\PersoanaJuridicaRepository;
use App\Services\AdminService;
use App\Services\ClientPjService;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\PersoanaJuridicaConstraints;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ClientPjControllerUnitTest extends TestCase
{
    private ValidatorInterface $validator;
    private AdminService $adminService;
    private PersoanaJuridicaConstraints $firmeConstraint;
    private ClientPjService $clientPjService;
    private AuthorizationCheckerInterface $authorizationChecker;
    private ResponseHelper $responseHelper;
    private FilterBuilder $filterBuilder;
    private PersoanaJuridicaRepository $repo;
    private ClientPjController $controller;
    private JsonResponse $responseSuccess;
    private JsonResponse $responseFail;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->firmeConstraint = $this->createMock(PersoanaJuridicaConstraints::class);
        $this->clientPjService = $this->createMock(ClientPjService::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->repo = $this->createMock(PersoanaJuridicaRepository::class);
        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation', 'status' => Response::HTTP_OK],
            Response::HTTP_OK
        );
        $this->responseFail = new JsonResponse(
            ['message' => 'Failed operation. Some validation error', 'status' => Response::HTTP_BAD_REQUEST],
            Response::HTTP_BAD_REQUEST
        );

        $this->controller = new ClientPjController(
            $this->validator,
            $this->firmeConstraint,
            $this->responseHelper,
            $this->filterBuilder,
            $this->repo,
            $this->clientPjService,
            $this->authorizationChecker
        );
    }

    /**
     * @covers \App\Controller\ClientPjController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(ClientPjController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\ClientPjController::clientiPj
     */
    public function testRendersClientiWithAccessDenied(): void
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(PersoanaJuridica::class))
            ->willReturn(false);

        $this->expectException(AccessDeniedException::class);

        $this->controller->clientiPj();
    }

    /**
     * @covers \App\Controller\ClientPjController::list
     */
    public function testCanDenyAccessOnList()
    {
        $this->expectException(AccessDeniedException::class);

        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(PersoanaJuridica::class))
            ->willReturn(false);

        $this->controller->list(new Request());
    }

    /**
     * @covers \App\Controller\ClientPjController::salveazaClientPj
     */
    public function testClientiCanShowValidationErrorsFromEdit(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Some validation error', null, [], '', 'name', null),
        ]);
        $this->validator->expects($this->once())
            ->method('validate')
            ->willReturn($violations);
        $this->responseHelper->method('fail')
            ->with($violations)
            ->willReturn($this->responseFail);

        $response = $this->controller->salveazaClientPj(
            new Request([], ['form' => 'denumire=pj&cui=101&adresa=adresa'])
        );

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertSame('Failed operation. Some validation error', $data['message']);
    }

    /**
     * @covers \App\Controller\ClientPjController::salveazaClientPj
     */
    public function testSaveWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaClientPj(new Request());
    }

    /**
     * @covers \App\Controller\ClientPjController::__construct
     * @covers \App\Controller\ClientPjController::salveazaClientPj
     */
    public function testItCanSavePj(): void
    {
        $formData = ['denumire' => 'pj', 'cui' => '101', 'adresa' => 'adresa3'];
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->validator->method('validate')->willReturn(new ConstraintViolationList());
        $this->clientPjService->expects($this->once())->method('saveClientPj')->with($formData);
        $this->responseHelper->method('success')->willReturn($this->responseSuccess);

        $response = $this->controller->salveazaClientPj(
            new Request([], ['form' => 'denumire=pj&cui=101&adresa=adresa3'])
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }

    /**
     * @covers \App\Controller\ClientPjController::getClientPj
     */
    public function testGetPjWithAccessDenied(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->getClientPj();
    }

    /**
     * @covers \App\Controller\ClientPjController::sterge
     */
    public function testClientAccessDeniedForDelete(): void
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('DELETE', $this->isInstanceOf(PersoanaJuridica::class))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->sterge($this->createMock(PersoanaJuridica::class));
    }

    /**
     * @covers \App\Controller\ClientPjController::sterge
     */
    public function testPacientiCanBeDeleted(): void
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('DELETE', $this->isInstanceOf(PersoanaJuridica::class))
            ->willReturn(true);
        $pj = $this->createMock(PersoanaJuridica::class);
        $this->clientPjService->expects($this->once())->method('deleteClientPj')->with($pj);
        $this->responseHelper->method('success')->willReturn($this->responseSuccess);

        $response = $this->controller->sterge($pj);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation', $data['message']);
    }
}
