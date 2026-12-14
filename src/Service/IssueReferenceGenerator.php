<?php

namespace App\Service;

use App\Entity\Issue;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Numérote les cyclofiches : F-ANNÉE-MOIS-NN, la numérotation repartant à 01 chaque mois.
 */
class IssueReferenceGenerator
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function generate(\DateTimeInterface $date): string
    {
        $prefix = sprintf('F-%s-', $date->format('Y-m'));

        $references = $this->entityManager->createQueryBuilder()
            ->select('i.reference')
            ->from(Issue::class, 'i')
            ->where('i.reference LIKE :prefix')
            ->setParameter('prefix', $prefix.'%')
            ->getQuery()
            ->getSingleColumnResult();

        $max = 0;
        foreach ($references as $reference) {
            $max = max($max, (int) substr($reference, strlen($prefix)));
        }

        return $prefix.str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }
}
