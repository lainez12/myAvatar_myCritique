<?php

namespace App\Security\Voter;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

class UserVoter extends Voter
{
    public const EDIT = 'USER_EDIT';
    public const DELETE = 'USER_DELETE';

    public function __construct(private Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE])
            && $subject instanceof User;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            return false;
        }

        /** @var User $subjectUser */
        $subjectUser = $subject;

        // Self can edit/delete self
        if ($user === $subjectUser) {
            return true;
        }

        if ($this->security->isGranted('ROLE_ADMIN')) {
            // Admin can delete any account EXCEPT another admin
            if ($attribute === self::DELETE) {
                if (in_array('ROLE_ADMIN', $subjectUser->getRoles())) {
                    return false; 
                }
                return true;
            }
            // Admin can edit any user? Prompt doesn't explicitly say, but usually yes.
            // "Les utilisateurs... s’inscrire... modifier les informations de leurs comptes"
            // "Les administrateurs peuvent supprimer n’importe quel compte..."
            // Let's allow Admin to edit too.
            return true;
        }

        return false;
    }
}
