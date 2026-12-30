<?php

declare(strict_types=1);

namespace App\Achievement\Definition;

use App\Achievement\Progress\CharacterAchievement;
use App\Character\Character\Character;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AchievementDefinition>
 */
class AchievementDefinitionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AchievementDefinition::class);
    }

    /**
     * @param list<AchievementConditionEnum> $conditions
     **/
    public function findNotUnlocked(Character $character, array $conditions): array
    {
        $unlocked = $this->getEntityManager()->createQueryBuilder()
            ->select('1')
            ->from(CharacterAchievement::class, 'cha')
            ->andWhere('cha.definition = a')
            ->andWhere('cha.character = :character');

        /** @var list<AchievementDefinition> */
        return $this->createQueryBuilder('a')
            ->andWhere('a.conditionType IN (:conditions)')
            ->andWhere(sprintf('NOT EXISTS (%s)', $unlocked->getDQL()))
            ->setParameter('conditions', $conditions)
            ->setParameter('character', $character)
            ->getQuery()
            ->getResult();
    }

}
