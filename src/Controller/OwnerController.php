<?php

namespace App\Controller;

use App\Entity\Owner;
use App\Repository\ConsultatieRepository;
use App\Repository\OwnerRepository;
use App\Services\AdminService;
use App\Services\FilterBuilder;
use App\Services\ResponseHelper;
use App\Validator\FirmeConstraints;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class OwnerController extends AbstractController
{
    public function __construct(
        private OwnerRepository $repo,
        private ValidatorInterface $validator,
        private FirmeConstraints $constraint,
        private AdminService $adminService,
        private AuthorizationCheckerInterface $authorizationChecker,
        private FilterBuilder $filterBuilder,
        private ResponseHelper $responseHelper,
    ) {}

    #[Route('/owners', name: 'owners', methods: ['GET'])]
    public function owners()
    {
        if (!$this->authorizationChecker->isGranted('VIEW', new Owner())) {
            throw new AccessDeniedException();
        }

        return $this->render('@templates/owners.html.twig');
    }

    #[Route('/list', name: 'list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $filter = $this->filterBuilder->buildFilter($request);

        $owners = $this->repo->getAllOwners($filter);

        return $this->responseHelper->success([
            'data' => $owners['owners'],
            'recordsTotal' => intval($owners['total']),
            'recordsFiltered' => intval($owners['total']),
        ]);
    }

    #[Route('add_edit_owner', name: 'add_edit_owner', methods: ['POST'])]
    public function salveazaOwner(Request $request): Response
    {
        if (!$this->authorizationChecker->isGranted('ADD_EDIT', new Owner())) {
            throw new AccessDeniedException();
        }

        parse_str($request->request->get('form'), $formData);

        $errors = $this->validator->validate($formData, $this->constraint);

        if (count($errors)) {
            $messages = $this->adminService->buildValidationErrors($errors);

            return $this->responseHelper->fail($messages);
        }

        $this->repo->saveOwner($formData);

        return $this->responseHelper->success();
    }

    #[Route('get_owner', name: 'get_owner', methods: ['GET'])]
    public function getOwner(Request $request): Response
    {
        if (!$this->authorizationChecker->isGranted('VIEW', new Owner())) {
            throw new AccessDeniedException();
        }

        $data = $this->repo->getOwner($request->query->get('id'));

        return $this->render('@templates/firme/owner_content.html.twig', [
            'data' => $data,
        ]);
    }

    #[Route('/sterge_owner', name: 'sterge_owner', methods: ['POST'])]
    public function sterge(Request $request, ConsultatieRepository $repository): Response
    {
        if (!$this->authorizationChecker->isGranted('DELETE', new Owner())) {
            throw new AccessDeniedException();
        }

        $id = $request->request->get('id');

        if ($repository->ownerAreConsultatiiDeschise($id)) {
            return $this->responseHelper->fail('Owner has open consultations');
        }

        $this->repo->deleteOwner($id);

        return $this->responseHelper->success();
    }
}
