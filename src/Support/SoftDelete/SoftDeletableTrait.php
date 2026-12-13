<?php

declare(strict_types=1);

namespace App\Support\SoftDelete;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Adds soft delete state and behaviour to a Doctrine entity.
 *
 * PHP COPIES the property and the methods into every class that uses this trait, so each entity gets its own `deleted_at` column. The entity must also implement SoftDeletableInterface, because SoftDeleteFilter checks the interface, not the trait.
 */
trait SoftDeletableTrait
{
    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    public function softDelete(): void
    {
        if (null === $this->deletedAt) {
            $this->deletedAt = new DateTimeImmutable();
        }
    }

    public function isDeleted(): bool
    {
        return null !== $this->deletedAt;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }
}
