<?php

declare(strict_types=1);

namespace App\Achievement\Definition;

use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<AchievementDefinition>
 */
final class AchievementDefinitionFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return AchievementDefinition::class;
    }

    /**
     * Series and order are set together, the database rejects only one of them.
     */
    public function inSeries(AchievementSeries|AchievementSeriesFactory $series, int $order): self
    {
        return $this->with([
            'series' => $series,
            'seriesOrder' => $order,
        ]);
    }

    protected function defaults(): array
    {
        return [
            'code' => self::faker()->unique()->slug(3),
            'name' => self::faker()->words(3, true),
            'description' => self::faker()->sentence(),
            'conditionType' => AchievementConditionEnum::EquipFirstItem,
            'threshold' => 1,
            'series' => null,
            'seriesOrder' => null,
            'rewardGold' => self::faker()->numberBetween(10, 500),
            'rewardDiamonds' => self::faker()->numberBetween(0, 10),
        ];
    }
}
