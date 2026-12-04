# Soft delete: `Character` and `Item`

## Goal and scope

- Learn how soft delete works by building it ourselves.
- In scope: `Character`, `Item`.
- Out of scope: all other entities, restore endpoint, purge after a grace period, GDPR anonymisation.

## Data flow

```
DELETE /api/character -> provider -> delete processor -> $character->softDelete() -> flush -> UPDATE
Sell / use last unit  -> processor -> $item->softDelete() + remove($inventory) -> flush
Any read              -> SoftDeleteFilter adds "deleted_at IS NULL"
```

API contract does not change: same routes, `DELETE /api/character` still returns 204, `deletedAt` is never serialized.

## Decisions

| Decision                                          | Why                                                                                                                                                                                                                                                             | 
|---------------------------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Trait + interface, not a base class               | PHP has single inheritance. The interface is what the filter checks.                                                                                                                                                                                            |
| Explicit `softDelete()`, no `onFlush` listener    | `Character` has `orphanRemoval: true` on four collections, which also cascades `remove()`. A listener that rescues the character would still have to deal with its inventory, elixirs, rotations and friends being deleted. Not calling `remove()` avoids that. |
| Trade-off of the above                            | `remove()` on these two entities still hard deletes. Tests must guard it. A listener makes sense once many places delete many soft-deletable entities.                                                                                                          |
| `email` and `username` stay reserved after delete | Restore can never collide. Reuse would need partial unique indexes.                                                                                                                                                                                             |
| Character's children stay untouched               | A later restore returns the character complete.                                                                                                                                                                                                                 |

## Phase 0: understand and pin current behaviour

- [ ] Read the Doctrine docs on SQL filters.
- [ ] Read `testDeleteMineCharacterDeletesUserAccount` in `src/Character/Character/CharacterApiTest.php`.
- [ ] Write a test: delete a character that has inventory, an active elixir, a shop rotation and is someone else's friend. Note what happens today.

## Phase 1: shared mechanism (`src/Support/SoftDelete/`)

- [ ] `interface SoftDeletableInterface` with `softDelete()`, `isDeleted()`, `getDeletedAt()`.
- [ ] `trait SoftDeletableTrait`
  - nullable `DateTimeImmutable $deletedAt` column
  - `softDelete()`: set the time only if not already deleted
- [ ] `class SoftDeleteFilter extends SQLFilter`
  - `addFilterConstraint()`: if the entity does not implement the interface, return an empty string; otherwise return "`<alias>`.deleted_at IS NULL"
- [ ] Register the filter in `config/packages/doctrine.yaml` under `orm.filters`, enabled by default.
- [ ] Unit test for the trait (`*UnitTest.php`).
- [ ] `git add` the new files.

## Phase 2: `Item`

- [ ] `Item implements SoftDeletableInterface`, `use SoftDeletableTrait`.
- [ ] `make migration`, review the SQL, `make migrate`.
- [ ] `CharacterInventorySellProcessor`: replace `remove($data->getItem())` with soft delete. The inventory row is still removed.
- [ ] `CharacterInventoryUseProcessor`: the same.
- [ ] Test: after selling, the item is not found normally, but exists with the filter disabled and has `deletedAt`.
- [ ] Test: the same after using the last elixir.
- [ ] Test: selling one unit of a stack does not delete the item.

Note: once the inventory row is gone, a deleted `Item` no longer says who owned it. If you want that history, it needs its own design (for example a transaction log).

## Phase 3: `Character`

- [ ] `Character implements SoftDeletableInterface`, `use SoftDeletableTrait`, no serialization group on `deletedAt`.
- [ ] Migration.
- [ ] `class CharacterDeleteProcessor implements ProcessorInterface` in `src/Character/Character/`: call `softDelete()`, flush, log.
- [ ] Set it as `processor` on the `Delete` operation.
- [ ] Extend the existing delete test: row still exists with the filter disabled, children are still there.

## Phase 4: consequences of a deleted `Character`

Write the test first for each. The expectations about current framework behaviour are assumptions until a test confirms them.

### Auth
- [ ] Login returns the same error as invalid credentials.
- [ ] A previously issued JWT returns 401.
- [ ] Password reset request returns the usual neutral message and creates no token.
- [ ] Reset password and verify email with an old token fail cleanly, not with 500. The DB `onDelete: 'CASCADE'` no longer fires, so the token survives.

### Uniqueness
The filter also hides deleted rows from `findOneBy` and `UniqueEntity`, while the DB unique index still sees them. Expected result without a fix: 500.

- [ ] Test: register with a deleted character's email, then with its username.
- [ ] Test: `PATCH /api/character` to a deleted character's username.
- [ ] `CharacterRepository`: a method that checks whether an email or username is taken, **including deleted** rows. Disable the filter and re-enable it in `finally`.
- [ ] Use it in `RegisterProcessor`.
- [ ] Point `UniqueEntity` at it with the `repositoryMethod` option.

### Visibility to other players
- [ ] `GET /api/character/{id}` returns 404.
- [ ] Adding a deleted character as a friend returns not found.
- [ ] Leaderboard entries, ranks and total count skip deleted characters.
- [ ] `GET /api/friends`, `GET /api/friends/{id}` and `GET /api/character` when a friend is deleted. Relations pointing at a hidden row may throw `EntityNotFoundException`. Filter them out in the query, keep the relation in the DB.
- [ ] Daily shop rotation command skips deleted characters.

## Phase 5: finish

- [ ] Search for other `remove(` calls on `Character` or `Item` (including stories and commands).
- [ ] Check native SQL, which the filter does not touch.
- [ ] `make test` and static analysis pass.
- [ ] Delete or move this `plan.md` before merging, if you do not want it in `main`.

## Things to remember

- `find()` can return an entity already loaded in memory without querying. Clear the entity manager in tests.
- Disabling the filter is global for the entity manager. Always re-enable it.
- Soft delete is not GDPR erasure.
