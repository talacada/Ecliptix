<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Support\SoftDelete\SoftDeletableInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Assertions for entities implementing SoftDeletableInterface.
 *
 * Use it in test classes extending KernelTestCase (or ApiTestCase).
 */
trait SoftDeleteAssertionsTrait
{
    private const string SOFT_DELETE_FILTER = 'soft_delete';

    /**
     * @param class-string<SoftDeletableInterface> $entityClass
     */
    protected function assertSoftDeleted(string $entityClass, int $id): void
    {
        $entityManager = $this->getSoftDeleteEntityManager($entityClass);

        // With the filter enabled the entity must be invisible.
        $entityManager->clear();
        $this->assertNull($entityManager->find($entityClass, $id), 'Entity is still visible with the filter enabled.');

        // With the filter disabled the row must still exist and carry deletedAt.
        $entityManager->getFilters()->disable(self::SOFT_DELETE_FILTER);
        try {
            $entityManager->clear();
            $entity = $entityManager->find($entityClass, $id);

            $this->assertNotNull($entity, 'Row was hard deleted.');
            $this->assertTrue($entity->isDeleted());
            $this->assertNotNull($entity->getDeletedAt());
        } finally {
            $entityManager->getFilters()->enable(self::SOFT_DELETE_FILTER);
        }
    }

    /**
     * @param class-string<SoftDeletableInterface> $entityClass
     */
    protected function assertNotSoftDeleted(string $entityClass, int $id): void
    {
        $entityManager = $this->getSoftDeleteEntityManager($entityClass);

        $entityManager->clear();
        $entity = $entityManager->find($entityClass, $id);

        $this->assertNotNull($entity);
        $this->assertFalse($entity->isDeleted());
        $this->assertNull($entity->getDeletedAt());
    }

    private function getSoftDeleteEntityManager(string $entityClass): EntityManagerInterface
    {
        $this->assertTrue(
            is_subclass_of($entityClass, SoftDeletableInterface::class),
            sprintf('%s does not implement %s.', $entityClass, SoftDeletableInterface::class),
        );

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        return $entityManager;
    }
}
