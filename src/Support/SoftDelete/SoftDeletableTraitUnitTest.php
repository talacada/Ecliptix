<?php

declare(strict_types=1);

namespace App\Support\SoftDelete;

use PHPUnit\Framework\TestCase;

class SoftDeletableTraitUnitTest extends TestCase
{
    public function testNewInstanceIsNotDeleted(): void
    {
        $entity = $this->createSoftDeletable();

        $this->assertFalse($entity->isDeleted());
        $this->assertNull($entity->getDeletedAt());
    }

    public function testSoftDeleteMarksInstanceAsDeleted(): void
    {
        $entity = $this->createSoftDeletable();

        $entity->softDelete();

        $this->assertTrue($entity->isDeleted());
        $this->assertNotNull($entity->getDeletedAt());
    }

    public function testSecondSoftDeleteKeepsOriginalTimestamp(): void
    {
        $entity = $this->createSoftDeletable();
        $entity->softDelete();
        $firstDeletedAt = $entity->getDeletedAt();

        $entity->softDelete();

        $this->assertSame($firstDeletedAt, $entity->getDeletedAt());
    }

    private function createSoftDeletable(): SoftDeletableInterface
    {
        return new class implements SoftDeletableInterface {
            use SoftDeletableTrait;
        };
    }
}
