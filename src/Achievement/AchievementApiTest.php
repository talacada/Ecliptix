<?php

declare(strict_types=1);

namespace App\Achievement;

use App\Achievement\Definition\AchievementDefinitionFactory;
use App\Achievement\Definition\AchievementSeriesFactory;
use App\Achievement\Progress\CharacterAchievementFactory;
use App\Character\Character\Character;
use App\Character\Character\CharacterFactory;
use App\Tests\Support\AbstractApiTestCase;
use DateTimeImmutable;
use DateTimeInterface;
use Symfony\Component\HttpFoundation\Response;

class AchievementApiTest extends AbstractApiTestCase
{
    private const string URL = '/api/character/achievements';

    public function testGetAchievementsRequiresAuthentication(): void
    {
        static::createClient()->request('GET', self::URL);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testGetAchievementsReturnsAllDefinitionsAsLocked(): void
    {
        $series = AchievementSeriesFactory::createOne(['code' => 'fighter']);
        AchievementDefinitionFactory::createOne(['code' => 'standalone']);
        AchievementDefinitionFactory::new()->inSeries($series, 1)->create(['code' => 'in_series']);

        $achievements = $this->getAchievementsByCode(CharacterFactory::createOne());

        self::assertCount(2, $achievements);
        self::assertSame('locked', $achievements['standalone']['status']);
        self::assertSame('locked', $achievements['in_series']['status']);
        self::assertArrayNotHasKey('unlockedAt', $achievements['standalone']);
        self::assertArrayNotHasKey('series', $achievements['standalone']);
        self::assertSame('fighter', $achievements['in_series']['series']['code']);
        self::assertSame(1, $achievements['in_series']['seriesOrder']);
    }

    public function testGetAchievementsReturnsUnlockedAchievement(): void
    {
        $character = CharacterFactory::createOne();
        $unlockedAt = new DateTimeImmutable('2026-01-15 12:30:00');
        CharacterAchievementFactory::createOne([
            'character' => $character,
            'definition' => AchievementDefinitionFactory::createOne(['code' => 'unlocked_one']),
            'unlockedAt' => $unlockedAt,
        ]);

        $achievements = $this->getAchievementsByCode($character);

        self::assertSame('unlocked', $achievements['unlocked_one']['status']);
        self::assertSame($unlockedAt->format(DateTimeInterface::ATOM), $achievements['unlocked_one']['unlockedAt']);
        self::assertArrayNotHasKey('claimedAt', $achievements['unlocked_one']);
    }

    public function testGetAchievementsIgnoresOtherCharactersProgress(): void
    {
        CharacterAchievementFactory::createOne([
            'definition' => AchievementDefinitionFactory::createOne(['code' => 'foreign']),
        ]);

        $achievements = $this->getAchievementsByCode(CharacterFactory::createOne());

        self::assertSame('locked', $achievements['foreign']['status']);
        self::assertArrayNotHasKey('unlockedAt', $achievements['foreign']);
    }

    /**
     * The order of the collection is not guaranteed, so the tests look items up by code.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getAchievementsByCode(Character $character): array
    {
        $response = $this->createAuthenticatedClient($character)->request('GET', self::URL);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        /** @var array{member: list<array<string, mixed>>} $data */
        $data = $response->toArray();

        /** @var array<string, array<string, mixed>> $byCode */
        $byCode = array_column($data['member'], null, 'code');

        return $byCode;
    }
}
