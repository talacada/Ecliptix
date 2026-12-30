<?php

declare(strict_types=1);

namespace App\Achievement\Condition;

use App\Achievement\AchievementTriggerEnum;
use App\Achievement\Definition\AchievementConditionEnum;
use App\Achievement\Definition\AchievementDefinition;
use App\Character\Character\Character;
use App\Character\Inventory\CharacterInventoryRepository;

final readonly class EquipFirstItemEvaluator implements AchievementConditionEvaluatorInterface
{
    public function __construct(
        private CharacterInventoryRepository $characterInventoryRepository,
    ) {
    }

    public function supports(): AchievementConditionEnum
    {
        return AchievementConditionEnum::EquipFirstItem;
    }

    public function trigger(): AchievementTriggerEnum
    {
        return AchievementTriggerEnum::InventoryChanged;
    }

    public function getCurrent(Character $character): int
    {
        return count($this->characterInventoryRepository->getEquippedItems($character));
    }

    public function getTarget(Character $character, AchievementDefinition $definition): int
    {
        return 1;
    }
}
