<?php

namespace App\Services;

use App\DTO\ConsultatieDTO;
use App\Entity\Consultatie;
use App\Repository\ConsultatieRepository;
use Doctrine\ORM\EntityManagerInterface;

class ConsultatieService
{
    public function __construct(
        private EntityManagerInterface $em,
        private NomenclatoareService $service,
        private ConsultatieRepository $repo,
    ) {}

    public function getAllConsultationsByFilter(array $filter = []): array
    {
        return $this->repo->getAllConsultatiiByFilter($filter);
    }

    public function deleteConsultation(Consultatie $consultatie): void
    {
        $this->repo->deleteConsultatie($consultatie);
    }

    public function getConsultationInvestigationEvaluation(string $id): array
    {
        return $this->repo->getConsultatieInvestigatieEvaluare($id);
    }

    public function saveConsultation(ConsultatieDTO $dto)
    {
        $this->repo->saveConsultatie($dto);
    }

    public function saveInvestigation(ConsultatieDTO $dto)
    {
        $this->repo->saveInvestigatie($dto);
    }

    public function savePsihoEvaluation(ConsultatieDTO $dto)
    {
        $this->repo->saveEvaluarePsihologica($dto);
    }

    public function getPatientHistory($patientId, $serviceType): array
    {
        return $this->repo->getIstoricPacient($patientId, $serviceType);
    }

    public function findOneConsultationById(string $id): Consultatie
    {
        return $this->repo->findOneBy(['id' => $id]);
    }

    public function openCloseConsultation(Consultatie $consultatie)
    {
        $this->repo->inchideDeschide($consultatie);
    }

    public function calculateRevenueByMonth($user)
    {
        $consultatii = ['luni' => [], 'consultatii' => []];
        $consultatiiMedic = ['luni' => [], 'consultatii' => []];
        $filter = ['an' => date('Y')];
        $luni = $this->service->getLunileAnului();
        $repo = $this->em->getRepository(Consultatie::class);

        for ($luna = 1; $luna <= date('m'); $luna++) {
            $filter['luna'] = $luna;
            $consultatiiData = $repo->numarConsultatiiPeLuni($filter);
            $consultatii['luni'][] = $luni[$luna];
            $consultatii['consultatii'][] = $consultatiiData['totalConsultatiiLuna'] ?? 0;

            $filter['medic'] = $user->getId();
            $consultatiiMedic['luni'][] = $luni[$luna];
            $consultatiiMedicData = $repo->numarConsultatiiPeLuni($filter);
            $consultatiiMedic['consultatii'][] = $consultatiiMedicData['totalConsultatiiLuna'] ?? 0;
            unset($filter['medic']);
        }

        return ['consultatii' => $consultatii, 'consultatiiMedic' => $consultatiiMedic];
    }

    public function calculateRevenueDoctorByMonth($userId)
    {
        $luni = $this->service->getLunileAnului();

        $incasariMedic = [];
        $filter = ['an' => date('Y'), 'medic' => $userId];

        for ($luna = 1; $luna <= date('m'); $luna++) {
            $filter['luna'] = $luna;
            $incasariMedic['luni'][] = $luni[$luna];

            $incasariMedicData = $this->repo->valoareServicii($filter)[0] ?? ['valoare' => '0', 'comision' => '0'];

            $incasariMedic['incasari'][] = $incasariMedicData['valoare'] ?? 0;
            $incasariMedic['comision'][] = $incasariMedicData ['comision'] ?? 0;
        }

        return $incasariMedic;
    }

    public function getConsultatiiNefacturatePacient($id): array
    {
        return $this->repo->getConsultatiiNefacturatePacient($id);
    }
}
