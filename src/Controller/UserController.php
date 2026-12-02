<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\LoginFormAuthenticator;
use App\Services\AdminService;
use App\Services\ResponseHelper;
use App\Validator\UserConstraints;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/user', name: 'users_')]
class UserController extends AbstractController
{
    const VIEW = 'VIEW';
    const ADD = 'ADD';
    const EDIT = 'EDIT';
    const DELETE = 'DELETE';

    public function __construct(
        private UserRepository $repo,
        private AdminService $adminService,
        private ValidatorInterface $validator,
        private UserConstraints $userConstraint,
        private AuthorizationCheckerInterface $authorizationChecker,
        private ResponseHelper $responseHelper,
    ) {}

    #[Route("", name: "user", methods: ["GET"])]
    public function utilizatori(): Response
    {
        if (!$this->authorizationChecker->isGranted(self::VIEW, new User())) {
            throw new AccessDeniedException();
        }

        return $this->render('utilizatori.html.twig');
    }

    #[Route("/list", name: "list", methods: ["GET"])]
    public function list(Request $request) : JsonResponse
    {
        if (!$this->authorizationChecker->isGranted(self::VIEW, new User())) {
            throw new AccessDeniedException();
        }

        $filter = array_merge(
            $request->query->all('search'),
            [
                'sort' => ($request->query->all('order'))[0] ?? null,
                'loggedUserId' => $this->getUser()->getId(),
            ]
        );

        $utilizatori = $this->repo->getAllUsers($filter);

        return $this->responseHelper->success([
            'data' => $utilizatori['utilizatori'],
            'recordsTotal' => intval($utilizatori['total']),
            'recordsFiltered' => intval($utilizatori['total'])
        ]);
    }

    #[Route("/sterge", name: "sterge", methods: ["POST"])]
    public function sterge(#[MapEntity] User $user) : JsonResponse
    {
        if (!$this->authorizationChecker->isGranted(self::DELETE, new User())) {
            throw new AccessDeniedException();
        }

        $this->repo->deleteUser($user);

        return $this->responseHelper->success();
    }

    #[Route("/add_edit_user", name: "add_edit_user", methods: ["POST"])]
    public function salveazaUtilizator(
        Request $request,
        UserAuthenticatorInterface $uai,
        LoginFormAuthenticator $lfa) : JsonResponse
    {
        parse_str($request->request->get('form'), $formData);

        $attribute = self::ADD;
        $subject = new User();

        if ($formData['editUserId']) {
            $attribute = self::EDIT;
            $subject = $this->repo->findOneBy(['id' => $formData['editUserId']]);
            $formData['role_name'] = $subject->getRole()->getDenumire();
        }

        if (!$this->authorizationChecker->isGranted($attribute, $subject)) {
            throw new AccessDeniedException();
        }

        $errors = $this->validator->validate($formData, $this->userConstraint);

        if (count($errors)) {
            $messages = $this->adminService->buildValidationErrors($errors);

            return $this->responseHelper->fail($messages);
        }

        $user = $this->repo->saveUser($formData);

        if ($formData['editUserId'] === $formData['loggedUserId']) {
            $uai->authenticateUser($user, $lfa, $request);
        }

        return $this->responseHelper->success();
    }

    #[Route("/get_user", name: "get_user", methods: ["GET"])]
    public function getUtilizator(Request $request) : JsonResponse
    {
        $userData = $this->repo->getUser($request->query->get('id'));

        return $this->responseHelper->success([
            'userData' => $userData
        ]);
    }
}
