<?php

declare(strict_types=1);

namespace Componenta\Collection;

use Componenta\Collection\Internal\NonSerializable;
use Closure;
use Componenta\Arrayable\Arrayable;
use Componenta\Collection\Internal\Keys;
use Componenta\Collection\Internal\Callbacks;
use Componenta\Collection\Internal\OneShotSource;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use Componenta\Collection\Traits\Rejecting;
use Componenta\Collection\Traits\Reducing;
use Componenta\Collection\Traits\Visiting;
use Componenta\Collection\Traits\Finding;
use Componenta\Collection\Traits\FindingKeys;
use Componenta\Collection\Traits\Quantifying;
use Componenta\Collection\Traits\CheckingContainment;
use Componenta\Collection\Traits\ReadingFirst;
use Componenta\Collection\Traits\NumericAggregating;
use Componenta\Collection\Traits\Extremizing;

/**
 * A lazy sequence, not a random-access finite collection.
 * Repeated keys are allowed in traversal; keyed materialization rejects them.
 *
 * @template TKey of array-key
 * @template TValue
 * @implements IteratorAggregate<TKey, TValue>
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
 * @implements NumericAggregatable<TKey, TValue>
 * @implements Extremable<TValue>
 * @implements ListConvertible<TValue>
 * @implements KeysAccessible<TKey>
 * @implements ValuesAccessible<TValue>
 * @implements Collectable<TKey, TValue>
 */
final readonly class LazyCollection implements
    IteratorAggregate,
    Arrayable,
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
    Takeable,
    Skippable,
    NumericAggregatable,
    Extremable,
    ListConvertible,
    KeysAccessible,
    ValuesAccessible,
    Collectable
{
    use NonSerializable;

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

    /** @use NumericAggregating<TKey, TValue> */
    use NumericAggregating;

    /** @use Extremizing<TKey, TValue> */
    use Extremizing;

    /**
     * @param Closure(): iterable<TKey, TValue> $factory
     * @param ValueConstraint<TValue>|null $constraint
     */
    private function __construct(
        private Closure $factory,
        public ?ValueConstraint $constraint,
    ) {
    }

    /**
     * Factory must return a fresh or independently traversable iterable each time.
     *
     * @template K of array-key
     * @template V
     * @template C = mixed
     * @param callable(): iterable<K, V> $factory
     * @param ValueConstraint<C>|null $constraint
     * @return ($constraint is null ? self<K, V> : self<K, C>)
     */
    public static function from(callable $factory, ?ValueConstraint $constraint = null): self
    {
        if ($constraint === null) {
            $source = static function () use ($factory): iterable {
                foreach (Callbacks::source($factory) as $key => $value) {
                    Keys::check($key);
                    yield $key => $value;
                }
            };

            return new self($source, null);
        }

        $checked = static function () use ($factory, $constraint): iterable {
            foreach (Callbacks::source($factory) as $key => $value) {
                Keys::check($key);
                $constraint->check($value);
                yield $key => $value;
            }
        };

        return new self($checked, $constraint);
    }

    /**
     * A finite immutable collection already owns a validated snapshot.
     * This view needs neither key normalization nor another guard pass.
     *
     * @template K of array-key
     * @template V
     * @param Collection<K, V> $collection
     * @return self<K, V>
     */
    public static function fromCollection(Collection $collection): self
    {
        return new self(static fn (): iterable => $collection->toArray(), $collection->constraint);
    }

    /**
     * One-shot source; the first started traversal consumes its sole lease,
     * even if traversal is abandoned or fails. Descendants share that lease.
     *
     * @template K of array-key
     * @template V
     * @template C = mixed
     * @param iterable<K, V> $source
     * @param ValueConstraint<C>|null $constraint
     * @return ($constraint is null ? self<K, V> : self<K, C>)
     */
    public static function once(iterable $source, ?ValueConstraint $constraint = null): self
    {
        return self::from((new OneShotSource($source))->acquire(...), $constraint);
    }

    /** @return iterable<TKey, TValue> */
    protected function itemsForTraversal(): iterable
    {
        return $this->getIterator();
    }

    /** @return Generator<TKey, TValue> */
    public function getIterator(): Generator
    {
        yield from ($this->factory)();
    }

    /**
     * @template R
     * @param callable(TValue, TKey): R $mapper
     * @return self<TKey, R>
     */
    #[\NoDiscard]
    public function map(callable $mapper): self
    {
        return new self(function () use ($mapper): iterable {
            foreach ($this as $key => $value) {
                yield $key => Callbacks::apply($mapper, $value, $key);
            }
        }, null);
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
        return new self(function () use ($mapper, $constraint): iterable {
            foreach ($this as $key => $value) {
                $mapped = Callbacks::apply($mapper, $value, $key);
                $constraint->check($mapped);
                yield $key => $mapped;
            }
        }, $constraint);
    }

    /**
     * @template R
     * @param callable(TValue, TKey): iterable<mixed, R> $mapper
     * @return self<int, R>
     */
    #[\NoDiscard]
    public function flatMap(callable $mapper): self
    {
        return new self(function () use ($mapper): iterable {
            foreach ($this as $key => $value) {
                foreach (Callbacks::flatMap($mapper, $value, $key) as $mapped) {
                    yield $mapped;
                }
            }
        }, null);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return static
     */
    #[\NoDiscard]
    public function filter(callable $predicate): static
    {
        return new self(function () use ($predicate): iterable {
            foreach ($this as $key => $value) {
                if (Callbacks::predicate($predicate, $value, $key)) {
                    yield $key => $value;
                }
            }
        }, $this->constraint);
    }

    /** @return static */
    #[\NoDiscard]
    public function take(int $count): static
    {
        if ($count < 0) {
            throw new InvalidArgumentException('Count must be non-negative.');
        }

        return new self(function () use ($count): iterable {
            if ($count === 0) {
                return;
            }

            $remaining = $count;
            foreach ($this as $key => $value) {
                yield $key => $value;
                if (--$remaining === 0) {
                    return;
                }
            }
        }, $this->constraint);
    }

    /** @return static */
    #[\NoDiscard]
    public function skip(int $count): static
    {
        if ($count < 0) {
            throw new InvalidArgumentException('Count must be non-negative.');
        }

        return new self(function () use ($count): iterable {
            $remaining = $count;
            foreach ($this as $key => $value) {
                if ($remaining > 0) {
                    --$remaining;
                    continue;
                }

                yield $key => $value;
            }
        }, $this->constraint);
    }

    /** @return self<int, TKey> */
    #[\NoDiscard]
    public function keys(): self
    {
        return new self(function (): iterable {
            foreach ($this as $key => $_) {
                yield $key;
            }
        }, null);
    }

    /** @return self<int, TValue> */
    #[\NoDiscard]
    public function values(): self
    {
        return new self(function (): iterable {
            foreach ($this as $value) {
                yield $value;
            }
        }, $this->constraint);
    }

    /** @return Collection<TKey, TValue> */
    public function collect(): Collection
    {
        return $this->constraint === null
            ? Collection::from($this)
            : Collection::checked($this->constraint, $this);
    }

    /** @return ListCollection<TValue> */
    public function collectList(): ListCollection
    {
        return $this->constraint === null
            ? ListCollection::from($this)
            : ListCollection::checked($this->constraint, $this);
    }

    /** @return array<TKey, TValue> */
    public function toArray(): array
    {
        $items = [];
        foreach ($this as $key => $value) {
            Keys::absent($items, $key);
            $items[$key] = $value;
        }

        return $items;
    }

    /** @return list<TValue> */
    public function toList(): array
    {
        $items = [];
        foreach ($this as $value) {
            $items[] = $value;
        }

        return $items;
    }
}
