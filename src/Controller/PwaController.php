<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Application installable (PWA) : manifeste et service worker servis à la racine du site.
 */
final class PwaController extends AbstractController
{
    public const THEME_COLOR = '#00aeef';

    #[Route('/manifest.json', name: 'app_pwa_manifest', methods: ['GET'])]
    public function manifest(): JsonResponse
    {
        $response = new JsonResponse([
            'name' => 'Cyclofiche - Vélo-Cité',
            'short_name' => 'Cyclofiche',
            'description' => 'Signalez les problèmes rencontrés à vélo dans la métropole bordelaise.',
            'lang' => 'fr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => self::THEME_COLOR,
            'theme_color' => self::THEME_COLOR,
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ]);
        $response->headers->set('Content-Type', 'application/manifest+json');
        $response->setPublic()->setMaxAge(3600);

        return $response;
    }

    #[Route('/sw.js', name: 'app_pwa_service_worker', methods: ['GET'])]
    public function serviceWorker(): Response
    {
        $response = $this->render('pwa/sw.js.twig');
        $response->headers->set('Content-Type', 'text/javascript; charset=UTF-8');
        $response->headers->set('Service-Worker-Allowed', '/');
        $response->headers->set('Cache-Control', 'no-cache');

        return $response;
    }
}
