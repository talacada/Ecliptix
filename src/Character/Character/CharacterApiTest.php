<?php

declare(strict_types=1);

namespace App\Character\Character;

use App\Character\Appearance\AppearanceOptionFactory;
use App\Character\Appearance\AppearanceTypeEnum;
use App\Character\Appearance\RaceFactory;
use App\Character\Elixir\ActiveElixirFactory;
use App\Character\Friends\FriendRelationRepository;
use App\Character\Inventory\CharacterInventoryFactory;
use App\Character\Inventory\InventoryContainerEnum;
use App\Shop\Rotation\ShopRotationFactory;
use App\Support\Economy\GameCostEnum;
use App\Tests\Support\AbstractApiTestCase;
use App\Tests\Support\SoftDeleteAssertionsTrait;

use function assert;

use Symfony\Component\HttpFoundation\Response;

class CharacterApiTest extends AbstractApiTestCase
{
    use SoftDeleteAssertionsTrait;

    public function testGetMineCharacterRequiresAuthentication(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/character');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testGetMineCharacterWithValidJwtReturnsCharacterData(): void
    {
        $character = CharacterFactory::createOne([
            'username' => 'Arthas',
            'gold' => 150,
        ]);

        $client = static::createAuthenticatedClient($character);

        $client->request('GET', '/api/character');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $this->assertJsonContains([
            'username' => 'Arthas',
            'gold' => 150,
        ]);
    }

    public function testGetPublicCharacterReturnsPublicGroupOnly(): void
    {
        $characterEnemy = CharacterFactory::createOne();
        $characterUs = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($characterUs);
        $request = $client->request('GET', '/api/character/'.$characterEnemy->getId());

        // This and more are public info
        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $this->assertJsonContains([
            'username' => $characterEnemy->getUsername(),
            'level' => $characterEnemy->getLevel(),
            'experience' => $characterEnemy->getExperience(),
            'damage' => $characterEnemy->getDamage(),
            'health' => $characterEnemy->getHealth(),
            'crit' => $characterEnemy->getCrit(),
        ]);

        // This is private info, and other characters cant see it.
        $data = $request->toArray(false);
        $this->assertArrayNotHasKey('gold', $data);
        $this->assertArrayNotHasKey('email', $data);
        $this->assertArrayNotHasKey('diamonds', $data);
        $this->assertArrayNotHasKey('shopRotations', $data);
        $this->assertArrayNotHasKey('characterInventories', $data);
        $this->assertArrayNotHasKey('backpackCapacity', $data);
        $this->assertArrayNotHasKey('friendsCollection', $data);
        $this->assertArrayNotHasKey('email_verified', $data);
    }

    public function testGetPublicCharacterReturns404ForNonExistentId(): void
    {
        $character = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($character);
        $client->request('GET', '/api/character/1111');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->assertJsonContains([
            'detail' => 'Character with ID "1111" not found.',
        ]);
    }

    public function testPatchMineCharacterUpdatesUsernameAndAppearance(): void
    {
        $character = CharacterFactory::createOne([
            'diamonds' => 10,
        ]);

        $client = static::createAuthenticatedClient($character);

        $response = $client->request('GET', '/api/character');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $data = $response->toArray(false);
        $this->assertSame($data['username'], $character->getUsername());
        $this->assertSame($data['race'], '/api/races/'.$character->getRace()->getId());
        $this->assertSame($data['hair'], '/api/appearance_options/'.$character->getHair()->getId());
        $this->assertSame($data['eyes'], '/api/appearance_options/'.$character->getEyes()->getId());
        $this->assertSame($data['mouth'], '/api/appearance_options/'.$character->getMouth()->getId());
        $this->assertSame($data['nose'], '/api/appearance_options/'.$character->getNose()->getId());
        $this->assertSame($data['ears'], '/api/appearance_options/'.$character->getEars()->getId());
        $this->assertSame($data['diamonds'], $character->getDiamonds());

        $oldDiamonds = $character->getDiamonds();
        $username = 'newUsername';
        $race = RaceFactory::createOne();
        $hair = AppearanceOptionFactory::createOne([
            'race' => $race,
            'type' => AppearanceTypeEnum::hair,
        ]);
        $eyes = AppearanceOptionFactory::createOne([
            'race' => $race,
            'type' => AppearanceTypeEnum::eyes,
        ]);
        $mouth = AppearanceOptionFactory::createOne([
            'race' => $race,
            'type' => AppearanceTypeEnum::mouth,
        ]);
        $nose = AppearanceOptionFactory::createOne([
            'race' => $race,
            'type' => AppearanceTypeEnum::nose,
        ]);
        $ears = AppearanceOptionFactory::createOne([
            'race' => $race,
            'type' => AppearanceTypeEnum::ears,
        ]);

        $response = $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'username' => $username,
                'race' => '/api/races/'.$race->getId(),
                'hair' => '/api/appearance_options/'.$hair->getId(),
                'eyes' => '/api/appearance_options/'.$eyes->getId(),
                'mouth' => '/api/appearance_options/'.$mouth->getId(),
                'nose' => '/api/appearance_options/'.$nose->getId(),
                'ears' => '/api/appearance_options/'.$ears->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $data = $response->toArray(false);
        $this->assertSame($data['username'], $username);
        $this->assertSame($data['race'], '/api/races/'.$race->getId());
        $this->assertSame($data['hair'], '/api/appearance_options/'.$hair->getId());
        $this->assertSame($data['eyes'], '/api/appearance_options/'.$eyes->getId());
        $this->assertSame($data['mouth'], '/api/appearance_options/'.$mouth->getId());
        $this->assertSame($data['nose'], '/api/appearance_options/'.$nose->getId());
        $this->assertSame($data['ears'], '/api/appearance_options/'.$ears->getId());
        $this->assertSame($oldDiamonds - GameCostEnum::CHANGE_APPEARANCE->getAmount(), $data['diamonds']);
    }

    public function testPatchMineCharacterFailsWithDuplicateUsername(): void
    {
        $characterRareUsername = CharacterFactory::createOne([
            'username' => 'SUPER_RARE_USERNAME',
        ]);

        $character = CharacterFactory::createOne([
            'username' => 'normal',
            'diamonds' => 10,
        ]);

        $client = static::createAuthenticatedClient($character);

        $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'username' => $characterRareUsername->getUsername(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $response = $client->request('GET', '/api/character');

        $data = $response->toArray(false);
        $this->assertSame('normal', $data['username']);
        $this->assertSame(10, $data['diamonds']);
    }

    public function testPatchMineCharacterFailsWithUsernameOfDeletedCharacter(): void
    {
        CharacterFactory::new()->deleted()->create(['username' => 'DELETED_NAME']);

        $character = CharacterFactory::createOne([
            'username' => 'normal',
            'diamonds' => 10,
        ]);

        $client = static::createAuthenticatedClient($character);

        $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'username' => 'DELETED_NAME',
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $response = $client->request('GET', '/api/character');

        $data = $response->toArray(false);
        $this->assertSame('normal', $data['username']);
        $this->assertSame(10, $data['diamonds']);
    }

    public function testDeleteMineCharacterDeletesUserAccount(): void
    {
        $character = CharacterFactory::new()->withPassword('TestPassword123')->create();

        $clientNotAuth = static::createClient();
        $clientNotAuth->request('DELETE', '/api/character');
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client = static::createAuthenticatedClient($character);
        $client->request('DELETE', '/api/character');
        $this->assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/character');
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $request = $clientNotAuth->request('POST', '/api/auth/login', [
            'json' => [
                'email' => $character->getEmail(),
                'password' => 'TestPassword123',
            ],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $data = $request->toArray(false);
        $this->assertArrayHasKey('detail', $data);
        $this->assertSame('Invalid credentials', $data['detail']);

        $this->assertSoftDeleted(Character::class, (int) $character->getId());
    }

    public function testDeleteMineCharacterKeepsItsChildren(): void
    {
        $character = CharacterFactory::createOne();
        $friend = CharacterFactory::createOne();
        CharacterInventoryFactory::createOne([
            'character' => $character,
            'container' => InventoryContainerEnum::Backpack,
        ]);
        ActiveElixirFactory::createOne(['character' => $character]);
        ShopRotationFactory::createOne(['character' => $character]);

        $client = static::createAuthenticatedClient($character);
        $client->request('POST', '/api/friends/'.$friend->getId(), [
            'json' => ['container' => 'equipped'],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $characterId = $character->getId();
        $friendId = $friend->getId();
        assert(null !== $characterId);
        assert(null !== $friendId);

        $client->request('DELETE', '/api/character');
        $this->assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $this->assertSoftDeleted(Character::class, $characterId);
        $this->assertNotSoftDeleted(Character::class, $friendId);

        CharacterInventoryFactory::assert()->count(1, ['character' => $characterId]);
        ActiveElixirFactory::assert()->count(1, ['character' => $characterId]);
        ShopRotationFactory::assert()->count(1, ['character' => $characterId]);
        /** @var FriendRelationRepository $friendRelationRepository */
        $friendRelationRepository = static::getContainer()->get(FriendRelationRepository::class);
        $this->assertSame(
            1,
            $friendRelationRepository->count(['character' => $characterId]),
        );
    }

    public function testEmptyPatchWontConsumeDiamonds(): void
    {
        $character = CharacterFactory::createOne([
            'diamonds' => 10,
        ]);
        $diamonds = $character->getDiamonds();

        $client = static::createAuthenticatedClient($character);

        $response = $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $data = $response->toArray(false);
        $this->assertSame($diamonds, $data['diamonds']);
    }

    public function testCantAccessPatchWithoutAuth(): void
    {
        $character = CharacterFactory::createOne();

        $client = static::createClient();

        $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'username' => 'test',
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testCantAccessGetWithoutAuth(): void
    {
        $character = CharacterFactory::createOne();

        $client = static::createClient();

        $client->request('GET', '/api/character/'.$character->getId());

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testPatchWontWorkWithoutDiamonds(): void
    {
        $character = CharacterFactory::createOne([
            'diamonds' => GameCostEnum::CHANGE_APPEARANCE->getAmount() - 1,
        ]);

        $client = static::createAuthenticatedClient($character);

        $response = $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'username' => 'iWantNewName',
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $data = $response->toArray(false);
        $this->assertArrayHasKey('detail', $data);
        $this->assertSame('Not enough diamonds', $data['detail']);
    }

    public function testPatchWithSameValuesThatCharacterAlreadyHad(): void
    {
        $character = CharacterFactory::createOne([
            'username' => 'MyNormalName',
            'diamonds' => 100,
        ]);

        $client = static::createAuthenticatedClient($character);

        $response = $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'username' => $character->getUsername(),
                'race' => '/api/races/'.$character->getRace()->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $data = $response->toArray(false);
        $this->assertSame('MyNormalName', $data['username']);
        $this->assertSame(100, $data['diamonds']);
    }

    public function testPartiallyChangeAppearance(): void
    {
        $character = CharacterFactory::createOne([
            'username' => 'MyNormalName',
            'diamonds' => 100,
        ]);

        $hair = AppearanceOptionFactory::createOne([
            'race' => $character->getRace(),
            'type' => AppearanceTypeEnum::hair,
        ]);

        $client = static::createAuthenticatedClient($character);

        $response = $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'hair' => '/api/appearance_options/'.$hair->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $data = $response->toArray(false);
        $this->assertArrayHasKey('hair', $data);
        $this->assertSame('/api/appearance_options/'.$hair->getId(), $data['hair']);
    }

    public function testPartiallyChangeAppearanceWithBadRace(): void
    {
        $character = CharacterFactory::createOne([
            'username' => 'MyNormalName',
            'diamonds' => 100,
        ]);

        $hair = AppearanceOptionFactory::createOne([
            'race' => RaceFactory::createOne(),
            'type' => AppearanceTypeEnum::hair,
        ]);

        $client = static::createAuthenticatedClient($character);

        $response = $client->request('PATCH', '/api/character', [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => [
                'hair' => '/api/appearance_options/'.$hair->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $data = $response->toArray(false);
        $this->assertArrayHasKey('detail', $data);
        $this->assertSame('Invalid hair_id', $data['detail']);
    }

    public function testGetPublicCharacterOfDeletedCharacterReturnsNotFound(): void
    {
        $deleted = CharacterFactory::new()->deleted()->create();
        $character = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($character);
        $client->request('GET', '/api/character/'.$deleted->getId());

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}
