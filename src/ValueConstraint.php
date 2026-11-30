<?php

declare(strict_types=1);

namespace Componenta\Collection;

use Componenta\Collection\Internal\NonSerializable;
use Closure;
use InvalidArgumentException;

/**
 * Immutable type guard. Custom predicates must be pure and stable.
 *
 * @template-covariant T
 */
final readonly class ValueConstraint
{
    use NonSerializable;

    /** @param Closure(mixed): bool $predicate */
    private function __construct(
        public string $description,
        private Closure $predicate,
    ) {
    }

    /**
     * @template V of object
     * @param class-string<V> $class
     * @return self<V>
     */
    public static function instanceOf(string $class): self
    {
        if (!class_exists($class) && !interface_exists($class)) {
            throw new InvalidArgumentException('Unknown class or interface: ' . $class);
        }

        /** @var self<V> $constraint */
        $constraint = new self($class, static fn (mixed $value): bool => $value instanceof $class);

        return $constraint;
    }

    /** @return self<string> */
    public static function strings(): self
    {
        /** @var self<string> $constraint */
        $constraint = new self('string', is_string(...));

        return $constraint;
    }

    /** @return self<int> */
    public static function ints(): self
    {
        /** @var self<int> $constraint */
        $constraint = new self('int', is_int(...));

        return $constraint;
    }

    /** @return self<float> */
    public static function floats(): self
    {
        /** @var self<float> $constraint */
        $constraint = new self('float', is_float(...));

        return $constraint;
    }

    /** @return self<bool> */
    public static function bools(): self
    {
        /** @var self<bool> $constraint */
        $constraint = new self('bool', is_bool(...));

        return $constraint;
    }

    /** @return self<array<array-key, mixed>> */
    public static function arrays(): self
    {
        /** @var self<array<array-key, mixed>> $constraint */
        $constraint = new self('array', is_array(...));

        return $constraint;
    }

    /** @return self<object> */
    public static function objects(): self
    {
        /** @var self<object> $constraint */
        $constraint = new self('object', is_object(...));

        return $constraint;
    }

    /** @return self<null> */
    public static function nulls(): self
    {
        /** @var self<null> $constraint */
        $constraint = new self('null', is_null(...));

        return $constraint;
    }

    /**
     * Custom checks cannot establish a static generic type.
     *
     * @param callable(mixed): mixed $predicate
     * @return self<mixed>
     */
    public static function matching(string $description, callable $predicate): self
    {
        if ($description === '') {
            throw new InvalidArgumentException('A constraint requires a description.');
        }

        return new self($description, static function (mixed $value) use ($predicate): bool {
            $result = $predicate($value);
            if (!is_bool($result)) {
                throw new \UnexpectedValueException('A constraint must return bool.');
            }

            return $result;
        });
    }

    /** @return self<T|null> */
    public function nullable(): self
    {
        /** @var self<T|null> $constraint */
        $constraint = new self($this->description . '|null', fn (mixed $value): bool => $value === null || $this->accepts($value));

        return $constraint;
    }

    /** @phpstan-assert-if-true =T $value */
    public function accepts(mixed $value): bool
    {
        return ($this->predicate)($value);
    }

    /** @phpstan-assert T $value */
    public function check(mixed $value): void
    {
        if (!$this->accepts($value)) {
            throw new TypeMismatchException('Expected ' . $this->description . ', got ' . get_debug_type($value) . '.');
        }
    }
}
