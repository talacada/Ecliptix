<?php

declare(strict_types=1);

namespace App\Character\Inventory;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Character\LoggedInCharacter;
use App\Item\Definition\ElixirDefinition;
use App\Support\Exception\ResourceNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

/**
 * @implements ProcessorInterface<CharacterInventory, CharacterInventory>
 */
#[WithMonologChannel('game')]
class CharacterInventoryEditProcessor implements ProcessorInterface
{
    public function __construct(
        private LoggedInCharacter $loggedInCharacter,
        private CharacterInventoryRepository $characterInventoryRepository,
        private InventoryManager $inventoryManager,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param CharacterInventory $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CharacterInventory
    {
        $character = $this->loggedInCharacter->getCharacter();

        if ($data->getPosition() > $character->getBackpackCapacity()) {
            throw new InvalidInventoryOperationException('Position exceeds backpack capacity.');
        }

        if ($data->getItem()->getDefinition() instanceof ElixirDefinition && InventoryContainerEnum::Equipped === $data->getContainer()) {
            throw new ElixirCannotBeEquippedException('');
        }

        $originalData = $this->entityManager->getUnitOfWork()->getOriginalEntityData($data);
        $wasPosition = (int) $originalData['position'];

        $rawContainer = $originalData['container'] ?? null;
        if ($rawContainer instanceof InventoryContainerEnum) {
            $wasContainer = $rawContainer;
        } else {
            if (is_string($rawContainer)) {
                $wasContainer = InventoryContainerEnum::tryFrom($rawContainer);
            } else {
                $wasContainer = null;
            }
        }

        if (null === $wasContainer) {
            throw new ResourceNotFoundException(InventoryContainerEnum::class, null, 'Container not found');
        }

        // User must send [equipped = true, position = 0]
        if (InventoryContainerEnum::Equipped === $data->getContainer() && 0 !== $data->getPosition()) {
            // Client explicitly sent position != 0 with equip → error
            if ($wasPosition !== $data->getPosition()) {
                throw new InvalidInventoryOperationException('Equipped items do not have position.');
            }
            // Client didn't send position, item was in backpack → auto-set to 0
            $data->setPosition(0);
        }

        if ($wasPosition != $data->getPosition()) {
            if (InventoryContainerEnum::Equipped === $data->getContainer()) {
                $itemToMove = $this->inventoryManager->getEquippedItemBySlot($character, $data->getItem()->getDefinition()->getDesiredSlot());
            } else {
                $itemToMove = $this->characterInventoryRepository->getOneByPosition(
                    $character,
                    $data->getPosition(),
                );
            }
            // Position changed AND equipped did not change
            if ($wasContainer === $data->getContainer()) {
                // Change position with item that was there
                $itemToMove?->setPosition($wasPosition);
            } else {
                if (null !== $itemToMove) {
                    // Changing from equipped to unequipped with specific slot, meaning swaping equipped items
                    if ($itemToMove->getItem()->getDefinition()->getDesiredSlot() === $data->getItem()->getDefinition()->getDesiredSlot()) {
                        $itemToMove->setPosition($wasPosition);
                        $itemToMove->setContainer($wasContainer);
                    } else {
                        throw new ItemSlotMismatchException($data->getItem()->getDefinition()->getDesiredSlot(), $itemToMove->getItem()->getDefinition()->getDesiredSlot());
                    }
                }
            }
        // User only send change equipped but not position
        } else {
            // From equipped to unequipped, first possible position
            if (InventoryContainerEnum::Equipped === $wasContainer && InventoryContainerEnum::Backpack === $data->getContainer()) {
                $firstAvailablePosition = $this->inventoryManager->getFirstAvailablePosition($character);

                $data->setPosition($firstAvailablePosition);
            // From unequipped to equipped
            } elseif (InventoryContainerEnum::Backpack === $wasContainer && InventoryContainerEnum::Equipped === $data->getContainer()) {
                $equippedItem = $this->inventoryManager->getEquippedItemBySlot($character, $data->getItem()->getDefinition()->getDesiredSlot());
                if (null !== $equippedItem) {
                    $equippedItem->setPosition($wasPosition);
                    $equippedItem->setContainer(InventoryContainerEnum::Backpack);
                }
            }
        }

        $this->entityManager->flush();

        $this->logger->info('Character inventory edited.', [
            'characterId' => $character->getId(),
            'characterInventoryId' => $data->getId(),
            'wasContainer' => $wasContainer->value,
            'isContainer' => $data->getContainer()->value,
            'quantity' => $data->getQuantity(),
            'wasPosition' => $wasPosition,
            'isPosition' => $data->getPosition(),
        ]);

        return $data;
    }
}
