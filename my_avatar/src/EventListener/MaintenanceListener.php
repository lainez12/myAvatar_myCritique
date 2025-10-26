<?php

namespace App\EventListener;

use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\RouterInterface;

class MaintenanceListener
{
    private $maintenanceMode;
    private $router;

    public function __construct(bool $maintenanceMode, RouterInterface $router)
    {
        $this->maintenanceMode = $maintenanceMode;
        $this->router = $router;
    }

    public function onKernelRequest(RequestEvent $event)
    {
        $request = $event->getRequest();

        if ($this->maintenanceMode
            && $request->get('_route') !== 'maintenance'
            && !$request->isXmlHttpRequest()
        ) {
            $event->setResponse(new RedirectResponse($this->router->generate('maintenance')));
        }else if (!$this->maintenanceMode
            && $request->get('_route') === 'maintenance'){
            $event->setResponse(new RedirectResponse($this->router->generate('home')));

        }
    }
}