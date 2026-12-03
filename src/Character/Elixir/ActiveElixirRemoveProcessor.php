<?php

declare(strict_types=1);

namespace App\Character\Elixir;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Character\LoggedInCharacter;
use App\Support\Exception\ResourceNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

/**
 * @implements ProcessorInterface<ActiveElixir, null>
 */
#[WithMonologChannel('game')]
class ActiveElixirRemoveProcessor implements ProcessorInterface
{
    public function __construct(
        private LoggedInCharacter $loggedInCharacter,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param ActiveElixir $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $character = $this->loggedInCharacter->getCharacter();

        if ($data->getCharacter() !== $character) {
            throw new ResourceNotFoundException(ActiveElixir::class);
        }

        $character->removeActiveElixir($data);

        $activeElixirId = $data->getId();
        $elixirDefinition = $data->getElixirDefinition()->getId();

        $this->entityManager->flush();

        $this->logger->info('Removed active elixir', [
            'characterId' => $character->getId(),
            'activeElixirId' => $activeElixirId,
            'elixirDefinitionId' => $elixirDefinition,
        ]);

        return null;
    }
}
