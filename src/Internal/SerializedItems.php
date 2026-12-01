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
     * Native PHP serialization silently turns resources into integer zero.
     * Reject them in the explicit array data before calling the serializer.
     * Objects remain opaque; their serialization is governed by PHP and
     * their own hooks. Track array references to support cyclic data.
     *
     * @param array<array-key, mixed> $items
     * @throws \LogicException If a resource occurs in the array data.
     */
    public static function assertSerializableValues(array $items): void
    {
        $pending = [$items];
        $visited = [];

        while ($pending !== []) {
            $values = array_pop($pending);
            foreach ($values as $key => $value) {
                if (is_resource($value) || gettype($value) === 'resource (closed)') {
                    throw new \LogicException('Collection resources cannot be serialized without data loss.');
                }

                if (!is_array($value)) {
                    continue;
                }

                $reference = \ReflectionReference::fromArrayElement($values, $key);
                if ($reference !== null) {
                    $id = $reference->getId();
                    if (isset($visited[$id])) {
                        continue;
                    }
                    $visited[$id] = true;
                }

                $pending[] = $value;
            }
        }
    }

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
