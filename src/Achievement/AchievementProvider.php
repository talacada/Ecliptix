<?php

namespace App\Achievement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Achievement\Definition\AchievementDefinitionRepository;
use App\Achievement\Progress\CharacterAchievementRepository;
use App\Character\Character\LoggedInCharacter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class AchievementProvider implements ProviderInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggedInCharacter $loggedInCharacter,
        private readonly CharacterAchievementRepository $characterAchievementRepository,
        private readonly AchievementDefinitionRepository $achievementDefinitionRepository,
    ){}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $character = $this->loggedInCharacter->getCharacter();

        $data = $this->achievementDefinitionRepository->getMappedAchievements($character);

        dd($data);

        //Todo pokracovat tady. Ziskat vsechny definice. Zjistit progres aktualne prihlaseenho hrace. Spojit asi do kolekce a vratit.
    }
}
