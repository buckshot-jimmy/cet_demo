<?php

namespace App\Tests\Services;

use App\Entity\Consultatie;
use App\Entity\Owner;
use App\Entity\Pacient;
use App\Entity\Pret;
use App\Entity\Role;
use App\Entity\Serviciu;
use App\Entity\User;
use App\Repository\ConsultatieRepository;
use App\Services\ConsultatieService;
use App\Services\NomenclatoareService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ConsultatieServiceTest extends KernelTestCase
{
    public function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->em = $container->get('doctrine.orm.entity_manager');
        $nomenclatoare = $container->get(NomenclatoareService::class);
        $repo = $this->createMock(ConsultatieRepository::class);
        
        $this->service = new ConsultatieService($this->em, $nomenclatoare, $repo);

        $this->em->getConnection()->beginTransaction();

        $role = (new Role())->setDenumire('ROLE_TestMedic');
        $this->em->persist($role);

        $medic = (new User())
            ->setUsername('test_medic')
            ->setPassword('test_password_hash')
            ->setNume('Nume_Test')
            ->setPrenume('Prenume_Test')
            ->setTelefon('0700000000')
            ->setRole($role);
        $medic->setSters(false);
        $medic->setParolaSchimbata(false);
        $this->em->persist($medic);

        $owner = (new Owner())->setDenumire('Owner')->setCui('12345678');
        $owner->setSters(false);
        $owner->setAdresa('Addr00');
        $owner->setSerieFactura('Ftest11');
        $this->em->persist($owner);

        $serviciu = (new Serviciu())->setDenumire('Consult_Test');
        $serviciu->setTip(0);
        $serviciu->setSters(false);
        $this->em->persist($serviciu);

        $this->pret = new Pret();
        $this->pret->setMedic($medic);
        $this->pret->setOwner($owner);
        $this->pret->setServiciu($serviciu);
        $this->pret->setPret(100);
        $this->pret->setProcentajMedic(50);
        $this->pret->setSters(false);
        $this->pret->setCotaTva(0);
        $this->em->persist($this->pret);

        $this->pacient = new Pacient();
        $this->pacient->setNume('Pacient_Test');
        $this->pacient->setPrenume('Prenume_Test');
        $this->pacient->setCnp('1234567890122');
        $this->pacient->setTelefon('0711111111');
        $this->pacient->setAdresa('Addr');
        $this->pacient->setTara('România');
        $this->pacient->setLocalitate('Localitate');
        $this->pacient->setSters(false);
        $this->pacient->setDataInreg(new \DateTime());
        $this->em->persist($this->pacient);

        $this->consultatie = new Consultatie();
        $this->consultatie->setPret($this->pret);
        $this->consultatie->setPacient($this->pacient);
        $this->consultatie->setDiagnostic('diag');
        $this->consultatie->setConsultatie('cons');
        $this->consultatie->setTratament('trat');
        $this->consultatie->setNrInreg('1');
        $this->consultatie->setDataConsultatie(new \DateTime());
        $this->consultatie->setTarif(100);
        $this->consultatie->setLoc('C');
        $this->consultatie->setInchisa(true);
        $this->consultatie->setIncasata(true);
        $this->consultatie->setEvalPsiho('eval');
        $this->em->persist($this->consultatie);

        $this->em->flush();
        $this->em->clear();
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->em) && null !== $this->em) {
                $conn = $this->em->getConnection();

                if ($conn->isTransactionActive()) {
                    $conn->rollBack();
                }

                $this->em->clear();
                $this->em->close();
            }
        } finally {
            $this->em = null;
            $this->service = null;

            self::ensureKernelShutdown();
            parent::tearDown();
        }
    }

    /**
     * @covers \App\Services\ConsultatieService::__construct
     */
    public function testItCanBuildService()
    {
        $this->assertInstanceOf(ConsultatieService::class, $this->service);
    }

    /**
     * @covers \App\Services\ConsultatieService::calculateRevenueByMonth
     */
    public function testItCancalculeazaConsultatiiPeLuni()
    {
        $result = $this->service->calculateRevenueByMonth($this->pret->getMedic());

        $this->assertIsArray($result);
        $this->assertArrayHasKey('consultatiiMedic', $result);
        $this->assertArrayHasKey('consultatii', $result);
        $this->assertSame(1, end($result['consultatiiMedic']['consultatii']));
    }

    /**
     * @covers \App\Services\ConsultatieService::calculateRevenueDoctorByMonth
     */
    public function testItCalculeazaIncasariMedicPeLuni()
    {
        $service = new ConsultatieService(
            $this->em,
            static::getContainer()->get(NomenclatoareService::class),
            $this->em->getRepository(Consultatie::class)
        );

        $result = $service->calculateRevenueDoctorByMonth($this->pret->getMedic()->getId());

        $this->assertIsArray($result);
        $this->assertArrayHasKey('incasari', $result);
        $this->assertArrayHasKey('comision', $result);
        $this->assertSame(100, intval(end($result['incasari'])));
        $this->assertSame(50, intval(end($result['comision'])));
    }
}
