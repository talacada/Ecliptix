<?php

declare(strict_types=1);

namespace App\Support\SoftDelete;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

class SoftDeleteFilter extends SQLFilter
{
    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        if (null !== $targetEntity->reflClass && $targetEntity->reflClass->implementsInterface(SoftDeletableInterface::class)) {
            return "{$targetTableAlias}.{$targetEntity->getColumnName('deletedAt')} IS NULL";
        }

        return '';
    }
}
