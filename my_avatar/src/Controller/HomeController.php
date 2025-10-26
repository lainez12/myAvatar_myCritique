<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        $user = $this->getUser();

        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $isHidden = in_array('ROLE_HIDDEN', $user->getRoles());

        return $this->render('home/index.html.twig', [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'isHidden' => $isHidden,
        ]);
    }
}