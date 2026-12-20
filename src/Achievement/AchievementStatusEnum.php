<?php

declare(strict_types=1);

namespace App\Achievement;

enum AchievementStatusEnum: string
{
    case Locked = 'locked';
    case Unlocked = 'unlocked';
    case Claimed = 'claimed';
}
