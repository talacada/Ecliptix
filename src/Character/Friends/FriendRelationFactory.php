<?php

declare(strict_types=1);

namespace App\Character\Friends;

use App\Character\Character\CharacterFactory;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<FriendRelation>
 */
class FriendRelationFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return FriendRelation::class;
    }

    protected function defaults(): array
    {
        return [
            'character' => CharacterFactory::new(),
            'friend' => CharacterFactory::new(),
        ];
    }
}
