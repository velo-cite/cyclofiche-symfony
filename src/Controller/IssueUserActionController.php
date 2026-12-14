<?php

namespace App\Controller;

use App\Entity\FieldReport;
use App\Entity\Issue;
use App\Entity\User;
use App\Notification\IssueNotifier;
use App\Repository\FieldReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Actions des cyclistes connectés sur une cyclofiche existante.
 */
final class IssueUserActionController extends AbstractController
{
    /**
     * Le cycliste auteur de la fiche indique que le problème est résolu.
     */
    #[Route('/api/issues/{id}/resolve', name: 'api_issue_resolve_by_reporter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function resolve(Request $request, Issue $issue, #[CurrentUser] User $user, WorkflowInterface $cycloficheStateMachine, EntityManagerInterface $entityManager): JsonResponse
    {
        if (!$issue->isOwnedBy($user)) {
            return $this->json(['error' => 'Seul l\'auteur de la cyclofiche peut la déclarer résolue.'], 403);
        }
        if (!$cycloficheStateMachine->can($issue, 'resolve_by_reporter')) {
            return $this->json(['error' => 'Cette cyclofiche est déjà clôturée.'], 422);
        }

        $comment = trim((string) ($request->toArray()['comment'] ?? ''));
        $cycloficheStateMachine->apply($issue, 'resolve_by_reporter', [
            'comment' => 'Résolu, constaté par l\'auteur de la cyclofiche.'.('' !== $comment ? "\n".$comment : ''),
        ]);
        $entityManager->flush();

        return $this->json(['state' => $issue->getState(), 'stateLabel' => $issue->getStateLabel()]);
    }

    /**
     * Un autre cycliste signale que le traitement a été effectué (observation de terrain).
     */
    #[Route('/api/issues/{id}/field-reports', name: 'api_issue_field_report', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function fieldReport(Request $request, Issue $issue, #[CurrentUser] User $user, FieldReportRepository $fieldReportRepository, EntityManagerInterface $entityManager, IssueNotifier $notifier): JsonResponse
    {
        if (null !== $fieldReportRepository->findOneBy(['issue' => $issue, 'user' => $user])) {
            return $this->json(['error' => 'Vous avez déjà signalé le traitement de cette cyclofiche.'], 409);
        }

        $comment = trim((string) ($request->toArray()['comment'] ?? ''));
        $report = new FieldReport($issue, $user, '' !== $comment ? mb_substr($comment, 0, 2000) : null);
        $entityManager->persist($report);
        $entityManager->flush();

        $notifier->onFieldReport($report);

        return $this->json(['fieldReportCount' => $issue->getFieldReportCount()], 201);
    }
}
