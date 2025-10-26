<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Service\FlashMessageHelperInterface;
use App\Service\UtilisateurManagerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class UserController extends AbstractController
{
    #[Route('/user/new', name: 'user_new', methods: ["GET", "POST"])]
    public function new(
        Request                     $request,
        UtilisateurManagerInterface $utilisateurManager,
        EntityManagerInterface      $em,
        FlashMessageHelperInterface $flashMessageHelper

    ): Response
    {
        if ($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_home');
        }
        $user = new User();
        $form = $this->createForm(UserType::class, $user, [
            'method' => 'POST',
            'action' => $this->generateUrl('user_new')
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $plainPassword = $form->get('password')->getData();
            $fichierPhotoProfil = $form->get('nom_photo_de_profil')->getData();

            $utilisateurManager->processNewUtilisateur($user, $plainPassword, $fichierPhotoProfil);
            $user->setRoles(['ROLE_USER']);

            // Persister et flush
            $em->persist($user);
            $em->flush();

            $this->addFlash('success', 'Utilisateur créé !');
            return $this->redirectToRoute('app_home');
        } else {
            $flashMessageHelper->addFormErrorsAsFlash($form);

        }


        return $this->render('user/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }


    #[Route('/connexion', name: 'connexion', methods: ['GET', 'POST'])]
    public function connexion(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_home');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername() ?? " ";

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }


    #[Route('/deconnexion', name: 'app_logout', methods: ['GET'])]
    public function logout(): void
    {
        // Symfony gère automatiquement la déconnexion PAS BESOIN D'Y TOUCHER
    }


    #[Route('/user/delete/{id}', name: 'user_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        User $userTarget,
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage,
        Request $request
    ): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $submittedToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete' . $userTarget->getId(), $submittedToken)) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('app_home');
        }

        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $isOwner = $currentUser->getId() === $userTarget->getId();

        if (!$isAdmin && !$isOwner) {
            $this->addFlash('danger', 'Accès refusé. Vous ne pouvez pas supprimer cet utilisateur.');
            return $this->redirectToRoute('app_admin');
        }

        $targetIsAdmin = in_array('ROLE_ADMIN', $userTarget->getRoles());

        if ($targetIsAdmin && !$isOwner) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer un autre administrateur.');
            return $this->redirectToRoute('app_admin');
        }
        $photoPath = $userTarget->getNomPhotoDeProfil();
        if ($photoPath) {
            $uploadDir = $this->getParameter('uploads_directory');
            $fullPath = $uploadDir . '/' . $photoPath;

            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }
        if ($isOwner) {
            $tokenStorage->setToken(null);
            $request->getSession()->invalidate();
        }


        $entityManager->remove($userTarget);
        $entityManager->flush();

        $this->addFlash('success', 'Utilisateur supprimé avec succès.');

        if ($isOwner) {
            return $this->redirectToRoute('connexion');
        }

        return $this->redirectToRoute('app_admin');
    }


    #[Route('/toggle-hidden', name: 'toggle_hidden', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function toggleHidden(
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage
    ): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $roles = $user->getRoles();

        if (in_array('ROLE_HIDDEN', $roles)) {
            $roles = array_values(array_diff($roles, ['ROLE_HIDDEN']));
            $this->addFlash('success', 'Vous êtes maintenant en mode public.');
        } else {
            $roles[] = 'ROLE_HIDDEN';
            $this->addFlash('success', 'Vous êtes maintenant en mode privé.');
        }

        $user->setRoles($roles);
        $entityManager->flush();

        $token = new UsernamePasswordToken(//obliation car si non diff entre bd et token
            $user,
            'main',
            $user->getRoles()
        );
        $tokenStorage->setToken($token);

        return $this->redirectToRoute('app_home');
    }
}
