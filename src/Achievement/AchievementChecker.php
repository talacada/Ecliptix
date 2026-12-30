<?php

namespace App\Achievement;

use App\Achievement\Condition\AchievementConditionEvaluatorInterface;
use App\Achievement\Definition\AchievementDefinitionRepository;
use App\Character\Character\Character;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;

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
        // 1. vyber evaluatory pro $trigger do mapy: supports()->value => evaluator
        // 2. prázdná mapa → return, bez dotazu do DB
        // 3. načti kandidáty přes findNotUnlocked()
        // 4. pro každou definici:
        //      najdi evaluator podle conditionType
        //      current < target → continue
        //      vytvoř CharacterAchievement s unlockedAt, persist
        // 5. nic se neodemklo → return
        // 6. jeden flush() a až po něm logy
    }
}
