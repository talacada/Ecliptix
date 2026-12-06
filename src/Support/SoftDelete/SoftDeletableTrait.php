<?php

namespace App\Support\SoftDelete;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

trait SoftDeletableTrait
{
    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    public function softDelete(): void
    {
        if ($this->deletedAt === null) {
            $this->deletedAt = new DateTimeImmutable();
        }
    }

    public function isDeleted(): bool
    {
        return $this->deletedAt !== null;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }
}
