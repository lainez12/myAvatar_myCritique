<?php

namespace App\Controller;

use App\Form\LoginType;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityController extends AbstractController
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    #[Route('/login', name: 'app_login')]
    public function login(Request $request, UserRepository $userRepository): Response
    {
        $session = $request->getSession();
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

            if (!$user || !$this->passwordHasher->isPasswordValid($user, $password)) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'status' => 'error',
                        'message' => 'Email ou mot de passe incorrect.'
                    ]);
                }

                $this->addFlash('danger', 'Email ou mot de passe incorrect.');
            } else {
                $session->set('user_id', $user->getId());
                $session->set('user_email', $user->getEmail());

                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'status' => 'success',
                        'message' => 'Connecté avec succès.',
                        'redirect' => $this->generateUrl('app_home')
                    ]);
                }

                $this->addFlash('success', 'Connecté avec succès.');
                return $this->redirectToRoute('app_home');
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
