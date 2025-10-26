<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;

class UserRoleServiceOLD
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function hasRole(int $userId, string $role): bool
    {
        $user = $this->userRepository->find($userId);
        if (!$user) {
            return false;
        }
        return in_array($role, $user->getRoles());
    }
}
