<?php

declare(strict_types=1);

namespace Componenta\Collection;

use Componenta\Collection\Internal\SerializedItems;
use OutOfBoundsException;
use Traversable;
use Componenta\Collection\Traits\Rejecting;
use Componenta\Collection\Traits\Reducing;
use Componenta\Collection\Traits\Visiting;
use Componenta\Collection\Traits\Finding;
use Componenta\Collection\Traits\FindingKeys;
use Componenta\Collection\Traits\Quantifying;
use Componenta\Collection\Traits\CheckingContainment;
use Componenta\Collection\Traits\ReadingFirst;
use Componenta\Collection\Traits\Windowing;
use Componenta\Collection\Traits\SetOperations;
use Componenta\Collection\Traits\NumericAggregating;
use Componenta\Collection\Traits\Extremizing;

/**
 * Immutable, zero-based sequence. Incoming iterable keys are discarded.
 *
 * @template TValue
 * @implements CollectionInterface<int, TValue>
 * @implements Filterable<int, TValue>
 * @implements Rejectable<int, TValue>
 * @implements Mappable<int, TValue>
 * @implements FlatMappable<int, TValue>
 * @implements Reducible<int, TValue>
 * @implements Visitable<int, TValue>
 * @implements Searchable<int, TValue>
 * @implements KeySearchable<int, TValue>
 * @implements Quantifiable<int, TValue>
 * @implements FirstReadable<TValue>
 * @implements LastReadable<TValue>
 * @implements Chunkable<int, TValue>
 * @implements Partitionable<int, TValue>
 * @implements Groupable<int, TValue>
 * @implements Keyable<int, TValue>
 * @implements Sortable<int, TValue>
 * @implements Deduplicatable<int, TValue>
 * @implements NumericAggregatable<int, TValue>
 * @implements Extremable<TValue>
 * @implements IndexAccessible<TValue>
 * @implements IndexUpdatable<TValue>
 * @implements Appendable<TValue>
 * @implements Concatenable<mixed, TValue>
 * @implements ListConvertible<TValue>
 * @implements KeysAccessible<int>
 * @implements ValuesAccessible<TValue>
 * @implements LazyConvertible<int, TValue>
 * @implements CollectionConvertible<TValue>
 */
final readonly class ListCollection implements
    CollectionInterface,
    Filterable,
    Rejectable,
    Mappable,
    FlatMappable,
    Reducible,
    Visitable,
    Searchable,
    KeySearchable,
    Quantifiable,
    Containable,
    FirstReadable,
    LastReadable,
    Takeable,
    Skippable,
    Sliceable,
    Chunkable,
    Partitionable,
    Groupable,
    Keyable,
    Sortable,
    Reversible,
    Deduplicatable,
    SetOperable,
    NumericAggregatable,
    Extremable,
    IndexAccessible,
    IndexUpdatable,
    Clearable,
    Appendable,
    Concatenable,
    ListConvertible,
    KeysAccessible,
    ValuesAccessible,
    LazyConvertible,
    CollectionConvertible
{
    /** @use Rejecting<int, TValue> */
    use Rejecting;

    /** @use Reducing<int, TValue> */
    use Reducing;

    /** @use Visiting<int, TValue> */
    use Visiting;

    /** @use Finding<int, TValue> */
    use Finding;

    /** @use FindingKeys<int, TValue> */
    use FindingKeys;

    /** @use Quantifying<int, TValue> */
    use Quantifying;

    /** @use CheckingContainment<int, TValue> */
    use CheckingContainment;

    /** @use ReadingFirst<int, TValue> */
    use ReadingFirst;

    use Windowing;

    /** @use SetOperations<int, TValue> */
    use SetOperations;

    /** @use NumericAggregating<int, TValue> */
    use NumericAggregating;

    /** @use Extremizing<int, TValue> */
    use Extremizing;

    /** @param Collection<int, TValue> $collection */
    private function __construct(private Collection $collection)
    {
    }

    /**
     * @return array{items: list<TValue>}
     * @throws \LogicException If a runtime constraint is attached or array data contains resources.
     */
    public function __serialize(): array
    {
        if ($this->constraint() !== null) {
            throw new \LogicException('A checked collection cannot be serialized.');
        }

        $items = $this->toList();
        SerializedItems::assertSerializableValues($items);

        return ['items' => $items];
    }

    /**
     * @param array<array-key, mixed> $data
     * @throws \UnexpectedValueException If the representation is invalid.
     */
    public function __unserialize(array $data): void
    {
        $items = SerializedItems::read($data);
        if (!array_is_list($items)) {
            throw new \UnexpectedValueException('Invalid serialized list indices.');
        }

        // Generic value types of unchecked collections are erased.
        /** @var list<TValue> $items */
        $this->collection = Collection::from($items);
    }

    /**
     * @template V
     * @param iterable<mixed, V> $items
     * @return self<V>
     */
    public static function from(iterable $items = []): self
    {
        return new self(Collection::from(is_array($items) ? array_values($items) : self::entries($items)));
    }

    /**
     * @template V
     * @param ValueConstraint<V> $constraint
     * @param iterable<mixed, mixed> $items
     * @return self<V>
     */
    public static function checked(ValueConstraint $constraint, iterable $items = []): self
    {
        return new self(Collection::checked($constraint, is_array($items) ? array_values($items) : self::entries($items)));
    }

    /**
     * @template V of object
     * @param class-string<V> $class
     * @param iterable<mixed, mixed> $items
     * @return self<V>
     */
    public static function of(string $class, iterable $items = []): self
    {
        return self::checked(ValueConstraint::instanceOf($class), $items);
    }

    /**
     * @param iterable<mixed, mixed> $items
     * @return self<string>
     */
    public static function ofStrings(iterable $items = []): self
    {
        return self::checked(ValueConstraint::strings(), $items);
    }

    /**
     * @param iterable<mixed, mixed> $items
     * @return self<int>
     */
    public static function ofInts(iterable $items = []): self
    {
        return self::checked(ValueConstraint::ints(), $items);
    }

    /**
     * @param iterable<mixed, mixed> $items
     * @return self<float>
     */
    public static function ofFloats(iterable $items = []): self
    {
        return self::checked(ValueConstraint::floats(), $items);
    }

    /**
     * @param iterable<mixed, mixed> $items
     * @return self<bool>
     */
    public static function ofBools(iterable $items = []): self
    {
        return self::checked(ValueConstraint::bools(), $items);
    }

    /**
     * @param iterable<mixed, mixed> $items
     * @return self<array<array-key, mixed>>
     */
    public static function ofArrays(iterable $items = []): self
    {
        return self::checked(ValueConstraint::arrays(), $items);
    }

    /**
     * @param iterable<mixed, mixed> $items
     * @return self<object>
     */
    public static function ofObjects(iterable $items = []): self
    {
        return self::checked(ValueConstraint::objects(), $items);
    }

    /**
     * @template K of array-key
     * @template V
     * @param Collection<K, V> $collection
     * @return self<V>
     */
    public static function fromCollection(Collection $collection): self
    {
        return new self($collection->reindexed());
    }

    /**
     * @template V
     * @param iterable<mixed, V> $items
     * @return \Generator<int, V>
     */
    private static function entries(iterable $items, int $start = 0): \Generator
    {
        foreach ($items as $value) {
            yield $start++ => $value;
        }
    }

    /** @return ValueConstraint<TValue>|null */
    public function constraint(): ?ValueConstraint
    {
        return $this->collection->constraint;
    }

    /** @return list<TValue> */
    public function toArray(): array
    {
        return $this->collection->toList();
    }

    /** @return list<TValue> */
    public function toList(): array
    {
        return $this->toArray();
    }

    /** @return iterable<int, TValue> */
    protected function itemsForTraversal(): iterable
    {
        return $this->collection->toArray();
    }

    /** @return Traversable<int, TValue> */
    public function getIterator(): Traversable
    {
        return $this->collection->getIterator();
    }

    public function count(): int
    {
        return $this->collection->count();
    }

    public function isEmpty(): bool
    {
        return $this->collection->isEmpty();
    }

    public function has(int $index): bool
    {
        return $this->collection->has($index);
    }

    /** @return TValue */
    public function get(int $index): mixed
    {
        return $this->collection->get($index);
    }

    /**
     * @template D
     * @param D $default
     * @return TValue|D
     */
    public function getOrDefault(int $index, mixed $default = null): mixed
    {
        return $this->collection->getOrDefault($index, $default);
    }

    /** @return TValue */
    public function last(): mixed
    {
        return $this->collection->last();
    }

    /**
     * @param TValue $value
     * @return static
     */
    #[\NoDiscard]
    public function withAdded(mixed $value): static
    {
        return new self($this->collection->with($this->count(), $value));
    }

    /**
     * @param iterable<mixed, TValue> $items
     * @return static
     */
    #[\NoDiscard]
    public function withAddedAll(iterable $items): static
    {
        return new self($this->collection->concat(self::entries($items, $this->count())));
    }

    /**
     * Replace an existing index. Use withAdded to append.
     *
     * @param TValue $value
     * @return static
     */
    #[\NoDiscard]
    public function with(int $index, mixed $value): static
    {
        if (!$this->has($index)) {
            throw new OutOfBoundsException('Unknown list index.');
        }

        return new self($this->collection->with($index, $value));
    }

    /** @return static */
    #[\NoDiscard]
    public function without(int $index): static
    {
        return new self($this->collection->without($index)->reindexed());
    }

    /** @return static */
    #[\NoDiscard]
    public function clear(): static
    {
        return new self($this->collection->clear());
    }

    /**
     * @template R
     * @param callable(TValue, int): R $mapper
     * @return self<R>
     */
    #[\NoDiscard]
    public function map(callable $mapper): self
    {
        return new self($this->collection->map($mapper));
    }

    /**
     * @template R
     * @param ValueConstraint<R> $constraint
     * @param callable(TValue, int): mixed $mapper
     * @return self<R>
     */
    #[\NoDiscard]
    public function mapTo(ValueConstraint $constraint, callable $mapper): self
    {
        return new self($this->collection->mapTo($constraint, $mapper));
    }

    /**
     * @template R
     * @param callable(TValue, int): iterable<mixed, R> $mapper
     * @return self<R>
     */
    #[\NoDiscard]
    public function flatMap(callable $mapper): self
    {
        return $this->collection->flatMap($mapper);
    }

    /**
     * @param callable(TValue, int): bool $predicate
     * @return static
     */
    #[\NoDiscard]
    public function filter(callable $predicate): static
    {
        return new self($this->collection->filter($predicate)->reindexed());
    }

    /** @return static */
    #[\NoDiscard]
    public function slice(int $offset, ?int $length = null): static
    {
        return new self($this->collection->slice($offset, $length)->reindexed());
    }

    /** @return self<self<TValue>> */
    #[\NoDiscard]
    public function chunk(int $size): self
    {
        return $this->collection->chunk($size)->map(
            static fn (Collection $chunk): self => new self($chunk->reindexed()),
        );
    }

    /**
     * @param callable(TValue, int): bool $predicate
     * @return array{static, static}
     */
    #[\NoDiscard]
    public function partition(callable $predicate): array
    {
        [$yes, $no] = $this->collection->partition($predicate);

        return [new self($yes->reindexed()), new self($no->reindexed())];
    }

    /**
     * @template K of array-key
     * @param callable(TValue, int): K $selector
     * @return Collection<K, self<TValue>>
     */
    #[\NoDiscard]
    public function groupBy(callable $selector): Collection
    {
        return $this->collection->groupBy($selector)->map(
            static fn (Collection $group): self => new self($group->reindexed()),
        );
    }

    /**
     * @template K of array-key
     * @param callable(TValue, int): K $selector
     * @return Collection<K, TValue>
     */
    #[\NoDiscard]
    public function keyBy(callable $selector): Collection
    {
        return $this->collection->keyBy($selector);
    }

    /**
     * @param callable(TValue, TValue): int $compare
     * @return static
     */
    #[\NoDiscard]
    public function sort(callable $compare): static
    {
        return new self($this->collection->sort($compare)->reindexed());
    }

    /**
     * @template S
     * @param callable(TValue, int): S $selector
     * @param callable(S, S): int $compare
     * @return static
     */
    #[\NoDiscard]
    public function sortBy(callable $selector, callable $compare): static
    {
        return new self($this->collection->sortBy($selector, $compare)->reindexed());
    }

    /** @return static */
    #[\NoDiscard]
    public function reverse(): static
    {
        return new self($this->collection->reverse()->reindexed());
    }

    /**
     * @param iterable<mixed, TValue> $other
     * @return static
     */
    #[\NoDiscard]
    public function concat(iterable $other): static
    {
        return $this->withAddedAll($other);
    }

    /** @return static */
    #[\NoDiscard]
    public function unique(): static
    {
        return new self($this->collection->unique()->reindexed());
    }

    /**
     * @param callable(TValue, int): array-key $selector
     * @return static
     */
    #[\NoDiscard]
    public function uniqueBy(callable $selector): static
    {
        return new self($this->collection->uniqueBy($selector)->reindexed());
    }

    /** @return ListCollection<int> */
    public function keys(): ListCollection
    {
        return $this->collection->keys();
    }

    /** @return self<TValue> */
    public function values(): self
    {
        return $this;
    }

    /** @return Collection<int, TValue> */
    public function toCollection(): Collection
    {
        return $this->collection;
    }

    /** @return LazyCollection<int, TValue> */
    public function lazy(): LazyCollection
    {
        return $this->collection->lazy();
    }
}
