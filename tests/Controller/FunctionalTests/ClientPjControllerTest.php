<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Controller\ClientPjController;
use App\Entity\PersoanaJuridica;
use App\Repository\PersoanaJuridicaRepository;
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

class ClientPjControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->firmeConstraint = $this->createMock(FirmeConstraints::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->persoanaJuridicaRepository = $this->createMock(PersoanaJuridicaRepository::class);

        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation', 'status' => 200],
            200
        );
        $this->responseFail = new JsonResponse(
            ['message' => 'Failed operation. Some validation error', 'status' => 400],
            400
        );

        $this->controller = new ClientPjController(
            $this->validator,
            $this->firmeConstraint,
            $this->adminService,
            $this->authorizationChecker,
            $this->responseHelper,
            $this->filterBuilder,
            $this->persoanaJuridicaRepository,
        );

        $this->controllerMock = $this->getMockBuilder(ClientPjController::class)
            ->setConstructorArgs([
                $this->validator,
                $this->firmeConstraint,
                $this->adminService,
                $this->authorizationChecker,
                $this->responseHelper,
                $this->filterBuilder,
                $this->persoanaJuridicaRepository])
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

        $this->repo = $this->createMock(PersoanaJuridicaRepository::class);

        $this->dbEm = $this->getContainer()->get(EntityManagerInterface::class);
        $this->dbEm->getConnection()->beginTransaction();

        $this->pj = new PersoanaJuridica();
        $this->pj->setDenumire('test11');
        $this->pj->setCui('443333445');
        $this->pj->setAdresa('Addr22');
        $this->pj->setSters(false);
        $this->dbEm->persist($this->pj);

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
            $this->em = null;

            self::ensureKernelShutdown();
            parent::tearDown();
        }
    }


    /**
     * @covers \App\Controller\ClientPjController::clientiPj
     */
    public function testRendersPjTemplateWithCorrectData(): void
    {
        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/clienti_pj');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Clienti', $response->getContent());
    }


    /**
     * @covers \App\Controller\ClientPjController::list
     */
    public function testItCanFetchClientiList()
    {
        $this->repo->method('getAllClientiPjByFilter')->with(['filter'])->willReturn(['clienti']);

        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/clienti_pj/list');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }


    /**
     * @covers \App\Controller\ClientPjController::getClientPj
     */
    public function testItCanGetPj()
    {
        $this->client->loginUser($this->admin, 'main');

        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(PersoanaJuridica::class))
            ->willReturn(true);

        $this->em->method('getRepository')
            ->with(PersoanaJuridica::class)
            ->willReturn($this->repo);

        $this->client->request('GET', '/get_client_pj', ['id' => $this->pj->getId()]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('adresa', $response->getContent());
        $this->assertStringContainsString('cui', $response->getContent());
    }


    /**
     * @covers \App\Controller\ClientPjController::getClientiPjByCui
     */
    public function testGetClientiPjByCui()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/get_clienti_pj_by_cui', ['cui' => '443333445']);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        $this->assertEquals($this->pj->getId(), $data['clienti'][0]['id']);
    }
}
