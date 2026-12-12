<?php

declare(strict_types=1);

namespace App\Character\Character;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Character>
 */
class CharacterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Character::class);
    }

    public function getCharacterByUserName(string $searchedName): ?Character
    {
        /** @var Character|null $result */
        $result = $this->createQueryBuilder('c')
            ->andWhere('c.username = :searchedName')
            ->setParameter('searchedName', $searchedName)
            ->getQuery()
            ->getOneOrNullResult();

        return $result;
    }

    public function getCharacterById(int $id): ?Character
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getCharacterByEmail(mixed $email): ?Character
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.email = :email')
            ->setParameter('email', $email)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return list<Character>
     */
    public function findByIncludingDeleted(array $criteria): array
    {
        $filters = $this->getEntityManager()->getFilters();
        $wasEnabled = $filters->isEnabled('soft_delete');

        if ($wasEnabled) {
            $filters->disable('soft_delete');
        }

        try {
            return $this->findBy($criteria);
        } finally {
            if ($wasEnabled) {
                $filters->enable('soft_delete');
            }
        }
    }
}
