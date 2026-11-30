# Componenta Collection

Immutable keyed collections, lists and lazy sequences for PHP 8.5+.
PHPDoc generics support PHPStan/Psalm; optional runtime guards reject invalid elements.

```bash
composer require componenta/collection
```

```php
use Componenta\Collection\Collection;
use Componenta\Collection\ListCollection;
use Componenta\Collection\LazyCollection;
use Componenta\Collection\ValueConstraint;

$users = ListCollection::of(User::class, $repository->findAll());
$names = $users
    ->filter(static fn (User $u): bool => $u->active)
    ->mapTo(ValueConstraint::strings(), static fn (User $u): string => $u->name)
    ->take(20);

$numbers = ListCollection::ofInts([1, 2, 3]);
$extended = $numbers->withAdded(4); // original remains unchanged

$byId = Collection::of(User::class, $usersById);
$byName = $byId->keyBy(static fn (User $u): string => $u->name);

$firstHundred = LazyCollection::from(
    static fn (): iterable => $repository->iterateAll(),
)->filter(static fn (User $u): bool => $u->active)
  ->take(100)
  ->toList();
```

[Русская документация](README.ru.md) · [Contract details](docs/contracts.md)

## Types

- `Collection<TKey, TValue>`: finite insertion-ordered map of canonical PHP array keys.
- `ListCollection<TValue>`: finite zero-based list; incoming keys are discarded.
- `LazyCollection<TKey, TValue>`: sequence without random access or implicit count/materialization.
- `CollectionInterface<TKey, TValue>`: covariant finite read contract extending Arrayable, Countable and IteratorAggregate.
- `ValueConstraint<T>`: runtime validation independent of the static generic type.

Factories `from`, `of` (class/interface/enum), `checked`, `ofStrings`, `ofInts`, `ofFloats`, `ofBools`, `ofArrays`, `ofObjects` are available on eager collections. `ValueConstraint::nullable()` permits null; `matching()` accepts a pure stable predicate and does not claim a narrower generic type.

Use checked() or of() at a validation boundary for values of unknown type: the guard determines the generic output. Type-preserving operations retain the runtime constraint. `map` and `flatMap` deliberately remove it; `mapTo` installs and checks a new constraint. An unchecked generic is not a runtime guarantee.

## Composable contracts

Depend on the smallest capability your code needs, such as Rejectable, Searchable, Mappable or NumericAggregatable, instead of requiring a concrete collection or enlarging CollectionInterface. Built-in collections explicitly implement supported capabilities; finite and lazy capabilities differ.

Reusable implementations are available in Componenta\Collection\Traits. For example Rejecting uses the receiver's filter operation; Reducing uses a protected iterable traversal hook. A third-party collection can implement one capability without implementing the base collection interface.

See [capability contracts and trait requirements](docs/contracts.md#capability-contracts).

## Semantics

- All eager collections are shallowly immutable. Objects inside are not frozen or cloned.
- Keyed construction and `keyBy`/`concat` reject collisions. `with` and `merge` explicitly overwrite. Keys PHP would coerce are rejected on iteration or lookup; already-coerced native array keys cannot be recovered.
- Lists reindex after selection, deletion, grouping within each group, and sorting.
- Comparisons for membership and set-like operations are strict. Sorting takes an explicit comparator and is stable.
- Missing keys throw; present null is distinct from absence. `first` and `last` throw on empty collections.
- Lazy factories must provide a fresh or independently traversable source on every traversal. Use `once` for one-shot input; derived sequences share its single traversal lease. No implicit cache.
- `toArray` preserves keys; nested collection values and domain objects are not recursively serialized.
- Native PHP serialization supports unchecked finite collections only. Checked collections and lazy sources cannot be serialized. Restore untrusted data through an application-defined safe format and checked factories, not PHP object deserialization.
- `reduce` supplies explicit aggregation semantics. No implicit arithmetic coercion or precision policy is imposed.

## Numeric aggregation

All three collection classes provide `sum`, `product`, `average`, `min` and `max`. Numeric arithmetic is delegated to [Componenta Number](https://github.com/componenta/number), not reimplemented.

```php
$numbers = ListCollection::ofInts([1, 2, 3]);
$numbers->sum();     // 6
$numbers->product(); // 6
$numbers->average(); // 2.0
$numbers->min();     // 1
$numbers->max();     // 3

$total = $orders->sum(static fn (Order $order): int => $order->amountInCents);
$largest = $orders->max(static fn (Order $a, Order $b): int => $a->amountInCents <=> $b->amountInCents);
```

Selectors for sum, product and average receive the value and key. Without a selector, only finite native ints and floats are accepted. The optional comparator on min/max retains the generic element-returning behavior. Lazy sequences aggregate in one pass without materializing intermediate data; use take() for bounded prefixes.

**Development dependency:** Number is not tagged yet. This repository temporarily requires `componenta/number:dev-main` and includes its VCS repository for root development installs. A consuming root project must make that VCS package available and allow the dev version. Before a stable Collection release, replace the development constraint with the first compatible stable Number version.

## Development

```bash
composer install
composer test:standalone
composer test
composer analyse
composer coverage
composer mutate
composer bench
```

Coverage and mutation testing require a coverage driver. CI targets PHP 8.5, max-level PHPStan, 90% line coverage and 90% mutation score. Targets are quality gates, not measured results.
