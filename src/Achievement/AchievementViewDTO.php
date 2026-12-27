<?php

declare(strict_types=1);

namespace App\Achievement;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Achievement\Definition\AchievementDefinition;
use App\Achievement\Progress\CharacterAchievement;
use DateTimeImmutable;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/character/achievements',
            normalizationContext: ['groups' => [self::READ_GROUP, AchievementSeriesViewDTO::READ_GROUP]],
            provider: AchievementProvider::class,
        )
    ],
    security: 'is_granted("ROLE_USER")',
)]
class AchievementViewDTO
{
    public const string READ_GROUP = 'achievement:read';

    #[Groups([self::READ_GROUP])]
    private string $code;

    #[Groups([self::READ_GROUP])]
    private string $name;

    #[Groups([self::READ_GROUP])]
    private string $description;

    #[Groups([self::READ_GROUP])]
    private ?AchievementSeriesViewDTO $series = null;

    #[Groups([self::READ_GROUP])]
    private ?int $seriesOrder = null;

    #[Groups([self::READ_GROUP])]
    private int $rewardGold;

    #[Groups([self::READ_GROUP])]
    private int $rewardDiamonds;

    #[Groups([self::READ_GROUP])]
    private AchievementStatusEnum $status = AchievementStatusEnum::Locked;

    #[Groups([self::READ_GROUP])]
    private ?DateTimeImmutable $unlockedAt = null;

    #[Groups([self::READ_GROUP])]
    private ?DateTimeImmutable $claimedAt = null;

    /**
     * Status is derived: no row = locked, claimedAt empty = unlocked, otherwise claimed.
     */
    public function buildDto(AchievementDefinition $definition, ?CharacterAchievement $characterAchievement): void
    {
        $this->code = $definition->getCode();
        $this->name = $definition->getName();
        $this->description = $definition->getDescription();
        $this->rewardGold = $definition->getRewardGold();
        $this->rewardDiamonds = $definition->getRewardDiamonds();

        $series = $definition->getSeries();
        if (null !== $series) {
            $this->series = new AchievementSeriesViewDTO();
            $this->series->buildDto($series);
            $this->seriesOrder = $definition->getSeriesOrder();
        }

        if (null === $characterAchievement) {
            $this->status = AchievementStatusEnum::Locked;
            return;
        }

        $this->unlockedAt = $characterAchievement->getUnlockedAt();
        $this->claimedAt = $characterAchievement->getClaimedAt();
        //TODO prepsat
        $this->status = null === $this->claimedAt ? AchievementStatusEnum::Unlocked : AchievementStatusEnum::Claimed;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getSeries(): ?AchievementSeriesViewDTO
    {
        return $this->series;
    }

    public function getSeriesOrder(): ?int
    {
        return $this->seriesOrder;
    }

    public function getRewardGold(): int
    {
        return $this->rewardGold;
    }

    public function getRewardDiamonds(): int
    {
        return $this->rewardDiamonds;
    }

    public function getStatus(): AchievementStatusEnum
    {
        return $this->status;
    }

    public function getUnlockedAt(): ?DateTimeImmutable
    {
        return $this->unlockedAt;
    }

    public function getClaimedAt(): ?DateTimeImmutable
    {
        return $this->claimedAt;
    }

    public function setCode(string $code): void
    {
        $this->code = $code;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function setSeries(?AchievementSeriesViewDTO $series): void
    {
        $this->series = $series;
    }

    public function setSeriesOrder(?int $seriesOrder): void
    {
        $this->seriesOrder = $seriesOrder;
    }

    public function setRewardGold(int $rewardGold): void
    {
        $this->rewardGold = $rewardGold;
    }

    public function setRewardDiamonds(int $rewardDiamonds): void
    {
        $this->rewardDiamonds = $rewardDiamonds;
    }

    public function setStatus(AchievementStatusEnum $status): void
    {
        $this->status = $status;
    }

    public function setUnlockedAt(?DateTimeImmutable $unlockedAt): void
    {
        $this->unlockedAt = $unlockedAt;
    }

    public function setClaimedAt(?DateTimeImmutable $claimedAt): void
    {
        $this->claimedAt = $claimedAt;
    }

}
