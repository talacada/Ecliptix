# Logging plan

Never log passwords, tokens or email addresses.

## 1. Exceptions

- [x] `DomainException`: add `#[WithLogLevel]`. Child classes inherit it, and Symfony does the logging.

```php
use Psr\Log\LogLevel;
use Symfony\Component\HttpKernel\Attribute\WithLogLevel;

#[WithHttpStatus(Response::HTTP_UNPROCESSABLE_ENTITY)]
#[WithLogLevel(LogLevel::INFO)]
abstract class DomainException extends \DomainException
```

- [x] `GenerateShopRotationsCommand`: log inside the `catch`, because a caught exception is not logged automatically.

```php
} catch (Throwable $e) {
    ++$failed;
    $this->logger->error('Shop rotation generation failed', [
        'characterId' => $character->getId(),
        'exception' => $e,
    ]);
    // keep the console output
}
```

## 2. Config

- [x] `config/packages/monolog.yaml`

```yaml
monolog:
    channels:
        - deprecation
        - auth
        - game

when@prod:
    monolog:
        handlers:
            main:
                # keep the other options
                channels: ["!deprecation", "!auth", "!game"]
            business:
                type: stream
                channels: [auth, game]
                path: php://stderr
                level: info
                formatter: monolog.formatter.json
```

## 3. Successful actions

- [x] `ShopOfferBuyProcessor`

```php
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

#[WithMonologChannel('game')]
class ShopOfferBuyProcessor implements ProcessorInterface
{
    public function __construct(
        // existing dependencies
        private LoggerInterface $logger,
    ) {
    }

    public function process(/* ... */): ItemViewDTO
    {
        // validation and entity changes

        $offerId = $data->getId(); // Doctrine clears it on flush

        $this->entityManager->remove($data);
        // existing persist calls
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
```

Use the same pattern elsewhere: log after `flush()`.

Channel `game`:

- [x] `CharacterInventorySellProcessor`: item sold
- [ ] `CharacterInventoryEditProcessor`: equip and unequip only
- [ ] `CharacterInventoryUseProcessor`: elixir used
- [ ] `ActiveElixirRemoveProcessor`: elixir removed

Channel `auth`:

- [ ] `RegisterProcessor`: registration
- [ ] `LoginProcessor`: successful login
- [ ] `VerifyEmailProcessor`: email verified
- [ ] `RequestPasswordResetProcessor`: reset requested
- [ ] `PasswordResetProcessor`: password reset
- [ ] `ChangePasswordProcessor`: password changed

## 4. Security warnings (channel `auth`)

- [ ] `LoginProcessor`: failed login, logged before the `throw`

```php
if (!$character || !$this->passwordHasher->isPasswordValid($character, $data->getPassword())) {
    $this->logger->warning('Login failed', [
        'characterId' => $character?->getId(),
        'ip' => $this->requestStack->getCurrentRequest()?->getClientIp(),
    ]);

    throw new InvalidCredentialsException();
}
```

- [ ] `RateLimitSubscriber`: limit exceeded (`ip`, `route`)

## 5. Check

- [ ] Buy an item with and without enough gold, then read `var/log/dev.log`.
- [ ] `make cc` and `make test`
