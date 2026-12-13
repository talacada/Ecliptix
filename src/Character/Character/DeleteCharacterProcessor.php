<?php

declare(strict_types=1);

namespace App\Character\Character;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

/**
 * @implements ProcessorInterface<Character, null>
 */
#[WithMonologChannel('game')]
class DeleteCharacterProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param Character $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $data->softDelete();
        $this->entityManager->flush();

        $this->logger->info('Character deleted.', [
            'characterId' => $data->getId(),
        ]);

        return null;
    }
}
