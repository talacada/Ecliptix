<?php

declare(strict_types=1);

namespace App\Achievement\Progress;

use App\Achievement\Definition\AchievementDefinition;
use App\Character\Character\Character;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CharacterAchievementRepository::class)]
#[ORM\UniqueConstraint(columns: ['character_id', 'definition_id'])]
class CharacterAchievement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Character $character;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private AchievementDefinition $definition;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $unlockedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $claimedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCharacter(): Character
    {
        return $this->character;
    }

    public function setCharacter(Character $character): static
    {
        $this->character = $character;

        return $this;
    }

    public function getDefinition(): AchievementDefinition
    {
        return $this->definition;
    }

    public function setDefinition(AchievementDefinition $definition): static
    {
        $this->definition = $definition;

        return $this;
    }

    public function getUnlockedAt(): DateTimeImmutable
    {
        return $this->unlockedAt;
    }

    public function setUnlockedAt(DateTimeImmutable $unlockedAt): static
    {
        $this->unlockedAt = $unlockedAt;

        return $this;
    }

    public function getClaimedAt(): ?DateTimeImmutable
    {
        return $this->claimedAt;
    }

    public function setClaimedAt(?DateTimeImmutable $claimedAt): static
    {
        $this->claimedAt = $claimedAt;

        return $this;
    }
}
