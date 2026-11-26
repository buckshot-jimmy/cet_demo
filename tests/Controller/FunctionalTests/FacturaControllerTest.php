<?php

namespace App\Tests\Controller\FunctionalTests;

use App\Controller\FacturaController;
use App\Entity\Consultatie;
use App\Entity\Factura;
use App\Entity\FacturaConsultatie;
use App\Entity\Owner;
use App\Entity\Pacient;
use App\Entity\Pret;
use App\Message\SendInvoiceEmail;
use App\PDF\Service\PdfService;
use App\Repository\PacientRepository;
use App\Repository\UserRepository;
use App\Services\AdminService;
use App\Services\FacturaService;
use App\Services\FilterBuilder;
use App\Services\PacientService;
use App\Services\ResponseHelper;
use App\Validator\FacturaConstraints;
use Doctrine\ORM\EntityManagerInterface;
use Mpdf\Output\Destination;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FacturaControllerTest extends WebTestCase
{
    public function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->adminService = $this->createMock(AdminService::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->pdfService = $this->createMock(PdfService::class);
        $this->facturaService = $this->createMock(FacturaService::class);
        $this->facturaConstraints = $this->createMock(FacturaConstraints::class);
        $this->filterBuilder = $this->createMock(FilterBuilder::class);
        $this->responseHelper = $this->createMock(ResponseHelper::class);
        $this->pacientService = $this->createMock(PacientService::class);

        $this->controller = new FacturaController(
            $this->authorizationChecker,
            $this->facturaService,
            $this->adminService,
            $this->validator,
            $this->facturaConstraints,
            $this->pdfService,
            $this->filterBuilder,
            $this->responseHelper,
            $this->pacientService,
        );

        $this->controllerMock = $this->getMockBuilder(FacturaController::class)
            ->setConstructorArgs([
                $this->authorizationChecker,
                $this->facturaService,
                $this->adminService,
                $this->validator,
                $this->facturaConstraints,
                $this->pdfService,
                $this->filterBuilder,
                $this->responseHelper,
                $this->pacientService])
            ->onlyMethods(['getUser'])
            ->getMock();

        $this->responseSuccess = new JsonResponse(
            ['message' => 'Successful operation', 'status' => 200],
            200
        );
        $this->responseFail = new JsonResponse(
            ['message' => 'Failed operation. Some validation error', 'status' => 400],
            400
        );

        $this->testUser = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('test@test.ro');

        $this->admin = static::getContainer()
            ->get(UserRepository::class)
            ->findOneByEmail('ciprianmarta.cm@gmail.com');

        $this->dbEm = $this->getContainer()->get(EntityManagerInterface::class);
        $this->dbEm->getConnection()->beginTransaction();

        $this->owner = new Owner();
        $this->owner->setDenumire('test');
        $this->owner->setSerieFactura('Ftest');
        $this->owner->setCui('443344446');
        $this->owner->setAdresa('Addr');
        $this->owner->setSters(false);
        $this->dbEm->persist($this->owner);

        $this->pacient = new Pacient();
        $this->pacient->setNume('Pacient_Test');
        $this->pacient->setPrenume('Prenume_Test');
        $this->pacient->setCnp('1200606125999');
        $this->pacient->setTelefon('0711111111');
        $this->pacient->setAdresa('Addr');
        $this->pacient->setTara('Romania');
        $this->pacient->setCi('XB');
        $this->pacient->setCiEliberat('City');
        $this->pacient->setSters(false);
        $this->pacient->setDataInreg(new \DateTime());
        $this->dbEm->persist($this->pacient);

        $pret = $this->dbEm->getRepository(Pret::class)->findAll()[0];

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
        $this->consultatie->setInchisa(true);
        $this->consultatie->setStearsa(false);
        $this->consultatie->setIncasata(true);
        $this->consultatie->setEvalPsiho('eval');
        $this->dbEm->persist($this->consultatie);

        $this->invoice = new Factura();
        $this->invoice->setOwner($this->owner);
        $this->invoice->setPacient($this->pacient);
        $this->invoice->setSerie($this->owner->getSerieFactura());
        $this->invoice->setNumar(999);
        $this->invoice->setData(new \DateTime());
        $this->invoice->setScadenta(new \DateTime());
        $this->invoice->setTip(0);
        $this->dbEm->persist($this->invoice);

        $this->storno = new Factura();
        $this->storno->setOwner($this->owner);
        $this->storno->setPacient($this->pacient);
        $this->storno->setSerie($this->owner->getSerieFactura());
        $this->storno->setNumar(1000);
        $this->storno->setData(new \DateTime());
        $this->storno->setScadenta(new \DateTime());
        $this->storno->setTip(1);
        $this->dbEm->persist($this->storno);

        $this->fc = new FacturaConsultatie();
        $this->fc->setFactura($this->invoice);
        $this->fc->setConsultatie($this->consultatie);
        $this->fc->setValoare(100);

        $this->invoice->addFacturaConsultatii($this->fc);
        $this->invoice->setStornare($this->storno);
        $this->dbEm->persist($this->fc);

        $this->dbEm->flush();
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
     * @covers \App\Controller\FacturaController::facturi
     */
    public function testRendersFacturiTemplateWithCorrectData(): void
    {
        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/facturi');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Factura', $response->getContent());
    }


    /**
     * @covers \App\Controller\FacturaController::list
     */
    public function testItCanFetchFacturiList()
    {
        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/facturi/list');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }



    /**
     * @covers \App\Controller\FacturaController::trimiteEmailFactura
     */
    public function testItCanSendInvoiceEmail(): void
    {
        $invoiceId = $this->invoice->getId();
        $recipient = 'test@test.ro';
        $pdf = 'invoicePDF';

        $this->pdfService->expects($this->once())->method('printToPdf')->with(
            $invoiceId,
            'factura.html.twig',
            ['destination' => Destination::STRING_RETURN]
        )->willReturn($pdf);

        self::getContainer()->set(PdfService::class, $this->pdfService);
        /** @var InMemoryTransport $transport */
        $transport = new InMemoryTransport();
        self::getContainer()->set('messenger.transport.async', $transport);

        $this->client->loginUser($this->admin, 'main');

        $this->client->request('POST', '/facturi/trimite_email_factura', [
            'id' => $invoiceId,
            'email' => $recipient,
        ]);

        $this->assertResponseIsSuccessful();

        $data = json_decode(
            $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR
        );

        $this->assertSame(200, $data['status']);
        $this->assertSame('Email-ul a fost trimis.', $data['message']);

        $envelopes = $transport->getSent();
        $this->assertCount(1, $envelopes);

        $message = $envelopes[0]->getMessage();
        $this->assertInstanceOf(SendInvoiceEmail::class, $message);
        $this->assertSame($invoiceId, $message->getInvoiceId());
        $this->assertSame($pdf, $message->getPdfAttachment());
        $this->assertSame($recipient, $message->getEmailRecipient());
    }


    /**
     * @covers \App\Controller\FacturaController::storneaza
     */
    public function testStorneazaWithAlreadyCreditedResponse()
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('ADD', $this->isInstanceOf(Factura::class))
            ->willReturn(true);

        $this->client->loginUser($this->admin, 'main');

        $this->client->request('POST', '/facturi/storneaza_factura', [
            'factura_id' => $this->invoice->getId()
        ]);

        $this->assertResponseStatusCodeSame(400);
    }

    /**
     * @covers \App\Controller\FacturaController::storneaza
     */
    public function testStorneazaWithSuccess()
    {
        $this->authorizationChecker
            ->method('isGranted')
            ->with('ADD', $this->isInstanceOf(Factura::class))
            ->willReturn(true);

        $this->client->loginUser($this->admin, 'main');

        $this->invoice->setStornare(null);
        $this->em->persist($this->invoice);

        $this->client->request('POST', '/facturi/storneaza_factura', [
            'factura_id' => $this->invoice->getId()
        ]);

        $this->assertResponseStatusCodeSame(200);
    }

    /**
     * @covers \App\Controller\FacturaController::consultatiiNefacturate
     */
    public function testRendersConsultatiiNefacturateTemplateWithCorrectData(): void
    {
        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/facturi/consultatii_nefacturate');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('Pacient', $response->getContent());
    }


    /**
     * @covers \App\Controller\FacturaController::consultatiiNefacturateList
     */
    public function testItCanFetchConsultatiiNefacturateList()
    {
        $pacientiRepo = $this->createMock(PacientRepository::class);

        $this->em->method('getRepository')->with(Pacient::class)->willReturn($pacientiRepo);

        $this->authorizationChecker
            ->method('isGranted')
            ->with('VIEW', $this->isInstanceOf(Factura::class))
            ->willReturn(true);

        $pacientiRepo->method('getPacientiConsultatiiNefacturate')->with(['filter'])->willReturn(['pacienti']);

        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/facturi/consultatii_nefacturate_list');
        $response = $this->client->getResponse();

        $this->assertResponseIsSuccessful();
        $this->assertInstanceOf(Response::class, $response);
        $this->assertResponseStatusCodeSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertStringContainsString('recordsFiltered', $response->getContent());
    }

    /**
     * @covers \App\Controller\FacturaController::consultatiiNefacturatePacient
     */
    public function testItCanGetConsultatiiNefacturatePacient()
    {
        $this->client->loginUser($this->admin, 'main');

        $this->client->request('GET', '/facturi/consultatii_nefacturate_pacient',
            ['pacient_id' => $this->pacient->getId()]
        );
        $response = $this->client->getResponse();
        $consultatii = json_decode($response->getContent(), true);

        $this->assertIsArray($consultatii['serviciiPacient']);
    }
}
