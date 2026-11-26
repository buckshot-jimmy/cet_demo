<?php

namespace App\Tests\Controller\UnitTests;

use App\Controller\UserController;
use App\Entity\Role;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\LoginFormAuthenticator;
use App\Services\AdminService;
use App\Services\ResponseHelper;
use App\Validator\UserConstraints;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserControllerUnitTest extends TestCase
{
    private UserRepository $userRepo;
    private AdminService $adminService;
    private ValidatorInterface $validator;
    private UserConstraints $userConstraints;
    private AuthorizationCheckerInterface $authorizationChecker;
    private ResponseHelper $responseHelper;
    private UserAuthenticatorInterface $userAuthenticator;
    private LoginFormAuthenticator $loginFormAuthenticator;
    private UserController $controller;
    private JsonResponse $responseSuccess;
    private JsonResponse $responseFail;

    protected function setUp(): void
    {
        $this->userRepo = $this->createMock(UserRepository::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->userConstraints = $this->createMock(UserConstraints::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation.', 'status' => Response::HTTP_OK],
            Response::HTTP_OK
        );
        $this->responseFail = new JsonResponse(
            ['message' => 'Failed operation. Some validation error', 'status' => Response::HTTP_BAD_REQUEST],
            Response::HTTP_BAD_REQUEST
        );
        $this->responseHelper->method('success')->willReturn($this->responseSuccess);
        $this->responseHelper->method('fail')->willReturn($this->responseFail);
        $this->userAuthenticator = $this->createMock(UserAuthenticatorInterface::class);
        $this->loginFormAuthenticator = $this->createMock(LoginFormAuthenticator::class);
        $this->controller = new UserController(
            $this->userRepo,
            $this->adminService,
            $this->validator,
            $this->userConstraints,
            $this->authorizationChecker,
            $this->responseHelper
        );
    }

    /**
     * @covers \App\Controller\UserController::__construct
     */
    public function testCanBuildController(): void
    {
        $this->assertInstanceOf(UserController::class, $this->controller);
    }

    /**
     * @covers \App\Controller\UserController::sterge
     */
    public function testStergeWithDeniedAccess(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->sterge(new Request([], ['id' => 10]));
    }

    /**
     * @covers \App\Controller\UserController::sterge
     */
    public function testStergeUser(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);
        $this->userRepo->expects($this->once())->method('deleteUser')->with(123);

        $response = $this->controller->sterge(new Request([], ['id' => 123]));

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation.', $data['message']);
    }

    /**
     * @covers \App\Controller\UserController::salveazaUtilizator
     */
    public function testSalveazaWithDeniedAccessAdd(): void
    {
        $this->authorizationChecker->expects($this->once())
            ->method('isGranted')
            ->with('ADD', $this->isInstanceOf(User::class))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaUtilizator(
            new Request([], ['form' => 'editUserId=']),
            $this->userAuthenticator,
            $this->loginFormAuthenticator
        );
    }

    /**
     * @covers \App\Controller\UserController::salveazaUtilizator
     */
    public function testSalveazaWithDeniedAccessEdit(): void
    {
        $this->userRepo->method('findOneBy')->with(['id' => '1'])->willReturn($this->existingUser('ROLE_Test'));
        $this->authorizationChecker->expects($this->once())
            ->method('isGranted')
            ->with('EDIT', $this->isInstanceOf(User::class))
            ->willReturn(false);
        $this->expectException(AccessDeniedException::class);

        $this->controller->salveazaUtilizator(
            new Request([], ['form' => 'editUserId=1']),
            $this->userAuthenticator,
            $this->loginFormAuthenticator
        );
    }

    /**
     * @covers \App\Controller\UserController::salveazaUtilizator
     * @dataProvider dataProviderEdit
     */
    public function testSalveazaWithValidationErrors(string $editUserId): void
    {
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Some validation error', null, [], '', 'name', null),
        ]);
        $this->userRepo->method('findOneBy')->willReturn($this->existingUser('ROLE_Test'));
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

        $response = $this->controller->salveazaUtilizator(
            new Request([], ['form' => 'editUserId=' . $editUserId]),
            $this->userAuthenticator,
            $this->loginFormAuthenticator
        );

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $data['status']);
        $this->assertSame('Failed operation. Some validation error', $data['message']);
    }

    /**
     * @covers \App\Controller\UserController::salveazaUtilizator
     * @dataProvider dataProvider
     */
    public function testSalveazaWithSuccess(
        string $operation,
        string $editUserId,
        string $loggedUserId,
        string $roleName
    ): void {
        $form = 'editUserId=' . $editUserId . '&loggedUserId=' . $loggedUserId . '&role_name=' . $roleName;
        if ('' !== $editUserId) {
            $this->userRepo->method('findOneBy')->with(['id' => $editUserId])
                ->willReturn($this->existingUser($roleName));
        }
        $this->authorizationChecker->expects($this->once())
            ->method('isGranted')
            ->with($operation, $this->isInstanceOf(User::class))
            ->willReturn(true);
        $this->validator->method('validate')->willReturn(new ConstraintViolationList());
        $savedUser = new User();
        $this->userRepo->expects($this->once())
            ->method('saveUser')
            ->with([
                'editUserId' => $editUserId,
                'loggedUserId' => $loggedUserId,
                'role_name' => $roleName,
            ])
            ->willReturn($savedUser);

        if ($editUserId === $loggedUserId) {
            $this->userAuthenticator->expects($this->once())
                ->method('authenticateUser')
                ->with($savedUser, $this->identicalTo($this->loginFormAuthenticator), $this->isInstanceOf(Request::class));
        }

        $response = $this->controller->salveazaUtilizator(
            new Request([], ['form' => $form]),
            $this->userAuthenticator,
            $this->loginFormAuthenticator
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Successful operation.', $data['message']);
    }

    public function dataProvider(): iterable
    {
        yield ['ADD', '', '', ''];
        yield ['EDIT', '11', '11', 'ROLE_Test'];
        yield ['EDIT', '1', '1', 'ROLE_Test'];
    }

    public function dataProviderEdit(): iterable
    {
        yield ['11'];
        yield ['1'];
    }

    private function existingUser(string $roleName): User
    {
        $role = $this->createMock(Role::class);
        $role->method('getDenumire')->willReturn($roleName);
        $user = $this->createMock(User::class);
        $user->method('getRole')->willReturn($role);

        return $user;
    }
}