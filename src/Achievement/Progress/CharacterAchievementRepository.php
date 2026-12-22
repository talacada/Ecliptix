<?php

declare(strict_types=1);

namespace App\Achievement\Progress;

use App\Character\Character\Character;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CharacterAchievement>
 */
class CharacterAchievementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CharacterAchievement::class);
    }

	public function getMappedAchievements(Character $character): array
	{
        return $this->createQueryBuilder('a')
            ->join('a.definition', 'definition')
            ->where('a.character = :character')
            ->setParameter('character', $character)
            ->getQuery()
            ->getResult();
	}
}
