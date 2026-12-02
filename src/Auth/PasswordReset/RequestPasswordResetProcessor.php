<?php

declare(strict_types=1);

namespace App\Auth\PasswordReset;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Character\CharacterRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

/**
 * @implements ProcessorInterface<RequestPasswordResetInput, JsonResponse>
 */
#[WithMonologChannel('auth')]
readonly class RequestPasswordResetProcessor implements ProcessorInterface
{
    public function __construct(
        private CharacterRepository $characterRepository,
        private PasswordResetTokenRepository $passwordResetTokenRepository,
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $bus,
        #[Autowire(env: 'MAILER_FROM')]
        private string $mailerFrom,
        #[Autowire(env: 'FRONTEND_URL')]
        private string $frontEndUrl,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param RequestPasswordResetInput $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        $emailAddress = $data->getEmail();
        $character = $this->characterRepository->getCharacterByEmail($emailAddress);

        if (null === $character) {
            return new JsonResponse(
                ['message' => 'If the email exists, a reset link has been sent.'],
                Response::HTTP_OK,
            );
        }

        $oldToken = $this->passwordResetTokenRepository->getByCharacter($character);

        // When will add created_at will check if oldToken is older than 1min
        if (null !== $oldToken) {
            $this->entityManager->remove($oldToken);
            $this->entityManager->flush();
        }

        $newToken = new PasswordResetToken();
        $newToken->setCharacter($character);
        $newToken->setExpiresAt(new DateTimeImmutable('now + 1hours'));
        $newToken->setToken(Uuid::v4());
        $newToken->setUsedAt(null);

        $this->entityManager->persist($newToken);
        $this->entityManager->flush();

        $email = new TemplatedEmail()
            ->from($this->mailerFrom)
            ->to($character->getEmail())
            ->subject('Ecliptix — Password Reset')
            ->htmlTemplate('email/reset_password.html.twig')
            ->textTemplate('email/reset_password.txt.twig')
            ->context([
                'token' => (string) $newToken->getToken(),
                'username' => $character->getUsername(),
                'reset_url' => $this->frontEndUrl,
            ]);

        $this->bus->dispatch(new SendEmailMessage($email));

        $this->logger->warning('Password reset token has been sent', [
            'characterId' => $data->getCharacter()->getId(),
            'token' => $newToken->getToken(),
        ]);

        return new JsonResponse(
            ['message' => 'If the email exists, a reset link has been sent.'],
            Response::HTTP_OK,
        );
    }
}
