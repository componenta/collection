<?php

declare(strict_types=1);

namespace Componenta\Collection;

use Closure;
use Componenta\Collection\Internal\Keys;
use Componenta\Collection\Internal\Callbacks;
use Componenta\Collection\Internal\Aggregation;
use Componenta\Collection\Internal\OneShotSource;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use OutOfBoundsException;
use Traversable;
use UnderflowException;

/**
 * A lazy sequence, not a random-access finite collection.
 * Repeated keys are allowed in traversal; keyed materialization rejects them.
 *
 * @template TKey of array-key
 * @template TValue
 * @implements IteratorAggregate<TKey, TValue>
 */
final readonly class LazyCollection implements IteratorAggregate
{
    /** @use Aggregation<TKey, TValue> */
    use Aggregation;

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
     * @param callable(): iterable<K, V> $factory
     * @param ValueConstraint<V>|null $constraint
     * @return self<K, V>
     */
    public static function from(callable $factory, ?ValueConstraint $constraint = null): self
    {
        $source = static function () use ($factory, $constraint): iterable {
            foreach (Callbacks::source($factory) as $key => $value) {
                Keys::check($key);
                $constraint?->check($value); // @phpstan-ignore method.alreadyNarrowedType (Runtime validation is independent of PHPDoc.)
                yield $key => $value;
            }
        };

        return new self($source, $constraint);
    }

    /**
     * One-shot source; the first started traversal consumes its sole lease,
     * even if traversal is abandoned or fails. Descendants share that lease.
     *
     * @template K of array-key
     * @template V
     * @param iterable<K, V> $source
     * @param ValueConstraint<V>|null $constraint
     * @return self<K, V>
     */
    public static function once(iterable $source, ?ValueConstraint $constraint = null): self
    {
        return self::from((new OneShotSource($source))->acquire(...), $constraint);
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
                yield $key => $mapper($value, $key);
            }
        }, null);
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
        return new self(function () use ($mapper, $constraint): iterable {
            foreach ($this as $key => $value) {
                $mapped = $mapper($value, $key);
                $constraint->check($mapped); // @phpstan-ignore method.alreadyNarrowedType (Runtime validation is independent of PHPDoc.)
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
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function filter(callable $predicate): self
    {
        return new self(function () use ($predicate): iterable {
            foreach ($this as $key => $value) {
                if (Callbacks::predicate($predicate, $value, $key)) {
                    yield $key => $value;
                }
            }
        }, $this->constraint);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return self<TKey, TValue>
     */
    #[\NoDiscard]
    public function reject(callable $predicate): self
    {
        return $this->filter(static fn (mixed $value, int|string $key): bool => !Callbacks::predicate($predicate, $value, $key));
    }

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function take(int $count): self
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

    /** @return self<TKey, TValue> */
    #[\NoDiscard]
    public function skip(int $count): self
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

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return TValue
     */
    public function find(callable $predicate): mixed
    {
        foreach ($this as $key => $value) {
            if (Callbacks::predicate($predicate, $value, $key)) {
                return $value;
            }
        }

        throw new OutOfBoundsException('No matching element.');
    }

    /** @return TValue */
    public function first(): mixed
    {
        foreach ($this as $value) {
            return $value;
        }

        throw new UnderflowException('Empty collection.');
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function some(callable $predicate): bool
    {
        foreach ($this as $key => $value) {
            if (Callbacks::predicate($predicate, $value, $key)) {
                return true;
            }
        }

        return false;
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function none(callable $predicate): bool
    {
        return !$this->some($predicate);
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function every(callable $predicate): bool
    {
        foreach ($this as $key => $value) {
            if (!Callbacks::predicate($predicate, $value, $key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @template R
     * @param callable(R, TValue, TKey): R $reducer
     * @param R $initial
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed
    {
        foreach ($this as $key => $value) {
            $initial = $reducer($initial, $value, $key);
        }

        return $initial;
    }

    /** @param callable(TValue, TKey): void $consumer */
    public function each(callable $consumer): void
    {
        foreach ($this as $key => $value) {
            $consumer($value, $key);
        }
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
