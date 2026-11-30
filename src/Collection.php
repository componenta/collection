<?php

declare(strict_types=1);

namespace Componenta\Collection;

use ArrayIterator;
use Componenta\Collection\Internal\Keys;
use InvalidArgumentException;
use OutOfBoundsException;
use Traversable;
use UnderflowException;

/**
 * Insertion-ordered, shallowly immutable keyed collection.
 *
 * @template TKey of array-key
 * @template TValue
 * @implements CollectionInterface<TKey, TValue>
 */
final readonly class Collection implements CollectionInterface
{
    /**
     * Only trusted internal arrays reach this constructor.
     *
     * @param array<TKey, TValue> $items
     * @param ValueConstraint<TValue>|null $constraint
     */
    private function __construct(
        private array $items,
        public ?ValueConstraint $constraint = null,
    ) {
    }

    /**
     * @template K of array-key
     * @template V
     * @param iterable<K, V> $items
     * @return self<K, V>
     */
    public static function from(iterable $items = []): self
    {
        $result = [];
        foreach ($items as $key => $value) {
            Keys::check($key);
            Keys::absent($result, $key);
            $result[$key] = $value;
        }

        return new self($result);
    }

    /**
     * @template K of array-key
     * @template V
     * @param ValueConstraint<V> $constraint
     * @param iterable<K, V> $items
     * @return self<K, V>
     */
    public static function checked(ValueConstraint $constraint, iterable $items = []): self
    {
        $result = [];
        foreach ($items as $key => $value) {
            Keys::check($key);
            Keys::absent($result, $key);
            $constraint->check($value);
            $result[$key] = $value;
        }

        return new self($result, $constraint);
    }

    /**
     * @template K of array-key
     * @template V of object
     * @param class-string<V> $class
     * @param iterable<K, V> $items
     * @return self<K, V>
     */
    public static function of(string $class, iterable $items = []): self
    {
        return self::checked(ValueConstraint::instanceOf($class), $items);
    }


    /**
     * @template K of array-key
     * @param iterable<K, string> $items
     * @return self<K, string>
     */
    public static function ofStrings(iterable $items = []): self
    {
        return self::checked(ValueConstraint::strings(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, int> $items
     * @return self<K, int>
     */
    public static function ofInts(iterable $items = []): self
    {
        return self::checked(ValueConstraint::ints(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, float> $items
     * @return self<K, float>
     */
    public static function ofFloats(iterable $items = []): self
    {
        return self::checked(ValueConstraint::floats(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, bool> $items
     * @return self<K, bool>
     */
    public static function ofBools(iterable $items = []): self
    {
        return self::checked(ValueConstraint::bools(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, array<array-key, mixed>> $items
     * @return self<K, array<array-key, mixed>>
     */
    public static function ofArrays(iterable $items = []): self
    {
        return self::checked(ValueConstraint::arrays(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, object> $items
     * @return self<K, object>
     */
    public static function ofObjects(iterable $items = []): self
    {
        return self::checked(ValueConstraint::objects(), $items);
    }

    /** @return self<int, TValue> */
    #[\NoDiscard]
    public function reindexed(): self
    {
        return new self(array_values($this->items), $this->constraint);
    }

    /** @return Traversable<TKey, TValue> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    /** @return array<TKey, TValue> */
    public function toArray(): array
    {
        return $this->items;
    }

    /** @return list<TValue> */
    public function toList(): array
    {
        return array_values($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function has(int|string $key): bool
    {
        Keys::check($key);

        return array_key_exists($key, $this->items);
    }

    /** @return TValue */
    public function get(int|string $key): mixed
    {
        if (!$this->has($key)) {
            throw new OutOfBoundsException('Unknown collection key.');
        }

        return $this->items[$key];
    }

    /**
     * @template D
     * @param D $default
     * @return TValue|D
     */
    public function getOrDefault(int|string $key, mixed $default = null): mixed
    {
        return $this->has($key) ? $this->items[$key] : $default;
    }

    /** @return TValue */
    public function first(): mixed
    {
        $key = array_key_first($this->items);

        return $key === null ? throw new UnderflowException('Empty collection.') : $this->items[$key];
    }

    /** @return TValue */
    public function last(): mixed
    {
        $key = array_key_last($this->items);

        return $key === null ? throw new UnderflowException('Empty collection.') : $this->items[$key];
    }


    /**
     * Return the first minimum according to the supplied comparator.
     *
     * @param callable(TValue, TValue): int $compare
     * @return TValue
     */
    public function min(callable $compare): mixed
    {
        $best = $this->first();
        $first = true;
        foreach ($this->items as $value) {
            if ($first) {
                $first = false;
                continue;
            }

            if ($compare($value, $best) < 0) {
                $best = $value;
            }
        }

        return $best;
    }

    /**
     * Return the first maximum according to the supplied comparator.
     *
     * @param callable(TValue, TValue): int $compare
     * @return TValue
     */
    public function max(callable $compare): mixed
    {
        $best = $this->first();
        $first = true;
        foreach ($this->items as $value) {
            if ($first) {
                $first = false;
                continue;
            }

            if ($compare($value, $best) > 0) {
                $best = $value;
            }
        }

        return $best;
    }

    public function contains(mixed $value): bool
    {
        return in_array($value, $this->items, true);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return TKey|null
     */
    public function findKey(callable $predicate): int|string|null
    {
        foreach ($this->items as $key => $value) {
            if ($predicate($value, $key)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return TValue
     */
    public function find(callable $predicate): mixed
    {
        $key = $this->findKey($predicate);

        return $key === null ? throw new OutOfBoundsException('No matching element.') : $this->items[$key];
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function some(callable $predicate): bool
    {
        return $this->findKey($predicate) !== null;
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function none(callable $predicate): bool
    {
        return !$this->some($predicate);
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function every(callable $predicate): bool
    {
        foreach ($this->items as $key => $value) {
            if (!$predicate($value, $key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param TKey $key
     * @param TValue $value
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function with(int|string $key, mixed $value): self
    {
        Keys::check($key);
        $this->constraint?->check($value);
        $items = $this->items;
        $items[$key] = $value;

        return new self($items, $this->constraint);
    }

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function without(int|string $key): self
    {
        if (!$this->has($key)) {
            return $this;
        }

        $items = $this->items;
        unset($items[$key]);

        return new self($items, $this->constraint);
    }

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function clear(): self
    {
        return new self([], $this->constraint);
    }

    /**
     * @template R
     * @param callable(TValue, TKey): R $mapper
     * @return self<TKey, R>
     */
    #[\NoDiscard]
    public function map(callable $mapper): self
    {
        $items = [];
        foreach ($this->items as $key => $value) {
            $items[$key] = $mapper($value, $key);
        }

        return new self($items);
    }

    /**
     * @template R
     * @param ValueConstraint<R> $constraint
     * @param callable(TValue, TKey): R $mapper
     * @return self<TKey, R>
     */
    #[\NoDiscard]
    public function mapTo(ValueConstraint $constraint, callable $mapper): self
    {
        $items = [];
        foreach ($this->items as $key => $value) {
            $mapped = $mapper($value, $key);
            $constraint->check($mapped);
            $items[$key] = $mapped;
        }

        return new self($items, $constraint);
    }

    /**
     * @template R
     * @param callable(TValue, TKey): iterable<array-key, R> $mapper
     * @return ListCollection<R>
     */
    #[\NoDiscard]
    public function flatMap(callable $mapper): ListCollection
    {
        $values = [];
        foreach ($this->items as $key => $value) {
            foreach ($mapper($value, $key) as $mapped) {
                $values[] = $mapped;
            }
        }

        return ListCollection::from($values);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function filter(callable $predicate): self
    {
        return new self(array_filter($this->items, $predicate, ARRAY_FILTER_USE_BOTH), $this->constraint);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function reject(callable $predicate): self
    {
        return $this->filter(static fn (mixed $value, int|string $key): bool => !$predicate($value, $key));
    }

    /**
     * @template R
     * @param callable(R, TValue, TKey): R $reducer
     * @param R $initial
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed
    {
        foreach ($this->items as $key => $value) {
            $initial = $reducer($initial, $value, $key);
        }

        return $initial;
    }

    /** @param callable(TValue, TKey): void $consumer */
    public function each(callable $consumer): void
    {
        foreach ($this->items as $key => $value) {
            $consumer($value, $key);
        }
    }

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function take(int $count): self
    {
        if ($count < 0) {
            throw new InvalidArgumentException('Count must be non-negative.');
        }

        return $this->slice(0, $count);
    }

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function skip(int $count): self
    {
        if ($count < 0) {
            throw new InvalidArgumentException('Count must be non-negative.');
        }

        return $this->slice($count);
    }

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function slice(int $offset, ?int $length = null): self
    {
        return new self(array_slice($this->items, $offset, $length, true), $this->constraint);
    }

    /** @return ListCollection<self<TKey, TValue>> */
    #[\NoDiscard]
    public function chunk(int $size): ListCollection
    {
        if ($size <= 0) {
            throw new InvalidArgumentException('Chunk size must be positive.');
        }

        $result = [];
        foreach (array_chunk($this->items, $size, true) as $chunk) {
            $result[] = new self($chunk, $this->constraint);
        }

        return ListCollection::from($result);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return array{self<TKey, TValue>, self<TKey, TValue>}
     */
    #[\NoDiscard]
    public function partition(callable $predicate): array
    {
        $yes = [];
        $no = [];
        foreach ($this->items as $key => $value) {
            if ($predicate($value, $key)) {
                $yes[$key] = $value;
            } else {
                $no[$key] = $value;
            }
        }

        return [new self($yes, $this->constraint), new self($no, $this->constraint)];
    }

    /**
     * @template K of array-key
     * @param callable(TValue, TKey): K $selector
     * @return self<K, self<TKey, TValue>>
     */
    #[\NoDiscard]
    public function groupBy(callable $selector): self
    {
        $groups = [];
        foreach ($this->items as $key => $value) {
            $group = $selector($value, $key);
            Keys::check($group);
            $groups[$group][$key] = $value;
        }
        $result = [];
        foreach ($groups as $group => $items) {
            $result[$group] = new self($items, $this->constraint);
        }

        return new self($result);
    }

    /**
     * @template K of array-key
     * @param callable(TValue, TKey): K $selector
     * @return self<K, TValue>
     */
    #[\NoDiscard]
    public function keyBy(callable $selector): self
    {
        $items = [];
        foreach ($this->items as $key => $value) {
            $newKey = $selector($value, $key);
            Keys::check($newKey);
            Keys::absent($items, $newKey);
            $items[$newKey] = $value;
        }

        return new self($items, $this->constraint);
    }

    /**
     * Stable sort; preserves all keys.
     *
     * @param callable(TValue, TValue): int $compare
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function sort(callable $compare): self
    {
        $items = $this->items;
        uasort($items, $compare);

        return new self($items, $this->constraint);
    }


    /**
     * Compute each sort key once, then apply the explicit comparator.
     *
     * @template S
     * @param callable(TValue, TKey): S $selector
     * @param callable(S, S): int $compare
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function sortBy(callable $selector, callable $compare): self
    {
        $keys = [];
        foreach ($this->items as $key => $value) {
            $keys[$key] = $selector($value, $key);
        }
        uasort($keys, $compare);

        $items = [];
        foreach ($keys as $key => $_) {
            $items[$key] = $this->items[$key];
        }

        return new self($items, $this->constraint);
    }

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function reverse(): self
    {
        return new self(array_reverse($this->items, true), $this->constraint);
    }

    /**
     * Explicit right-hand overwrite. Existing keys retain their original positions.
     *
     * @param iterable<TKey, TValue> $other
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function merge(iterable $other): self
    {
        $items = $this->items;
        foreach ($other as $key => $value) {
            Keys::check($key);
            $this->constraint?->check($value);
            $items[$key] = $value;
        }

        return new self($items, $this->constraint);
    }

    /**
     * Append entries without overwriting existing keys.
     *
     * @param iterable<TKey, TValue> $other
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function concat(iterable $other): self
    {
        $items = $this->items;
        foreach ($other as $key => $value) {
            Keys::check($key);
            Keys::absent($items, $key);
            $this->constraint?->check($value);
            $items[$key] = $value;
        }

        return new self($items, $this->constraint);
    }

    /**
     * Strict value equality; preserves the first occurrence and its key.
     * Worst case O(n²); use uniqueBy for large collections.
     *
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function unique(): self
    {
        $items = [];
        foreach ($this->items as $key => $value) {
            if (!in_array($value, $items, true)) {
                $items[$key] = $value;
            }
        }

        return new self($items, $this->constraint);
    }

    /**
     * @param callable(TValue, TKey): array-key $selector
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function uniqueBy(callable $selector): self
    {
        $seen = [];
        $items = [];
        foreach ($this->items as $key => $value) {
            $identity = $selector($value, $key);
            Keys::check($identity);
            if (!isset($seen[$identity])) {
                $seen[$identity] = true;
                $items[$key] = $value;
            }
        }

        return new self($items, $this->constraint);
    }

    /**
     * @param iterable<array-key, mixed> $other
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function intersect(iterable $other): self
    {
        $values = ListCollection::from($other)->toArray();

        return $this->filter(static fn (mixed $value): bool => in_array($value, $values, true));
    }

    /**
     * @param iterable<array-key, mixed> $other
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function diff(iterable $other): self
    {
        $values = ListCollection::from($other)->toArray();

        return $this->filter(static fn (mixed $value): bool => !in_array($value, $values, true));
    }

    /** @return ListCollection<TKey> */
    public function keys(): ListCollection
    {
        return ListCollection::from(array_keys($this->items));
    }

    /** @return ListCollection<TValue> */
    public function values(): ListCollection
    {
        return ListCollection::fromCollection($this);
    }

    /** @return LazyCollection<TKey, TValue> */
    public function lazy(): LazyCollection
    {
        return LazyCollection::from(fn (): iterable => $this->items, $this->constraint);
    }
}
