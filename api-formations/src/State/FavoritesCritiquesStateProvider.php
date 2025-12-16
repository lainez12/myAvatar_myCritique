<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Doctrine\Common\Collections\ArrayCollection;

class FavoritesCritiquesStateProvider implements ProviderInterface
{
    public function __construct(
        private Security $security
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return [];
        }
        
        $favorites = $user->getFavorites();
        $critiques = new ArrayCollection();
        
        foreach ($favorites as $formation) {
            foreach ($formation->getCritiques() as $critique) {
                if (!$critiques->contains($critique)) {
                    $critiques->add($critique);
                }
            }
        }
        
        return $critiques;
    }
}
