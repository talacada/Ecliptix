<?php

declare(strict_types=1);

namespace App\Achievement\Progress;

use App\Achievement\Definition\AchievementDefinitionFactory;
use App\Character\Character\CharacterFactory;
use DateTimeImmutable;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<CharacterAchievement>
 */
final class CharacterAchievementFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return CharacterAchievement::class;
    }

    public function claimed(): self
    {
        return $this->with(['claimedAt' => new DateTimeImmutable()]);
    }

    protected function defaults(): array
    {
        return [
            'character' => CharacterFactory::new(),
            'definition' => AchievementDefinitionFactory::new(),
            'unlockedAt' => new DateTimeImmutable(),
            'claimedAt' => null,
        ];
    }
}
