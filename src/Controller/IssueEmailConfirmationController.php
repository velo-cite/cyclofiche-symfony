<?php

namespace App\Controller;

use App\Repository\IssueRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Lien reçu par email après un signalement sans compte : la fiche passe « en attente de traitement »
 * et les notifications habituelles partent (cycliste, modérateurs, Slack).
 */
final class IssueEmailConfirmationController extends AbstractController
{
    #[Route('/signalement/confirmer/{token}', name: 'app_issue_confirm_email', requirements: ['token' => '[a-f0-9]{48}'], methods: ['GET'])]
    public function __invoke(string $token, IssueRepository $issueRepository, WorkflowInterface $cycloficheStateMachine, EntityManagerInterface $entityManager): Response
    {
        $issue = $issueRepository->findOneBy(['emailConfirmationToken' => $token]);
        if (null === $issue) {
            throw $this->createNotFoundException('Ce lien de confirmation n\'est pas valide ou a expiré.');
        }

        $alreadyConfirmed = !$issue->isAwaitingEmailConfirmation();
        if (!$alreadyConfirmed) {
            $cycloficheStateMachine->apply($issue, 'to_check');
            $entityManager->flush();
        }

        return $this->render('issue/email_confirmed.html.twig', [
            'issue' => $issue,
            'alreadyConfirmed' => $alreadyConfirmed,
        ]);
    }
}
