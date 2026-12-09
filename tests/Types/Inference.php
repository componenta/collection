<?php

declare(strict_types=1);

namespace Componenta\Collection\Tests\Types;

use Componenta\Collection\Collection;
use Componenta\Collection\Filterable;
use Componenta\Collection\Rejectable;
use Componenta\Collection\Mappable;
use Componenta\Collection\FlatMappable;
use Componenta\Collection\Reducible;
use Componenta\Collection\Visitable;
use Componenta\Collection\Searchable;
use Componenta\Collection\KeySearchable;
use Componenta\Collection\Quantifiable;
use Componenta\Collection\Sortable;
use Componenta\Collection\Partitionable;
use Componenta\Collection\Deduplicatable;
use Componenta\Collection\Chunkable;
use Componenta\Collection\Groupable;
use Componenta\Collection\Keyable;
use Componenta\Collection\Extremable;
use Componenta\Collection\NumericAggregatable;
use Componenta\Collection\ListCollection;
use Componenta\Collection\ValueConstraint;
use function PHPStan\Testing\assertType;

final class User
{
    public function __construct(public string $name) {}
}

function checkTypes(): void
{
    $users = ListCollection::of(User::class, [new User('Ada')]);
    assertType('Componenta\Collection\ListCollection<Componenta\Collection\Tests\Types\User>', $users);
    assertType('Componenta\Collection\Tests\Types\User', $users->first());
    $names = $users->map(static fn (User $u): string => $u->name);
    assertType('Componenta\Collection\ListCollection<string>', $names);
    assertType('list<string>', $names->toArray());

    $ints = ListCollection::checked(ValueConstraint::ints(), [1, 2]);
    assertType('Componenta\Collection\ListCollection<int>', $ints);
    assertType('int', $ints->filter(static fn (int $n): bool => $n > 1)->first());

    assertType('float|int', $ints->sum());
    assertType('float', $ints->average());
    assertType('float|int', $ints->min());
    assertType('Componenta\Collection\Tests\Types\User', $users->max(static fn (User $a, User $b): int => $a->name <=> $b->name));
    assertType('float|int', $users->sum(static fn (User $u): int => strlen($u->name)));
    assertType('float', $ints->lazy()->average());

    $keyed = Collection::from(['first' => new User('Ada')]);
    assertType('Componenta\Collection\Tests\Types\User', $keyed->first());
    $lazy = $users->lazy()->map(static fn (User $u): string => $u->name);
    assertType('list<string>', $lazy->toList());
}


/**
 * @param \Componenta\Collection\Mappable<string, User> $source
 * @return iterable<string, string>
 */
function mappedCapability(\Componenta\Collection\Mappable $source): iterable
{
    return $source->map(static fn (User $user): string => $user->name);
}

/**
 * @param \Componenta\Collection\FlatMappable<string, User> $source
 * @return iterable<int, string>
 */
function flattenedCapability(\Componenta\Collection\FlatMappable $source): iterable
{
    return $source->flatMap(static fn (User $user): array => [$user->name]);
}

/** @param \Componenta\Collection\KeySearchable<string, User> $source */
function searchCapability(\Componenta\Collection\KeySearchable $source): void
{
    assertType('string|null', $source->findKey(static fn (User $user): bool => $user->name === 'Ada'));
}

/** @param \Componenta\Collection\Searchable<string, User> $source */
function valueSearchCapability(\Componenta\Collection\Searchable $source): void
{
    assertType('Componenta\Collection\Tests\Types\User', $source->find(static fn (User $user): bool => $user->name === 'Ada'));
}


/**
 * @param iterable<string, mixed> $raw
 */
function guardedBoundary(iterable $raw): void
{
    $checked = Collection::checked(ValueConstraint::ints(), $raw);
    assertType('Componenta\Collection\Collection<string, int>', $checked);
    assertType('int', $checked->first());
    $users = ListCollection::of(User::class, $raw);
    assertType('Componenta\Collection\ListCollection<Componenta\Collection\Tests\Types\User>', $users);
    assertType('Componenta\Collection\Tests\Types\User', $users->first());
    assertType('Componenta\Collection\ListCollection<int>', ListCollection::checked(ValueConstraint::ints(), $raw));
    $convert = static fn (mixed $value): mixed => $value;
    assertType('Componenta\Collection\Collection<string, string>', $checked->mapTo(ValueConstraint::strings(), $convert));
    assertType('Componenta\Collection\ListCollection<string>', $users->mapTo(ValueConstraint::strings(), $convert));
    assertType('Componenta\Collection\LazyCollection<string, string>', $checked->lazy()->mapTo(ValueConstraint::strings(), $convert));
}

/**
 * @param \Componenta\Collection\Concatenable<mixed, int> $target
 * @return \Componenta\Collection\Concatenable<mixed, int>
 */
function appendArbitraryInputKeys(\Componenta\Collection\Concatenable $target): \Componenta\Collection\Concatenable
{
    return $target->concat(['a' => 1, 'b' => 2]);
}

function listAcceptsArbitraryInputKeys(): void
{
    appendArbitraryInputKeys(ListCollection::ofInts([1, 2]));
}


/** @param iterable<string, mixed> $raw */
function checkLazyGuardInference(iterable $raw): void
{
    $from = \Componenta\Collection\LazyCollection::from(static fn (): iterable => $raw, ValueConstraint::ints());
    assertType('Componenta\Collection\LazyCollection<string, int>', $from);
    assertType('int', $from->first());
    $once = \Componenta\Collection\LazyCollection::once($raw, ValueConstraint::strings());
    assertType('Componenta\Collection\LazyCollection<string, string>', $once);
    assertType('string', $once->first());
    $plain = \Componenta\Collection\LazyCollection::from(static fn (): iterable => $raw);
    assertType('Componenta\Collection\LazyCollection<string, mixed>', $plain);
    assertType('Componenta\Collection\LazyCollection<string, mixed>', \Componenta\Collection\LazyCollection::once($raw));
    assertType('Componenta\Collection\Collection<string, int>', Collection::ofInts($raw));
    assertType('Componenta\Collection\ListCollection<string>', ListCollection::ofStrings($raw));
}


class BaseEntry
{
    public function __construct(public readonly int $id) {}
}

final class SpecializedEntry extends BaseEntry {}

/**
 * @param Filterable<array-key, BaseEntry>&Rejectable<array-key, BaseEntry>&Mappable<array-key, BaseEntry>&FlatMappable<array-key, BaseEntry> $source
 */
function acceptsBroadTransformations(Filterable&Rejectable&Mappable&FlatMappable $source): void
{
    $predicate = static fn (BaseEntry $value, int|string $key): bool => $value->id > 0;
    $filtered = $source->filter($predicate);
    $rejected = $source->reject($predicate);
    $mapped = $source->map(static fn (BaseEntry $value): int => $value->id);
    $checked = $source->mapTo(ValueConstraint::ints(), static fn (BaseEntry $value): mixed => $value->id);
    $flattened = $source->flatMap(static fn (BaseEntry $value): array => [$value->id]);
    foreach ($mapped as $value) {
        assertType('int', $value);
    }
}

/**
 * @param Searchable<array-key, BaseEntry>&KeySearchable<array-key, BaseEntry>&Quantifiable<array-key, BaseEntry>&Reducible<array-key, BaseEntry>&Visitable<array-key, BaseEntry>&Extremable<BaseEntry>&NumericAggregatable<array-key, BaseEntry> $source
 */
function acceptsBroadReaders(Searchable&KeySearchable&Quantifiable&Reducible&Visitable&Extremable&NumericAggregatable $source): void
{
    $predicate = static fn (BaseEntry $value, int|string $key): bool => $value->id > 0;
    assertType('Componenta\Collection\Tests\Types\BaseEntry', $source->find($predicate));
    assertType('int|string|null', $source->findKey($predicate));
    assertType('bool', $source->some($predicate));
    assertType('int', $source->reduce(static fn (int $sum, BaseEntry $value): int => $sum + $value->id, 0));
    $source->each(static function (BaseEntry $value): void {});
    assertType('Componenta\Collection\Tests\Types\BaseEntry', $source->max(static fn (BaseEntry $a, BaseEntry $b): int => $a->id <=> $b->id));
    assertType('float|int', $source->sum(static fn (BaseEntry $value): int => $value->id));
}

/**
 * @param Sortable<array-key, BaseEntry>&Partitionable<array-key, BaseEntry>&Deduplicatable<array-key, BaseEntry>&Chunkable<array-key, BaseEntry>&Groupable<array-key, BaseEntry>&Keyable<array-key, BaseEntry> $source
 */
function acceptsBroadFiniteOperations(Sortable&Partitionable&Deduplicatable&Chunkable&Groupable&Keyable $source): void
{
    $sorted = $source->sort(static fn (BaseEntry $a, BaseEntry $b): int => $a->id <=> $b->id);
    $parts = $source->partition(static fn (BaseEntry $value): bool => $value->id > 0);
    $unique = $source->uniqueBy(static fn (BaseEntry $value): int => $value->id);
    $chunks = $source->chunk(2);
    $groups = $source->groupBy(static fn (BaseEntry $value): int => $value->id % 2);
    $keyed = $source->keyBy(static fn (BaseEntry $value): int => $value->id);
}

function checkCapabilityVariance(): void
{
    $list = ListCollection::of(SpecializedEntry::class, [new SpecializedEntry(1)]);
    $keyed = Collection::of(SpecializedEntry::class, ['id' => new SpecializedEntry(1)]);
    foreach ([$list, $keyed] as $source) {
        acceptsBroadTransformations($source);
        acceptsBroadReaders($source);
        acceptsBroadFiniteOperations($source);
        acceptsBroadTransformations($source->lazy());
        acceptsBroadReaders($source->lazy());
    }
}


function checkTypedEmptyCollections(): void
{
    $list = ListCollection::ofInts();
    assertType('Componenta\Collection\ListCollection<int>', $list);
    assertType('int', $list->withAdded(1)->first());

    $keyed = Collection::ofInts();
    $updated = $keyed->with('id', 1);
    assertType('int', $updated->get('id'));
}

/**
 * A third-party implementation need not extend or implement the finite
 * collection interface to reuse generic algorithms.
 *
 * @template T
 * @implements Filterable<int, T>
 * @implements Rejectable<int, T>
 * @implements Reducible<int, T>
 * @implements \Componenta\Collection\ListConvertible<T>
 */
final readonly class ExternalList implements Filterable, Rejectable, Reducible, \Componenta\Collection\ListConvertible
{
    /** @use \Componenta\Collection\Traits\Rejecting<int, T> */
    use \Componenta\Collection\Traits\Rejecting;

    /** @use \Componenta\Collection\Traits\Reducing<int, T> */
    use \Componenta\Collection\Traits\Reducing;

    /** @param list<T> $items */
    public function __construct(private array $items) {}

    /** @return iterable<int, T> */
    protected function itemsForTraversal(): iterable
    {
        return $this->items;
    }

    /**
     * @param callable(T, int): bool $predicate
     * @return static
     */
    public function filter(callable $predicate): static
    {
        $items = [];
        foreach ($this->items as $index => $value) {
            if ($predicate($value, $index)) {
                $items[] = $value;
            }
        }

        return new self($items);
    }

    /** @return list<T> */
    public function toList(): array
    {
        return $this->items;
    }
}

function checkExternalTraitInference(): void
{
    $custom = new ExternalList([new User('Ada'), new User('Bob')]);
    $selected = $custom->reject(static fn (User $user): bool => $user->name === 'Bob');
    assertType('list<Componenta\Collection\Tests\Types\User>', $selected->toList());
    $count = $selected->reduce(static fn (int $count, User $user): int => $count + 1, 0);
    assertType('int<0, max>', $count);
}
