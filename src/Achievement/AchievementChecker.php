<?php

declare(strict_types=1);

namespace App\Achievement;

use App\Achievement\Condition\AchievementConditionEvaluatorInterface;
use App\Achievement\Definition\AchievementDefinitionRepository;
use App\Achievement\Progress\CharacterAchievement;
use App\Character\Character\Character;
use DateTimeImmutable;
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
        $unlocked = [];
        $now = new DateTimeImmutable();

        foreach ($definitions as $definition) {
            $evaluator = $evaluatorsByCondition[$definition->getConditionType()->value];

            if ($evaluator->getCurrent($character) < $evaluator->getTarget($character, $definition)) {
                continue;
            }

            $characterAchievement = new CharacterAchievement();
            $characterAchievement->setCharacter($character);
            $characterAchievement->setDefinition($definition);
            $characterAchievement->setUnlockedAt($now);

            $unlocked[] = $characterAchievement;

            $this->entityManager->persist($characterAchievement);
        }

        if ($unlocked === []) {
            return;
        }

        $this->entityManager->flush();

        foreach ($unlocked as $characterAchievement) {
            $this->logger->info('Achievement unlocked', [
                'characterId' => $character->getId(),
                'achievementCode' => $characterAchievement->getDefinition()->getCode(),
            ]);
        }
    }
}
