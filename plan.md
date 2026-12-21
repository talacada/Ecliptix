# Achievementy: implementační plán

Po každém kroku jde aplikaci spustit a ověřit. Po kroku `make ready` a commit.
`make ready`, `make migration` a spol. spouštěj uvnitř kontejneru (`make bash`).

## Jak to funguje

- Po akci ve hře processor vyšle **trigger** (zatím jen `InventoryChanged`).
- Checker vezme definice, které postava ještě nemá a jejichž evaluator na ten trigger reaguje.
- **Evaluator** (jeden na condition type) vrátí aktuální a cílovou hodnotu. `current >= target` znamená odemčeno.
- Stavy: `locked` (není řádek), `unlocked` (`claimed_at` je null), `claimed`.
- Odměnu připisuje jen claim.

---

## Krok 1: Migrace

- [x] `config/packages/doctrine.yaml`: přidej mapping `Achievement` (stejně jako `Shop`). Bez toho Doctrine entity neuvidí.
- [x] `src/Achievement/Definition/AchievementConditionEnum`: `EquipFirstItem`, `EquipAllSlots`, `FullBackpack`
- [x] `src/Achievement/Definition/AchievementDefinition` + repository
  - `code` (unique), `name`, `description`, `conditionType`, `threshold`
  - `series` (null), `seriesOrder` (null), unique `(series, seriesOrder)`
  - `rewardGold`, `rewardDiamonds`
- [x] `src/Achievement/Progress/CharacterAchievement` + repository
  - `character`, `definition`, `unlockedAt`, `claimedAt` (null)
  - unique `(character, definition)`
- [x] `make migration`, v SQL ručně doplň CHECK: `series` a `series_order` jsou obě null, nebo obě vyplněné
- [x] `make migrate`
- [ ] Factories: `AchievementDefinitionFactory`, `CharacterAchievementFactory`

Entity generuj podle CLAUDE.md (plný název třídy, repository přesunout k entitě).

**Hotovo, když:** `php bin/console doctrine:schema:validate` projde.

## Krok 1b: Tabulka sérií

Krok 1 je hotový se `series` jako stringem, takže tohle je navazující změna.

- [x] `src/Achievement/Definition/AchievementSeries` + repository
  - `code` (unique, např. `fighter`, po nasazení se nemění), `name`, `description`
- [x] `AchievementDefinition`: `series` přestane být string a stane se `ManyToOne` na `AchievementSeries` (nullable, `JoinColumn` bez cascade), `seriesOrder` zůstává
- [x] `make migration`: smaže se sloupec `series`, přidá se `series_id`
  - Postgres při smazání sloupce zruší i starý CHECK a unique index, zkontroluj to v SQL
  - nový unique `(series_id, series_order)`
  - CHECK znovu ručně: `series_id` a `series_order` jsou obě null, nebo obě vyplněné
- [x] `make migrate`
- [ ] `AchievementSeriesFactory`, `AchievementDefinitionFactory` upravit na novou relaci

**Hotovo, když:** `php bin/console doctrine:schema:validate` projde.

## Krok 2: GET endpoint

`GET /api/character/achievements`, `ROLE_USER`. Zatím bez progressu.

- [x] `src/Achievement/AchievementViewDTO` a `AchievementStatusEnum`: pole, read group `achievement:read`, `buildDto()` odvodí `status`
  - `code`, `name`, `description`, `rewardGold`, `rewardDiamonds`
  - `series` (vnořený `AchievementSeriesViewDTO` s `code`, `name`, `description`, nebo null) a `seriesOrder`
- [x] `src/Achievement/AchievementSeriesViewDTO`: `code`, `name`, `description`, vlastní `READ_GROUP`
  - `status`, `unlockedAt`, `claimedAt`
- [x] Přidat na `AchievementViewDTO` atribut `#[ApiResource]` s `GetCollection` (až bude provider); do `normalizationContext` dát `AchievementViewDTO::READ_GROUP` i `AchievementSeriesViewDTO::READ_GROUP`
- [ ] `src/Achievement/AchievementProvider`: všechny definice + záznamy přihlášené postavy (`LoggedInCharacter`), spojit do `AchievementViewDTO`
- [ ] Na záznamy postavy jeden dotaz, ne dotaz na každou definici; sérii načti `join` s definicí, ať nevzniká N+1
- [ ] `AchievementApiTest`
  - bez tokenu 401
  - vrací všechny definice se stavem `locked`
  - s existujícím záznamem vrací `unlocked` a `unlockedAt`
  - záznam cizí postavy se neprojeví

**Hotovo, když:** testy projdou a endpoint je vidět v `/api/docs`.

## Krok 3: Checker a první evaluator

- [ ] `AchievementTriggerEnum`: `InventoryChanged`
- [ ] `src/Achievement/Condition/AchievementConditionEvaluatorInterface` (s `#[AutoconfigureTag]`)

```php
public function supports(): AchievementConditionEnum;
public function trigger(): AchievementTriggerEnum;
public function getCurrent(Character $character): int;
public function getTarget(Character $character, AchievementDefinition $definition): int;
```

- [ ] `EquipFirstItemEvaluator`: počet vybavených itemů, cíl `threshold`
- [ ] `src/Achievement/AchievementChecker::check(Character $character, AchievementTriggerEnum $trigger): void`
  - evaluatory přes `#[AutowireIterator]`
  - jen definice, které postava ještě nemá
  - splněné uloží s `unlockedAt`, gold a diamonds nemění
  - log do kanálu `game` (`characterId`, `achievementCode`)
- [ ] Unit testy: odemkne při splnění; neodemkne bez splnění; neodemkne podruhé; nemění měny

**Hotovo, když:** unit testy projdou.

## Krok 4: Napojení na inventář

- [ ] `AchievementTriggerEvent(Character $character, AchievementTriggerEnum $trigger)`
- [ ] `AchievementTriggerListener` (`#[AsEventListener]`) zavolá checker
- [ ] `CharacterInventoryEditProcessor`: dispatch `InventoryChanged` po `flush()`
- [ ] Totéž v `ShopOfferBuyProcessor`
- [ ] Chybu v listeneru zachyť a zaloguj. Item už je uložený, takže request nemá spadnout.
- [ ] Souběh: `UniqueConstraintViolationException` jen zaloguj a skonči. EntityManager je po ní zavřený, nic dalšího přes něj neukládej.
- [ ] API test: equip prvního itemu přes PATCH, pak GET ukáže `unlocked` a měny se nezměnily

Prodej trigger nepotřebuje, itemy jen ubírá.

**Hotovo, když:** první achievement funguje od equipu po GET.

## Krok 5: Claim

`POST /api/character/achievements/{code}/claim`, bez body (`deserialize: false`, vzor sell v `CharacterInventory`). Vrací `AchievementViewDTO`.

- [ ] `AchievementNotUnlockedException`, `AchievementAlreadyClaimedException` (extends `DomainException`)
- [ ] `Post` operace na `AchievementViewDTO`, identifikátor `code`
- [ ] `src/Achievement/Progress/AchievementClaimProcessor`
  - v transakci (`wrapInTransaction`)
  - `refresh` s `LockMode::PESSIMISTIC_WRITE` na achievement i postavu, ať nepracuješ se starými daty
  - nastaví `claimedAt`, připíše `rewardGold` a `rewardDiamonds`
  - log do `game`
- [ ] API testy: 401; neznámý code 404; locked 422; unlocked → 200 a měny sedí; druhý claim 422 a měny beze změny; záznam cizí postavy 422

**Hotovo, když:** jde projít unlock → claim.

## Krok 6: Zbylé inventářové achievementy

- [ ] `EquipAllSlotsEvaluator`: počet různých obsazených slotů bez `Elixir`, cíl `threshold` (7)
- [ ] `FullBackpackEvaluator`: `count(getUnequippedItems())`, cíl `getBackpackCapacity()`, `threshold` ignoruje
- [ ] Unit test pro každý, u batohu hrana „o jeden méně než kapacita“

Checker se v tomhle kroku nemění.

**Hotovo, když:** oba achievementy se odemknou přes API akce.

## Krok 7: Série a progress

- [ ] Checker: achievement v sérii jde odemknout až po předchozím (stejné `series`, `seriesOrder - 1`)
- [ ] Checker: po odemčení N hned zkusí N+1 (splní-li víc stupňů, dostane je najednou)
- [ ] Testy (série z factory, např. `EquipAllSlots` s thresholdy 1, 3, 7): série nejde přeskočit; catch-up odemkne víc najednou
- [ ] `AchievementViewDTO`: `progress { current, target }` z evaluatoru

**Hotovo, když:** testy série projdou a GET ukazuje progress.

## Krok 8: Data a backfill

- [ ] `src/Support/Story/AchievementStory`, přidat do `AppStory`: `equip_first_item` (1), `equip_all_slots` (7), `full_backpack`; série se vytvoří dřív než definice
- [ ] Datová migrace pro produkci, idempotentní podle `code` (série i definic)
- [ ] `app:achievement:evaluate-all`: projde všechny postavy a triggery (vzor `GenerateShopRotationsCommand`)
- [ ] Test commandu
- [ ] `CLAUDE.md`: doplnit `src/Achievement/`

**Hotovo, když:** `make db-reset` naplní definice a `make ready` projde.

---

## K rozhodnutí

| Otázka | Kdy nejpozději | Plán počítá s |
|---|---|---|
| Ukazovat zamčené navazující achievementy? | krok 2 | ano |
| Jaké budou odměny? | krok 8 | jen gold a diamonds |
| Elixíry v plném batohu? | krok 6 | stack = jedna pozice |

## Až bude fight

Výhry se spočítají z historie zápasů, žádné počítadlo na `Character`.

- `FightsWon` + trigger `FightWon`
- `FightsWonEvaluator`: `COUNT` vyhraných zápasů postavy z historie
- Dispatch `FightWon` po uložení zápasu
- Definice `wins_1`, `wins_5`, `wins_50`, `wins_100` (série `fighter`, tu je potřeba založit dřív), potom spustit `app:achievement:evaluate-all`

## Později

Admin, notifikace o odemčení, item jako odměna (claim pak může selhat na plném batohu).
