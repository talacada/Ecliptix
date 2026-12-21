<?php

namespace App\Achievement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Character\Character\LoggedInCharacter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class AchievementProvider implements ProviderInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggedInCharacter $loggedInCharacter,
    )

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $character = $this->loggedInCharacter->getCharacter();

        //Todo pokracovat tady. Ziskat vsechny definice. Zjistit progres aktualne prihlaseenho hrace. Spojit asi do kolekce a vratit.
    }
}
