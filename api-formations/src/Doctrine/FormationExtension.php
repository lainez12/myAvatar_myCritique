<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Formation;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

class FormationExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function __construct(private Security $security)
    {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, Operation $operation = null, array $context = []): void
    {
        $this->addWhere($queryBuilder, $resourceClass);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, Operation $operation = null, array $context = []): void
    {
        $this->addWhere($queryBuilder, $resourceClass);
    }

    private function addWhere(QueryBuilder $queryBuilder, string $resourceClass): void
    {
        if (Formation::class !== $resourceClass) {
            return;
        }

        if ($this->security->isGranted('ROLE_ADMIN')) {
            return;
        }

        // Users can see PENDING if necessary? No, usually only Published.
        // User who created it can see it? "Les utilisateurs basiques peuvent aussi créer des objets... validées par un administrateur avant d’être accessibles publiquement."
        // Implies author might see it?
        // For simplicity: Non-admins only see PUBLISHED.
        // If we want author to see, we need check: OR author = user.

        $rootAlias = $queryBuilder->getRootAliases()[0];
        
        $user = $this->security->getUser();
        
        if ($user) {
             // Published OR Author is current user
             $queryBuilder->andWhere(sprintf('%s.status = :published OR %s.author = :user', $rootAlias, $rootAlias))
                ->setParameter('published', 'PUBLISHED')
                ->setParameter('user', $user);
        } else {
             // Anonymous: Only published
             $queryBuilder->andWhere(sprintf('%s.status = :published', $rootAlias))
                ->setParameter('published', 'PUBLISHED');
        }
    }
}
