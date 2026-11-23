<?php

namespace App\Controller;

use App\Entity\Programare;
use App\Form\PatientCancelAppointmentFormType;
use App\Message\SendAppointmentEmail;
use App\Repository\ProgramareRepository;
use App\Services\AdminService;
use App\Services\EntityHelper;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\ProgramareConstraints;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProgramareController extends AbstractController
{
    const ROL_MEDIC = 'ROLE_Medic';
    const ROL_PSIHOLOG = 'ROLE_Psiholog';

    public function __construct(
        private EntityHelper $helper,
        private TranslatorInterface $translator,
        private ValidatorInterface $validator,
        private ProgramareConstraints $programareConstraints,
        private AdminService $adminService,
        private AuthorizationCheckerInterface $authorizationChecker,
        private FilterBuilder $filterBuilder,
        private ResponseHelper $responseHelper,
        private ProgramareRepository $repo
    ) {}

    #[Route("/programari", name: "programari")]
    public function programari(): Response
    {
        $medici = $this->helper->getAllDoctors();

        $medicLogat = $this->getUser();

        return $this->render('@templates/programari.html.twig', [
            'medici' => $medici,
            'medicLogat' =>  in_array($medicLogat->getRole()->getDenumire(), [self::ROL_MEDIC, self::ROL_PSIHOLOG])
                ? " - " . $medicLogat->getNume() . " " . $medicLogat->getPrenume()
                : ""
        ]);
    }

    #[Route("/programari/list_programari", name: "list_programari", methods: ["GET"])]
    public function list(Request $request) : JsonResponse
    {
        $propFilter = [
            0 => ['preturi' => ['sters' => false]],
            1 => ['medic' => ['sters' => false]]
        ];

        $loggedUser = $this->getUser();

        if (in_array($loggedUser->getRole()->getDenumire(), [self::ROL_MEDIC, self::ROL_PSIHOLOG])) {
            $propFilter[] = ['preturi' => ['medic' => $loggedUser->getId()]];
        }

        $filter = $this->filterBuilder->buildFilter($request, $propFilter);

        $programari = $this->repo->getAllProgramari($filter);

        return $this->responseHelper->success([
            'data' => $programari['programari'],
            'recordsTotal' => intval($programari['total']),
            'recordsFiltered' => intval($programari['total']),
        ]);
    }

    #[Route("/programari/add_edit_programare", name: "add_edit_programare", methods: ["POST"])]
    public function adaugaProgramare(Request $request, MessageBusInterface $messageBus): JsonResponse
    {
        parse_str($request->request->get('form'), $formData);

        $attribute = 'ADD';
        $subject = new Programare();

        if ($formData['programare_id']) {
            $attribute = 'EDIT';
            $subject = $this->repo->findOneBy(['id' => $formData['programare_id']]);
        }

        if (!$this->authorizationChecker->isGranted($attribute, $subject)) {
            throw new AccessDeniedException();
        }

        $errors = $this->validator->validate($formData, $this->programareConstraints);

        if (count($errors)) {
            $messages = $this->adminService->buildValidationErrors($errors);

            return $this->responseHelper->fail($messages);
        }

        $id = $this->repo->saveProgramare($formData, $this->getUser());

        $messageBus->dispatch(
            new SendAppointmentEmail($id)
        );

        return $this->responseHelper->success();
    }

    #[Route("/programari/get_programare", name: "get_programare", methods: ["GET"])]
    public function getProgramare(Request $request) : JsonResponse
    {
        $data = $this->repo->getProgramare($request->query->get('id'));

        return $this->responseHelper->success([
            'programareData' => $data
        ]);
    }

    #[Route("/programari/anuleaza_programare", name: "anuleaza_programare", methods: ["POST"])]
    public function anuleazaProgramare(Request $request) : JsonResponse
    {
        $subject = $this->repo->findOneBy(['id' => $request->request->get('id')]);

        if (!$this->authorizationChecker->isGranted('CANCEL', $subject)) {
            throw new AccessDeniedException();
        }

        $this->repo->cancelProgramare($request->request->get('id'));

        return $this->responseHelper->success();
    }

    #[Route("/programari/pacient_anuleaza_programare", name: "pacient_anuleaza_programare", methods: ["GET", "POST"])]
    public function pacientAnuleazaProgramare(Request $request) : Response
    {
        $form = $this->createForm(PatientCancelAppointmentFormType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            $programareId = $request->query->get('programareId');
            $programare = $this->repo->findOneBy(['id' => $programareId]);
        }
        
        if ($form->isSubmitted()) {
            $formData = $request->request->all()['patient_cancel_appointment_form'];

            if (!$this->isCsrfTokenValid('patient_cancel_appointment_form', $formData['_token'])) {
                $this->addFlash('danger', $this->translator->trans('Invalid token'));

                return $this->redirect($request->headers->get('referer'));
            }

            $this->repo->cancelProgramare($request->request->get('programareId'));

            $this->addFlash('success', $this->translator->trans('Appointment cancelled'));

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->render('@templates/request/cancel_programare.html.twig', [
            'data' => $programare->getData()->format('d-m-Y'),
            'ora' => $programare->getOra()->format('H:i'),
            'programareId' => $programareId,
            'form' => $form->createView(),
        ]);
    }

    #[Route("/programari/check_availability", name: "check_availability", methods: ["GET"])]
    public function verificaDisponibilitate(Request $request) : JsonResponse
    {
        parse_str($request->query->get('form'), $formData);

        $free = $this->repo->checkAvailability($formData);

        if (!$free) {
            throw new \Exception($this->translator->trans("Unavailable time for doctor"), 4001);
        }

        return $this->responseHelper->success();
    }

    #[Route("/programari/trimite_email_programare", name: "trimite_email_programare", methods: ["POST"])]
    public function trimiteEmailProgramare(Request $request, MessageBusInterface $messageBus): JsonResponse
    {
        $programareId = $request->request->get('id');

        $messageBus->dispatch(
            new SendAppointmentEmail($programareId)
        );

        return $this->responseHelper->success([], 'Email sent');
    }
}