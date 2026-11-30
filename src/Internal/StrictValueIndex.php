<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

/**
 * Membership with PHP's strict equality, without scalar type coercion.
 *
 * Separate maps avoid copying input strings to add type prefixes and let
 * native integer keys use PHP's optimized array representation. Canonical
 * numeric string keys may become integers inside the string or float map;
 * this normalization is injective within each map, and types never mix.
 *
 * Arrays and resources use native comparison. Entries are copied by value;
 * actual objects are retained to prevent object ID reuse.
 *
 * @internal
 */
final class StrictValueIndex
{
    /** @var array<int, true> */
    private array $integers = [];

    /** @var array<array-key, true> */
    private array $strings = [];

    /** @var array<array-key, true> */
    private array $floats = [];

    /** @var array<int, object> */
    private array $objects = [];

    /** @var array<0|1|2, true> */
    private array $special = [];

    /** @var list<mixed> */
    private array $fallback = [];

    public function add(mixed $value): void
    {
        if (is_int($value)) {
            $this->integers[$value] = true;
        } elseif (is_string($value)) {
            $this->strings[$value] = true;
        } elseif (is_float($value)) {
            // NaN never compares strictly equal, including to itself.
            if (!is_nan($value)) {
                $this->floats[self::floatKey($value)] = true;
            }
        } elseif (is_object($value)) {
            $this->objects[spl_object_id($value)] = $value;
        } elseif ($value === null || is_bool($value)) {
            $this->special[self::specialKey($value)] = true;
        } else {
            // Avoid quadratic comparisons while building a membership
            // index. Fallback comparisons are needed only for a query.
            $this->fallback[] = $value;
        }
    }

    public function contains(mixed $value): bool
    {
        if (is_int($value)) {
            return isset($this->integers[$value]);
        }
        if (is_string($value)) {
            return isset($this->strings[$value]);
        }
        if (is_float($value)) {
            return !is_nan($value) && isset($this->floats[self::floatKey($value)]);
        }
        if (is_object($value)) {
            return isset($this->objects[spl_object_id($value)]);
        }
        if ($value === null || is_bool($value)) {
            return isset($this->special[self::specialKey($value)]);
        }

        return in_array($value, $this->fallback, true);
    }

    private static function floatKey(float $value): string
    {
        // Binary64 encoding avoids decimal conversion and precision
        // settings. PHP strictly equates positive and negative zero.
        return pack('E', $value === 0.0 ? 0.0 : $value);
    }

    /** @return 0|1|2 */
    private static function specialKey(?bool $value): int
    {
        return $value === null ? 2 : (int) $value;
    }
}
