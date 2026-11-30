<?php

declare(strict_types=1);

namespace Componenta\Collection;

use OutOfBoundsException;
use Traversable;

/**
 * Immutable, zero-based sequence. Incoming iterable keys are discarded.
 *
 * @template TValue
 * @implements CollectionInterface<int, TValue>
 */
final readonly class ListCollection implements CollectionInterface
{
    /** @param Collection<int, TValue> $collection */
    private function __construct(private Collection $collection)
    {
    }

    /**
     * @template V
     * @param iterable<mixed, V> $items
     * @return self<V>
     */
    public static function from(iterable $items = []): self
    {
        return new self(Collection::from(self::entries($items)));
    }

    /**
     * @template V
     * @param ValueConstraint<V> $constraint
     * @param iterable<mixed, V> $items
     * @return self<V>
     */
    public static function checked(ValueConstraint $constraint, iterable $items = []): self
    {
        return new self(Collection::checked($constraint, self::entries($items)));
    }

    /**
     * @template V of object
     * @param class-string<V> $class
     * @param iterable<mixed, V> $items
     * @return self<V>
     */
    public static function of(string $class, iterable $items = []): self
    {
        return self::checked(ValueConstraint::instanceOf($class), $items);
    }


    /**
     * @param iterable<mixed, string> $items
     * @return self<string>
     */
    public static function ofStrings(iterable $items = []): self
    {
        return self::checked(ValueConstraint::strings(), $items);
    }

    /**
     * @param iterable<mixed, int> $items
     * @return self<int>
     */
    public static function ofInts(iterable $items = []): self
    {
        return self::checked(ValueConstraint::ints(), $items);
    }

    /**
     * @param iterable<mixed, float> $items
     * @return self<float>
     */
    public static function ofFloats(iterable $items = []): self
    {
        return self::checked(ValueConstraint::floats(), $items);
    }

    /**
     * @param iterable<mixed, bool> $items
     * @return self<bool>
     */
    public static function ofBools(iterable $items = []): self
    {
        return self::checked(ValueConstraint::bools(), $items);
    }

    /**
     * @param iterable<mixed, array<array-key, mixed>> $items
     * @return self<array<array-key, mixed>>
     */
    public static function ofArrays(iterable $items = []): self
    {
        return self::checked(ValueConstraint::arrays(), $items);
    }

    /**
     * @param iterable<mixed, object> $items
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
    public function first(): mixed
    {
        return $this->collection->first();
    }

    /** @return TValue */
    public function last(): mixed
    {
        return $this->collection->last();
    }

    /**
     * @param callable(TValue, TValue): int $compare
     * @return TValue
     */
    public function min(callable $compare): mixed
    {
        return $this->collection->min($compare);
    }

    /**
     * @param callable(TValue, TValue): int $compare
     * @return TValue
     */
    public function max(callable $compare): mixed
    {
        return $this->collection->max($compare);
    }

    public function contains(mixed $value): bool
    {
        return $this->collection->contains($value);
    }

    /**
     * @param callable(TValue, int): bool $predicate
     * @return int|null
     */
    public function findKey(callable $predicate): ?int
    {
        return $this->collection->findKey($predicate);
    }

    /**
     * @param callable(TValue, int): bool $predicate
     * @return TValue
     */
    public function find(callable $predicate): mixed
    {
        return $this->collection->find($predicate);
    }

    /** @param callable(TValue, int): bool $predicate */
    public function some(callable $predicate): bool
    {
        return $this->collection->some($predicate);
    }

    /** @param callable(TValue, int): bool $predicate */
    public function none(callable $predicate): bool
    {
        return $this->collection->none($predicate);
    }

    /** @param callable(TValue, int): bool $predicate */
    public function every(callable $predicate): bool
    {
        return $this->collection->every($predicate);
    }

    /**
     * @param TValue $value
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function withAdded(mixed $value): self
    {
        return new self($this->collection->with($this->count(), $value));
    }

    /**
     * @param iterable<mixed, TValue> $items
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function withAddedAll(iterable $items): self
    {
        return new self($this->collection->concat(self::entries($items, $this->count())));
    }

    /**
     * Replace an existing index. Use withAdded to append.
     *
     * @param TValue $value
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function with(int $index, mixed $value): self
    {
        if (!$this->has($index)) {
            throw new OutOfBoundsException('Unknown list index.');
        }

        return new self($this->collection->with($index, $value));
    }

    /** @return self<TValue> */
    #[\NoDiscard]
    public function without(int $index): self
    {
        return new self($this->collection->without($index)->reindexed());
    }

    /** @return self<TValue> */
    #[\NoDiscard]
    public function clear(): self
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
     * @param callable(TValue, int): R $mapper
     * @return self<R>
     */
    #[\NoDiscard]
    public function mapTo(ValueConstraint $constraint, callable $mapper): self
    {
        return new self($this->collection->mapTo($constraint, $mapper));
    }

    /**
     * @template R
     * @param callable(TValue, int): iterable<array-key, R> $mapper
     * @return self<R>
     */
    #[\NoDiscard]
    public function flatMap(callable $mapper): self
    {
        return $this->collection->flatMap($mapper);
    }

    /**
     * @param callable(TValue, int): bool $predicate
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function filter(callable $predicate): self
    {
        return new self($this->collection->filter($predicate)->reindexed());
    }

    /**
     * @param callable(TValue, int): bool $predicate
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function reject(callable $predicate): self
    {
        return new self($this->collection->reject($predicate)->reindexed());
    }

    /**
     * @template R
     * @param callable(R, TValue, int): R $reducer
     * @param R $initial
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed
    {
        return $this->collection->reduce($reducer, $initial);
    }

    /** @param callable(TValue, int): void $consumer */
    public function each(callable $consumer): void
    {
        $this->collection->each($consumer);
    }

    /** @return self<TValue> */
    #[\NoDiscard]
    public function take(int $count): self
    {
        return new self($this->collection->take($count));
    }

    /** @return self<TValue> */
    #[\NoDiscard]
    public function skip(int $count): self
    {
        return new self($this->collection->skip($count)->reindexed());
    }

    /** @return self<TValue> */
    #[\NoDiscard]
    public function slice(int $offset, ?int $length = null): self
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
     * @return array{self<TValue>, self<TValue>}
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
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function sort(callable $compare): self
    {
        return new self($this->collection->sort($compare)->reindexed());
    }


    /**
     * @template S
     * @param callable(TValue, int): S $selector
     * @param callable(S, S): int $compare
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function sortBy(callable $selector, callable $compare): self
    {
        return new self($this->collection->sortBy($selector, $compare)->reindexed());
    }

    /** @return self<TValue> */
    #[\NoDiscard]
    public function reverse(): self
    {
        return new self($this->collection->reverse()->reindexed());
    }

    /**
     * @param iterable<mixed, TValue> $other
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function concat(iterable $other): self
    {
        return $this->withAddedAll($other);
    }

    /** @return self<TValue> */
    #[\NoDiscard]
    public function unique(): self
    {
        return new self($this->collection->unique()->reindexed());
    }

    /**
     * @param callable(TValue, int): array-key $selector
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function uniqueBy(callable $selector): self
    {
        return new self($this->collection->uniqueBy($selector)->reindexed());
    }

    /**
     * @param iterable<array-key, mixed> $other
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function intersect(iterable $other): self
    {
        return new self($this->collection->intersect($other)->reindexed());
    }

    /**
     * @param iterable<array-key, mixed> $other
     * @return self<TValue>
     */
    #[\NoDiscard]
    public function diff(iterable $other): self
    {
        return new self($this->collection->diff($other)->reindexed());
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
