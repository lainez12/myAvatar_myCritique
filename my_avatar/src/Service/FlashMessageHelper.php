<?php

namespace App\Service;

use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class FlashMessageHelper implements FlashMessageHelperInterface
{

    public function __construct(private RequestStack $requestStack)
    {
    }

    public function addFormErrorsAsFlash(FormInterface $form): void
    {
        $flashBag = $this->requestStack->getSession()->getFlashBag();
        $errors = $form->getErrors(true);
        foreach ($errors as $error) {
            $flashBag->add('error', $error->getMessage());
        }
        //Ajouts des erreurs du formulaire comme messages flash de la catégorie "error".
    }
}