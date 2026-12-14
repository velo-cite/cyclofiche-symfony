<?php

namespace App\Controller;

use App\Repository\IssueRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page publique d'une cyclofiche (toutes les informations, sans les coordonnées du cycliste).
 */
final class IssuePageController extends AbstractController
{
    #[Route('/cyclofiche/{reference}', name: 'app_issue_page', requirements: ['reference' => 'F-\d{4}-\d{2}-\d{2,}'], methods: ['GET'])]
    public function __invoke(string $reference, IssueRepository $issueRepository): Response
    {
        $issue = $issueRepository->findOneBy(['reference' => $reference]);

        // Les fiches « carte de chaleur » (stationnement gênant) ne sont pas affichées individuellement
        if (null === $issue || $issue->getCategory()?->isHeatmap() || $issue->isAwaitingEmailConfirmation()) {
            throw $this->createNotFoundException('Cyclofiche introuvable.');
        }

        return $this->render('issue/show.html.twig', ['issue' => $issue]);
    }
}
