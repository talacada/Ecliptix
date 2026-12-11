<?php

declare(strict_types=1);

namespace App\Support\Infrastructure\Api;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;
use ReflectionClass;

/**
 * Inner-joins the relations named in #[ExcludeDeletedRelation].
 *
 * The soft delete filter is also applied to joined entities, so rows whose related
 * entity is soft-deleted drop out of the result without any explicit deleted_at condition.
 */
final class ExcludeDeletedRelationExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->applyJoins($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->applyJoins($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    private function applyJoins(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass): void
    {
        if (!class_exists($resourceClass)) {
            return;
        }

        $attributes = new ReflectionClass($resourceClass)->getAttributes(ExcludeDeletedRelation::class);
        $rootAlias = $queryBuilder->getRootAliases()[0];

        foreach ($attributes as $attribute) {
            /** @var ExcludeDeletedRelation $relation */
            $relation = $attribute->newInstance();
            $alias = $queryNameGenerator->generateJoinAlias($relation->field);

            $queryBuilder
                ->innerJoin(sprintf('%s.%s', $rootAlias, $relation->field), $alias)
                ->addSelect($alias);
        }
    }
}
