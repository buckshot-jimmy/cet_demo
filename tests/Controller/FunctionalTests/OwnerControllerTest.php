<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Controller\OwnerController;
use App\Entity\Owner;
use App\Repository\OwnerRepository;
use App\Repository\UserRepository;
use App\Services\AdminService;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\FirmeConstraints;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class OwnerControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->ownerConstraint = $this->createMock(FirmeConstraints::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->repo = $this->createMock(OwnerRepository::class);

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

        $this->controllerMock = $this->getMockBuilder(OwnerController::class)
            ->setConstructorArgs([
                $this->repo,
                $this->validator,
                $this->ownerConstraint,
                $this->adminService,
                $this->authorizationChecker,
                $this->filterBuilder,
                $this->responseHelper,
            ])
            ->onlyMethods(['getUser'])
            ->getMock();

        $this->testUser = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('test@test.ro');

        $this->testMedic = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('damian.popescu@mindreset.ro');

        $this->admin = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('ciprianmarta.cm@gmail.com');

        $this->dbEm = $this->getContainer()->get(EntityManagerInterface::class);
        $this->dbEm->getConnection()->beginTransaction();

        $this->owner = new Owner();
        $this->owner->setDenumire('test');
        $this->owner->setSerieFactura('Ftest');
        $this->owner->setCui('443344445');
        $this->owner->setAdresa('Addr');
        $this->owner->setSters(false);
        $this->dbEm->persist($this->owner);

        $this->dbEm->flush();
        $this->dbEm->clear();
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->dbEm) && null !== $this->dbEm) {
                $conn = $this->dbEm->getConnection();

                if ($conn->isTransactionActive()) {
                    $conn->rollBack();
                }

                $this->dbEm->clear();
                $this->dbEm->close();
            }
        } finally {
            $this->dbEm = null;

            self::ensureKernelShutdown();
            parent::tearDown();
        }
    }


    /**
     * @covers \App\Controller\OwnerController::owners
     */
    public function testRendersOwnersTemplateWithCorrectData(): void
    {
        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/owners');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Firme', $response->getContent());
    }


    /**
     * @covers \App\Controller\OwnerController::list
     */
    public function testItCanFetchOwnersList()
    {
        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/owners/list');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }


    /**
     * @covers \App\Controller\OwnerController::getOwner
     */
    public function testItCanGetOwner()
    {
        $this->client->loginUser($this->admin, 'main');

        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(Owner::class))
            ->willReturn(true);

        $this->client->request('GET', '/owners/get_owner', ['id' => $this->owner->getId()]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('adresa', $response->getContent());
        $this->assertStringContainsString('cui', $response->getContent());
    }

}
