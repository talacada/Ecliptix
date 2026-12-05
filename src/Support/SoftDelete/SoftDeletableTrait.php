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
        // pokud už je smazaný, nic nedělej
        // jinak ulož aktuální čas
    }

    public function isDeleted(): bool
    {
        // odvoď z $deletedAt
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        // vrať hodnotu
    }
}
