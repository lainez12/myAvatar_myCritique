<?php

namespace App\Security\Voter;

use App\Entity\Critique;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

class CritiqueVoter extends Voter
{
    public const EDIT = 'CRITIQUE_EDIT';
    public const DELETE = 'CRITIQUE_DELETE';

    public function __construct(private Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE])
            && $subject instanceof Critique;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            return false;
        }

        /** @var Critique $critique */
        $critique = $subject;

        // Admin can always delete
        if ($this->security->isGranted('ROLE_ADMIN')) {
             return true;
        }

        switch ($attribute) {
            case self::EDIT:
            case self::DELETE:
                // Author can edit/delete their own
                return $user === $critique->getAuthor();
        }

        return false;
    }
}
