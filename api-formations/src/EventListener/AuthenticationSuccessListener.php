<?php

namespace App\EventListener;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

class AuthenticationSuccessListener
{
    public function __construct(
        private JWTTokenManagerInterface $jwtManager
    ) {
    }

    #[AsEventListener('lexik_jwt_authentication.on_authentication_success')]
    public function onAuthenticationSuccessResponse(AuthenticationSuccessEvent $event): void
    {
        $data = $event->getData();
        $user = $event->getUser();

        if (!$user instanceof User) {
            return;
        }

        $data['id'] = $user->getId();
        $data['email'] = $user->getEmail();
        $data['username'] = $user->getUsername();
        $data['roles'] = $user->getRoles();

        if (array_key_exists('token', $data)) {
             // Decode JWT to get expiration
            $jwt = $this->jwtManager->parse($data['token']);
            if (isset($jwt['exp'])) {
                $data['token_exp'] = $jwt['exp'];
            }
        }
        
        $event->setData($data);
    }
}
