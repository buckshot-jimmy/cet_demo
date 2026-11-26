<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Controller\PacientController;
use App\Entity\Consultatie;
use App\Entity\Owner;
use App\Entity\Pacient;
use App\Entity\Serviciu;
use App\Entity\User;
use App\Repository\ConsultatieRepository;
use App\Repository\OwnerRepository;
use App\Repository\PacientRepository;
use App\Repository\PretRepository;
use App\Repository\ServiciuRepository;
use App\Repository\UserRepository;
use App\Services\FilterBuilder;
use App\Services\NomenclatoareService;
use App\Services\PacientService;
use App\Services\ResponseHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class PacientControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->translator = $this->createMock(TranslatorInterface::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->pacientService = $this->createMock(PacientService::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->responseHelper->method('success')->willReturnCallback(
            static fn (array $data = [], ?string $message = null): JsonResponse => new JsonResponse(
                array_merge(['status' => Response::HTTP_OK, 'message' => $message ?? 'Successful operation'], $data),
                Response::HTTP_OK
            )
        );
        $this->responseHelper->method('fail')->willReturnCallback(
            static fn (string $message = ''): JsonResponse => new JsonResponse(
                ['status' => Response::HTTP_BAD_REQUEST, 'message' => 'Failed operation. ' . $message],
                Response::HTTP_BAD_REQUEST
            )
        );
        $this->pacientiRepo = $this->createMock(PacientRepository::class);
        $this->formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(static::getContainer()->get('validator')))
            ->getFormFactory();
        $this->formMock = $this->createMock(FormInterface::class);

        $this->controller = new PacientController(
            $this->em,
            $this->translator,
            $this->authorizationChecker,
            $this->pacientService,
            $this->responseHelper,
            $this->createMock(FilterBuilder::class),
            $this->pacientiRepo
        );

        $this->testUser = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('test@test.ro');

        $this->consRepo = $this->createMock(ConsultatieRepository::class);

        $this->testMedic = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('damian.popescu@mindreset.ro');

        $this->controllerMock = $this->getMockBuilder(PacientController::class)
            ->setConstructorArgs([
                $this->em,
                $this->translator,
                $this->authorizationChecker,
                $this->pacientService,
                $this->responseHelper,
                $this->createMock(FilterBuilder::class),
                $this->pacientiRepo,
            ])
            ->onlyMethods(['getUser'])
            ->getMock();

        $this->dbEm = $this->getContainer()->get(EntityManagerInterface::class);
        $this->dbEm->getConnection()->beginTransaction();

        $this->pacient = new Pacient();
        $this->pacient->setNume('Pacient_Test');
        $this->pacient->setPrenume('Prenume_Test');
        $this->pacient->setCnp('1200606125232');
        $this->pacient->setTelefon('0711111111');
        $this->pacient->setAdresa('Addr');
        $this->pacient->setTara('Romania');
        $this->pacient->setCi('XB');
        $this->pacient->setCiEliberat('City');
        $this->pacient->setSters(false);
        $this->pacient->setDataInreg(new \DateTime());
        $this->dbEm->persist($this->pacient);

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
     * @covers \App\Controller\PacientController::pacienti
     */
    public function testRendersConsultatiiTemplateWithCorrectData(): void
    {
        $serviciiRepo = $this->createMock(ServiciuRepository::class);
        $serviciiRepo->method('getAllServicii')->willReturn(['servicii']);

        $mediciRepo = $this->createMock(UserRepository::class);
        $mediciRepo->method('getAllMedici')->willReturn(['medici']);

        $ownerRepo = $this->createMock(OwnerRepository::class);
        $ownerRepo->method('getAllOwners')->willReturn(['owners']);

        $nomenclatoare = $this->createMock(NomenclatoareService::class);
        $nomenclatoare->method('getTari')->willReturn(['tari']);
        $nomenclatoare->method('getJudete')->willReturn(['judete']);
        $nomenclatoare->method('getStariCivile')->willReturn(['stariCivile']);

        $this->em->method('getRepository')->willReturnMap([
            [Serviciu::class, $serviciiRepo],
            [User::class, $mediciRepo],
            [Owner::class, $ownerRepo]
        ]);

        $user = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('ciprianmarta.cm@gmail.com');

        $this->client->loginUser($user, 'main');

        $this->client->request('GET', '/pacienti');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Lista pacienti', $response->getContent());
    }

    /**
     * @covers \App\Controller\PacientController::list
     */
    public function testItCanFetchPacientiList()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/pacienti/list', [
            'order' => [['column' => PacientRepository::COL_NUME, 'dir' => 'asc']],
        ]);
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }

    /**
     * @covers \App\Controller\PacientController::listPacientiCuConsultatii
     */
    public function testItCanListPacientiCuConsultatie()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/pacienti/list_pacienti_cu_consultatii', [
            'order' => [['column' => PacientRepository::COL_NUME, 'dir' => 'asc']],
        ]);
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }

    /**
     * @covers \App\Controller\PacientController::listPacientiInCabinet
     */
    public function testItCanGetListPacientiInCabinet()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/pacienti/list_pacienti_in_cabinet');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }


    /**
     * @covers \App\Controller\PacientController::getPacient
     */
    public function testItCanGetPacient()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->translator->method('trans')
            ->with('Successful operation')
            ->willReturn('Successful operation');

        $this->em->method('getRepository')
            ->with(Pacient::class)
            ->willReturn($this->pacientiRepo);

        $this->client->request('GET', '/pacienti/get_pacient', ['id' => $this->pacient->getId()]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('locMunca', $response->getContent());
        $this->assertStringContainsString('cnp', $response->getContent());
    }

    /**
     * @covers \App\Controller\PacientController::getPreturi
     */
    public function testCanGetPreturi()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $preturiRepo = $this->createMock(PretRepository::class);

        $this->translator->method('trans')
            ->with('Successful operation')
            ->willReturn('Successful operation');

        $this->em->method('getRepository')
            ->with(PretRepository::class)
            ->willReturn($preturiRepo);

        $this->em->method('getRepository')
            ->with(Consultatie::class)
            ->willReturn($this->consRepo);

        $preturiRepo->method('getAllPreturi')->willReturn(['preturi']);
        $this->consRepo->method('getServiciiPacient')->willReturn(['preturiPacient']);

        $this->client->request('GET', '/pacienti/get_preturi', ['value' => 'filter']);

        $response = $this->client->getResponse();

        $preturi = json_decode($response->getContent(), true);

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->arrayHasKey($preturi['preturi']['servicii_preturi']);
        $this->assertStringContainsString('serviciiPacientInCabinet', $response->getContent());
    }


    /**
     * @covers \App\Controller\PacientController::getServiciiPacient
     */
    public function testGetServiciiPacient()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->em->method('getRepository')
            ->with(Consultatie::class)
            ->willReturn($this->consRepo);

        $this->consRepo->method('getServiciiPacient')->willReturn(['servicii']);

        $this->client->request(
            'GET',
            '/pacienti/get_servicii_pacient',
            [
                'pacient_id' => 1,
                'inchisa' => 0,
                'incasata' => 0
            ]
        );

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());
    }


    /**
     * @covers \App\Controller\PacientController::getPacientiByCnp
     */
    public function testGetPacientiByCnp()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/pacienti/get_pacienti_by_cnp', ['cnp' => '1200606125232']);
        $response = $this->client->getResponse();
        $data = json_decode($response->getContent(), true);

        $this->assertEquals($this->pacient->getId(), $data['pacienti'][0]['id']);
    }

}
