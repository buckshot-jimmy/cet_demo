<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Entity\Pacient;
use App\Entity\Pret;
use App\Entity\Programare;
use App\Message\SendAppointmentEmail;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

class ProgramareControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->client = static::createClient();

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
        $this->pacient->setCnp('2222222222222');
        $this->pacient->setTelefon('0711111111');
        $this->pacient->setAdresa('Addr');
        $this->pacient->setTara('Romania');
        $this->pacient->setCi('XB');
        $this->pacient->setCiEliberat('City');
        $this->pacient->setSters(false);
        $this->pacient->setDataInreg(new \DateTime());
        $this->dbEm->persist($this->pacient);

        $this->pret = $this->dbEm->getRepository(Pret::class)->findAll()[0];

        $this->programare = new Programare();
        $this->programare->setPacient($this->pacient);
        $this->programare->setPret($this->pret);
        $data = \DateTime::createFromFormat('d-m-Y', '01-01-2026');
        $dataFormatata = $data->format('Y-m-d');
        $this->programare->setData(new \DateTime($dataFormatata));
        $this->programare->setOra(\DateTime::createFromFormat('H:i', '09:00'));
        $this->programare->setAnulata(false);
        $this->programare->setAdaugataDe($this->testMedic);
        $this->dbEm->persist($this->programare);

        $this->dbEm->flush();
        $this->dbEm->clear();

        $this->pacient = $this->dbEm->getRepository(Pacient::class)->find($this->pacient->getId());
        $this->pret = $this->dbEm->getRepository(Pret::class)->find($this->pret->getId());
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
     * @covers \App\Controller\ProgramareController::programari
     */
    public function testRendersProgramariTemplateWithCorrectData(): void
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/programari');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Programari pacienti',
            $response->getContent());
    }

    /**
     * @covers \App\Controller\ProgramareController::list
     */
    public function testItCanReturnListAllProgramari(): void
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/programari/list_programari');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }


    /**
     * @covers \App\Controller\ProgramareController::getProgramare
     */
    public function testItCanGetProgramare()
    {
        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('GET', '/programari/get_programare', ['id' => $this->programare->getId()]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('data', $response->getContent());
        $this->assertStringContainsString('ora', $response->getContent());
    }


    /**
     * @covers \App\Controller\ProgramareController::pacientAnuleazaProgramare
     */
    public function testPacientAnuleazaProgramarePageLoads(): void
    {
        $this->client->request('GET', '/programari/pacient_anuleaza_programare',
            ['programareId' => $this->programare->getId()]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }



    /**
     * @covers \App\Controller\ProgramareController::verificaDisponibilitate
     */
    public function testItCanCheckAvailabilityWithNotFreeException()
    {
        $this->client->request(
            'GET',
            '/programari/check_availability',
            [
                'form' => 'programare_medic=' . $this->testMedic->getId() .
                    '&programare_data=01-01-2026&programare_ora=09:00'
            ]
        );

        $response = $this->client->getResponse();

        $this->assertResponseStatusCodeSame(500);

        $this->assertStringContainsString('Ora indisponibila pentru medicul selectat',$response->getContent());
    }

    /**
     * @covers \App\Controller\ProgramareController::verificaDisponibilitate
     */
    public function testItCanCheckAvailabilityWithFree()
    {
        $this->client->request(
            'GET',
            '/programari/check_availability',
            [
                'form' => 'programare_medic=' . $this->testMedic->getId() .
                    '&programare_data=01-01-2026&programare_ora=08:00'
            ]
        );

        $response = $this->client->getResponse();

        $this->assertResponseStatusCodeSame(200);

        $this->assertStringContainsString('Operatiune reusita',$response->getContent());
    }

    /**
     * @covers \App\Controller\ProgramareController::trimiteEmailProgramare
     */
    public function testItQueuesAppointmentEmail(): void
    {
        $transport = new InMemoryTransport();
        self::getContainer()->set('messenger.transport.async', $transport);

        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('POST', '/programari/trimite_email_programare', [
            'id' => $this->programare->getId()
        ]);

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Email-ul a fost trimis.', $data['message']);

        $envelopes = $transport->getSent();
        $this->assertCount(1, $envelopes);
        $message = $envelopes[0]->getMessage();
        $this->assertInstanceOf(SendAppointmentEmail::class, $message);
        $this->assertSame($this->programare->getId(), $message->getAppointmentId());
    }

    /**
     * @covers \App\Controller\ProgramareController::trimiteEmailProgramare
     */
    public function testItCanSendEmailSuccess()
    {
        self::getContainer()->set('messenger.transport.async', new InMemoryTransport());

        $this->client->loginUser($this->testMedic, 'main');

        $this->client->request('POST', '/programari/trimite_email_programare', [
            'id' => $this->programare->getId()
        ]);

        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();

        $data = json_decode($response->getContent(), true);

        $this->assertSame(Response::HTTP_OK, $data['status']);
        $this->assertSame('Email-ul a fost trimis.', $data['message']);
    }
}
