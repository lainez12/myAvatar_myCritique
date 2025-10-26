<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AvatarController extends AbstractController
{
    #[Route('/avatar/{hash}', name: 'avatar_show', methods: ['GET'])]
    public function show(string $hash, UserRepository $userRepository): Response
    {
        $defaultImagePath = $this->getParameter('kernel.project_dir') . '/assets/img/utilisateur/uploads/68f0c160ef8a9.png';

        $targetUser = $userRepository->findByPhotoHash($hash);

        if ($targetUser
            && $targetUser->getNomPhotoDeProfil()
            && !in_array('ROLE_HIDDEN', $targetUser->getRoles())
        ) {
            $imagePath = $this->getParameter('uploads_directory') . '/' . $targetUser->getNomPhotoDeProfil();

            if (file_exists($imagePath)) {
                return new BinaryFileResponse($imagePath);
            }
        }

        if (file_exists($defaultImagePath)) {
            return new BinaryFileResponse($defaultImagePath);
        }

        throw $this->createNotFoundException('Image non trouvée');
    }
}