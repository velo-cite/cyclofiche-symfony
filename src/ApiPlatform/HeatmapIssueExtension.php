<?php

namespace App\ApiPlatform;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Issue;
use Doctrine\ORM\QueryBuilder;

/**
 * La carte de base n'affiche pas les fiches des catégories « carte de chaleur » (stationnement gênant…).
 */
final class HeatmapIssueExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (Issue::class !== $resourceClass) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $category = $queryNameGenerator->generateJoinAlias('category');
        $queryBuilder
            ->leftJoin(sprintf('%s.category', $alias), $category)
            ->andWhere(sprintf('%s.id IS NULL OR %s.heatmap = false', $category, $category));
    }
}
