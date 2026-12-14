<?php

namespace App\Controller;

use App\Entity\Issue;
use App\Entity\IssueVote;
use App\Entity\User;
use App\Repository\IssueVoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Soutiens (« upvotes ») des cyclistes connectés aux cyclofiches des autres.
 */
final class IssueVoteController extends AbstractController
{
    public function __construct(
        private readonly IssueVoteRepository $voteRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/api/issues/{id}/votes', name: 'api_issue_vote', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function vote(Issue $issue, #[CurrentUser] User $user): JsonResponse
    {
        if ($issue->isOwnedBy($user)) {
            return $this->json(['error' => 'Vous ne pouvez pas soutenir votre propre cyclofiche.'], 422);
        }
        if (null !== $this->voteRepository->findOneBy(['issue' => $issue, 'user' => $user])) {
            return $this->json(['error' => 'Vous soutenez déjà cette cyclofiche.'], 409);
        }

        $this->entityManager->persist(new IssueVote($issue, $user));
        $this->entityManager->flush();

        return $this->json(['voteCount' => $issue->getVoteCount()], 201);
    }

    #[Route('/api/issues/{id}/votes', name: 'api_issue_unvote', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function unvote(Issue $issue, #[CurrentUser] User $user): JsonResponse
    {
        $vote = $this->voteRepository->findOneBy(['issue' => $issue, 'user' => $user]);
        if (null !== $vote) {
            $issue->getVotes()->removeElement($vote);
            $this->entityManager->remove($vote);
            $this->entityManager->flush();
        }

        return $this->json(['voteCount' => $issue->getVoteCount()]);
    }

    #[Route('/api/me/votes', name: 'api_my_votes', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function myVotes(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(['issueIds' => $this->voteRepository->findIssueIdsVotedBy($user)]);
    }
}
