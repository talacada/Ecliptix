<?php

declare(strict_types=1);

namespace App\Auth\EmailVerification;

use App\Character\Character\CharacterFactory;
use App\Tests\Support\AbstractApiTestCase;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\Response;

class VerifyEmailApiTest extends AbstractApiTestCase
{
    public function testVerifyEmailSuccessfulActivatesCharacter(): void
    {
        $character = CharacterFactory::new()->create();
        $token = EmailVerificationTokenFactory::createOne([
            'character' => $character,
        ]);

        $client = static::createClient();

        $request = $client->request('POST', '/api/auth/verify-email', [
            'json' => [
                'token' => $token->getToken(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $data = $request->toArray(false);
        $this->assertArrayHasKey('message', $data);
        $this->assertSame('Email verified.', $data['message']);

        $request = $client->request('POST', '/api/auth/verify-email', [
            'json' => [
                'token' => $token->getToken(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $data = $request->toArray(false);
        $this->assertArrayHasKey('detail', $data);
        $this->assertSame('Invalid or expired token.', $data['detail']);

        $client->request('POST', '/api/auth/login', [
            'json' => [
                'email' => $character->getEmail(),
                'password' => 'password123',
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);
    }

    public function testVerifyEmailFailsWithExpiredToken(): void
    {
        $character = CharacterFactory::new()->create();
        $token = EmailVerificationTokenFactory::createOne([
            'character' => $character,
            'expires_at' => new DateTimeImmutable('- 1hours'),
        ]);

        $client = static::createClient();

        $request = $client->request('POST', '/api/auth/verify-email', [
            'json' => [
                'token' => $token->getToken(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $data = $request->toArray(false);
        $this->assertArrayHasKey('detail', $data);
        $this->assertSame('Invalid or expired token.', $data['detail']);
    }

    public function testVerifyEmailFailsWithAlreadyUsedToken(): void
    {
        $character = CharacterFactory::new()->create();
        $token = EmailVerificationTokenFactory::createOne([
            'character' => $character,
            'used_at' => new DateTimeImmutable('-1 hour'),
        ]);

        $client = static::createClient();

        $request = $client->request('POST', '/api/auth/verify-email', [
            'json' => [
                'token' => $token->getToken(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $data = $request->toArray(false);
        $this->assertArrayHasKey('detail', $data);
        $this->assertSame('Invalid or expired token.', $data['detail']);
    }

    public function testVerifyEmailFailsWithInvalidTokenFormat(): void
    {
        $client = static::createClient();

        $request = $client->request('POST', '/api/auth/verify-email', [
            'json' => [
                'token' => 'invalid-token',
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $data = $request->toArray(false);
        $this->assertArrayHasKey('detail', $data);
        $this->assertSame('The data is not a valid "Symfony\Component\Uid\Uuid" string representation.', $data['detail']);
    }

    public function testVerifyEmailFailsWithTokenOfDeletedCharacter(): void
    {
        $character = CharacterFactory::new()->deleted()->create();
        $token = EmailVerificationTokenFactory::createOne(['character' => $character]);

        $client = static::createClient();

        $request = $client->request('POST', '/api/auth/verify-email', [
            'json' => [
                'token' => $token->getToken(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $this->assertSame('Invalid or expired token.', $request->toArray(false)['detail']);
    }
}
