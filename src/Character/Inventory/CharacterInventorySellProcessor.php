<?php

declare(strict_types=1);

namespace App\Character\Inventory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Character\LoggedInCharacter;
use App\Support\Exception\ResourceNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

/**
 * @implements ProcessorInterface<CharacterInventory, null>
 */
#[WithMonologChannel('game')]
class CharacterInventorySellProcessor implements ProcessorInterface
{
    public function __construct(
        private LoggedInCharacter $loggedInCharacter,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param CharacterInventory $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $character = $this->loggedInCharacter->getCharacter();

        if ($data->getCharacter() !== $character) {
            throw new ResourceNotFoundException(CharacterInventory::class);
        }

        $isStackable = $data->getItem()->getDefinition()->isStackable();

        if ($isStackable && $data->getQuantity() > 1) {
            $soldGold = $data->removeGoldSellPriceByUnits(1);
            $soldDiamonds = $data->removeDiamondSellPriceByUnits(1);
            $data->removeQuantity(1);
        } else {
            $soldGold = $data->getGoldSellPrice();
            $soldDiamonds = $data->getDiamondSellPrice();
            // Item will be SOFT deleted but inventory HARD deleted
            $data->getItem()->softDelete();
            $this->entityManager->remove($data);
        }

        $character->addGold($soldGold);
        $character->addDiamonds($soldDiamonds);

        $inventoryId = $data->getId();
        $itemId = $data->getItem()->getId();

        $this->entityManager->flush();

        $this->logger->info('Item sold', [
            'characterId' => $character->getId(),
            'characterInventoryId' => $inventoryId,
            'itemId' => $itemId,
            'goldPrice' => $soldGold,
            'diamondPrice' => $soldDiamonds,
        ]);

        return null;
    }
}
