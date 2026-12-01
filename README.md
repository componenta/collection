# Componenta Collection

Immutable, ordered collections for PHP 8.5+. Work with keyed data, zero-based lists or lazy sequences through independent operation interfaces. PHPDoc generics support static type inference, verified with PHPStan; optional runtime constraints validate incoming values.

[Русская документация](README.ru.md) · [API and behavioral contracts](docs/contracts.md) · [CI](https://github.com/componenta/collection/actions)

## Installation

The package is currently in development and has no stable release. It requires PHP 8.5, `componenta/arrayable:^1.0` and `componenta/number:dev-main`. In a consuming Composer project, add the development repositories and explicitly allow those development versions:

```bash
composer config repositories.componenta-collection vcs https://github.com/componenta/collection
composer config repositories.componenta-number vcs https://github.com/componenta/number
composer require componenta/collection:dev-main componenta/number:dev-main
```

Repository declarations belong to the root project. A dependency's own VCS repository configuration is not inherited by Composer. Prefer compatible tagged versions once available.

## Choose a collection

| Type | When to use it |
| --- | --- |
| `Collection<TKey, TValue>` | Finite data with meaningful integer or string keys. |
| `ListCollection<TValue>` | Finite ordered values with consecutive indices starting at zero. |
| `LazyCollection<TKey, TValue>` | Deferred traversal, large inputs or bounded prefixes of an unbounded sequence. |

```php
<?php
declare(strict_types=1);

use Componenta\Collection\Collection;

$stock = Collection::ofInts(['a' => 2, 'b' => 0, 'c' => 3]);
$available = $stock->filter(static fn (int $n): bool => $n > 0);

$list = $available->values()->withAdded(4);

echo json_encode($available->toArray(), JSON_THROW_ON_ERROR), PHP_EOL;
echo json_encode($list->toArray(), JSON_THROW_ON_ERROR), PHP_EOL;
echo $stock->count(), PHP_EOL;
```

```text
{"a":2,"c":3}
[2,3,4]
3
```

The original collection remains unchanged. Keyed operations retain entry keys; list operations reindex the result. The values() conversion also preserves the runtime constraint.

## Runtime-checked values

Use `from()` for unchecked data and `of(ClassName::class, $items)` or `checked($constraint, $items)` at a validation boundary. Eager collections also provide `ofInts()`, `ofStrings()`, `ofFloats()`, `ofBools()`, `ofArrays()` and `ofObjects()`. Class constraints accept subclasses and interface implementations, including enums. `ValueConstraint::nullable()` permits null; `matching()` accepts a pure, stable predicate.

```php
<?php
declare(strict_types=1);

use Componenta\Collection\ListCollection;
use Componenta\Collection\ValueConstraint;

final readonly class Item
{
    public function __construct(public string $name, public int $price) {}
}

$items = ListCollection::of(Item::class, [
    new Item('A', 15),
    new Item('B', 20),
]);

$names = $items->mapTo(
    ValueConstraint::strings(),
    static fn (Item $item): string => $item->name,
);

echo json_encode($names->toList(), JSON_THROW_ON_ERROR), PHP_EOL;
echo $items->sum(static fn (Item $item): int => $item->price), PHP_EOL;
```

```text
["A","B"]
35
```

Runtime checks do not coerce values: a numeric string is not an integer. Selection and insertion preserve the original constraint; `map()` and `flatMap()` intentionally remove it, while `mapTo()` validates against a new constraint. PHPDoc types alone do not provide runtime validation.

## Lazy traversal

```php
<?php
declare(strict_types=1);

use Componenta\Collection\LazyCollection;

$numbers = LazyCollection::from(static function (): Generator {
    for ($n = 1; ; ++$n) {
        yield $n;
    }
});

$result = $numbers
    ->filter(static fn (int $n): bool => $n % 2 === 0)
    ->take(3)
    ->toList();

echo json_encode($result, JSON_THROW_ON_ERROR), PHP_EOL;
```

```text
[2,4,6]
```

The factory runs only when traversal starts and must produce an independently traversable source each time. For a generator that may be consumed only once, use `LazyCollection::once($source)`; derived sequences share its single traversal lease. A lazy sequence does not implicitly cache, count or sort its elements. Bound potentially infinite input with `take()` before materializing or running a full traversal.

## Operations

| Purpose | Methods |
| --- | --- |
| Read and search | `first`, `last`, `contains`, `find`, `findKey`, `some`, `every`, `none` |
| Transform and select | `map`, `mapTo`, `flatMap`, `filter`, `reject`, `reduce`, `each` |
| Window and organize | `take`, `skip`, `slice`, `chunk`, `partition`, `groupBy`, `keyBy`, `sort`, `sortBy`, `reverse` |
| Combine and deduplicate | `concat`, `merge`, `unique`, `uniqueBy`, `intersect`, `diff` |
| Convert | `toArray`, `toList`, `keys`, `values`, `lazy`, `collect`, `collectList` |

Finite collections additionally provide random access and immutable updates. Not every operation belongs to every collection type: see the [operation reference](docs/contracts.md#operation-reference) for availability and exact behavior.

## Numeric aggregation

```php
<?php
declare(strict_types=1);

use Componenta\Collection\ListCollection;

$numbers = ListCollection::ofInts([1, 2, 3]);

echo json_encode([
    $numbers->sum(),
    $numbers->product(),
    $numbers->average(),
    $numbers->min(),
    $numbers->max(),
], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), PHP_EOL;
```

```text
[6,6,2.0,1,3]
```

All numeric operations delegate to [Componenta Number](https://github.com/componenta/number). Sum, product and average accept an optional numeric selector receiving the value and key. Without a selector they require finite native integers or floats. Empty sum and product return integer zero and one; empty average and numeric extrema throw a domain exception. An explicit comparator on min/max returns the original element, including nonnumeric values.

## Compose only the capabilities you need

`CollectionInterface<TKey, TValue>` is a minimal, covariant contract for finite read access. Independent interfaces such as `Rejectable`, `Mappable`, `Reducible` and `NumericAggregatable` describe individual operations. The concrete classes explicitly implement their supported capabilities; read-only capability interfaces are covariant where appropriate.

Reusable traits in `Componenta\Collection\Traits` work without inheritance from the built-in collections:

```php
<?php
declare(strict_types=1);

use Componenta\Collection\Reducible;
use Componenta\Collection\Traits\Reducing;

/** @implements Reducible<int, int> */
final readonly class Scores implements Reducible
{
    /** @use Reducing<int, int> */
    use Reducing;

    /** @param list<int> $scores */
    public function __construct(private array $scores) {}

    /** @return iterable<int, int> */
    protected function itemsForTraversal(): iterable
    {
        return $this->scores;
    }
}

echo (new Scores([1, 2, 3]))->reduce(
    static fn (int $sum, int $score): int => $sum + $score,
    0,
), PHP_EOL;
```

```text
6
```

See the [capability contracts](docs/contracts.md#capability-contracts) for the complete list of interfaces and trait requirements.

## Guarantees and limits

- Immutability is shallow: objects and nested references are not deep-copied.
- Keyed construction, concat and keyBy reject duplicate keys; with and merge explicitly overwrite. Lists discard incoming keys. Null is a present value, not a missing entry.
- Membership uses PHP strict equality. Sorting is stable with an explicit comparator.
- Callbacks receive values and keys; reducers also receive the accumulator. Invalid callback types and source exceptions propagate.
- PHP serialization supports unchecked finite collections only; lazy collections, runtime constraints and array data containing resources are rejected. Do not unserialize untrusted data.
- Strict membership is indexed for large scalar/object inputs, with native comparison for arrays and resources. Hash collisions and recursive array comparison retain PHP's limitations. Bound untrusted input sizes.

For exception behavior, materialization, serialization and complexity details, read the [behavioral contracts](docs/contracts.md).

## Development

Run these commands from a source checkout, not the exported dependency package:

```bash
composer install
composer test
composer test:standalone
composer test:docs
composer analyse
composer test:types
composer coverage
composer mutate
composer bench
```

CI runs on PHP 8.5, with PHPStan at its maximum level and minimum line and mutation coverage thresholds of 90%. The documentation check executes the examples in both README files. CI also verifies installation of the exported package in a clean consumer. Coverage and mutation testing require a coverage driver.

[MIT license](LICENSE).
