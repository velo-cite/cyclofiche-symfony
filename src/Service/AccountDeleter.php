<?php

namespace App\Service;

use App\Entity\RefreshToken;
use App\Entity\ResetPasswordRequest;
use App\Entity\User;
use App\Repository\IssueRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Suppression d'un compte cycliste (RGPD).
 *
 * - les fiches (créées avec le compte ou avec son adresse email) sont conservées mais anonymisées ;
 * - les soutiens et observations de terrain sont supprimés (cascade en base) ;
 * - demandes de mot de passe et jetons de connexion sont supprimés.
 */
final readonly class AccountDeleter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private IssueRepository $issueRepository,
    ) {
    }

    public function delete(User $user): void
    {
        foreach ($this->issueRepository->findForUser($user) as $issue) {
            $issue->anonymize();
        }

        $this->entityManager->createQueryBuilder()
            ->delete(ResetPasswordRequest::class, 'r')
            ->where('r.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();

        $this->entityManager->createQueryBuilder()
            ->delete(RefreshToken::class, 't')
            ->where('t.username = :email')
            ->setParameter('email', $user->getUserIdentifier())
            ->getQuery()
            ->execute();

        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }
}
