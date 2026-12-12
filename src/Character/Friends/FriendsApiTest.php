<?php

declare(strict_types=1);

namespace App\Character\Friends;

use App\Character\Character\CharacterFactory;
use App\Tests\Support\AbstractApiTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class FriendsApiTest extends AbstractApiTestCase
{
    /**
     * @throws RedirectionExceptionInterface
     * @throws DecodingExceptionInterface
     * @throws ClientExceptionInterface
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     */
    public function testGetFriendsListReturnsCharactersFriends(): void
    {
        $characterUs = CharacterFactory::createOne();
        $characterFriendOne = CharacterFactory::createOne();
        $characterFriendTwo = CharacterFactory::createOne();
        $characterFriendThree = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($characterUs);

        $client->request('POST', '/api/friends/'.$characterFriendOne->getId(), [
            'json' => [
                'container' => 'equipped',
            ],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $client->request('POST', '/api/friends/'.$characterFriendTwo->getId(), [
            'json' => [
                'container' => 'equipped',
            ],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $client->request('POST', '/api/friends/'.$characterFriendThree->getId(), [
            'json' => [
                'container' => 'equipped',
            ],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $this->assertJsonContains([
            '@type' => 'FriendRelation',
            'character' => '/api/character/'.$characterUs->getId(),
            'friend' => '/api/character/'.$characterFriendThree->getId(),
        ]);

        $client->request('GET', '/api/friends');

        $this->assertJsonContains([
            'totalItems' => 3,
            'member' => [
                [
                    'friend' => '/api/character/'.$characterFriendOne->getId(),
                ],
                [
                    'friend' => '/api/character/'.$characterFriendTwo->getId(),
                ],
                [
                    'friend' => '/api/character/'.$characterFriendThree->getId(),
                ],
            ],
        ]);
    }

    public function testAddFriendSuccessfulCreatesRelation(): void
    {
        $characterUs = CharacterFactory::createOne();
        $characterFriendOne = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($characterUs);

        $client->request('POST', '/api/friends/'.$characterFriendOne->getId(), [
            'json' => [],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $client->request('GET', '/api/friends');
        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $this->assertJsonContains([
            'totalItems' => 1,
            'member' => [
                [
                    'friend' => '/api/character/'.$characterFriendOne->getId(),
                ],
            ],
        ]);
    }

    public function testAddFriendFailsWhenAddingSelf(): void
    {
        $characterUs = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($characterUs);

        $client->request('POST', '/api/friends/'.$characterUs->getId(), [
            'json' => [],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $this->assertJsonContains([
            'detail' => 'You cannot add yourself.',
        ]);
    }

    public function testAddFriendFailsWhenAlreadyFriends(): void
    {
        $characterUs = CharacterFactory::createOne();
        $characterFriendOne = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($characterUs);

        $client->request('POST', '/api/friends/'.$characterFriendOne->getId(), [
            'json' => [],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $client->request('POST', '/api/friends/'.$characterFriendOne->getId(), [
            'json' => [],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $this->assertJsonContains([
            'detail' => 'You are already friends',
        ]);
    }

    public function testRemoveFriendDeletesRelation(): void
    {
        $characterUs = CharacterFactory::createOne();
        $characterFriendOne = CharacterFactory::createOne();

        $client = static::createAuthenticatedClient($characterUs);

        $response = $client->request('POST', '/api/friends/'.$characterFriendOne->getId(), [
            'json' => [],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = $response->toArray(false);
        $this->assertArrayHasKey('id', $data);
        $relationId = $data['id'];

        $client->request('DELETE', '/api/friends/'.$relationId);

        $this->assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
    }

    public function testFriendsEndpointsRequireAuthentication(): void
    {
        CharacterFactory::createOne();
        $characterFriendOne = CharacterFactory::createOne();

        $client = static::createClient();

        $client->request('POST', '/api/friends/'.$characterFriendOne->getId(), [
            'json' => [],
        ]);
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->request('GET', '/api/friends');
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->request('DELETE', '/api/friends/'. 1);
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testDeletedFriendIsHiddenFromFriendsList(): void
    {
        $character = CharacterFactory::createOne();
        $activeFriend = CharacterFactory::createOne();
        $deletedFriend = CharacterFactory::new()->deleted()->create();
        FriendRelationFactory::createOne(['character' => $character, 'friend' => $activeFriend]);
        FriendRelationFactory::createOne(['character' => $character, 'friend' => $deletedFriend]);

        $client = static::createAuthenticatedClient($character);
        $response = $client->request('GET', '/api/friends');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $this->assertJsonContains(['totalItems' => 1]);
        $data = $response->toArray(false);
        $this->assertSame('/api/character/'.$activeFriend->getId(), $data['member'][0]['friend']);
    }

    public function testRelationWithDeletedFriendReturnsNotFound(): void
    {
        $character = CharacterFactory::createOne();
        $deletedFriend = CharacterFactory::new()->deleted()->create();
        $relation = FriendRelationFactory::createOne(['character' => $character, 'friend' => $deletedFriend]);

        $client = static::createAuthenticatedClient($character);
        $client->request('GET', '/api/friends/'.$relation->getId());

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testDeletedFriendDoesNotBreakGetMineCharacter(): void
    {
        $character = CharacterFactory::createOne();
        $activeFriend = CharacterFactory::createOne();
        $deletedFriend = CharacterFactory::new()->deleted()->create();
        $activeRelation = FriendRelationFactory::createOne(['character' => $character, 'friend' => $activeFriend]);
        FriendRelationFactory::createOne(['character' => $character, 'friend' => $deletedFriend]);

        $client = static::createAuthenticatedClient($character);
        $response = $client->request('GET', '/api/character');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        $this->assertSame(
            ['/api/friends/'.$activeRelation->getId()],
            $response->toArray(false)['friendsCollection'],
        );
    }

    public function testAddingDeletedCharacterAsFriendReturnsNotFound(): void
    {
        $character = CharacterFactory::createOne();
        $deleted = CharacterFactory::new()->deleted()->create();

        $client = static::createAuthenticatedClient($character);
        $client->request('POST', '/api/friends/'.$deleted->getId(), [
            'json' => ['container' => 'equipped'],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        FriendRelationFactory::assert()->count(0, ['character' => $character->getId()]);
    }
}
