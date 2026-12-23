<?php

declare(strict_types=1);

namespace App\Achievement\Definition;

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

    public function getMappedAchievements(Character $character): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('a.a', 'definition')
            ->where('a.character = :character')
            ->setParameter('character', $character)
            ->getQuery()
            ->getResult();
    }
}
