<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function index(UserRepository $userRepository): Response
    {
        $users = $userRepository->findAll();
        $user = $this->getUser();

        if (!$user || !in_array('ADMIN', $user->getRoles(), true)) {
            $this->addFlash('danger', 'Accès refusé. Vous devez être administrateur pour accéder à cette page.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('admin/index.html.twig', [
            'users' => $users,
        ]);
    }
}