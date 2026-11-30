<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

/**
 * Implement finite take and skip through the receiver's slice operation.
 */
trait Windowing
{
    abstract public function slice(int $offset, ?int $length = null): static;

    /**
     * @return static
     * @throws \InvalidArgumentException If the count is negative.
     */
    #[\NoDiscard]
    public function take(int $count): static
    {
        if ($count < 0) {
            throw new \InvalidArgumentException('Count must be non-negative.');
        }

        return $this->slice(0, $count);
    }

    /**
     * @return static
     * @throws \InvalidArgumentException If the count is negative.
     */
    #[\NoDiscard]
    public function skip(int $count): static
    {
        if ($count < 0) {
            throw new \InvalidArgumentException('Count must be non-negative.');
        }

        return $this->slice($count);
    }
}
