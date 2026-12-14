<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PrivacyController extends AbstractController
{
    #[Route('/confidentialite', name: 'app_privacy', methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('privacy.html.twig');
    }
}
