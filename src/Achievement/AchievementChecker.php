<?php

declare(strict_types=1);

namespace App\Achievement;

use App\Achievement\Condition\AchievementConditionEvaluatorInterface;
use App\Achievement\Definition\AchievementDefinitionRepository;
use App\Character\Character\Character;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[WithMonologChannel('game')]
final readonly class AchievementChecker
{
    /**
     * @param iterable<AchievementConditionEvaluatorInterface> $evaluators
     */
    public function __construct(
        #[AutowireIterator(AchievementConditionEvaluatorInterface::class)]
        private iterable $evaluators,
        private AchievementDefinitionRepository $achievementDefinitionRepository,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    public function check(Character $character, AchievementTriggerEnum $trigger): void
    {
        $evaluatorsByCondition = [];
        $conditions = [];

        foreach ($this->evaluators as $evaluator) {
            if ($evaluator->trigger() !== $trigger) {
                continue;
            }

            $condition = $evaluator->supports();
            $conditions[] = $condition;
            $evaluatorsByCondition[$condition->value] = $evaluator;
        }

        if (empty($evaluatorsByCondition)) {
            return;
        }

        $definitions = $this->achievementDefinitionRepository->findNotUnlocked($character, $conditions);
        // 4. pro každou definici:
        //      najdi evaluator podle conditionType
        //      current < target → continue
        //      vytvoř CharacterAchievement s unlockedAt, persist
        // 5. nic se neodemklo → return
        // 6. jeden flush() a až po něm logy
    }
}
