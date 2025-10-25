<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Service\UserRoleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController extends AbstractController
{
    public function __construct(UserRoleService $userRoleService)
    {
        $this->userRoleService = $userRoleService;
    }

    #[Route('/admin', name: 'app_admin')]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$this->userRoleService->hasRole($userId, 'ROLE_ADMIN')) {
            $this->addFlash('danger', 'Accès refusé. Vous n\'avez pas les permissions nécessaires.');
            return $this->redirectToRoute('app_home');
        }

        $users = $userRepository->findAll();

        return $this->render('admin/index.html.twig', [
            'users' => $users,
        ]);
    }
}