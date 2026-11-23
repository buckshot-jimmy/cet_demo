<?php

namespace App\Controller;

use App\Entity\Pret;
use App\Entity\Serviciu;
use App\Repository\PretRepository;
use App\Repository\ServiciuRepository;
use App\Services\AdminService;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\TarifConstraints;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ServiciuPretController extends AbstractController
{
    public function __construct(
        private ValidatorInterface $validator,
        private TarifConstraints $tarifConstraint,
        private AdminService $adminService,
        private AuthorizationCheckerInterface $authorizationChecker,
        private EntityHelper $entityHelper,
        private FilterBuilder $filterBuilder,
        private REsponseHelper $responseHelper,
        private PretRepository $pretRepository,
    ) {}

    #[Route("/servicii_preturi", name: "servicii_preturi")]
    public function preturi(): Response
    {
        $medici = $this->entityHelper->getAllDoctors();
        $servicii = $this->entityHelper->getAllServices();
        $owners = $this->entityHelper->getAllOwners();

        return $this->render('@templates/servicii_preturi.html.twig', [
            'medici' => $medici,
            'servicii' => $servicii,
            'owners' => $owners['owners']
        ]);
    }

    #[Route("/list", name: "list", methods: ["GET"])]
    public function list(Request $request) : JsonResponse
    {
        $propFilter = [
            0 => ['preturi' => ['sters' => false]],
            1 => ['medic' => ['sters' => false]],
            2 => ['owner' => ['sters' => false]]
        ];
        
        $filter = $this->filterBuilder->buildFilter($request, $propFilter);

        $preturi = $this->pretRepository->getAllPreturi($filter);
        
        return $this->responseHelper->success([
            'data' => $preturi['servicii_preturi'],
            'recordsTotal' => intval($preturi['total']),
            'recordsFiltered' => intval($preturi['total'])
        ]);
    }

    #[Route("/sterge_pret", name: "sterge_pret", methods: ["POST"])]
    public function stergePret(Request $request) : JsonResponse
    {
        if (!$this->authorizationChecker->isGranted('DELETE', new Serviciu())) {
            throw new AccessDeniedException();
        }

        $this->pretRepository->deletePret($request->request->get('id'));

        return $this->responseHelper->success();
    }

    #[Route("/add_serviciu", name: "add_serviciu", methods: ["POST"])]
    public function salveazaServiciu(Request $request, ServiciuRepository $repo) : JsonResponse
    {
        parse_str($request->request->get('form'), $formData);

        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new Serviciu())) {
            throw new AccessDeniedException();
        }

        $repo->saveServiciu($formData);

        return $this->responseHelper->success();
    }

    #[Route("add_edit_pret", name: "add_edit_pret", methods: ["POST"])]
    public function salveazaPret(Request $request) : JsonResponse
    {
        parse_str($request->request->get('form'), $formData);

        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new Pret())) {
            throw new AccessDeniedException();
        }

        $errors = $this->validator->validate($formData, $this->tarifConstraint);

        if (count($errors)) {
            $messages = $this->adminService->buildValidationErrors($errors);
            
            return $this->responseHelper->fail($messages);
        }

        $this->pretRepository->savePret($formData);

        return $this->responseHelper->success();
    }

    #[Route('/pret', name: 'get_pret', methods: ['GET'])]
    public function getPret(Request $request) : Response
    {
        $pretData = $this->pretRepository->getPret($request->query->get('id'));

        return $this->responseHelper->success([
            'pretData' => $pretData
        ]);
    }

    #[Route('/get_preturi_medic', name: 'get_preturi_medic', methods: ['GET'])]
    public function getPreturiForMedic(Request $request): Response
    {
        $medic = $request->query->get('medic');

        $preturi = $this->pretRepository->getPreturiMedic($medic);

        return $this->responseHelper->success([
            'preturiMedic' => $preturi
        ]);
    }
}