<?php

namespace App\Support\SoftDelete;

use DateTimeImmutable;

interface SoftDeletableInterface
{
    public function softDelete(): void;
    public function isDeleted(): bool;
    public function getDeletedAt(): ?DateTimeImmutable;
}
