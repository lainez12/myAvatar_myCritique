<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserEditType;
use App\Form\UserType;
use App\Service\FlashMessageHelperInterface;
use App\Service\UtilisateurManagerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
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
        EntityManagerInterface      $entityManager,
        FlashMessageHelperInterface $flashMessageHelper
    ): Response
    {
        if ($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('home');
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
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur créé !');
            return $this->redirectToRoute('home');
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
            return $this->redirectToRoute('home');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername() ?? " ";

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }


    #[Route('/deconnexion', name: 'logout', methods: ['GET'])]
    public function logout(): void
    {
        // Symfony gère automatiquement la déconnexion PAS BESOIN D'Y TOUCHER
        throw new \LogicException('This should not be reached.');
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
            return $this->redirectToRoute('home');
        }

        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $isOwner = $currentUser->getId() === $userTarget->getId();

        if (!$isAdmin && !$isOwner) {
            $this->addFlash('danger', 'Accès refusé. Vous ne pouvez pas supprimer cet utilisateur.');
            return $this->redirectToRoute('admin');
        }

        $targetIsAdmin = in_array('ROLE_ADMIN', $userTarget->getRoles());

        if ($targetIsAdmin && !$isOwner) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer un autre administrateur.');
            return $this->redirectToRoute('admin');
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

        return $this->redirectToRoute('admin');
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

        return $this->redirectToRoute('home');
    }
    #[Route('/user/edit', name: 'user_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function edit(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        FlashMessageHelperInterface $flashMessageHelper,
        UtilisateurManagerInterface $utilisateurManager
    ): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $oldEmail = $user->getEmail();

        $form = $this->createForm(UserEditType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $currentPassword = $form->get('currentPassword')->getData();
            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $this->addFlash('danger', 'Le mot de passe actuel est incorrect.');
                return $this->redirectToRoute('user_edit');
            }

            $newPassword = $form->get('newPassword')->getData();
            if ($newPassword) {
                $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
                $user->setPassword($hashedPassword);
            }

            $photoFile = $form->get('photo')->getData();
            if ($photoFile) {
                if ($user->getNomPhotoDeProfil()) {
                    $oldPhotoPath = $this->getParameter('uploads_directory') . '/' . $user->getNomPhotoDeProfil();
                    if (file_exists($oldPhotoPath)) {
                        unlink($oldPhotoPath);
                    }
                }
                $utilisateurManager->sauvegarderPhotoProfil($user, $photoFile);
            }

            if ($oldEmail !== $user->getEmail() && $user->getNomPhotoDeProfil()) {
                $oldPhotoPath = $this->getParameter('uploads_directory') . '/' . $user->getNomPhotoDeProfil();

                $newHash = hash('sha256', strtolower(trim($user->getEmail())));
                $extension = pathinfo($user->getNomPhotoDeProfil(), PATHINFO_EXTENSION);
                $newPhotoName = $newHash . '.' . $extension;
                $newPhotoPath = $this->getParameter('uploads_directory') . '/' . $newPhotoName;

                if (file_exists($oldPhotoPath)) {
                    rename($oldPhotoPath, $newPhotoPath);
                }

                $user->setNomPhotoDeProfil($newPhotoName);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Votre profil a été modifié avec succès.');
            return $this->redirectToRoute('home');
        }

        if ($form->isSubmitted()) {
            $flashMessageHelper->addFormErrorsAsFlash($form);
        }

        return $this->render('user/edit.html.twig', [
            'form' => $form->createView(),
            'user' => $user
        ]);
    }

    #[Route('/user/photo/delete', name: 'photo_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function deletePhoto(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $submittedToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete-photo', $submittedToken)) {
            $this->addFlash('danger', 'Token de sécurité invalide.');
            return $this->redirectToRoute('user_edit');
        }

        if ($user->getNomPhotoDeProfil()) {
            $photoPath = $this->getParameter('uploads_directory') . '/' . $user->getNomPhotoDeProfil();

            if (file_exists($photoPath)) {
                unlink($photoPath);
            }

            $user->setNomPhotoDeProfil(null);
            $entityManager->flush();

            $this->addFlash('success', 'Votre photo de profil a été supprimée.');
        }

        return $this->redirectToRoute('user_edit');
    }
}
