<?php

namespace App\Tests\Services;

use App\DTO\ConsultatieDTO;
use App\Entity\Consultatie;
use App\Repository\ConsultatieRepository;
use App\Services\ConsultatieService;
use App\Services\NomenclatoareService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class ConsultatieServiceUnitTest extends TestCase
{
    /**
     * @covers \App\Services\ConsultatieService::getConsultatiiNefacturatePacient
     */
    public function testGetsUninvoicedConsultationsForPatientFromRepository(): void
    {
        $patientId = 42;
        $consultations = [['id' => 1], ['id' => 2]];

        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('getConsultatiiNefacturatePacient')
            ->with($patientId)
            ->willReturn($consultations);

        $service = new ConsultatieService(
            $this->createMock(EntityManagerInterface::class),
            $this->createMock(NomenclatoareService::class),
            $repository
        );

        $this->assertSame($consultations, $service->getConsultatiiNefacturatePacient($patientId));
    }

    /**
     * @covers \App\Services\ConsultatieService::getAllConsultationsByFilter
     */
    public function testGetsConsultationsByFilterFromRepository(): void
    {
        $filter = ['start' => 10, 'length' => 20];
        $consultations = ['consultatii' => [['id' => 1]], 'total' => 1];

        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('getAllConsultatiiByFilter')
            ->with($filter)
            ->willReturn($consultations);

        $this->assertSame($consultations, $this->createService($repository)->getAllConsultationsByFilter($filter));
    }

    /**
     * @covers \App\Services\ConsultatieService::deleteConsultation
     */
    public function testDeletesConsultationThroughRepository(): void
    {
        $consultation = new Consultatie();
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('deleteConsultatie')
            ->with($consultation);

        $this->createService($repository)->deleteConsultation($consultation);
    }

    /**
     * @covers \App\Services\ConsultatieService::getConsultationInvestigationEvaluation
     */
    public function testGetsConsultationInvestigationEvaluationFromRepository(): void
    {
        $id = 'consultation-id';
        $evaluation = ['investigatie' => 'Details', 'evaluare' => 'Result'];
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('getConsultatieInvestigatieEvaluare')
            ->with($id)
            ->willReturn($evaluation);

        $this->assertSame(
            $evaluation,
            $this->createService($repository)->getConsultationInvestigationEvaluation($id)
        );
    }

    /**
     * @covers \App\Services\ConsultatieService::saveConsultation
     */
    public function testSavesConsultationThroughRepository(): void
    {
        $dto = $this->createMock(ConsultatieDTO::class);
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('saveConsultatie')
            ->with($dto);

        $this->createService($repository)->saveConsultation($dto);
    }

    /**
     * @covers \App\Services\ConsultatieService::saveInvestigation
     */
    public function testSavesInvestigationThroughRepository(): void
    {
        $dto = $this->createMock(ConsultatieDTO::class);
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('saveInvestigatie')
            ->with($dto);

        $this->createService($repository)->saveInvestigation($dto);
    }

    /**
     * @covers \App\Services\ConsultatieService::savePsihoEvaluation
     */
    public function testSavesPsychologicalEvaluationThroughRepository(): void
    {
        $dto = $this->createMock(ConsultatieDTO::class);
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('saveEvaluarePsihologica')
            ->with($dto);

        $this->createService($repository)->savePsihoEvaluation($dto);
    }

    /**
     * @covers \App\Services\ConsultatieService::getPatientHistory
     */
    public function testGetsPatientHistoryFromRepository(): void
    {
        $patientId = 42;
        $serviceType = 1;
        $history = [['id' => 5]];
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('getIstoricPacient')
            ->with($patientId, $serviceType)
            ->willReturn($history);

        $this->assertSame($history, $this->createService($repository)->getPatientHistory($patientId, $serviceType));
    }

    /**
     * @covers \App\Services\ConsultatieService::findOneConsultationById
     */
    public function testFindsConsultationByIdThroughRepository(): void
    {
        $id = 'consultation-id';
        $consultation = $this->createMock(Consultatie::class);
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('findOneBy')
            ->with(['id' => $id])
            ->willReturn($consultation);

        $this->assertSame($consultation, $this->createService($repository)->findOneConsultationById($id));
    }

    /**
     * @covers \App\Services\ConsultatieService::openCloseConsultation
     */
    public function testOpensOrClosesConsultationThroughRepository(): void
    {
        $consultation = new Consultatie();
        $repository = $this->createMock(ConsultatieRepository::class);
        $repository->expects($this->once())
            ->method('inchideDeschide')
            ->with($consultation);

        $this->createService($repository)->openCloseConsultation($consultation);
    }

    private function createService(ConsultatieRepository $repository): ConsultatieService
    {
        return new ConsultatieService(
            $this->createMock(EntityManagerInterface::class),
            $this->createMock(NomenclatoareService::class),
            $repository
        );
    }
}
