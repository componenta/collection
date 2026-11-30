<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

/**
 * Membership with PHP's strict equality, without scalar type coercion.
 *
 * Scalar and object lookup is amortized O(1). Arrays and resources use
 * native comparison, preserving PHP's exact structural/identity semantics.
 * Entries are copied by value; objects are retained to prevent ID reuse.
 *
 * @internal
 */
final class StrictValueIndex
{
    /** @var array<string, true|object> */
    private array $indexed = [];

    /** @var list<mixed> */
    private array $fallback = [];

    public function add(mixed $value): void
    {
        $key = self::key($value);
        if ($key !== null) {
            $this->indexed[$key] = is_object($value) ? $value : true;
        } elseif (!is_float($value)) {
            // Do not compare fallback entries during insertion: their
            // native strict comparison is needed only for a membership query.
            $this->fallback[] = $value;
        }
        // NaN never compares strictly equal to any scalar, including itself.
    }

    public function contains(mixed $value): bool
    {
        $key = self::key($value);
        if ($key !== null) {
            return isset($this->indexed[$key]);
        }

        return !is_float($value) && in_array($value, $this->fallback, true);
    }

    private static function key(mixed $value): ?string
    {
        return match (true) {
            is_int($value) => 'i' . $value,
            is_string($value) => 's' . $value,
            is_bool($value) => $value ? 'b1' : 'b0',
            $value === null => 'n',
            // Binary64 encoding avoids decimal conversion and precision
            // settings. PHP strictly equates positive and negative zero.
            is_float($value) && !is_nan($value) => 'f' . pack('E', $value === 0.0 ? 0.0 : $value),
            is_object($value) => 'o' . spl_object_id($value),
            default => null,
        };
    }
}
