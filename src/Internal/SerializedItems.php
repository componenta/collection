<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

use UnexpectedValueException;

/**
 * Read the explicit data-only representation of an unchecked finite
 * collection. Runtime constraints and lazy source closures are not serialized.
 *
 * @internal
 */
final class SerializedItems
{
    private function __construct() {}

    /**
     * @param array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    public static function read(array $data): array
    {
        if (count($data) !== 1 || !isset($data['items']) || !is_array($data['items'])) {
            throw new UnexpectedValueException('Invalid serialized collection data.');
        }

        return $data['items'];
    }
}
