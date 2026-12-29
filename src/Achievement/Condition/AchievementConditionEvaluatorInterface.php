<?php

namespace App\Achievement\Condition;

use App\Achievement\AchievementTriggerEnum;
use App\Achievement\Definition\AchievementConditionEnum;
use App\Achievement\Definition\AchievementDefinition;
use App\Character\Character\Character;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag]
interface AchievementConditionEvaluatorInterface
{
    public function supports(): AchievementConditionEnum;
    public function trigger(): AchievementTriggerEnum;
    public function getCurrent(Character $character): int;
    public function getTarget(Character $character, AchievementDefinition $definition): int;
}
