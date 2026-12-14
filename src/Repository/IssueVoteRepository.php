<?php

namespace App\Repository;

use App\Entity\IssueVote;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<IssueVote>
 */
class IssueVoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, IssueVote::class);
    }

    /**
     * @return list<int>
     */
    public function findIssueIdsVotedBy(User $user): array
    {
        return array_map('intval', $this->createQueryBuilder('v')
            ->select('IDENTITY(v.issue)')
            ->where('v.user = :user')
            ->setParameter('user', $user)
            ->orderBy('v.createdAt', 'ASC')
            ->getQuery()
            ->getSingleColumnResult());
    }
}
