<?php

declare(strict_types=1);

namespace App\Achievement\Definition;

use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<AchievementSeries>
 */
final class AchievementSeriesFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return AchievementSeries::class;
    }

    protected function defaults(): array
    {
        return [
            'code' => self::faker()->unique()->slug(2),
            'name' => self::faker()->words(2, true),
            'description' => self::faker()->sentence(),
        ];
    }
}
