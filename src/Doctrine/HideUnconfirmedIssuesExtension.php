<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Issue;
use App\Model\Issue\IssueStatut;
use Doctrine\ORM\QueryBuilder;

/**
 * API publique : les signalements sans compte pas encore confirmés par email n'existent pas.
 */
final class HideUnconfirmedIssuesExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->hideUnconfirmed($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->hideUnconfirmed($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    private function hideUnconfirmed(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass): void
    {
        if (Issue::class !== $resourceClass) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $parameter = $queryNameGenerator->generateParameterName('submitted');
        $queryBuilder->andWhere(sprintf('%s.state <> :%s', $alias, $parameter))
            ->setParameter($parameter, IssueStatut::SUBMITTED->value);
    }
}
