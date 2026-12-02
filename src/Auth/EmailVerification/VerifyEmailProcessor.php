<?php

declare(strict_types=1);

namespace App\Auth\EmailVerification;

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

/**
 * @implements ProcessorInterface<EmailVerificationToken, JsonResponse>
 */
#[WithMonologChannel('auth')]
class VerifyEmailProcessor implements ProcessorInterface
{
    public function __construct(
        private EmailVerificationTokenRepository $emailVerificationTokenRepository,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
        private RequestStack $requestStack
    ) {
    }

    /**
     * @param EmailVerificationToken $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        $dbToken = $this->emailVerificationTokenRepository->getToken($data);

        if (null === $dbToken) {
            $this->logger->warning('Email verification failed', [
                'characterId' => $data->getCharacter()->getId(),
                'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
                'token' => $data->getToken()
            ]);
            throw new InvalidTokenException();
        }

        $dbToken->setUsedAt(new DateTimeImmutable('now'));
        $dbToken->getCharacter()->setEmailVerified(true);

        $this->entityManager->flush();

        $this->logger->warning('Email verified successfully', [
            'characterId' => $data->getCharacter()->getId(),
            'token' => $data->getToken()
        ]);

        return new JsonResponse(
            ['message' => 'Email verified.'],
            Response::HTTP_OK,
        );
    }
}
