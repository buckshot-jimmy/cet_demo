<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Controller\ConsultatieController;
use App\DTO\ConsultatieDTO;
use App\Entity\Consultatie;
use App\Entity\Pacient;
use App\Entity\Pret;
use App\Entity\Programare;
use App\Entity\Role;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Services\ConsultatieService;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class ConsultatieControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->consultatiiService = $this->createMock(ConsultatieService::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->entityHelper = $this->createMock(EntityHelper::class);
        $this->csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);

        $this->controller = new ConsultatieController(
            $this->consultatiiService,
            $this->authorizationChecker,
            $this->responseHelper,
            $this->entityHelper,
            $this->filterBuilder,
            $this->csrfTokenManager,
        );

        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation', 'status' => 200],
            200
        );

        $this->testUser = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('test@test.ro');

        $this->testMedic = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('damian.popescu@mindreset.ro');

        $this->dbEm = $this->getContainer()->get(EntityManagerInterface::class);
        $this->dbEm->getConnection()->beginTransaction();

        $this->pacient = new Pacient();
        $this->pacient->setNume('Pacient_Test');
        $this->pacient->setPrenume('Prenume_Test');
        $this->pacient->setCnp('1790630060774');
        $this->pacient->setTelefon('0711111111');
        $this->pacient->setAdresa('Addr');
        $this->pacient->setTara('Romania');
        $this->pacient->setCi('XB');
        $this->pacient->setCiEliberat('City');
        $this->pacient->setSters(false);
        $this->pacient->setDataInreg(new \DateTime());
        $this->dbEm->persist($this->pacient);

        $pret = $this->dbEm->getRepository(Pret::class)->findAll()[0];

        $programare = new Programare();
        $programare->setPacient($this->pacient);
        $programare->setPret($pret);
        $data = \DateTime::createFromFormat('d-m-Y', '01-01-2026');
        $dataFormatata = $data->format('Y-m-d');
        $programare->setData(new \DateTime($dataFormatata));
        $programare->setOra(\DateTime::createFromFormat('H:i', '09:00'));
        $programare->setAnulata(false);
        $programare->setAdaugataDe($this->testMedic);
        $this->dbEm->persist($programare);

        $this->consultatie = new Consultatie();
        $this->consultatie->setPret($pret);
        $this->consultatie->setPacient($this->pacient);
        $this->consultatie->setDiagnostic('diag');
        $this->consultatie->setConsultatie('cons');
        $this->consultatie->setTratament('trat');
        $this->consultatie->setNrInreg('1');
        $this->consultatie->setDataConsultatie(new \DateTime());
        $this->consultatie->setTarif(100);
        $this->consultatie->setLoc('C');
        $this->consultatie->setInchisa(false);
        $this->consultatie->setStearsa(false);
        $this->consultatie->setIncasata(false);
        $this->consultatie->setEvalPsiho('eval');
        $this->consultatie->setProgramare($programare);
        $this->dbEm->persist($this->consultatie);

        $this->dbEm->flush();
        $this->dbEm->clear();

        $this->dto = new ConsultatieDTO(1, '1', '1', 'C', '10' , '1', 'd',
            'c', 't', 'ahc', 'app', '01-01-2026', 1, '23',
            false, false, 'MT', 'inv', 'tr',
            'inv', 'trat', 'obs', 'ev', 'con', 'rez',
            'ob', 'rec', 'cc', 'cc', 'cc',
            'cc', 'pc', 'pc', 'pc', 'pc',
            'rc', 'rc', 'sc', 'sc', 1
        );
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
     * @covers \App\Controller\ConsultatieController::consultatii
     */
    public function testConsultatiiAccessDeniedForView(): void
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(Consultatie::class))
            ->willReturn(false);

        $this->client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);

        $this->client->loginUser($this->testUser, 'main');

        $this->client->request('GET', '/consultatii');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @covers \App\Controller\ConsultatieController::consultatii
     */
    public function testRendersConsultatiiTemplateWithCorrectData(): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn(true);

        $user = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('ciprianmarta.cm@gmail.com');

        $this->client->loginUser($user, 'main');

        $this->client->request('GET', '/consultatii');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Consultatii, investigatii si documente pacienti',
            $response->getContent());
    }

    /**
     * @covers \App\Controller\ConsultatieController::listConsultatiiCurenteCabinet
     */
    public function testConsultatiiAccessDeniedForListCons(): void
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(Consultatie::class))
            ->willReturn(false);

        $this->client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);

        $this->client->loginUser($this->testUser, 'main');

        $this->client->request('GET', '/consultatii/list_consultatii_curente_cabinet');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @covers \App\Controller\ConsultatieController::listConsultatiiCurenteCabinet
     */
    public function testItCanReturnListConsultatiiCurenteCabinet(): void
    {
        $this->client->loginUser($this->testMedic, 'main');

        $roleMock = $this->createMock(Role::class);
        $userMock = $this->createMock(User::class);
        $userMock->method('getRole')
            ->willReturn($roleMock);
        $roleMock->method('getDenumire')
            ->willReturn(ConsultatieController::ROL_MEDIC);

        $userMock->method('getId')->willReturn($this->testMedic->getId());

        $this->responseHelper
            ->method('success')
            ->willReturn($this->responseSuccess);

        $this->assertEquals($userMock->getId(), $this->testMedic->getId());

        $this->client->request('GET', '/consultatii/list_consultatii_curente_cabinet');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }

    /**
     * @covers \App\Controller\ConsultatieController::cabinet
     */
    public function testConsultatiiAccessDeniedForListConsCabinet(): void
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(Consultatie::class))
            ->willReturn(false);

        $this->client->catchExceptions(false);

        $this->expectException(AccessDeniedException::class);

        $this->client->loginUser($this->testUser, 'main');

        $this->client->request('GET', '/consultatii_curente_cabinet');

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @covers \App\Controller\ConsultatieController::cabinet
     */
    public function testItCanRenderConsultatiiCurenteCabinet(): void
    {
        $controller = $this->getMockBuilder(ConsultatieController::class)
            ->setConstructorArgs([
                $this->consultatiiService,
                $this->authorizationChecker,
                $this->responseHelper,
                $this->entityHelper,
                $this->filterBuilder,
                $this->csrfTokenManager,
            ])
            ->onlyMethods(['getUser'])
            ->getMock();

        $this->client->loginUser($this->testMedic, 'main');

        $controller->method('getUser')->willReturn($this->testMedic);

        $this->client->request('GET', '/consultatii_curente_cabinet');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Consultatii curente in cabinet', $response->getContent());
    }


    /**
     * @covers \App\Controller\ConsultatieController::getConsultatieInvestigatieEvaluare
     */
    public function testItCanRenderConsultatie()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request(
            'GET',
            '/consultatii/get_consultatie_investigatie_eval?id=' . $this->consultatie->getId() . '&view=1');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('data', $response->getContent());
        $this->assertStringContainsString('cnp', $response->getContent());
    }


    /**
     * @covers \App\Controller\ConsultatieController::getIstoricPacient
     */
    public function testItCanGetIstoricPacient()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->responseHelper
            ->method('success')
            ->willReturn($this->responseSuccess);

        $this->client->request('GET', '/consultatii/get_istoric_pacient',
            ['pacient_id' => $this->pacient->getId(), 'tip_serviciu' => 0]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('tipServiciu', $response->getContent());
        $this->assertStringContainsString('prenume', $response->getContent());
    }


    /**
     * @covers \App\Controller\ConsultatieController::getConsultatiiPeLuni
     */
    public function testItCanGetConsultatiiPeLuni()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/consultatii/get_consultatii_luni', ['id' => 2]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('consultatiiMedic', $response->getContent());
        $this->assertStringContainsString('medic', $response->getContent());
    }

    /**
     * @covers \App\Controller\ConsultatieController::getIncasariMedicPeLuni
     */
    public function testItCanGetIncasariMedicPeLuni()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/consultatii/get_incasari_medici_luni', ['id' => 2]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('incasariMedic', $response->getContent());
        $this->assertStringContainsString('incasariMedic', $response->getContent());
    }
}
