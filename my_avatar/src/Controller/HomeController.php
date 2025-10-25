<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Service\UserRoleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    public function __construct(UserRoleService $userRoleService)
    {
        $this->userRoleService = $userRoleService;
    }
    #[Route('/', name: 'app_home')]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            return $this->redirectToRoute('app_login');
        }

        $isAdmin = $this->userRoleService->hasRole($userId, 'ROLE_ADMIN');
        $isHidden = $this->userRoleService->hasRole($userId, 'ROLE_HIDDEN');

        $user = $userRepository->find($userId);

        return $this->render('home/index.html.twig', [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'isHidden' => $isHidden,
        ]);
    }
}
