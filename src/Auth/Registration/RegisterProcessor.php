<?php

declare(strict_types=1);

namespace App\Auth\Registration;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Auth\EmailVerification\EmailVerificationService;
use App\Character\Appearance\AppearanceValidationService;
use App\Character\Character\Character;
use App\Character\Character\CharacterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @implements ProcessorInterface<RegisterInput, Response>
 */
#[WithMonologChannel('auth')]
readonly class RegisterProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private CharacterRepository $characterRepository,
        private EmailVerificationService $emailVerificationService,
        private MessageBusInterface $bus,
        private AppearanceValidationService $appearanceValidationService,
        #[Autowire(env: 'MAILER_FROM')]
        private string $mailerFrom,
        #[Autowire(env: 'FRONTEND_URL')]
        private string $frontEndUrl,
        private LoggerInterface $logger,
        private RequestStack $requestStack,
    ) {
    }

    /**
     * @param RegisterInput $data
     *
     * @throws ExceptionInterface
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Response {
        if ([] !== $this->characterRepository->findByIncludingDeleted(['email' => $data->getEmail()])) {
            $this->logger->warning('Want to register with same email', [
                'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
            ]);
            throw new EmailAlreadyRegisteredException($data->getEmail());
        }

        if ([] !== $this->characterRepository->findByIncludingDeleted(['username' => $data->getUsername()])) {
            $this->logger->warning('Want to register with same username', [
                'username' => $data->getUsername(),
                'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
            ]);
            throw new UsernameAlreadyTakenException($data->getUsername());
        }

        $appearanceOptions = $this->appearanceValidationService->verifiesAppearance(
            $data->getRaceId(),
            $data->getHairId(),
            $data->getEyesId(),
            $data->getMouthId(),
            $data->getNoseId(),
            $data->getEarsId(),
        );

        $character = new Character();

        $character->setEmail($data->getEmail());
        $character->setUsername($data->getUsername());
        $character->setPasswordHash(
            $this->passwordHasher->hashPassword($character, $data->getPassword()),
        );

        $character->setRace($appearanceOptions['race']);
        $character->setHair($appearanceOptions['hair']);
        $character->setEyes($appearanceOptions['eyes']);
        $character->setMouth($appearanceOptions['mouth']);
        $character->setNose($appearanceOptions['nose']);
        $character->setEars($appearanceOptions['ears']);

        $token = $this->emailVerificationService->createToken($character);

        $email = new TemplatedEmail()
            ->from($this->mailerFrom)
            ->to($character->getEmail())
            ->subject('Welcome to Ecliptix — verify your account')
            ->htmlTemplate('email/verify.html.twig')
            ->textTemplate('email/verify.txt.twig')
            ->context([
                'token' => (string) $token->getToken(),
                'username' => $character->getUsername(),
                'verify_url' => $this->frontEndUrl,
            ]);

        $this->bus->dispatch(new SendEmailMessage($email));

        $entityManager = $this->entityManager;
        $entityManager->persist($character);
        $entityManager->flush();

        $this->logger->info('New user registered', [
            'characterId' => $character->getId(),
            'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
        ]);

        return new Response(status: Response::HTTP_CREATED);
    }
}
