<?php

declare(strict_types=1);

namespace App\Character\Inventory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Character\LoggedInCharacter;
use App\Character\Elixir\ActiveElixir;
use App\Character\Elixir\ActiveElixirRepository;
use App\Character\Elixir\ElixirCleanUp;
use App\Character\Elixir\MaxActiveElixirsReachedException;
use App\Item\Definition\ElixirDefinition;
use App\Support\Exception\ResourceNotFoundException;
use DateMalformedStringException;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

/**
 * @implements ProcessorInterface<CharacterInventory, ActiveElixir>
 */
#[WithMonologChannel('game')]
class CharacterInventoryUseProcessor implements ProcessorInterface
{
    public function __construct(
        private LoggedInCharacter $loggedInCharacter,
        private ActiveElixirRepository $activeElixirRepository,
        private EntityManagerInterface $entityManager,
        private ElixirCleanUp $elixirCleanUp,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param CharacterInventory $data
     *
     * @throws DateMalformedStringException
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ActiveElixir
    {
        $character = $this->loggedInCharacter->getCharacter();
        $definition = $data->getItem()->getDefinition();

        if (!$definition instanceof ElixirDefinition) {
            throw new ItemCantBeActivatedException(itemDefinition: $definition);
        }

        if ($data->getCharacter() !== $character) {
            throw new ResourceNotFoundException(CharacterInventory::class);
        }

        $this->elixirCleanUp->removeExpired($character);

        $existingSameElixir = $this->activeElixirRepository->findByEffect($definition->getElixirType(), $definition->getPercentageBonus(), $character);

        if (null === $existingSameElixir && count($character->getActiveElixirs()) >= 3) {
            throw new MaxActiveElixirsReachedException();
        }

        if (null !== $existingSameElixir) {
            $existingSameElixir->setExpiresAt(
                $existingSameElixir->getExpiresAt()->modify('+'.$definition->getDurationSeconds().' seconds'),
            );
            $activeElixir = $existingSameElixir;
        } else {
            $activeElixir = new ActiveElixir();
            $activeElixir->setCharacter($character);
            $activeElixir->setElixirDefinition($definition);
            $activeElixir->setExpiresAt(new DateTimeImmutable()->modify(
                '+'.$definition->getDurationSeconds().' seconds', ),
            );
            $this->entityManager->persist($activeElixir);
        }

        if ($data->getQuantity() > 1) {
            $data->removeGoldSellPriceByUnits(1);
            $data->removeDiamondSellPriceByUnits(1);
            $data->removeQuantity(1);
        } else {
            $this->entityManager->remove($data->getItem());
            $this->entityManager->remove($data);
        }

        $inventoryId = $data->getId();
        $quantityRemaining = $data->getQuantity();
        $itemDefinition = $data->getItem()->getDefinition()->getId();

        $this->entityManager->flush();

        $this->logger->info('Item used', [
            'characterId' => $character->getId(),
            'characterInventoryId' => $inventoryId,
            'quantity' => $quantityRemaining,
            'itemDefinitionId' => $itemDefinition,
        ]);

        return $activeElixir;
    }
}
