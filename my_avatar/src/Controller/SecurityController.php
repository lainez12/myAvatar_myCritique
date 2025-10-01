<?php

namespace App\Controller;

use App\Form\LoginType;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(Request $request, UserRepository $userRepository): Response
    {
        $session = $request->getSession();

        // Redirige si l'utilisateur est déjà connecté
        if ($session->get('user_id')) {
            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(LoginType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $email = $data['email'];
            $password = $form->get('password')->getData();

            $user = $userRepository->findOneBy(['email' => $email]);

            if (!$user) {
                $this->addFlash('danger', 'Email ou mot de passe incorrect.');
            } else {
                // Vérifie le mot de passe haché SHA-256
                $hashed = hash('sha256', $password);
                if (hash_equals($user->getMdpHash(), $hashed)) {
                    // Authentification réussie -> stocke l'utilisateur en session
                    $session->set('user_id', $user->getId());
                    $session->set('user_email', $user->getEmail());

                    $this->addFlash('success', 'Connecté avec succès.');
                    return $this->redirectToRoute('app_home');
                } else {
                    $this->addFlash('danger', 'Email ou mot de passe incorrect.');
                }
            }
        }

        return $this->render('security/login.html.twig', [
            'loginForm' => $form->createView(),
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(Request $request): Response
    {
        $session = $request->getSession();
        $session->remove('user_id');
        $session->remove('user_email');
        $this->addFlash('success', 'Déconnecté avec succès.');

        return $this->redirectToRoute('app_login');
    }
}
