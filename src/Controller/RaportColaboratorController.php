<?php

namespace App\Controller;

use App\Entity\RaportColaborator;
use App\PDF\Service\PdfService;
use App\Repository\ConsultatieRepository;
use App\Repository\PretRepository;
use App\Repository\RaportColaboratorRepository;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\NomenclatoareService;
use App\Services\ResponseHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class RaportColaboratorController extends AbstractController
{
    const NEPLATIT = 'neplatita';
    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private ResponseHelper $responseHelper,
        private EntityHelper $helper,
        private FilterBuilder $filterBuilder,
        private RaportColaboratorRepository $repo
    ) {}

    #[Route("/rapoarte", name: "rapoarte", methods: ["GET"])]
    public function rapoarte(NomenclatoareService $service): Response
    {
        if (!$this->authorizationChecker->isGranted('VIEW', new RaportColaborator())) {
            throw new AccessDeniedException();
        }

        $medici = $this->helper->getAllDoctors();
        $owners = $this->helper->getAllOwners();
        $lunileAnului = $service->getLunileAnului();

        return $this->render('rapoarte.html.twig', [
            'medici' => $medici,
            'owners' => $owners['owners'],
            'lunileAnului' => $lunileAnului
        ]);
    }

    #[Route("/list_rapoarte_colaboratori", name: "list_rapoarte_colaboratori", methods: ["GET"])]
    public function listRapoarteColaboratori(Request $request) : JsonResponse
    {
        if (!$this->authorizationChecker->isGranted('VIEW', new RaportColaborator())) {
            throw new AccessDeniedException();
        }

        $propFilter = [];

        if (in_array($this->getUser()->getRole()->getDenumire(), ['ROLE_Medic', 'ROLE_Psiholog'])) {
            $propFilter[] = ['rapoarte_colaboratori' => ['medic' => $this->getUser()->getId()]];
        }
        
        $filter = $this->filterBuilder->buildFilter($request, property: $propFilter);

        $rapoarteColaboratori = $this->repo->getAllRapoarteColaboratori($filter);

        return $this->responseHelper->success([
            'data' => $rapoarteColaboratori['rapoarteColaboratori'],
            'recordsTotal' => intval($rapoarteColaboratori['total']),
            'recordsFiltered' => intval($rapoarteColaboratori['total'])
        ]);
    }

    #[Route("/add_raport_colaboratori", name: "add_raport_colaboratori", methods: ["POST"])]
    public function saveRapoarteColaboratori(Request $request) : JsonResponse
    {
        parse_str($request->request->get('formData'), $formData);

        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new RaportColaborator())) {
            throw new AccessDeniedException();
        }

        $raportId = $this->repo->saveRaportColaboratori($formData);

        return $this->responseHelper->success([
            "id" => $raportId ?? null
        ]);
    }

    #[Route("/calculeaza_plata_colaborator", name: "calculeaza_plata_colaborator", methods: ["GET"])]
    public function calculeazaPlataColaborator(Request $request, ConsultatieRepository $repository) : JsonResponse
    {
        parse_str($request->query->get('formData'), $formData);

        $raport = $this->repo->getRaportByFilters($formData);

        $totalDePlata = $repository->calculeazaPlataColaborator($formData);

        if (!$raport && $totalDePlata) {
            return $this->responseHelper->success([
                "stare" => "nou",
                "totalDePlata" => $totalDePlata,
            ]);
        }

        if (self::NEPLATIT === $raport['stare']) {
            return $this->responseHelper->success([
                "id" => $raport['id'],
                "stare" => "neplatit",
                "totalDePlata" => $totalDePlata,
            ], "It can be paid");
        }

        $message = $raport['id']
            ? "There is a report for the selected data"
            : "No amounts to pay";

        return $this->responseHelper->success([
            "id" => $raport['id'],
            "stare" => $raport['stare'],
            "totalDePlata" => $totalDePlata
        ], $message);
    }

    #[Route("/plateste_colaborator", name: "plateste_colaborator", methods: ["POST"])]
    public function platesteColaborator(Request $request) : JsonResponse
    {
        parse_str($request->request->get('formData'), $formData);

        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new RaportColaborator())) {
            throw new AccessDeniedException();
        }

        $this->repo->platesteColaborator($formData);

        return $this->responseHelper->success();
    }

    #[Route("/pdf_plata_colaborator", name: "pdf_plata_colaborator", methods: ["POST"])]
    public function pdf(Request $request, PdfService $pdfService): JsonResponse
    {
        $pdfService->printToPdf(
            $request->request->get('id'),
            'plata_colaborator.html.twig',
            [
                'orientation' => 'L',
                'footer' => '{PAGENO}/{nb}'
            ]
        );

        return $this->responseHelper->success();
    }

    #[Route("/plata_colaborator", name: "plata_colaborator", methods: ["POST"])]
    public function plataColaborator(Request $request) : JsonResponse
    {
        parse_str($request->request->get('formData'), $formData);

        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new RaportColaborator())) {
            throw new AccessDeniedException();
        }

        $formData['raport_colaboratori_id'] = $formData['raport_plateste_id'];

        $this->repo->platesteColaborator($formData);

        return $this->responseHelper->success();
    }

    #[Route("/get_colaboratori_owner", name: "get_colaboratori_owner", methods: ["GET"])]
    public function getColaboratoriOwner(Request $request, PretRepository $repository) : JsonResponse
    {
        $ownerId = $request->query->get('ownerId');

        $data = $repository->getMediciForOwner($ownerId);

        return $this->responseHelper->success([
            "data" => $data
        ], "Data collection success");
    }
}