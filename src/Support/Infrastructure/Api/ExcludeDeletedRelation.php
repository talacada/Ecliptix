<?php

declare(strict_types=1);

namespace App\Support\Infrastructure\Api;

use Attribute;

/**
 * Marks an API resource whose rows must disappear when the entity behind the given relation is soft-deleted.
 *
 * Applied by ExcludeDeletedRelationExtension to collection and item queries.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class ExcludeDeletedRelation
{
    public function __construct(
        public string $field,
    ) {
    }
}
