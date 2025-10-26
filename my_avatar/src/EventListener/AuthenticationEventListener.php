<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class AuthenticationEventListener
{
    public function __construct(
        private RequestStack $requestStack,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    #[AsEventListener]
    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();

        if ($request->isXmlHttpRequest()) {
            $response = new JsonResponse([
                'status' => 'error',
                'message' => 'Nom utilisateur ou mot de passe incorrect.'
            ], 401);

            $event->setResponse($response);
            return;
        }

        $session = $this->requestStack->getSession();
        if ($session) {
            $session->getFlashBag()->add('danger', 'nom utilisateur ou mot de passe incorrect !');
        }
    }

    #[AsEventListener]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $request = $event->getRequest();

        if ($request->isXmlHttpRequest()) {
            $response = new JsonResponse([
                'status' => 'success',
                'message' => 'Connexion réussie !',
                'redirect' => $this->urlGenerator->generate('app_home')
            ]);

            $event->setResponse($response);
            return;
        }

        $session = $this->requestStack->getSession();
        if ($session) {
            $session->getFlashBag()->add('success', 'Connexion réussie !');
        }
    }

    #[AsEventListener]
    public function onLogout(LogoutEvent $event): void
    {
        $request = $event->getRequest();

        if ($request && $request->isXmlHttpRequest()) {
            $response = new JsonResponse([
                'status' => 'success',
                'message' => 'Déconnexion réussie !',
                'redirect' => $this->urlGenerator->generate('connexion')
            ]);

            $event->setResponse($response);
            return;
        }

        $session = $this->requestStack->getSession();
        if ($session) {
            $session->getFlashBag()->add('success', 'Déconnexion réussie !');
        }
    }
}