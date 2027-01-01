<?php

declare(strict_types=1);

namespace App\Achievement;

use App\Achievement\Condition\AchievementConditionEvaluatorInterface;
use App\Achievement\Definition\AchievementConditionEnum;
use App\Achievement\Definition\AchievementDefinition;
use App\Achievement\Definition\AchievementDefinitionRepository;
use App\Achievement\Progress\CharacterAchievement;
use App\Character\Character\Character;
use App\Tests\Support\EntityHelper;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class AchievementCheckerUnitTest extends TestCase
{
    private Character $character;

    protected function setUp(): void
    {
        $this->character = new Character();
        EntityHelper::setId($this->character, 1);
    }

    public function testUnlocksAchievementWhenConditionIsMet(): void
    {
        $definition = $this->createDefinition('equip_first_item');
        $persisted = null;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager
            ->expects($this->once())
            ->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$persisted): void {
                $persisted = $entity;
            });
        $entityManager->expects($this->once())->method('flush');

        $this->check([$definition], $entityManager, current: 1, target: 1);

        $this->assertInstanceOf(CharacterAchievement::class, $persisted);
        $this->assertSame($this->character, $persisted->getCharacter());
        $this->assertSame($definition, $persisted->getDefinition());
        $this->assertEqualsWithDelta(new DateTimeImmutable(), $persisted->getUnlockedAt(), 2);
        $this->assertNull($persisted->getClaimedAt());
    }

    public function testDoesNotUnlockWhenConditionIsNotMet(): void
    {
        $this->check(
            [$this->createDefinition('equip_first_item')],
            $this->createEntityManagerExpectingNoWrites(),
            current: 0,
            target: 1,
        );
    }

    /**
     * The repository leaves out unlocked definitions, so the checker gets no candidates.
     */
    public function testDoesNotUnlockAgain(): void
    {
        $this->check([], $this->createEntityManagerExpectingNoWrites(), current: 1, target: 1);
    }

    public function testDoesNotChangeCurrencies(): void
    {
        $this->character->setGold(50);
        $this->character->setDiamonds(3);

        $definition = $this->createDefinition('equip_first_item');
        $definition->setRewardGold(100);
        $definition->setRewardDiamonds(5);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist');

        $this->check([$definition], $entityManager, current: 1, target: 1);

        $this->assertSame(50, $this->character->getGold());
        $this->assertSame(3, $this->character->getDiamonds());
    }

    public function testFlushesOnceAndLogsEveryUnlockedAchievement(): void
    {
        $calls = [];

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->exactly(2))->method('persist');
        $entityManager
            ->expects($this->once())
            ->method('flush')
            ->willReturnCallback(static function () use (&$calls): void {
                $calls[] = 'flush';
            });

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->exactly(2))
            ->method('info')
            ->willReturnCallback(static function (string $message, array $context) use (&$calls): void {
                $calls[] = $context;
            });

        $this->check(
            [$this->createDefinition('first'), $this->createDefinition('second')],
            $entityManager,
            current: 1,
            target: 1,
            logger: $logger,
        );

        $this->assertSame([
            'flush',
            ['characterId' => 1, 'achievementCode' => 'first'],
            ['characterId' => 1, 'achievementCode' => 'second'],
        ], $calls);
    }

    /**
     * @param list<AchievementDefinition> $notUnlocked
     */
    private function check(
        array $notUnlocked,
        EntityManagerInterface $entityManager,
        int $current,
        int $target,
        LoggerInterface $logger = new NullLogger(),
    ): void {
        $evaluator = $this->createStub(AchievementConditionEvaluatorInterface::class);
        $evaluator->method('supports')->willReturn(AchievementConditionEnum::EquipFirstItem);
        $evaluator->method('trigger')->willReturn(AchievementTriggerEnum::InventoryChanged);
        $evaluator->method('getCurrent')->willReturn($current);
        $evaluator->method('getTarget')->willReturn($target);

        $repository = $this->createMock(AchievementDefinitionRepository::class);
        $repository
            ->expects($this->once())
            ->method('findNotUnlocked')
            ->with($this->character, [AchievementConditionEnum::EquipFirstItem])
            ->willReturn($notUnlocked);

        $checker = new AchievementChecker([$evaluator], $repository, $entityManager, $logger);
        $checker->check($this->character, AchievementTriggerEnum::InventoryChanged);
    }

    private function createDefinition(string $code): AchievementDefinition
    {
        $definition = new AchievementDefinition();
        $definition->setCode($code);
        $definition->setConditionType(AchievementConditionEnum::EquipFirstItem);

        return $definition;
    }

    private function createEntityManagerExpectingNoWrites(): EntityManagerInterface
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        return $entityManager;
    }
}
