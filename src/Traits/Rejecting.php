<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Collection\Internal\Callbacks;

/**
 * Implement rejection through the receiver's filtering semantics.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait Rejecting
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return static
     */
    abstract public function filter(callable $predicate): static;

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return static
     */
    #[\NoDiscard]
    public function reject(callable $predicate): static
    {
        return $this->filter(static fn (mixed $value, int|string $key): bool => !Callbacks::predicate($predicate, $value, $key));
    }
}
