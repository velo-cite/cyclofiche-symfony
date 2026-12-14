<?php

namespace App\Controller;

use App\Repository\IssueRepository;
use App\Service\NearbyIssueFinder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Points anonymes des fiches à traitement différencié, pour la carte de chaleur.
 */
final class HeatmapController extends AbstractController
{
    /**
     * Page dédiée : carte de chaleur du stationnement gênant (absent de la carte de base).
     */
    #[Route('/stationnement-genant', name: 'app_heatmap_page', methods: ['GET'])]
    public function page(IssueRepository $issueRepository): Response
    {
        return $this->render('heatmap/index.html.twig', [
            'count' => count($issueRepository->findHeatmapLocations()),
        ]);
    }

    #[Route('/api/issues/heatmap', name: 'api_issue_heatmap', methods: ['GET'], priority: 10)]
    public function points(IssueRepository $issueRepository): JsonResponse
    {
        $points = [];
        foreach ($issueRepository->findHeatmapLocations() as $location) {
            if (null !== $point = NearbyIssueFinder::parse($location)) {
                $points[] = $point;
            }
        }

        return $this->json(['points' => $points]);
    }
}
