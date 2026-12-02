<?php

declare(strict_types=1);

namespace App\Auth\PasswordReset;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Auth\InvalidTokenException;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @implements ProcessorInterface<PasswordResetInput, JsonResponse>
 */
#[WithMonologChannel('auth')]
class PasswordResetProcessor implements ProcessorInterface
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private PasswordResetTokenRepository $passwordResetTokenRepository,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
        private RequestStack $requestStack
    ) {
    }

    /**
     * @param PasswordResetInput $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        $token = $this->passwordResetTokenRepository->getByToken($data->getToken());

        if (null === $token) {
            $this->logger->warning('Password reset token not found', [
                'characterId' => $data->getCharacter()->getId(),
                'token' => $data->getToken(),
                'ip' => $this->requestStack->getCurrentRequest()?->getClientIp()
            ]);

            throw new InvalidTokenException();
        }

        $character = $token->getCharacter();

        $character->setPasswordHash(
            $this->passwordHasher->hashPassword($character, $data->getPassword()),
        );

        $now = new DateTimeImmutable('now');
        $token->setUsedAt($now);

        $this->entityManager->flush();

        $this->logger->warning('Password reset token used', [
            'characterId' => $data->getCharacter()->getId(),
            'token' => $data->getToken(),
        ]);

        return new JsonResponse(
            ['message' => 'Password reset successfully.'],
            Response::HTTP_CREATED,
        );
    }
}
