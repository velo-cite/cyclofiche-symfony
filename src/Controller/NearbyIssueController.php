<?php

namespace App\Controller;

use App\Model\Issue\IssueStatut;
use App\Service\NearbyIssueFinder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Cyclofiches encore ouvertes autour d'un point : proposées au cycliste avant l'envoi pour éviter les doublons.
 */
final class NearbyIssueController extends AbstractController
{
    public const RADIUS_METERS = 100;

    #[Route('/api/issues/nearby', name: 'api_issue_nearby', methods: ['GET'], priority: 10)]
    public function __invoke(Request $request, NearbyIssueFinder $finder): JsonResponse
    {
        $location = $request->query->getString('location');
        if (null === NearbyIssueFinder::parse($location)) {
            return $this->json(['error' => 'Paramètre location attendu : "latitude,longitude".'], 400);
        }

        $results = [];
        foreach ($finder->findNear($location, self::RADIUS_METERS, limit: 50) as ['issue' => $issue, 'distance' => $distance]) {
            if ((IssueStatut::tryFrom((string) $issue->getState())?->isFinal() ?? false) || $issue->getCategory()?->isHeatmap()) {
                continue;
            }
            $results[] = [
                'id' => $issue->getId(),
                'reference' => $issue->getReference(),
                'title' => $issue->getTitle(),
                'description' => $issue->getDescription(),
                'category' => $issue->getCategory()?->getLibelle(),
                'stateLabel' => $issue->getStateLabel(),
                'voteCount' => $issue->getVoteCount(),
                'distance' => $distance,
            ];
            if (count($results) >= 5) {
                break;
            }
        }

        return $this->json($results);
    }
}
