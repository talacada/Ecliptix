<?php

declare(strict_types=1);

namespace App\Auth\Login;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Character\CharacterRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @implements ProcessorInterface<LoginInput, LoginOutput>
 */
#[WithMonologChannel('auth')]
readonly class LoginProcessor implements ProcessorInterface
{
    public function __construct(
        private CharacterRepository $characterRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private JWTTokenManagerInterface $jwtManager,
        private LoggerInterface $logger,
        private RequestStack $requestStack
    ) {
    }

    /**
     * @param LoginInput $data
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): LoginOutput {
        $character = $this->characterRepository->findOneBy(['email' => $data->getEmail()]);

        if (!$character || !$this->passwordHasher->isPasswordValid($character, $data->getPassword())) {
            $this->logger->warning('Login failed', [
                'characterId' => $character?->getId(),
                'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
            ]);

            throw new InvalidCredentialsException();
        }

        if (false === $character->isEmailVerified()) {
            $this->logger->warning('Logging in without verified email', [
                'characterId' => $character?->getId(),
                'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
            ]);
            throw new EmailNotVerifiedException();
        }

        $token = $this->jwtManager->create($character);

        $this->logger->warning('User logged in', [
            'characterId' => $character?->getId(),
            'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
        ]);

        return new LoginOutput(
            token: $token,
            character: $character,
        );
    }
}
