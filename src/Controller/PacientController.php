<?php

namespace App\Controller;

use App\Entity\Consultatie;
use App\Entity\Pacient;
use App\Entity\Pret;
use App\Repository\PacientRepository;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\NomenclatoareService;
use App\Services\PacientService;
use App\Services\PushNotificationService;
use App\Services\ResponseHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;

class PacientController extends AbstractController
{
    const NEINCASATA = 0;

    public function __construct(
        private EntityManagerInterface $em,
        private TranslatorInterface $translator,
        private AuthorizationCheckerInterface $authorizationChecker,
        private PacientService $pacientService,
        private ResponseHelper $responseHelper,
        private FilterBuilder $filterBuilder,
        private PacientRepository $repo
    ) {}

    #[Route('/pacienti', name: 'pacienti', methods: ['GET'])]
    public function pacienti()
    {
        return $this->render('@templates/pacienti.html.twig');
    }

    #[Route("/list", name: "list", methods: ["GET"])]
    public function list(Request $request) : JsonResponse
    {
        $filter = $this->filterBuilder->buildFilter($request);

        $pacienti = $this->repo->getAllPacienti($filter);

        return $this->responseHelper->success([
            'data' => $pacienti['pacienti'],
            'recordsTotal' => intval($pacienti['total']),
            'recordsFiltered' => intval($pacienti['total'])
        ]);
    }

    #[Route("/list_pacienti_cu_consultatii", name: "list_pacienti_cu_consultatii", methods: ["GET"])]
    public function listPacientiCuConsultatii(Request $request) : JsonResponse
    {
        $filter = $this->filterBuilder->buildFilter($request);

        $pacienti = $this->repo->getAllPacientiCuConsultatii($filter);

        return $this->responseHelper->success([
            'data' => $pacienti['pacienti'],
            'recordsTotal' => intval($pacienti['total']),
            'recordsFiltered' => intval($pacienti['total'])
        ]);
    }
    #[Route("/list_pacienti_in_cabinet", name: "list_pacienti_in_cabinet", methods: ["GET"])]
    public function listPacientiInCabinet(Request $request) : JsonResponse
    {
        $filter = $this->filterBuilder->buildFilter($request);

        $pacienti = $this->repo->getPacientiInCabinet($filter);

        return $this->responseHelper->success([
            'data' => $pacienti['pacienti'],
            'recordsTotal' => intval($pacienti['total']),
            'recordsFiltered' => intval($pacienti['total'])
        ]);
    }

    #[Route("/sterge_pacient", name: "sterge_pacient", methods: ["POST"])]
    public function sterge(Request $request) : JsonResponse
    {
        if (!$this->authorizationChecker->isGranted('DELETE', new Pacient())) {
            throw new AccessDeniedException();
        }

        $pacient = $this->repo->find($request->request->get('id'));

        if (!$pacient->getConsultatii()->isEmpty() || !$pacient->getProgramari()->isEmpty()) {
            return $this->responseHelper->fail($this->translator->trans('Patient has consultations or appointments.'));
        }

        $this->repo->deletePacient($request->request->get('id'));

       return $this->responseHelper->success();
    }

    #[Route("/add_edit_pacient", name: "add_edit_pacient", methods: ["POST"])]
    public function salveazaPacient(Request $request, NomenclatoareService $service) : JsonResponse
    {
        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new Pacient())) {
            throw new AccessDeniedException();
        }

        $pacient = $this->pacientService->getPacientForRequest($request);
        $form = $this->pacientService->createPacientForm($pacient, $service);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->responseHelper
                ->fail($this->pacientService->buildFormValidationErrors($form->getErrors(true)));
        }

        $this->repo->savePacient($pacient, $this->getUser());

        return $this->responseHelper->success();
    }

    #[Route("get_pacient", name: "get_pacient", methods: ["GET"])]
    public function getPacient(Request $request, NomenclatoareService $service, EntityHelper $helper) : Response
    {
        $data = $this->repo->getPacient($request->query->get('id'));
        $pacient = $this->pacientService->getPacientForData($data);
        $form = $this->pacientService
            ->createPacientForm($pacient, $service, $data['varsta'] ?? '', $data['id'] ?? '');

        $servicii = $helper->getAllServices();
        $medici = $helper->getAllDoctors();
        $owners = $helper->getAllOwners();

        return $this->render('@templates/modals/add_edit_pacient_content.html.twig', [
            'form' => $form->createView(),
            'servicii' => $servicii,
            'medici' => $medici,
            'owners' => $owners
        ]);
    }

    #[Route("/get_preturi", name: "get_preturi", methods: ["GET"])]
    public function getPreturi(Request $request) : JsonResponse
    {
        $filter = [
            'value' => $request->query->get('filter'),
            'propertyFilters' => [],
        ];

        $preturi = $this->em->getRepository(Pret::class)->getAllPreturi($filter);
        $serviciiPacientInCabinet = $this->em->getRepository(Consultatie::class)->getServiciiPacient([
                'pacientId' => $request->query->get('pacientId'),
                'dataPrezentare' => $request->query->get('dataPrezentare'),
                'incasata' => self::NEINCASATA
            ]);

        $serviciiIds = array_column($serviciiPacientInCabinet, 'pretId');

        return $this->responseHelper->success([
            'preturi' => $preturi,
            'serviciiPacientInCabinet' => $serviciiIds,
        ]);
    }

    #[Route("/deschide_sterge_consultatii", name: "deschide_sterge_consultatii", methods: ["POST"])]
    public function deschideStergeConsultatii(Request $request, PushNotificationService $service) : JsonResponse
    {
        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new Consultatie())) {
            throw new AccessDeniedException();
        }

        $pacientId = $request->request->get('pacientId');
        $programareId = $request->request->get('programareId');
        $dataPrezentare = $request->request->get('dataPrezentare');
        $serviciiRequest = $request->request->all('serviciiPreturiIds');
        $serviciiPreturi = isset($serviciiRequest) ? $serviciiRequest : [];

        $ids = $this->em->getRepository(Consultatie::class)
            ->deschideStergeConsultatii($pacientId, $programareId, $serviciiPreturi, $dataPrezentare);

        $service->pushNotificationToMercure('deschide_sterge_consultatii');

        return $this->responseHelper->success([
            'consultatiiIds' => $ids
        ]);
    }

    #[Route("/get_servicii_pacient", name: "get_servicii_pacient", methods: ["GET"])]
    public function getServiciiPacient(Request $request) : JsonResponse
    {
        $filter = [
            'pacientId' => $request->query->get('pacient_id'),
            'inchisa' =>  $request->query->get('inchisa'),
            'incasata' =>  $request->query->get('incasata'),
            'dataPrezentare' =>  $request->query->get('dataPrezentare')
        ];

        $serviciiPacient = $this->em->getRepository(Consultatie::class)->getServiciiPacient($filter);

        return $this->responseHelper->success([
            'serviciiPacient' => $serviciiPacient
        ]);
    }

    #[Route("/incaseaza_consultatii", name: "incaseaza_consultatii", methods: ["POST"])]
    public function incaseazaConsultatii(Request $request) : JsonResponse
    {
        $consultatii = $request->request->all('consultatii');

        $this->em->getRepository(Consultatie::class)->incaseazaConsultatii($consultatii);

        return $this->responseHelper->success();
    }

    #[Route("/inchide_toate", name: "inchide_toate", methods: ["POST"])]
    public function inchideToateConsInvPacient(Request $request) : JsonResponse
    {
        $pacientId = $request->request->get('id');

        if (!$this->authorizationChecker->isGranted('CLOSE_ALL', new Consultatie())) {
            throw new AccessDeniedException();
        }

        $this->em->getRepository(Consultatie::class)->inchideToateConsInvPacient($pacientId);

        return $this->responseHelper->success();
    }

    #[Route("/verifica_unicitate_cnp", name: "verifica_unicitate_cnp", methods: ["POST"])]
    public function verificaUnicitateCnp(Request $request) : JsonResponse
    {
        $cnpRequest = $request->request->get('cnp');

        $cnp = $this->repo->findOneBy(['cnp' => $cnpRequest]);

        if ($cnp !== null) {
            throw new BadRequestHttpException($this->translator->trans("Exists") . " CNP / ID",
                null, 4009);
        }

        return $this->responseHelper->success();
    }

    #[Route("/get_pacienti_by_cnp", name: "get_pacienti_by_cnp", methods: ["GET"])]
    public function getPacientiByCnp(Request $request) : JsonResponse
    {
        $cnpRequest = $request->query->get('cnp');

        $pacienti = $this->repo->getPacientiByCnp($cnpRequest);

        return $this->responseHelper->success([
            'pacienti' => $pacienti
        ]);
    }
}
