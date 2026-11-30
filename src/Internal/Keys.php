<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

use Componenta\Collection\DuplicateKeyException;
use InvalidArgumentException;

/** @internal */
final class Keys
{
    /**
     * Reject non-array keys and strings which PHP would silently convert to int.
     *
     * @phpstan-assert array-key $key
     */
    public static function check(mixed $key): void
    {
        if ((!is_int($key) && !is_string($key)) || array_key_first([$key => true]) !== $key) {
            throw new InvalidArgumentException('Expected a canonical PHP array key.');
        }
    }

    /** @param array<array-key, mixed> $items */
    public static function absent(array $items, int|string $key): void
    {
        if (array_key_exists($key, $items)) {
            throw new DuplicateKeyException('Duplicate collection key.');
        }
    }
}
