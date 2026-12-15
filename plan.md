# Achievementy — plán

Branch: `feature/achievements`. Plán = struktura + zadání, kód píšeš ty. Pseudokód jen tam, kde pomáhá orientaci.

## 0. Co jsme v kódu zjistili (východiska)

- **Zápasy (fight) zatím neexistují.** Achievementy "vyhraj 1/5/50/100 zápasů" potřebují počítadlo výher. Dokud není fight flow, počítadlo se jen zvyšuje z testů/Foundry; napojení na fight přijde s fight featurou.
- **Sloty:** `ItemSlotEnum` má 8 hodnot, ale `Elixir` nejde nasadit (`ElixirCannotBeEquippedException`). "Vybav každý slot" = **7 equipment slotů** (Weapon, Helmet, Armour, Boots, RingLeft, RingRight, Necklace).
- **Inventář:** `CharacterInventory` s `container` Backpack/Equipped. "Plný inventář" = `count(getUnequippedItems) >= character->getBackpackCapacity()` (stejné pravidlo jako v `InventoryManager::addToBackpack`).
- **Místa, kde se inventář mění:** `CharacterInventoryEditProcessor` (equip/move), `ShopOfferBuyProcessor` (nákup → backpack), `CharacterInventorySellProcessor`, později fight (loot).
- **Konvence k dodržení:** feature adresář `src/Achievement/`, `READ_GROUP`/`WRITE_GROUP`, `DomainException` pro byznys chyby, logger channel `game`, testy `*UnitTest.php` / `*ApiTest.php` vedle kódu, soft delete (`SoftDeletableInterface`) u Character.

## 1. Koncept (proč takhle)

Rozdělení na **definici** (co se dá získat — admin/seed) a **postup postavy** (kdo to už získal):

| Entita | Role |
|---|---|
| `AchievementDefinition` | Nadefinovaný achievement: podmínka + odměna + řada (series). Stejný princip jako `ItemDefinition` vs. `Item`. |
| `CharacterAchievement` | Záznam "postava X splnila definici Y v čase Z". Unique `(character, definition)` = **každý jen jednou**, vynuceno databází, ne jen kódem. |

**Podmínky jako data, ne kód v entitě:** definice nese `conditionType` (enum) + `threshold` (int) + volitelný `conditionParam`. Konkrétní logiku kontroly drží malé třídy (evaluatory), jedna na `conditionType`. Nový typ achievementu = nový enum case + nový evaluator, žádný zásah do stávajícího kódu (Open/Closed).

**Navazující achievementy (série):** `series` (string tag, nullable) + `seriesOrder` (int, nullable). Pravidlo: achievement `N` v sérii se odemyká až po `N-1`. Pro "wins" je `threshold` kumulativní (1, 5, 50, 100) a ověřuje se vždy proti celkovému počítadlu, takže hráč, který má 60 výher a achievement 1 ještě nemá, dostane postupně 1 → 5 → 50 v jednom průchodu.

**Kdy se kontroluje:** event-driven. Místa, kde se něco změnilo, jen oznámí "něco se stalo" (Symfony `EventDispatcher`), listener spustí `AchievementChecker`. Fight feature pak později jen dispatchne event, achievementy se nemění.

**Odměna s claimem (dvě fáze):** odemčení a převzetí odměny jsou oddělené stavy. Achievement má stav `locked → unlocked → claimed`. Checker jen vytvoří `CharacterAchievement` s `unlockedAt`; odměnu (gold/diamonds na `Character`) připíše až `POST …/claim`, který nastaví `claimedAt`. Stav se neukládá jako enum, odvozuje se: žádný řádek = locked, `claimedAt` null = unlocked, jinak claimed.

## 2. API kontrakt

| Metoda | URI | Popis |
|---|---|---|
| GET | `/api/character/achievements` | Všechny definice + stav pro přihlášenou postavu |
| POST | `/api/character/achievements/{code}/claim` | Převzít odměnu odemčeného achievementu |

Response item (read group `achievement:read`):

```
{
  "code": "wins_5",
  "name": "...", "description": "...",
  "series": "wins", "seriesOrder": 2,
  "rewardGold": 100, "rewardDiamonds": 0,
  "status": "locked" | "unlocked" | "claimed",
  "unlockedAt": "2026-12-15T10:00:00+00:00" | null,
  "claimedAt": "2026-12-15T10:05:00+00:00" | null,
  "progress": { "current": 3, "target": 5 }        // jen u počítadlových typů
}
```

`POST /api/character/achievements/{code}/claim` — bez body (`deserialize: false`, vzor `…/inventory/{id}/sell`). Vrací aktualizovaný achievement (stejný tvar jako výše). Chyby (422, `DomainException`): `AchievementNotUnlockedException` (locked nebo neexistuje u postavy), `AchievementAlreadyClaimedException`. Neexistující `code` → 404.

- Žádný PATCH/PUT: achievement nejde splnit voláním API, jen akcí ve hře; API umí jen převzít odměnu.
- Přístup `ROLE_USER`, data jen přihlášené postavy (`LoggedInCharacter`).
- Skryté/zamčené navazující achievementy: v MVP vracíme všechny (klient si řadu seskupí podle `series`).

## 3. Data flow

```
Akce (equip / buy / fight win)
  → Processor provede svou práci a flush
  → dispatch AchievementTriggerEvent(character, AchievementTriggerEnum)
  → AchievementTriggerListener
  → AchievementChecker::check(character, trigger)
        ├─ repo: definice pro daný trigger, které postava ještě nemá (a série povolí)
        ├─ pro každou: evaluator pro conditionType → splněno?
        └─ splněno → CharacterAchievement(unlockedAt) → flush   // bez odměny
  → (log do kanálu `game`)

POST /api/character/achievements/{code}/claim
  → AchievementClaimProcessor (transakce)
        ├─ najít CharacterAchievement přihlášené postavy podle code (jinak NotUnlocked/404)
        ├─ claimedAt už vyplněno → AlreadyClaimed
        ├─ nastavit claimedAt + připsat rewardGold/rewardDiamonds na Character
        └─ flush → vrátit aktualizovaný achievement
  → (log do kanálu `game`)

GET /api/character/achievements
  → AchievementProvider → definice + CharacterAchievement + progress → read DTO/serializace
```

## 4. Class scaffolding (pseudokód uvnitř)

Namespace `App\Achievement\…`, podle konvence "třída vedle entity".

```
Achievement/Definition/AchievementDefinition        // entity
Achievement/Definition/AchievementDefinitionRepository
Achievement/Definition/AchievementDefinitionFactory // Foundry
Achievement/Definition/AchievementConditionEnum     // EquipFirstItem, EquipAllSlots, FullBackpack, FightsWon
Achievement/Definition/AchievementTriggerEnum       // InventoryChanged, FightWon

Achievement/Progress/CharacterAchievement           // entity (+ API resource GET)
Achievement/Progress/CharacterAchievementRepository
Achievement/Progress/CharacterAchievementFactory

Achievement/Condition/AchievementConditionEvaluatorInterface
Achievement/Condition/EquipFirstItemEvaluator       // ...Evaluator implements Interface
Achievement/Condition/EquipAllSlotsEvaluator
Achievement/Condition/FullBackpackEvaluator
Achievement/Condition/FightsWonEvaluator

Achievement/AchievementChecker                      // orchestrace
Achievement/AchievementTriggerEvent
Achievement/AchievementTriggerListener              // #[AsEventListener]
Achievement/AchievementProvider                     // GET collection
Achievement/Progress/AchievementClaimProcessor      // POST claim
Achievement/Progress/AchievementNotUnlockedException      // extends DomainException
Achievement/Progress/AchievementAlreadyClaimedException   // extends DomainException
Achievement/AchievementSyncCommand                  // app:achievement:evaluate-all (backfill)
```

Klíčové signatury (jen kontrakt):

```php
interface AchievementConditionEvaluatorInterface
{
    // která podmínka je moje (pro mapování z tagged iteratoru)
    public function supports(): AchievementConditionEnum;
    // current hodnota postavy (pro progress i splnění) — splněno = current >= definition->threshold
    public function getCurrent(Character $character, AchievementDefinition $definition): int;
}
```

`AchievementDefinition` pole: `code` (unique string, stabilní identifikátor, nikdy se nemění), `name`, `description`, `conditionType`, `threshold`, `conditionParam` (nullable, např. slot), `series` (nullable), `seriesOrder` (nullable), `rewardGold`, `rewardDiamonds`, `trigger` (kdy ji kontrolovat).
DB constraint: unique `code`; unique `(series, seriesOrder)`; `series` a `seriesOrder` buď obě null, nebo obě vyplněné.

`Character`: nové pole `fightsWon` (int, default 0 v konstruktoru).

## 5. Rozhodnutí a trade-offs

1. **Evaluatory jako tagged services** (`#[AutoconfigureTag]` + `#[AutowireIterator]`) místo `switch` v checkeru. Proč: nový typ = nová třída, každý evaluator se dá unit-testovat samostatně.
2. **Event dispatcher vs. přímé volání `checker->check()` z processorů.** Přímé volání je jednodušší (3 řádky), ale každý nový zdroj změn musí znát achievementy. Event drží processory čisté. Přechod na Messenger/async řešit až když kontrola zpomalí request.
3. **Počítadlo výher: sloupec `fightsWon` na `Character` vs. obecná tabulka `CharacterStatistic(key, value)`.** Pro MVP sloupec (jedno počítadlo). Až budou 3+ počítadla (gold earned, items sold…), přejít na statistics tabulku — migrace je přímočará.
4. **Claim (rozhodnuto).** Dva časové sloupce `unlockedAt` + `claimedAt` místo stavového enumu: stav se dá odvodit a nemůže být nekonzistentní. Checker nikdy nesahá na měny, jen claim processor — jedno místo, kde se odměna připisuje, snadno se testuje a loguje. Souběh dvou claimů téhož achievementu: buď pessimistic lock na řádek (`LockMode::PESSIMISTIC_WRITE` při načtení v processoru), nebo podmíněný `UPDATE … SET claimed_at = now WHERE id = ? AND claimed_at IS NULL` a kontrola počtu změněných řádků. Doporučeno pessimistic lock — v transakci s úpravou `Character` je čitelnější. Odměna se čte z definice v době claimu (pozdější změna odměny ovlivní nepřevzaté).
5. **Admin:** v MVP **žádné admin UI**. Definice se nasazují přes migraci/seed (Foundry story pro dev/test, data migrace pro produkci). Admin (EasyAdmin nebo vlastní API s `ROLE_ADMIN`) je samostatná větev — definice jsou díky `code` a datovému modelu na admin připravené.
6. **Kumulativní progress, ne "od odemčení".** Hráč s 60 výhrami při nasazení achievementu je dostane zpětně → proto backfill command.
7. **Soft delete:** při smazání Character zůstanou `CharacterAchievement` řádky (postava je jen soft-deleted); žádná kaskáda. Ověřit, že `ExcludeDeletedRelationExtension` nic nerozbije.

## 6. Checklist

### Fáze A — Datový model (vertical slice 1: jen definice + odemčení jednoho typu)
- [ ] Vytvořit větev `feature/achievements`
- [ ] `AchievementConditionEnum`, `AchievementTriggerEnum`
- [ ] Entita `AchievementDefinition` (+ repository přesunout vedle, upravit namespace — viz CLAUDE.md `make:entity`)
- [ ] Entita `CharacterAchievement` s unique `(character, definition)`, `unlockedAt` (not null), `claimedAt` (nullable)
- [ ] `Character::$fightsWon` + getter/`addFightWon()`
- [ ] Migrace (`make migration && make migrate`), zkontrolovat SQL ručně (unique indexy, null-konzistence series)
- [ ] Foundry factories (`AchievementDefinitionFactory`, `CharacterAchievementFactory`)
- [ ] `git add` nových souborů

### Fáze B — Evaluatory + Checker
- [ ] `AchievementConditionEvaluatorInterface`
- [ ] `EquipFirstItemEvaluator` (≥1 položka v `Equipped`) + unit test
- [ ] `EquipAllSlotsEvaluator` (všech 7 slotů bez Elixir obsazeno) + unit test, včetně hrany "elixir se nepočítá"
- [ ] `FullBackpackEvaluator` (unequipped == capacity) + unit test
- [ ] `FightsWonEvaluator` (`character->getFightsWon()`) + unit test
- [ ] `AchievementChecker`: načíst kandidáty, respektovat sérii, vyhodnotit, uložit `unlockedAt` (odměnu nepřipisuje)
- [ ] Série: cyklus, který po odemčení N zkusí rovnou N+1 (kumulativní catch-up)
- [ ] Unit testy checkeru: už splněný se nedá podruhé; série nejde přeskočit; odemčení nemění gold/diamonds
- [ ] Ochrana proti duplicitě při souběhu (unique constraint + zachycení `UniqueConstraintViolationException`)

### Fáze C — Napojení na hru
- [ ] `AchievementTriggerEvent` + `AchievementTriggerListener`
- [ ] Dispatch `InventoryChanged` z `CharacterInventoryEditProcessor` (po flush)
- [ ] Dispatch `InventoryChanged` z `ShopOfferBuyProcessor` a `CharacterInventorySellProcessor`
- [ ] Logování odemčení (kanál `game`: characterId, achievementCode)
- [ ] (Později, s fight featurou) `FightWon`: `fightsWon++` + dispatch

### Fáze D — API
- [ ] `CharacterAchievement`/read DTO s `READ_GROUP = 'achievement:read'`
- [ ] `AchievementProvider` pro `GET /api/character/achievements` (definice + stav + progress)
- [ ] Security `ROLE_USER`, jen data přihlášené postavy (`LoggedInCharacter`)
- [ ] `AchievementApiTest`: nepřihlášený 401; vrací všechny definice; odemčené mají `unlockedAt`; progress správně
- [ ] Integrační test: equip první item přes PATCH inventáře → achievement `unlocked`, odměna na postavě ještě nepřipsána

### Fáze D2 — Claim
- [ ] `status` (locked/unlocked/claimed) a `claimedAt` v read modelu
- [ ] `AchievementNotUnlockedException`, `AchievementAlreadyClaimedException` (extends `DomainException`, 422)
- [ ] `Post` operace `character/achievements/{code}/claim` (`deserialize: false`, vzor sell operace v `CharacterInventory`)
- [ ] `AchievementClaimProcessor`: transakce, lock řádku, `claimedAt`, připsání gold/diamonds, flush, log (`game`)
- [ ] Unit test processoru: odměna připsána přesně jednou, měny sedí
- [ ] `AchievementClaimApiTest`: 401 bez tokenu; 404 neznámý code; 422 locked; 200 unlocked → claimed + měny na postavě; 422 druhý claim; cizí postava nemůže claimnout cizí achievement
- [ ] Ověřit, že dvojitý claim po sobě nepřipíše odměnu dvakrát

### Fáze E — Seed a backfill
- [ ] Foundry story s definicemi: `equip_first_item`, `equip_all_slots`, `full_backpack`, série `wins` (1, 5, 50, 100 výher)
- [ ] Data migrace/seed pro produkci (idempotentní podle `code`)
- [ ] `app:achievement:evaluate-all` command (vzor: `GenerateShopRotationsCommand`, try/catch per postava, počty success/failed)
- [ ] Test commandu

### Fáze F — Dokončení
- [ ] `make test` zelené, `phpstan` bez nových chyb
- [ ] Aktualizovat `CLAUDE.md` (nový adresář `src/Achievement/`, klíčové entity)
- [ ] PR

## 7. Otevřené otázky (rozhodnout před Fází A)

1. Mají být zamčené navazující achievementy v API skryté (jen "další v řadě"), nebo vidět všechny? (Plán počítá s "vidět všechny".)
2. Jaké jsou konkrétní odměny (gold/diamonds, později i item)? Zatím jen měny. Odměna jako item by znamenala, že claim může selhat na `BackpackFullException`.
3. Počítá se "plný inventář" i s elixíry (stackují se na jednu pozici)? Plán: stejně jako `addToBackpack`, tedy počet pozic v backpacku.
4. Kdy se bude dělat fight feature — před achievementy, nebo po? Ovlivní, jestli `FightsWonEvaluator` půjde rovnou do první slice.

## 8. Doporučené pořadí (malé vertikální slice)

1. **Slice 1:** Fáze A + `EquipFirstItemEvaluator` + checker + listener z `CharacterInventoryEditProcessor` + GET endpoint. Funkční end-to-end s jedním achievementem.
2. **Slice 2:** claim endpoint (Fáze D2) — hned po prvním achievementu, aby byl celý cyklus unlock → claim ověřený na jednom případu.
3. **Slice 3:** zbylé inventářové evaluatory (`EquipAllSlots`, `FullBackpack`) + nákup/prodej triggery.
4. **Slice 4:** série + `FightsWon` + backfill command.
5. **Později:** admin, notifikace "právě odemčeno", odměna jako item, další typy podmínek.
