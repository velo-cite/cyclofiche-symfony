<?php

namespace App\Repository;

use App\Entity\Issue;
use App\Entity\User;
use App\Model\Admin\IssueFilter;
use App\Model\Issue\IssueStatut;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Issue>
 */
class IssueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Issue::class);
    }

    /**
     * @return list<Issue>
     */
    public function findForAdmin(IssueFilter $filter): array
    {
        $qb = $this->createQueryBuilder('i')
            ->addSelect('c')
            ->join('i.category', 'c');

        if ($filter->city) {
            $qb->andWhere('i.city = :city')->setParameter('city', $filter->city);
        }
        if ($filter->category) {
            $qb->andWhere('c.id = :category')->setParameter('category', $filter->category);
        }
        if ($filter->state) {
            $qb->andWhere('i.state = :state')->setParameter('state', $filter->state);
        } else {
            // signalements sans compte pas encore confirmés par email : visibles seulement avec le filtre dédié
            $qb->andWhere('i.state <> :submitted')->setParameter('submitted', IssueStatut::SUBMITTED->value);
        }

        $direction = 'asc' === $filter->direction ? 'ASC' : 'DESC';
        if ($filter->onlyVisibleByOrganisation) {
            $qb->andWhere('i.state IN (:organisationStates)')
                ->setParameter('organisationStates', array_map(fn (IssueStatut $statut) => $statut->value, IssueStatut::visibleByOrganisation()));
        }

        if (IssueFilter::SORT_CATEGORY === $filter->sort) {
            $qb->orderBy('c.libelle', 'ASC')->addOrderBy('i.createdAt', $direction);
        } elseif (IssueFilter::SORT_VOTES === $filter->sort) {
            $qb->addSelect('(SELECT COUNT(v.id) FROM App\Entity\IssueVote v WHERE v.issue = i) AS HIDDEN voteCount')
                ->orderBy('voteCount', 'DESC')
                ->addOrderBy('i.createdAt', $direction);
        } else {
            $qb->orderBy('i.createdAt', $direction);
        }

        return $qb->addOrderBy('i.id', $direction)->getQuery()->getResult();
    }

    /**
     * @return list<string>
     */
    public function findCities(): array
    {
        return $this->createQueryBuilder('i')
            ->select('DISTINCT i.city')
            ->where("i.city IS NOT NULL AND i.city <> ''")
            ->orderBy('i.city', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * @return list<Issue>
     */
    public function findWithLocation(): array
    {
        return $this->createQueryBuilder('i')
            ->where("i.location IS NOT NULL AND i.location <> ''")
            ->andWhere('i.state <> :submitted')
            ->setParameter('submitted', IssueStatut::SUBMITTED->value)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Issue>
     */
    public function findForUser(User $user): array
    {
        return $this->findForReporter($user, null);
    }

    /**
     * Fiches d'un même cycliste : créées depuis son compte ou envoyées avec son email (sans compte).
     *
     * @return list<Issue>
     */
    public function findForReporter(?User $creator, ?string $email): array
    {
        $qb = $this->createQueryBuilder('i')->orderBy('i.createdAt', 'DESC');
        $conditions = [];
        if ($creator) {
            $conditions[] = 'i.creator = :creator';
            $qb->setParameter('creator', $creator);
        }
        // l'email saisi sur la fiche et celui du compte (fiches envoyées sans être connecté)
        $emails = array_values(array_unique(array_filter(array_map(
            static fn (?string $value) => null !== $value ? mb_strtolower(trim($value)) : null,
            [$email, $creator?->getEmail()],
        ))));
        if ($emails) {
            $conditions[] = 'LOWER(i.email) IN (:emails)';
            $qb->setParameter('emails', $emails);
        }
        if (!$conditions) {
            return [];
        }

        return $qb->where(implode(' OR ', $conditions))->getQuery()->getResult();
    }

    //    /**
    //     * @return Issue[] Returns an array of Issue objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('i')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('i.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Issue
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * @return list<string> localisations des fiches des catégories « carte de chaleur »
     */
    public function findHeatmapLocations(): array
    {
        return $this->createQueryBuilder('i')
            ->select('i.location')
            ->join('i.category', 'c')
            ->where('c.heatmap = true')
            ->andWhere('i.location IS NOT NULL')
            ->andWhere('i.state <> :submitted')
            ->setParameter('submitted', IssueStatut::SUBMITTED->value)
            ->getQuery()
            ->getSingleColumnResult();
    }
}
