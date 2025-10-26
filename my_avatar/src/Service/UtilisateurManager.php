<?php
namespace App\Service;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UtilisateurManager implements UtilisateurManagerInterface
{

    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%uploads_directory%')] private string $dossier_photo_profil,
    ) {
    }

    private function chiffrerMotDePasse(User $utilisateur, ?string $plainPassword) : void {
        $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $plainPassword));
    }

    private function sauvegarderPhotoProfil(User $utilisateur, ?UploadedFile $fichierPhotoProfil) : void {
        if($fichierPhotoProfil != null) {
            $fileName =  hash("SHA256",strtolower(trim($utilisateur->getEmail()))) . '.' . $fichierPhotoProfil->guessExtension();
            try {


                $fichierPhotoProfil->move($this->dossier_photo_profil, $fileName);
                $utilisateur->setNomPhotoDeProfil($fileName);
            }
            catch (FileException $fileException){

            }
        }
    }
    public function processNewUtilisateur(User $utilisateur, ?string $plainPassword, ?UploadedFile $fichierPhotoProfil) : void {

        $this->chiffrerMotDePasse($utilisateur, $plainPassword);
        $this->sauvegarderPhotoProfil($utilisateur, $fichierPhotoProfil);
    }

}