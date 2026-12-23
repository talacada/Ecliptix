<?php

declare(strict_types=1);

namespace App\Achievement\Definition;

enum AchievementConditionEnum: string
{
    case EquipFirstItem = "EquipFirstItem";
    case EquipAllSlots = "EquipAllSlots";
    case FullBackpack = "FullBackpack";
    case FightsWon = "FightsWon";
}
