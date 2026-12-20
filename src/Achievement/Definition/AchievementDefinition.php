<?php

declare(strict_types=1);

namespace App\Achievement\Definition;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AchievementDefinitionRepository::class)]
#[ORM\UniqueConstraint(columns: ['series_id', 'series_order'])]
class AchievementDefinition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private string $code = '';

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(enumType: AchievementConditionEnum::class)]
    private AchievementConditionEnum $conditionType;

    #[ORM\Column(nullable: true)]
    private ?int $threshold = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?AchievementSeries $series = null;

    #[ORM\Column(nullable: true)]
    private ?int $seriesOrder = null;

    #[ORM\Column]
    private int $rewardGold = 0;

    #[ORM\Column]
    private int $rewardDiamonds = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getConditionType(): AchievementConditionEnum
    {
        return $this->conditionType;
    }

    public function setConditionType(AchievementConditionEnum $conditionType): static
    {
        $this->conditionType = $conditionType;

        return $this;
    }

    public function getThreshold(): ?int
    {
        return $this->threshold;
    }

    public function setThreshold(?int $threshold): static
    {
        $this->threshold = $threshold;

        return $this;
    }

    public function getSeries(): ?AchievementSeries
    {
        return $this->series;
    }

    public function setSeries(?AchievementSeries $series): static
    {
        $this->series = $series;

        return $this;
    }

    public function getSeriesOrder(): ?int
    {
        return $this->seriesOrder;
    }

    public function setSeriesOrder(?int $seriesOrder): static
    {
        $this->seriesOrder = $seriesOrder;

        return $this;
    }

    public function getRewardGold(): int
    {
        return $this->rewardGold;
    }

    public function setRewardGold(int $rewardGold): static
    {
        $this->rewardGold = $rewardGold;

        return $this;
    }

    public function getRewardDiamonds(): int
    {
        return $this->rewardDiamonds;
    }

    public function setRewardDiamonds(int $rewardDiamonds): static
    {
        $this->rewardDiamonds = $rewardDiamonds;

        return $this;
    }
}
