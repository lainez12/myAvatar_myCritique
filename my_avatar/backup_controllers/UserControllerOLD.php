<?php

namespace App\Controller\backup;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Service\UserRoleServiceOLD;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class UserControllerOLD extends AbstractController
{
    #[Route('/user/new', name: 'user_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = new User();
        $form = $this->createForm(UserType::class, $user);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Vérifier si l'email existe déjà
            $existingUser = $em->getRepository(User::class)->findOneBy(['email' => $user->getEmail()]);
            if ($existingUser) {
                $this->addFlash('danger', 'Cet email est déjà utilisé.');
                return $this->redirectToRoute('user_new'); // ← indispensable
            }

        else {
                // Hachage du mot de passe
                $hashedPassword = $passwordHasher->hashPassword($user, $user->getPassword());
                $user->setPassword($hashedPassword);

                // Gestion de l'image de profil
                $imageFile = $form->get('nom_photo_de_profil')->getData();
                if ($imageFile) {
                    $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $newFilename = uniqid() . '.' . $imageFile->guessExtension();

                    try {
                        $imageFile->move(
                            $this->getParameter('uploads_directory'), // définir dans services.yaml
                            $newFilename
                        );
                        $user->setNomPhotoDeProfil($newFilename);
                    } catch (FileException $e) {
                        $this->addFlash('danger', 'Erreur lors de l\'upload de la photo de profil.');
                    }
                }

                // Persister et flush
                $em->persist($user);
                $em->flush();

                $this->addFlash('success', 'Utilisateur créé !');
                return $this->redirectToRoute('app_home');
            }
        }

        return $this->render('user/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/user/delete/{id}', name: 'user_delete', methods: ['POST'])]
    public function delete(Request $request, User $userTarget, EntityManagerInterface $entityManager, UserRepository $userRepository, UserRoleServiceOLD $userRoleService): Response
    {
        $session = $request->getSession();
        $userID = $session->get('user_id');
        $user = $userRepository->find($userID);
        if (
            !$user ||
            (
                !$userRoleService->hasRole($userID, "ROLE_ADMIN") &&
                $user->getId() !== $userTarget->getId()
            )
        ) {
            $this->addFlash('danger', 'Accès refusé. Vous ne pouvez pas supprimer cet utilisateur.');
            return $this->redirectToRoute('app_admin');
        }


        if ($userRoleService->hasRole($userTarget->getId(), 'ROLE_ADMIN')) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer un administrateur.');
            return $this->redirectToRoute('app_admin');
        }

        $entityManager->remove($userTarget);
        $entityManager->flush();

        $this->addFlash('success', 'Utilisateur supprimé avec succès.');

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/toggle-hidden', name: 'toggle_hidden')]
    public function toggleHidden(Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            $this->addFlash('danger', 'Vous devez être connecté.');
            return $this->redirectToRoute('app_login');
        }

        $user = $userRepository->find($userId);
        if (!$user) {
            $this->addFlash('danger', 'Utilisateur non trouvé.');
            return $this->redirectToRoute('app_home');
        }

        $roles = $user->getRoles();

        if (in_array('ROLE_HIDDEN', $roles)) {
            // Retirer le rôle
            $roles = array_diff($roles, ['ROLE_HIDDEN']);
            $this->addFlash('success', 'Vous êtes maintenant en mode public.');
        } else {
            // Ajouter le rôle
            $roles[] = 'ROLE_HIDDEN';
            $this->addFlash('success', 'Vous êtes maintenant en mode privé.');
        }

        $user->setRoles($roles);
        $entityManager->flush();

        return $this->redirectToRoute('app_home');
    }
}
