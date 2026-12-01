<?php

declare(strict_types=1);

namespace App\Shop\Offer;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Character\InsufficientDiamondsException;
use App\Character\Character\InsufficientGoldException;
use App\Character\Character\LoggedInCharacter;
use App\Character\Inventory\BackpackFullException;
use App\Character\Inventory\CharacterInventoryRepository;
use App\Character\Inventory\InventoryManager;
use App\Item\Item\ItemFactory;
use App\Item\Item\ItemViewDTO;
use App\Shop\Rotation\ShopRotation;
use App\Shop\Rotation\ShopRotationNotAvailableException;
use App\Support\Exception\ResourceNotFoundException;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

/**
 * @implements ProcessorInterface<ShopOffer, ItemViewDTO>
 */
class ShopOfferBuyProcessor implements ProcessorInterface
{
    public function __construct(
        private LoggedInCharacter $loggedInCharacter,
        private CharacterInventoryRepository $characterInventoryRepository,
        private ItemFactory $itemFactory,
        private InventoryManager $inventoryManager,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param ShopOffer $data
     */
    #[WithMonologChannel('game')]
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ItemViewDTO
    {
        $character = $this->loggedInCharacter->getCharacter();

        $rotation = $data->getRotation();

        if ($rotation->getCharacter() !== $character) {
            throw new ResourceNotFoundException(ShopRotation::class);
        }

        if ($rotation->getValidUntil() < new DateTime() || $rotation->getValidFrom() > new DateTime()) {
            throw new ShopRotationNotAvailableException();
        }

        if ($data->getGoldPrice() > $character->getGold()) {
            throw new InsufficientGoldException($data->getGoldPrice(), $character->getGold());
        }

        if ($data->getDiamondPrice() > $character->getDiamonds()) {
            throw new InsufficientDiamondsException($data->getDiamondPrice(), $character->getDiamonds());
        }

        $isStackable = $data->getItemDefinition()->isStackable();

        if (!$isStackable && $character->getBackpackCapacity() <= count($this->characterInventoryRepository->getUnequippedItems($character))) {
            throw new BackpackFullException();
        }

        $item = $this->itemFactory->createFromDefinitionAndOffer($data);

        $inventory = $this->inventoryManager->addToBackpack($character, $item, $data->getGoldPrice(), $data->getDiamondPrice());

        $character->subtractGold($data->getGoldPrice());
        $character->subtractDiamonds($data->getDiamondPrice());

        $itemDto = new ItemViewDTO();
        $itemDto->buildDtoFromItem($item);

        $this->entityManager->remove($data);

        // Dont want to persist item when i only added elixir to existing inventory slot
        if (null === $inventory->getId()) {
            $this->entityManager->persist($item);
        }

        $offerId = $data->getId();

        $this->entityManager->persist($inventory);
        $this->entityManager->flush();

        $this->logger->info('Shop offer purchased', [
            'characterId' => $character->getId(),
            'offerId' => $offerId,
            'goldPrice' => $data->getGoldPrice(),
            'diamondPrice' => $data->getDiamondPrice(),
        ]);

        return $itemDto;
    }
}
