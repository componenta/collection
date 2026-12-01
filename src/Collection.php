<?php

declare(strict_types=1);

namespace Componenta\Collection;

use ArrayIterator;
use Componenta\Collection\Internal\Keys;
use Componenta\Collection\Internal\SerializedItems;
use Componenta\Collection\Internal\StrictValueIndex;
use Componenta\Collection\Internal\Callbacks;
use InvalidArgumentException;
use OutOfBoundsException;
use Traversable;
use UnderflowException;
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
 * Insertion-ordered, shallowly immutable keyed collection.
 *
 * @template TKey of array-key
 * @template TValue
 * @implements CollectionInterface<TKey, TValue>
 * @implements Filterable<TKey, TValue>
 * @implements Rejectable<TKey, TValue>
 * @implements Mappable<TKey, TValue>
 * @implements FlatMappable<TKey, TValue>
 * @implements Reducible<TKey, TValue>
 * @implements Visitable<TKey, TValue>
 * @implements Searchable<TKey, TValue>
 * @implements KeySearchable<TKey, TValue>
 * @implements Quantifiable<TKey, TValue>
 * @implements FirstReadable<TValue>
 * @implements LastReadable<TValue>
 * @implements Chunkable<TKey, TValue>
 * @implements Partitionable<TKey, TValue>
 * @implements Groupable<TKey, TValue>
 * @implements Keyable<TKey, TValue>
 * @implements Sortable<TKey, TValue>
 * @implements Deduplicatable<TKey, TValue>
 * @implements NumericAggregatable<TKey, TValue>
 * @implements Extremable<TValue>
 * @implements KeyAccessible<TValue>
 * @implements KeyUpdatable<TKey, TValue>
 * @implements Concatenable<TKey, TValue>
 * @implements Mergeable<TKey, TValue>
 * @implements ListConvertible<TValue>
 * @implements KeysAccessible<TKey>
 * @implements ValuesAccessible<TValue>
 * @implements Reindexable<TValue>
 * @implements LazyConvertible<TKey, TValue>
 */
final readonly class Collection implements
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
    KeyAccessible,
    KeyUpdatable,
    Clearable,
    Concatenable,
    Mergeable,
    ListConvertible,
    KeysAccessible,
    ValuesAccessible,
    Reindexable,
    LazyConvertible
{
    /** @use Rejecting<TKey, TValue> */
    use Rejecting;

    /** @use Reducing<TKey, TValue> */
    use Reducing;

    /** @use Visiting<TKey, TValue> */
    use Visiting;

    /** @use Finding<TKey, TValue> */
    use Finding;

    /** @use FindingKeys<TKey, TValue> */
    use FindingKeys;

    /** @use Quantifying<TKey, TValue> */
    use Quantifying;

    /** @use CheckingContainment<TKey, TValue> */
    use CheckingContainment;

    /** @use ReadingFirst<TKey, TValue> */
    use ReadingFirst;

    use Windowing;

    /** @use SetOperations<TKey, TValue> */
    use SetOperations;

    /** @use NumericAggregating<TKey, TValue> */
    use NumericAggregating;

    /** @use Extremizing<TKey, TValue> */
    use Extremizing;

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
     * Serialize only an unchecked finite snapshot, not internal state.
     *
     * @return array{items: array<TKey, TValue>}
     * @throws \LogicException If a runtime constraint is attached or array data contains resources.
     */
    public function __serialize(): array
    {
        if ($this->constraint !== null) {
            throw new \LogicException('A checked collection cannot be serialized.');
        }

        SerializedItems::assertSerializableValues($this->items);

        return ['items' => $this->items];
    }

    /**
     * Restore an unchecked snapshot using the ordinary construction path.
     *
     * @param array<array-key, mixed> $data
     * @throws \UnexpectedValueException If the representation is invalid.
     */
    public function __unserialize(array $data): void
    {
        // PHP does not persist erased generic type parameters. As with
        // from(), a caller restoring unchecked data owns its static type.
        /** @var array<TKey, TValue> $items */
        $items = SerializedItems::read($data);
        $this->items = self::from($items)->items;
        $this->constraint = null;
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
        // Native arrays already have canonical, unique keys. Still copy each
        // value by value to detach top-level references from caller storage.
        $nativeArray = is_array($items);
        foreach ($items as $key => $value) {
            if (!$nativeArray) {
                Keys::check($key);
                Keys::absent($result, $key);
            }
            $result[$key] = $value;
        }

        return new self($result);
    }

    /**
     * @template K of array-key
     * @template V
     * @param ValueConstraint<V> $constraint
     * @param iterable<K, mixed> $items
     * @return self<K, V>
     */
    public static function checked(ValueConstraint $constraint, iterable $items = []): self
    {
        $result = [];
        // Native arrays already have canonical, unique keys. Still copy each
        // value by value to detach top-level references from caller storage.
        $nativeArray = is_array($items);
        foreach ($items as $key => $value) {
            if (!$nativeArray) {
                Keys::check($key);
                Keys::absent($result, $key);
            }
            $constraint->check($value);
            $result[$key] = $value;
        }

        return new self($result, $constraint);
    }

    /**
     * @template K of array-key
     * @template V of object
     * @param class-string<V> $class
     * @param iterable<K, mixed> $items
     * @return self<K, V>
     */
    public static function of(string $class, iterable $items = []): self
    {
        return self::checked(ValueConstraint::instanceOf($class), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, mixed> $items
     * @return self<K, string>
     */
    public static function ofStrings(iterable $items = []): self
    {
        return self::checked(ValueConstraint::strings(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, mixed> $items
     * @return self<K, int>
     */
    public static function ofInts(iterable $items = []): self
    {
        return self::checked(ValueConstraint::ints(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, mixed> $items
     * @return self<K, float>
     */
    public static function ofFloats(iterable $items = []): self
    {
        return self::checked(ValueConstraint::floats(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, mixed> $items
     * @return self<K, bool>
     */
    public static function ofBools(iterable $items = []): self
    {
        return self::checked(ValueConstraint::bools(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, mixed> $items
     * @return self<K, array<array-key, mixed>>
     */
    public static function ofArrays(iterable $items = []): self
    {
        return self::checked(ValueConstraint::arrays(), $items);
    }

    /**
     * @template K of array-key
     * @param iterable<K, mixed> $items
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

    /** @return iterable<TKey, TValue> */
    protected function itemsForTraversal(): iterable
    {
        return $this->items;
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
    public function last(): mixed
    {
        $key = array_key_last($this->items);

        return $key === null ? throw new UnderflowException('Empty collection.') : $this->items[$key];
    }

    /**
     * @param TKey $key
     * @param TValue $value
     * @return static
     */
    #[\NoDiscard]
    public function with(int|string $key, mixed $value): static
    {
        Keys::check($key);
        $this->constraint?->check($value); // @phpstan-ignore method.alreadyNarrowedType (Runtime validation is independent of PHPDoc.)
        $items = $this->items;
        $items[$key] = $value;

        return new self($items, $this->constraint);
    }

    /** @return static */
    #[\NoDiscard]
    public function without(int|string $key): static
    {
        if (!$this->has($key)) {
            return $this;
        }

        $items = $this->items;
        unset($items[$key]);

        return new self($items, $this->constraint);
    }

    /** @return static */
    #[\NoDiscard]
    public function clear(): static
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
            $items[$key] = Callbacks::apply($mapper, $value, $key);
        }

        return new self($items);
    }

    /**
     * @template R
     * @param ValueConstraint<R> $constraint
     * @param callable(TValue, TKey): mixed $mapper
     * @return self<TKey, R>
     */
    #[\NoDiscard]
    public function mapTo(ValueConstraint $constraint, callable $mapper): self
    {
        $items = [];
        foreach ($this->items as $key => $value) {
            $mapped = Callbacks::apply($mapper, $value, $key);
            $constraint->check($mapped);
            $items[$key] = $mapped;
        }

        return new self($items, $constraint);
    }

    /**
     * @template R
     * @param callable(TValue, TKey): iterable<mixed, R> $mapper
     * @return ListCollection<R>
     */
    #[\NoDiscard]
    public function flatMap(callable $mapper): ListCollection
    {
        $values = [];
        foreach ($this->items as $key => $value) {
            foreach (Callbacks::flatMap($mapper, $value, $key) as $mapped) {
                $values[] = $mapped;
            }
        }

        return ListCollection::from($values);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return static
     */
    #[\NoDiscard]
    public function filter(callable $predicate): static
    {
        $items = [];
        foreach ($this->items as $key => $value) {
            if (Callbacks::predicate($predicate, $value, $key)) {
                $items[$key] = $value;
            }
        }

        return new self($items, $this->constraint);
    }

    /** @return static */
    #[\NoDiscard]
    public function slice(int $offset, ?int $length = null): static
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
     * @return array{static, static}
     */
    #[\NoDiscard]
    public function partition(callable $predicate): array
    {
        $yes = [];
        $no = [];
        foreach ($this->items as $key => $value) {
            if (Callbacks::predicate($predicate, $value, $key)) {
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
            $group = Callbacks::apply($selector, $value, $key);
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
            $newKey = Callbacks::apply($selector, $value, $key);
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
     * @return static
     */
    #[\NoDiscard]
    public function sort(callable $compare): static
    {
        $items = $this->items;
        uasort($items, Callbacks::comparator($compare));

        return new self($items, $this->constraint);
    }

    /**
     * Compute each sort key once, then apply the explicit comparator.
     *
     * @template S
     * @param callable(TValue, TKey): S $selector
     * @param callable(S, S): int $compare
     * @return static
     */
    #[\NoDiscard]
    public function sortBy(callable $selector, callable $compare): static
    {
        $keys = [];
        foreach ($this->items as $key => $value) {
            $keys[$key] = Callbacks::apply($selector, $value, $key);
        }
        uasort($keys, Callbacks::comparator($compare));

        $items = [];
        foreach ($keys as $key => $_) {
            $items[$key] = $this->items[$key];
        }

        return new self($items, $this->constraint);
    }

    /** @return static */
    #[\NoDiscard]
    public function reverse(): static
    {
        return new self(array_reverse($this->items, true), $this->constraint);
    }

    /**
     * Explicit right-hand overwrite. Existing keys retain their original positions.
     *
     * @param iterable<TKey, TValue> $other
     * @return static
     */
    #[\NoDiscard]
    public function merge(iterable $other): static
    {
        $items = $this->items;
        foreach ($other as $key => $value) {
            Keys::check($key);
            $this->constraint?->check($value); // @phpstan-ignore method.alreadyNarrowedType (Runtime validation is independent of PHPDoc.)
            $items[$key] = $value;
        }

        return new self($items, $this->constraint);
    }

    /**
     * Append entries without overwriting existing keys.
     *
     * @param iterable<TKey, TValue> $other
     * @return static
     */
    #[\NoDiscard]
    public function concat(iterable $other): static
    {
        $items = $this->items;
        foreach ($other as $key => $value) {
            Keys::check($key);
            Keys::absent($items, $key);
            $this->constraint?->check($value); // @phpstan-ignore method.alreadyNarrowedType (Runtime validation is independent of PHPDoc.)
            $items[$key] = $value;
        }

        return new self($items, $this->constraint);
    }

    /**
     * Strict value equality; preserves the first occurrence and its key.
     * Scalar/object membership is amortized linear overall; arrays and
     * resources retain native comparison and may require quadratic work.
     *
     * @return static
     */
    #[\NoDiscard]
    public function unique(): static
    {
        $items = [];
        // For short collections the native scan is faster and allocates
        // no auxiliary membership tables. Bound the quadratic path.
        if (count($this->items) <= 32) {
            foreach ($this->items as $key => $value) {
                if (!in_array($value, $items, true)) {
                    $items[$key] = $value;
                }
            }

            return new self($items, $this->constraint);
        }

        $seen = new StrictValueIndex();
        foreach ($this->items as $key => $value) {
            if (!$seen->contains($value)) {
                $seen->add($value);
                $items[$key] = $value;
            }
        }

        return new self($items, $this->constraint);
    }

    /**
     * @param callable(TValue, TKey): array-key $selector
     * @return static
     */
    #[\NoDiscard]
    public function uniqueBy(callable $selector): static
    {
        $seen = [];
        $items = [];
        foreach ($this->items as $key => $value) {
            $identity = Callbacks::apply($selector, $value, $key);
            Keys::check($identity);
            if (!isset($seen[$identity])) {
                $seen[$identity] = $key;
                $items[$key] = $value;
            }
        }

        return new self($items, $this->constraint);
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
        return LazyCollection::fromCollection($this);
    }
}
