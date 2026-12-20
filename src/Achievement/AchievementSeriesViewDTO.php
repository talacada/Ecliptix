<?php

declare(strict_types=1);

namespace App\Achievement;

use App\Achievement\Definition\AchievementSeries;
use Symfony\Component\Serializer\Attribute\Groups;

class AchievementSeriesViewDTO
{
    public const string READ_GROUP = 'achievement:series:read';

    #[Groups([self::READ_GROUP])]
    private string $code;

    #[Groups([self::READ_GROUP])]
    private string $name;

    #[Groups([self::READ_GROUP])]
    private string $description;

    public function buildDto(AchievementSeries $series): void
    {
        $this->code = $series->getCode();
        $this->name = $series->getName();
        $this->description = $series->getDescription();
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
}
