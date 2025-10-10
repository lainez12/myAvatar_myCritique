<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        // Si l'utilisateur n'est pas connecté, redirige vers la page login
        if (!$userId) {
            return $this->redirectToRoute('app_login');
        }

        // Récupérer l'utilisateur depuis la base
        $user = $userRepository->find($userId);

        return $this->render('home/index.html.twig', [
            'user' => $user,
        ]);
    }
}
