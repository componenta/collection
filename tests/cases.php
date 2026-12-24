<?php

declare(strict_types=1);

use Componenta\Collection\Collection;
use Componenta\Collection\CollectionInterface;
use Componenta\Collection\DuplicateKeyException;
use Componenta\Collection\LazyCollection;
use Componenta\Collection\ListCollection;
use Componenta\Collection\TypeMismatchException;
use Componenta\Collection\ValueConstraint;
use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\Exception\NumberDomainException;
use Componenta\Number\Exception\NumberOverflowException;
use Componenta\Number\Exception\NumberResourceLimitException;

final class CollectionFixture
{
    public function __construct(public readonly int $id) {}
}

interface CollectionFixtureContract {}
final class CollectionFixtureImplementation implements CollectionFixtureContract {}
enum CollectionFixtureEnum { case One; }

function same(mixed $actual, mixed $expected): void
{
    if (defined('COLLECTION_PEST_TESTS')) {
        \PHPUnit\Framework\Assert::assertSame($expected, $actual);
        return;
    }
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected result: ' . var_export($actual, true) . '; expected ' . var_export($expected, true));
    }
}

/** @param class-string<Throwable> $type */
function raises(string $type, callable $action, ?string $message = null): void
{
    try {
        $action();
    } catch (Throwable $e) {
        if (!$e instanceof $type) {
            throw new RuntimeException('Expected ' . $type . ', got ' . $e::class, previous: $e);
        }
        same($e instanceof $type, true);
        if ($message !== null) {
            same($e->getMessage(), $message);
        }
        return;
    }
    throw new RuntimeException('Expected exception: ' . $type);
}

/** @return Generator<int|string, mixed> */
function entries(array $pairs): Generator
{
    foreach ($pairs as [$key, $value]) {
        yield $key => $value;
    }
}

return [
    'keyed collection keeps order, keys, null and snapshots the input' => static function (): void {
        $original = null;
        $input = ['null' => &$original, 9 => false, -1 => 'end'];
        $c = Collection::from($input);
        $original = 42;
        same($c instanceof CollectionInterface, true);
        same($c->toArray(), ['null' => null, 9 => false, -1 => 'end']);
        same(iterator_to_array($c), $c->toArray());
        same($c->toList(), [null, false, 'end']);
        same(count($c), 3);
        same($c->isEmpty(), false);
        same($c->has('null'), true);
        same($c->has('missing'), false);
        same($c->get('null'), null);
        same($c->getOrDefault('null', 10), null);
        same($c->getOrDefault('missing', 10), 10);
        same($c->getOrDefault('missing'), null);
        same($c->first(), null);
        same($c->last(), 'end');
        raises(OutOfBoundsException::class, static fn () => $c->get('missing'));
        $copy = $c->toArray();
        $copy['null'] = 1;
        same($c->first(), null);
        $a = $c->getIterator();
        $b = $c->getIterator();
        $a->next();
        same($a->key(), 9);
        same($b->key(), 'null');
    },
    'empty collection has precise lookup and predicate semantics' => static function (): void {
        $empty = Collection::from();
        same($empty->count(), 0);
        same($empty->isEmpty(), true);
        same($empty->has(0), false);
        same($empty->getOrDefault(0, 'default'), 'default');
        same($empty->some(static fn () => true), false);
        same($empty->none(static fn () => true), true);
        same($empty->every(static fn () => false), true);
        same($empty->findKey(static fn () => true), null);
        same($empty->reduce(static fn () => 99, 7), 7);
        raises(UnderflowException::class, static fn () => $empty->first());
        raises(UnderflowException::class, static fn () => $empty->last());
        raises(OutOfBoundsException::class, static fn () => $empty->find(static fn () => true));
    },
    'reject ambiguous and duplicate keys instead of silently losing values' => static function (): void {
        raises(DuplicateKeyException::class, static fn () => Collection::from(entries([['a', null], ['a', 2]])));
        raises(DuplicateKeyException::class, static fn () => Collection::ofInts(entries([[1, 1], [1, 2]])));
        raises(InvalidArgumentException::class, static fn () => Collection::from(entries([['12', 1]])));
        raises(InvalidArgumentException::class, static fn () => Collection::from(entries([[null, 1]])));
        raises(InvalidArgumentException::class, static fn () => Collection::from(entries([[true, 1]])));
        raises(InvalidArgumentException::class, static fn () => Collection::from(entries([[new stdClass(), 1]])));
        $c = Collection::from(['01' => 'a', 1 => 'b', '' => 'c']);
        same($c->toArray(), ['01' => 'a', 1 => 'b', '' => 'c']);
        raises(InvalidArgumentException::class, static fn () => $c->get('1'));
        raises(InvalidArgumentException::class, static fn () => $c->with('1', 'x'));
        raises(InvalidArgumentException::class, static fn () => $c->keyBy(static fn () => '1'));
        raises(InvalidArgumentException::class, static fn () => $c->groupBy(static fn () => '1'));
        raises(DuplicateKeyException::class, static fn () => $c->keyBy(static fn () => 'same'));
    },
    'value constraints distinguish scalar types and support class interfaces and enums' => static function (): void {
        foreach ([
            [ValueConstraint::strings(), 'strlen', 1, 'string'],
            [ValueConstraint::ints(), 1, 1.0, 'int'],
            [ValueConstraint::floats(), 1.0, 1, 'float'],
            [ValueConstraint::bools(), false, 0, 'bool'],
            [ValueConstraint::arrays(), [], new ArrayObject(), 'array'],
            [ValueConstraint::objects(), new stdClass(), [], 'object'],
            [ValueConstraint::nulls(), null, false, 'null'],
            [ValueConstraint::instanceOf(CollectionFixtureContract::class), new CollectionFixtureImplementation(), new stdClass(), CollectionFixtureContract::class],
            [ValueConstraint::instanceOf(CollectionFixtureEnum::class), CollectionFixtureEnum::One, 1, CollectionFixtureEnum::class],
        ] as [$constraint, $valid, $invalid, $label]) {
            same($constraint->description, $label);
            same($constraint->accepts($valid), true);
            same($constraint->accepts($invalid), false);
            $constraint->check($valid);
            raises(TypeMismatchException::class, static fn () => $constraint->check($invalid),
                'Expected ' . $label . ', got ' . get_debug_type($invalid) . '.');
            $c = Collection::checked($constraint, ['value' => $valid]);
            same($c->first(), $valid);
            raises(TypeMismatchException::class, static fn () => $c->with('other', $invalid));
            raises(TypeMismatchException::class, static fn () => Collection::checked($constraint, [$invalid]));
        }

        $nullable = ValueConstraint::ints()->nullable();
        same($nullable->description, 'int|null');
        same($nullable->accepts(null), true);
        same($nullable->accepts(1), true);
        same($nullable->accepts('1'), false);
        raises(InvalidArgumentException::class, static fn () => ValueConstraint::instanceOf('Componenta\\Missing\\Unknown'),
            'Unknown class or interface: Componenta\\Missing\\Unknown');
        raises(InvalidArgumentException::class, static fn () => ValueConstraint::matching('', static fn () => true));
        $positive = ValueConstraint::matching('positive int', static fn (mixed $v): bool => is_int($v) && $v > 0);
        same($positive->accepts(1), true);
        same($positive->accepts(0), false);
        raises(UnexpectedValueException::class, static fn () => ValueConstraint::matching('invalid', static fn () => 1)->accepts(1));
        $error = new RuntimeException('predicate error');
        try {
            ValueConstraint::matching('throws', static fn () => throw $error)->accepts(1);
            throw new LogicException('Expected predicate to throw');
        } catch (RuntimeException $e) {
            same($e, $error);
        }
    },
    'convenience factories keep the runtime type even when empty' => static function (): void {
        $object = new CollectionFixture(1);
        foreach ([
            [Collection::of(CollectionFixture::class, ['a' => $object]), $object],
            [Collection::ofStrings(['a']), 'a'],
            [Collection::ofInts([1]), 1],
            [Collection::ofFloats([1.5]), 1.5],
            [Collection::ofBools([true]), true],
            [Collection::ofArrays([[1]]), [1]],
            [Collection::ofObjects([$object]), $object],
            [ListCollection::of(CollectionFixture::class, ['a' => $object]), $object],
            [ListCollection::ofStrings(['a']), 'a'],
            [ListCollection::ofInts([1]), 1],
            [ListCollection::ofFloats([1.5]), 1.5],
            [ListCollection::ofBools([true]), true],
            [ListCollection::ofArrays([[1]]), [1]],
            [ListCollection::ofObjects([$object]), $object],
        ] as [$collection, $value]) {
            same($collection->first(), $value);
            same($collection->count(), 1);
            same($collection->clear()->isEmpty(), true);
        }
        raises(TypeMismatchException::class, static fn () => ListCollection::ofInts()->withAdded('bad'));
        raises(TypeMismatchException::class, static fn () => Collection::ofInts()->with(0, 'bad'));
    },
    'keyed updates are immutable, strict and atomic' => static function (): void {
        $c = Collection::ofInts(['a' => 1, 4 => 2]);
        same($c->with('a', 3)->with('b', 4)->toArray(), ['a' => 3, 4 => 2, 'b' => 4]);
        same($c->without('a')->toArray(), [4 => 2]);
        same($c->without('missing'), $c);
        same($c->merge(['a' => 9, 8 => 10])->toArray(), ['a' => 9, 4 => 2, 8 => 10]);
        same($c->concat(['b' => 5])->toArray(), ['a' => 1, 4 => 2, 'b' => 5]);
        raises(DuplicateKeyException::class, static fn () => $c->concat(['a' => 7]));
        raises(DuplicateKeyException::class, static fn () => $c->concat(entries([['b', 1], ['b', 2]])));
        raises(TypeMismatchException::class, static fn () => $c->merge(['b' => 3, 'c' => 'bad']));
        raises(TypeMismatchException::class, static fn () => $c->concat(['b' => 'bad']));
        raises(TypeMismatchException::class, static fn () => $c->clear()->with('a', 'bad'));
        same($c->toArray(), ['a' => 1, 4 => 2]);
        same($c->constraint?->description, 'int');
    },
    'mapping changes types deliberately and selection preserves them' => static function (): void {
        $c = Collection::ofInts(['a' => 1, 'b' => 2, 'c' => 3]);
        $mapped = $c->map(static fn (int $v, string $k): string => $k . $v);
        same($mapped->toArray(), ['a' => 'a1', 'b' => 'b2', 'c' => 'c3']);
        same($mapped->constraint, null);
        $mapped = $c->mapTo(ValueConstraint::strings(), static fn (int $v): string => (string) $v);
        same($mapped->toArray(), ['a' => '1', 'b' => '2', 'c' => '3']);
        same($mapped->constraint?->description, 'string');
        raises(TypeMismatchException::class, static fn () => $c->mapTo(ValueConstraint::strings(), static fn (int $v): int => $v));
        same($c->flatMap(static fn (int $v): array => [$v, -$v])->toArray(), [1, -1, 2, -2, 3, -3]);
        same($c->filter(static fn (int $v, string $k): bool => $v > 1 && $k !== 'c')->toArray(), ['b' => 2]);
        same($c->reject(static fn (int $v): bool => $v > 1)->toArray(), ['a' => 1]);
        same($c->filter(static fn () => false)->constraint, $c->constraint);
        same($c->reduce(static fn (string $acc, int $v, string $k): string => $acc . $k . $v, ''), 'a1b2c3');
        $seen = [];
        $c->each(static function (int $v, string $k) use (&$seen): void { $seen[$k] = $v; });
        same($seen, $c->toArray());
    },
    'strict membership and early predicate termination' => static function (): void {
        $c = Collection::from([5 => null, 'a' => 1, 'b' => '1', 'c' => false]);
        same($c->contains(null), true);
        same($c->contains(1), true);
        same($c->contains(1.0), false);
        same($c->findKey(static fn (mixed $v) => $v === null), 5);
        same($c->find(static fn (mixed $v) => $v === null), null);
        $seen = [];
        same($c->some(static function (mixed $v, int|string $k) use (&$seen): bool {
            $seen[] = $k;
            return $v === 1;
        }), true);
        same($seen, [5, 'a']);
        same($c->none(static fn (mixed $v) => $v === 9), true);
        same($c->none(static fn (mixed $v) => $v === false), false);
        $calls = 0;
        same($c->every(static function () use (&$calls): bool { ++$calls; return false; }), false);
        same($calls, 1);
        same($c->every(static fn () => true), true);
    },
    'keyed slicing grouping chunking sorting preserve keys and constraints' => static function (): void {
        $c = Collection::ofInts([7 => 3, 'a' => 1, 11 => 2, 'b' => 1]);
        same($c->take(2)->toArray(), [7 => 3, 'a' => 1]);
        same($c->take(0)->toArray(), []);
        same($c->skip(1)->toArray(), ['a' => 1, 11 => 2, 'b' => 1]);
        same($c->slice(-2, 1)->toArray(), [11 => 2]);
        same($c->slice(1, -1)->toArray(), ['a' => 1, 11 => 2]);
        same($c->reverse()->toArray(), ['b' => 1, 11 => 2, 'a' => 1, 7 => 3]);
        same($c->sort(static fn (int $a, int $b): int => $a <=> $b)->toArray(), ['a' => 1, 'b' => 1, 11 => 2, 7 => 3]);
        $calls = 0;
        $sorted = $c->sortBy(static function (int $n) use (&$calls): int { ++$calls; return $n % 2; }, static fn ($a, $b) => $a <=> $b);
        same($calls, 4);
        same($sorted->toArray(), [11 => 2, 7 => 3, 'a' => 1, 'b' => 1]);
        $chunks = $c->chunk(3);
        same($chunks->count(), 2);
        same($chunks->first()->toArray(), [7 => 3, 'a' => 1, 11 => 2]);
        same($chunks->last()->toArray(), ['b' => 1]);
        same($chunks->last()->constraint, $c->constraint);
        [$yes, $no] = $c->partition(static fn (int $v): bool => $v === 1);
        same($yes->toArray(), ['a' => 1, 'b' => 1]);
        same($no->toArray(), [7 => 3, 11 => 2]);
        $groups = $c->groupBy(static fn (int $v): string => $v % 2 ? 'odd' : 'even');
        same($groups->get('odd')->toArray(), [7 => 3, 'a' => 1, 'b' => 1]);
        same($groups->get('even')->constraint, $c->constraint);
        same($c->keyBy(static fn (int $v, int|string $k): string => 'k' . $k)->toArray(), ['k7' => 3, 'ka' => 1, 'k11' => 2, 'kb' => 1]);
        same($c->keys()->toArray(), [7, 'a', 11, 'b']);
        same($c->values()->toArray(), [3, 1, 2, 1]);
        same($c->values()->constraint(), $c->constraint);
        foreach ([fn () => $c->take(-1), fn () => $c->skip(-1), fn () => $c->chunk(0), fn () => $c->chunk(-1)] as $action) {
            raises(InvalidArgumentException::class, $action);
        }
    },
    'set-like operations use strict value comparison and preserve first keys' => static function (): void {
        $obj = new stdClass();
        $otherObj = new stdClass();
        $c = Collection::from(['a' => 1, 'b' => '1', 'c' => 1, 'd' => $obj, 'e' => $otherObj, 'f' => $obj, 'g' => null, 'h' => null]);
        same($c->unique()->toArray(), ['a' => 1, 'b' => '1', 'd' => $obj, 'e' => $otherObj, 'g' => null]);
        same($c->uniqueBy(static fn (mixed $v) => get_debug_type($v))->toArray(), ['a' => 1, 'b' => '1', 'd' => $obj, 'g' => null]);
        same($c->intersect(['1', $obj, null])->toArray(), ['b' => '1', 'd' => $obj, 'f' => $obj, 'g' => null, 'h' => null]);
        same($c->diff(['1', $obj, null])->toArray(), ['a' => 1, 'c' => 1, 'e' => $otherObj]);
        raises(InvalidArgumentException::class, static fn () => $c->uniqueBy(static fn () => '1'));
    },
    'list operations always reindex, preserve order and preserve value checks' => static function (): void {
        $list = ListCollection::ofInts(entries([['ignored', 3], ['ignored', 1], [42, 2], [false, 1]]));
        same($list->toArray(), [3, 1, 2, 1]);
        same($list->toList(), [3, 1, 2, 1]);
        same(iterator_to_array($list), [3, 1, 2, 1]);
        same($list->count(), 4);
        same($list->isEmpty(), false);
        same($list->has(0), true);
        same($list->has(-1), false);
        same($list->get(1), 1);
        same($list->getOrDefault(99, 42), 42);
        same($list->first(), 3);
        same($list->last(), 1);
        same($list->contains('1'), false);
        same($list->findKey(static fn (int $v) => $v === 2), 2);
        same($list->find(static fn (int $v) => $v === 2), 2);
        same($list->some(static fn (int $v) => $v === 2), true);
        same($list->none(static fn (int $v) => $v === 5), true);
        same($list->every(static fn (int $v) => $v > 0), true);
        same($list->withAdded(9)->toArray(), [3, 1, 2, 1, 9]);
        same($list->withAddedAll(['a' => 8, 3 => 9])->toArray(), [3, 1, 2, 1, 8, 9]);
        same($list->with(1, 9)->toArray(), [3, 9, 2, 1]);
        same($list->without(1)->toArray(), [3, 2, 1]);
        same($list->without(8)->toArray(), [3, 1, 2, 1]);
        same($list->map(static fn (int $v, int $k): string => $k . ':' . $v)->toArray(), ['0:3', '1:1', '2:2', '3:1']);
        same($list->mapTo(ValueConstraint::strings(), static fn (int $v): string => (string) $v)->constraint()?->description, 'string');
        same($list->flatMap(static fn (int $v): array => [$v, $v])->toArray(), [3, 3, 1, 1, 2, 2, 1, 1]);
        same($list->filter(static fn (int $v) => $v === 1)->toArray(), [1, 1]);
        same($list->reject(static fn (int $v) => $v === 1)->toArray(), [3, 2]);
        same($list->reduce(static fn (int $acc, int $v) => $acc + $v, 0), 7);
        $seen = [];
        $list->each(static function (int $v, int $k) use (&$seen): void { $seen[$k] = $v; });
        same($seen, [3, 1, 2, 1]);
        same($list->take(2)->toArray(), [3, 1]);
        same($list->skip(2)->toArray(), [2, 1]);
        same($list->slice(-2, 1)->toArray(), [2]);
        same($list->chunk(3)->last()->toArray(), [1]);
        [$yes, $no] = $list->partition(static fn (int $v) => $v === 1);
        same($yes->toArray(), [1, 1]);
        same($no->toArray(), [3, 2]);
        same($list->groupBy(static fn (int $v) => $v)->get(1)->toArray(), [1, 1]);
        same($list->keyBy(static fn (int $v, int $k) => 'i' . $k)->toArray(), ['i0' => 3, 'i1' => 1, 'i2' => 2, 'i3' => 1]);
        same($list->sort(static fn ($a, $b) => $a <=> $b)->toArray(), [1, 1, 2, 3]);
        same($list->sortBy(static fn (int $v) => -$v, static fn ($a, $b) => $a <=> $b)->toArray(), [3, 2, 1, 1]);
        same($list->reverse()->toArray(), [1, 2, 1, 3]);
        same($list->concat([8])->toArray(), [3, 1, 2, 1, 8]);
        same($list->unique()->toArray(), [3, 1, 2]);
        same($list->uniqueBy(static fn (int $v) => $v % 2)->toArray(), [3, 2]);
        same($list->intersect([1, 2])->toArray(), [1, 2, 1]);
        same($list->diff([1])->toArray(), [3, 2]);
        same($list->toCollection()->toArray(), [3, 1, 2, 1]);
        same($list->toCollection()->constraint, $list->constraint());
        same($list->lazy()->toList(), [3, 1, 2, 1]);
        same($list->toArray(), [3, 1, 2, 1]);
        raises(OutOfBoundsException::class, static fn () => $list->with(4, 1));
        raises(OutOfBoundsException::class, static fn () => $list->with(-1, 1));
        raises(TypeMismatchException::class, static fn () => $list->withAdded('bad'));
        raises(TypeMismatchException::class, static fn () => $list->filter(static fn () => false)->withAdded('bad'));
        raises(TypeMismatchException::class, static fn () => $list->withAddedAll([4, 'bad']));
        raises(TypeMismatchException::class, static fn () => $list->reverse()->with(0, 'bad'));
    },
    'lazy sequences defer work, preserve keys and never read beyond take limit' => static function (): void {
        $reads = 0;
        $starts = 0;
        $lazy = LazyCollection::from(static function () use (&$reads, &$starts): iterable {
            ++$starts;
            for ($n = 1; $n <= 8; ++$n) {
                ++$reads;
                yield $n * 10 => $n;
            }
            throw new RuntimeException('Lazy prefix requested more than the test source permits.');
        }, ValueConstraint::ints());
        $pipeline = $lazy->filter(static fn (int $n, int $key) => $n % 2 === 0 && $key === $n * 10)
            ->map(static fn (int $n) => 'n' . $n)->take(2);
        same($reads, 0);
        same($starts, 0);
        same($pipeline->toArray(), [20 => 'n2', 40 => 'n4']);
        same($reads, 4);
        same($starts, 1);
        same($pipeline->toList(), ['n2', 'n4']);
        same($reads, 8);
        same($starts, 2);
        same($lazy->take(0)->toList(), []);
        same($reads, 8);
        same($starts, 2);
        same($lazy->skip(2)->take(1)->first(), 3);
        same($reads, 11);
        same($lazy->reject(static fn (int $v) => $v === 1)->take(1)->values()->toArray(), [2]);
        same($lazy->take(2)->flatMap(static fn (int $v) => [$v, -$v])->toList(), [1, -1, 2, -2]);
        $typed = $lazy->take(2)->mapTo(ValueConstraint::strings(), static fn (int $n) => (string) $n);
        same($typed->toList(), ['1', '2']);
        same($typed->collectList()->constraint()?->description, 'string');
        raises(TypeMismatchException::class, static fn () => $lazy->mapTo(ValueConstraint::strings(), static fn (int $n) => $n)->first());
        raises(InvalidArgumentException::class, static fn () => $lazy->take(-1));
        raises(InvalidArgumentException::class, static fn () => $lazy->skip(-1));
    },
    'lazy terminal operations handle empty data null and short circuit' => static function (): void {
        $empty = LazyCollection::from(static fn () => []);
        raises(UnderflowException::class, static fn () => $empty->first());
        raises(OutOfBoundsException::class, static fn () => $empty->find(static fn () => true));
        same($empty->some(static fn () => true), false);
        same($empty->none(static fn () => true), true);
        same($empty->every(static fn () => false), true);
        same($empty->reduce(static fn () => 0, 9), 9);
        $lazy = LazyCollection::from(static fn () => ['a' => null, 'b' => 2, 'c' => 3]);
        same($lazy->first(), null);
        same($lazy->find(static fn (mixed $v) => $v === null), null);
        same($lazy->find(static fn (mixed $v) => $v === 3), 3);
        same($lazy->some(static fn (mixed $v) => $v === 2), true);
        same($lazy->none(static fn (mixed $v) => $v === 3), false);
        same($lazy->every(static fn (mixed $v) => $v !== null), false);
        same($lazy->every(static fn () => true), true);
        same($lazy->reduce(static fn (int $a, mixed $v) => $a + ($v ?? 0), 0), 5);
        $seen = [];
        $lazy->each(static function (mixed $v, string $k) use (&$seen): void { $seen[$k] = $v; });
        same($seen, ['a' => null, 'b' => 2, 'c' => 3]);
        same($lazy->collect()->toArray(), $seen);
        same($lazy->collectList()->toArray(), [null, 2, 3]);
    },
    'one-shot lazy traversal shares the lease and does not cache' => static function (): void {
        $reads = 0;
        $once = LazyCollection::once((static function () use (&$reads): Generator {
            ++$reads;
            yield 1;
            ++$reads;
            yield 2;
        })());
        same($once->take(0)->toList(), []);
        same($reads, 0);
        same($once->take(1)->first(), 1);
        same($reads, 1);
        raises(LogicException::class, static fn () => $once->toList());
        raises(LogicException::class, static fn () => $once->map(static fn ($v) => $v)->toList());
        $other = LazyCollection::once([1, 2, 3]);
        $iterator = $other->getIterator();
        same($iterator->current(), 1);
        raises(LogicException::class, static fn () => $other->first());
        $iterator->next();
        same($iterator->current(), 2);
        $failed = LazyCollection::once(['bad'], ValueConstraint::ints());
        raises(TypeMismatchException::class, static fn () => $failed->first());
        raises(LogicException::class, static fn () => $failed->first());
    },
    'lazy constraints apply only when read, repeated keys require list materialization' => static function (): void {
        $lazy = LazyCollection::from(static fn () => [1, 'bad'], ValueConstraint::ints());
        same($lazy->take(1)->first(), 1);
        raises(TypeMismatchException::class, static fn () => $lazy->toList());
        $duplicate = LazyCollection::from(static fn () => entries([['a', 1], ['a', 2]]));
        same($duplicate->toList(), [1, 2]);
        same($duplicate->values()->toArray(), [1, 2]);
        raises(DuplicateKeyException::class, static fn () => $duplicate->toArray());
        raises(InvalidArgumentException::class, static fn () => LazyCollection::from(static fn () => entries([['1', 1]]))->first());
        $checked = LazyCollection::from(static fn () => ['a' => 1], ValueConstraint::ints())->collect();
        raises(TypeMismatchException::class, static fn () => $checked->with('b', 'bad'));
    },
    'callback and source exceptions propagate without mutating eager input' => static function (): void {
        $error = new RuntimeException('source');
        $c = ListCollection::ofInts([1, 2]);
        $throw = static fn () => throw $error;
        foreach ([
            static fn () => $c->map($throw),
            static fn () => $c->filter($throw),
            static fn () => $c->sort($throw),
            static fn () => $c->withAddedAll((static function () use ($error): iterable { yield 3; throw $error; })()),
            static fn () => LazyCollection::from(static function () use ($error): iterable { yield 1; throw $error; })->toList(),
        ] as $action) {
            try {
                $action();
                throw new LogicException('Expected exception');
            } catch (RuntimeException $e) {
                same($e, $error);
            }
        }
        same($c->toArray(), [1, 2]);
    },
    'nested one-shot traversal propagates the inner failure and closes both sources' => static function (): void {
        $closed = [];
        $error = new RuntimeException('inner');
        $inner = LazyCollection::once((static function () use (&$closed, $error): Generator {
            try {
                yield 'key' => 1;
                throw $error;
            } finally {
                $closed[] = 'inner';
            }
        })());
        $outer = LazyCollection::once((static function () use ($inner, &$closed): Generator {
            try {
                yield 'group' => $inner;
                throw new LogicException('Outer source advanced after failure.');
            } finally {
                $closed[] = 'outer';
            }
        })());
        $values = $outer->flatMap(static fn (LazyCollection $group): iterable => $group);

        try {
            $values->collectList();
            throw new LogicException('Missing inner failure.');
        } catch (RuntimeException $caught) {
            same($caught, $error);
        }
        same($closed, ['inner', 'outer']);
        raises(LogicException::class, static fn () => $outer->first());
        raises(LogicException::class, static fn () => $inner->first());
    },
    'one-shot source releases owned generators after early termination' => static function (): void {
        $closed = false;
        $sequence = LazyCollection::once((static function () use (&$closed): Generator {
            try {
                yield 1;
                yield 2;
            } finally {
                $closed = true;
            }
        })());
        same($sequence->take(1)->toList(), [1]);
        same($closed, true);
        raises(LogicException::class, static fn () => $sequence->first());
    },
    'extrema are stable, linear, explicit and reject empty inputs' => static function (): void {
        $first = new CollectionFixture(1);
        $second = new CollectionFixture(1);
        $largest = new CollectionFixture(3);
        $list = ListCollection::of(CollectionFixture::class, [$largest, $first, $second]);
        $calls = 0;
        $compare = static function (CollectionFixture $a, CollectionFixture $b) use (&$calls): int {
            ++$calls;
            return $a->id <=> $b->id;
        };
        same($list->min($compare), $first);
        same($list->max($compare), $largest);
        same($calls, 4);
        same($list->toCollection()->min($compare), $first);
        same($list->toCollection()->max($compare), $largest);
        same(ListCollection::from([$first])->max($compare), $first);
        same(ListCollection::from([$first])->min($compare), $first);
        same($calls, 8);
        raises(UnderflowException::class, static fn () => ListCollection::from()->min($compare));
        raises(UnderflowException::class, static fn () => Collection::from()->max($compare));
    },
    'numeric aggregation delegates exact arithmetic and preserves generic extrema' => static function (): void {
        $items = ['a' => PHP_INT_MAX, 'b' => 1, 'c' => -1];
        foreach ([
            Collection::from($items),
            ListCollection::from($items),
            LazyCollection::from(static fn () => $items),
        ] as $collection) {
            same($collection->sum(), PHP_INT_MAX);
            same($collection->product(), -PHP_INT_MAX);
            same($collection->average(), (float) PHP_INT_MAX / 3.0);
            same($collection->min(), -1);
            same($collection->max(), PHP_INT_MAX);
        }

        foreach ([
            Collection::from([PHP_FLOAT_MAX, PHP_FLOAT_MAX, -PHP_FLOAT_MAX]),
            ListCollection::from([PHP_FLOAT_MAX, PHP_FLOAT_MAX, -PHP_FLOAT_MAX]),
            LazyCollection::from(static fn () => [PHP_FLOAT_MAX, PHP_FLOAT_MAX, -PHP_FLOAT_MAX]),
        ] as $collection) {
            same($collection->sum(), PHP_FLOAT_MAX);
        }

        foreach ([Collection::from(), ListCollection::from(), LazyCollection::from(static fn () => [])] as $empty) {
            same($empty->sum(), 0);
            same($empty->product(), 1);
            raises(NumberDomainException::class, static fn () => $empty->average());
            raises(NumberDomainException::class, static fn () => $empty->min());
            raises(NumberDomainException::class, static fn () => $empty->max());
            raises(UnderflowException::class, static fn () => $empty->min(static fn () => 0));
            raises(UnderflowException::class, static fn () => $empty->max(static fn () => 0));
        }

        $first = new CollectionFixture(1);
        $second = new CollectionFixture(1);
        $high = new CollectionFixture(3);
        $compare = static fn (CollectionFixture $a, CollectionFixture $b): int => 7 * ($a->id <=> $b->id);
        $lazy = LazyCollection::from(static fn () => [$first, $second, $high]);
        same($lazy->min($compare), $first);
        same($lazy->max($compare), $high);
        same($lazy->sum(static fn (CollectionFixture $v): int => $v->id), 5);
        $nullable = Collection::from([null, 'a', 'b']);
        same($nullable->min(static fn ($a, $b): int => ($a === null ? 0 : 1) <=> ($b === null ? 0 : 1)), null);
        same($nullable->max(static fn ($a, $b): int => ($a === null ? 0 : 1) <=> ($b === null ? 0 : 1)), 'a');
    },
    'numeric selectors retain keys and lazy aggregates consume a source once' => static function (): void {
        $items = ['a' => new CollectionFixture(2), 'b' => new CollectionFixture(3)];
        $selector = static fn (CollectionFixture $v, string $key): int => $v->id + ($key === 'a' ? 1 : 0);
        $keyed = Collection::from($items);
        same($keyed->sum($selector), 6);
        same($keyed->product($selector), 9);
        same($keyed->average($selector), 3.0);
        $list = $keyed->values();
        same($list->sum(static fn (CollectionFixture $v, int $key): int => $v->id + $key), 6);
        same($list->product(static fn (CollectionFixture $v, int $key): int => $v->id + $key), 8);
        same($list->average(static fn (CollectionFixture $v, int $key): int => $v->id + $key), 3.0);

        $read = 0;
        $calls = [];
        $lazy = LazyCollection::once((static function () use (&$read): Generator {
            for ($n = 1; $n <= 3; ++$n) {
                ++$read;
                yield 'k' . $n => $n;
            }
            throw new RuntimeException('Aggregation requested an item beyond the prefix.');
        })())->take(3);
        same($lazy->sum(static function (int $value, string $key) use (&$calls): int {
            $calls[] = [$key, $value];
            return $value;
        }), 6);
        same($read, 3);
        same($calls, [['k1', 1], ['k2', 2], ['k3', 3]]);
        raises(LogicException::class, static fn () => $lazy->sum());

        $duplicates = static fn (): Generator => entries([['a', 2], ['a', 3]]);
        same(LazyCollection::from($duplicates)->product(), 6);
        same(LazyCollection::from($duplicates)->average(), 2.5);
        same(LazyCollection::once($duplicates())->min(), 2);
    },
    'numeric aggregates propagate Number exceptions and do not coerce selector results' => static function (): void {
        foreach ([
            Collection::from([1, '2']),
            ListCollection::from([1, '2']),
            LazyCollection::from(static fn () => [1, '2']),
        ] as $collection) {
            foreach (['sum', 'product', 'average', 'min', 'max'] as $method) {
                raises(InvalidNumberException::class, static fn () => $collection->$method());
            }
        }
        foreach ([
            Collection::from([PHP_INT_MAX, 2]),
            ListCollection::from([PHP_INT_MAX, 2]),
            LazyCollection::from(static fn () => [PHP_INT_MAX, 2]),
        ] as $collection) {
            raises(NumberOverflowException::class, static fn () => $collection->sum());
            raises(NumberOverflowException::class, static fn () => $collection->product());
        }
        raises(InvalidNumberException::class, static fn () => ListCollection::from([1])->sum(static fn () => '1'));
        $factors = [...array_fill(0, PHP_INT_SIZE * 8, 3), 0.5];
        raises(NumberResourceLimitException::class, static fn () => ListCollection::from($factors)->product(maxCoefficientBits: PHP_INT_SIZE * 8));
        raises(NumberDomainException::class, static fn () => LazyCollection::once([1])->product(maxCoefficientBits: 0));
        $error = new RuntimeException('selector');
        $source = LazyCollection::once([1, 2]);
        try {
            $source->average(static fn () => throw $error);
            throw new LogicException('Expected selector exception.');
        } catch (RuntimeException $e) {
            same($e, $error);
        }
        raises(LogicException::class, static fn () => $source->average());
    },
    'callback arguments and results are strict in all collection families' => static function (): void {
        foreach ([
            Collection::from(['1', '2']),
            ListCollection::from(['1', '2']),
            LazyCollection::from(static fn () => ['1', '2']),
        ] as $collection) {
            $integerPredicate = static fn (int $value): bool => $value > 0;
            $wrongResult = static fn () => 1;
            foreach (['filter', 'reject', 'find', 'some', 'every', 'none'] as $method) {
                raises(TypeError::class, static function () use ($collection, $method, $integerPredicate): void {
                    $result = $collection->$method($integerPredicate);
                    if ($result instanceof LazyCollection) {
                        $result->toList();
                    }
                });
                raises(TypeError::class, static function () use ($collection, $method, $wrongResult): void {
                    $result = $collection->$method($wrongResult);
                    if ($result instanceof LazyCollection) {
                        $result->toList();
                    }
                });
            }

            $integerCompare = static fn (int $a, int $b): int => $a <=> $b;
            raises(TypeError::class, static fn () => $collection->min($integerCompare));
            raises(TypeError::class, static fn () => $collection->max(static fn () => true));
            foreach ([7, new stdClass()] as $invalid) {
                raises(TypeError::class, static fn () => $collection->flatMap(static fn () => $invalid)->toList());
            }
            if (!$collection instanceof LazyCollection) {
                raises(TypeError::class, static fn () => $collection->partition($integerPredicate));
                raises(TypeError::class, static fn () => $collection->partition($wrongResult));
                raises(TypeError::class, static fn () => $collection->sort($integerCompare));
                raises(TypeError::class, static fn () => $collection->sort(static fn () => false));
                raises(TypeError::class, static fn () => $collection->sortBy(static fn ($v) => $v, $integerCompare));
                raises(TypeError::class, static fn () => $collection->findKey($wrongResult));
            }
        }
        foreach ([7, new stdClass(), null] as $invalidSource) {
            $sequence = LazyCollection::from(static fn () => $invalidSource);
            raises(TypeError::class, static fn () => $sequence->toList());
        }
    },
    'canonical key policy agrees with PHP array keys at native boundaries' => static function (): void {
        $keys = [
            0, 1, -1, PHP_INT_MIN, PHP_INT_MAX, '', '0', '-0', '00', '01',
            '-01', '+1', '1', '-1', '1.0', ' 1', '1 ', '1e10', '0x1',
            (string) PHP_INT_MIN, (string) PHP_INT_MAX,
            (string) PHP_INT_MAX . '0', (string) PHP_INT_MIN . '0', "\0", "1\0",
            '９', "\t1", "1\n", '9223372036854775808', '-9223372036854775809',
        ];
        mt_srand(60128);
        for ($i = 0; $i < 300; ++$i) {
            $key = '';
            for ($n = mt_rand(0, 30); $n > 0; --$n) {
                $key .= '0123456789-+e .z'[mt_rand(0, 15)];
            }
            $keys[] = $key;
        }

        foreach ($keys as $key) {
            $native = array_key_first([$key => 1]);
            if ($native === $key) {
                same(Collection::from(entries([[$key, 1]]))->toArray(), [$key => 1]);
                same(LazyCollection::from(static fn () => entries([[$key, 1]]))->toArray(), [$key => 1]);
            } else {
                raises(InvalidArgumentException::class, static fn () => Collection::from(entries([[$key, 1]])));
                raises(InvalidArgumentException::class, static fn () => LazyCollection::from(static fn () => entries([[$key, 1]]))->toArray());
            }
        }
    },
    'all checked insertion paths reject noncanonical keys and unchecked updates remain usable' => static function (): void {
        $checked = Collection::ofInts(['a' => 1]);
        $badKeys = static fn (): Generator => entries([['1', 2]]);
        raises(InvalidArgumentException::class, static fn () => Collection::ofInts($badKeys()));
        raises(InvalidArgumentException::class, static fn () => $checked->merge($badKeys()));
        raises(InvalidArgumentException::class, static fn () => $checked->concat($badKeys()));
        raises(InvalidArgumentException::class, static fn () => $checked->keyBy(static fn () => true));
        $plain = Collection::from(['a' => null]);
        same($plain->with('b', 2)->toArray(), ['a' => null, 'b' => 2]);
        same($plain->merge(['a' => 3])->toArray(), ['a' => 3]);
        same($plain->concat(['b' => 2])->toArray(), ['a' => null, 'b' => 2]);
        same($plain->chunk(1)->first()->toArray(), ['a' => null]);
        same(ListCollection::from([1, 2])->chunk(1)->map(static fn (ListCollection $c) => $c->toArray())->toList(), [[1], [2]]);
    },
    'lazy pipelines validate at their boundaries and preserve deferred semantics' => static function (): void {
        $checks = 0;
        $constraint = ValueConstraint::matching('int', static function (mixed $value) use (&$checks): bool {
            ++$checks;
            return is_int($value);
        });
        $source = LazyCollection::from(static fn () => ['a' => 1, 'b' => 2, 'c' => 3], $constraint);
        $pipeline = $source->skip(1)->filter(static fn () => true)->values()->take(1);
        same($checks, 0);
        same($pipeline->toList(), [2]);
        same($checks, 2);
        same($pipeline->toArray(), [2]);
        same($checks, 4);
        $mappedChecks = 0;
        $mappedConstraint = ValueConstraint::matching('string', static function (mixed $value) use (&$mappedChecks): bool {
            ++$mappedChecks;
            return is_string($value);
        });
        $mapped = $source->mapTo($mappedConstraint, static fn (int $n): string => (string) $n);
        same($mapped->filter(static fn () => true)->take(2)->toList(), ['1', '2']);
        same($checks, 6);
        same($mappedChecks, 2);
        same($source->some(static fn () => false), false);
        same($source->some(static fn () => true), true);
        $nested = static fn (): Generator => entries([[null, 1], [new stdClass(), 2], ['x', 3]]);
        same(Collection::from([1])->flatMap($nested)->toList(), [1, 2, 3]);
        same(ListCollection::from([1])->flatMap($nested)->toList(), [1, 2, 3]);
        same(LazyCollection::from(static fn () => [1])->flatMap($nested)->toList(), [1, 2, 3]);
    },
    'capabilities are independent and each collection exposes the appropriate operations' => static function (): void {
        $namespace = 'Componenta\\Collection\\';
        $common = [
            'Filterable', 'Rejectable', 'Mappable', 'FlatMappable',
            'Reducible', 'Visitable', 'Searchable', 'KeySearchable',
            'Quantifiable', 'Containable', 'FirstReadable', 'Takeable',
            'Skippable', 'NumericAggregatable', 'Extremable',
            'ListConvertible', 'KeysAccessible', 'ValuesAccessible',
        ];
        $finite = [
            'LastReadable', 'Sliceable', 'Chunkable', 'Partitionable',
            'Groupable', 'Keyable', 'Sortable', 'Reversible',
            'Deduplicatable', 'SetOperable', 'Clearable', 'Concatenable',
            'LazyConvertible',
        ];
        $specific = [
            Collection::class => ['KeyAccessible', 'KeyUpdatable', 'Mergeable', 'Reindexable'],
            ListCollection::class => ['IndexAccessible', 'IndexUpdatable', 'Appendable', 'CollectionConvertible'],
            LazyCollection::class => ['Collectable'],
        ];
        $all = [...$common, ...$finite, ...$specific[Collection::class], ...$specific[ListCollection::class], ...$specific[LazyCollection::class]];
        foreach ($specific as $class => $individual) {
            $expected = [...$common, ...($class === LazyCollection::class ? [] : $finite), ...$individual];
            foreach ($all as $capability) {
                $contract = $namespace . $capability;
                same(interface_exists($contract), true);
                same(is_a($class, $contract, true), in_array($capability, $expected, true));
                same(is_a($contract, CollectionInterface::class, true), false);
                same(is_a(CollectionInterface::class, $contract, true), false);
            }
            $covered = [];
            foreach ((new ReflectionClass($class))->getInterfaces() as $contract) {
                foreach ($contract->getMethods() as $method) {
                    $covered[$method->getName()] = true;
                }
            }
            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isStatic() || $method->isConstructor() || in_array($method->getName(), ['constraint', '__serialize', '__unserialize'], true)) {
                    continue;
                }
                same(isset($covered[$method->getName()]), true);
            }
        }
        $baseMethods = array_map(static fn (ReflectionMethod $method): string => $method->getName(), (new ReflectionClass(CollectionInterface::class))->getMethods());
        sort($baseMethods);
        same($baseMethods, ['count', 'getIterator', 'isEmpty', 'toArray']);
    },
    'shared traits can be used without the built-in collection classes or base interface' => static function (): void {
        $custom = new class (['a' => 1, 'b' => 2, 'c' => 3]) implements
            \Componenta\Collection\Filterable,
            \Componenta\Collection\Rejectable,
            \Componenta\Collection\Searchable,
            \Componenta\Collection\KeySearchable,
            \Componenta\Collection\Containable,
            \Componenta\Collection\Quantifiable,
            \Componenta\Collection\Reducible,
            \Componenta\Collection\Visitable,
            \Componenta\Collection\FirstReadable,
            \Componenta\Collection\NumericAggregatable,
            \Componenta\Collection\Extremable
        {
            use \Componenta\Collection\Traits\Rejecting;
            use \Componenta\Collection\Traits\Finding;
            use \Componenta\Collection\Traits\FindingKeys;
            use \Componenta\Collection\Traits\CheckingContainment;
            use \Componenta\Collection\Traits\Quantifying;
            use \Componenta\Collection\Traits\Reducing;
            use \Componenta\Collection\Traits\Visiting;
            use \Componenta\Collection\Traits\ReadingFirst;
            use \Componenta\Collection\Traits\NumericAggregating;
            use \Componenta\Collection\Traits\Extremizing;

            public function __construct(private array $data)
            {
            }

            protected function itemsForTraversal(): iterable
            {
                yield from $this->data;
            }

            public function filter(callable $predicate): static
            {
                $result = [];
                foreach ($this->data as $key => $value) {
                    if ($predicate($value, $key)) {
                        $result[$key] = $value;
                    }
                }
                return new self($result);
            }
        };

        same($custom instanceof CollectionInterface, false);
        same($custom->reject(static fn (int $value, string $key): bool => $key === 'b')->sum(), 4);
        same($custom->find(static fn (int $value): bool => $value > 1), 2);
        same($custom->findKey(static fn (int $value): bool => $value > 1), 'b');
        same($custom->findKey(static fn (): bool => false), null);
        same($custom->contains(2), true);
        same($custom->contains('2'), false);
        same($custom->every(static fn (int $value): bool => $value > 0), true);
        same($custom->some(static fn (int $value): bool => $value === 3), true);
        same($custom->none(static fn (int $value): bool => $value === 3), false);
        same($custom->first(), 1);
        same($custom->reduce(static fn (int $sum, int $value): int => $sum + $value, 0), 6);
        same($custom->product(), 6);
        same($custom->average(), 2.0);
        same($custom->min(), 1);
        same($custom->max(), 3);
        $seen = [];
        $custom->each(static function (int $value, string $key) use (&$seen): void { $seen[$key] = $value; });
        same($seen, ['a' => 1, 'b' => 2, 'c' => 3]);
    },
    'keys and values preserve ordering, constraints and lazy single-pass behavior' => static function (): void {
        $list = ListCollection::ofInts([9, 8, 7]);
        same($list->keys()->toList(), [0, 1, 2]);
        same($list->values(), $list);
        $keyed = Collection::ofInts(['a' => 5, 8 => 6, 'z' => 7]);
        same($keyed->keys()->toList(), ['a', 8, 'z']);
        same($keyed->values()->toList(), [5, 6, 7]);

        $reads = 0;
        $sequence = LazyCollection::from(static function () use (&$reads): Generator {
            ++$reads;
            yield 'a' => null;
            ++$reads;
            yield 'a' => 2;
            ++$reads;
            yield 8 => 3;
            throw new RuntimeException('Unexpected fourth read');
        });
        $keys = $sequence->keys()->take(2);
        same($reads, 0);
        same($keys->toList(), ['a', 'a']);
        same($reads, 2);
        same($sequence->contains(null), true);
        same($reads, 3);
        same($sequence->findKey(static fn (mixed $value): bool => $value === 2), 'a');
        same($reads, 5);
        same($sequence->take(3)->contains('2'), false);
        same($reads, 8);
        same($sequence->take(3)->findKey(static fn (): bool => false), null);
        same($reads, 11);
        $single = LazyCollection::once(entries([['a', 1], ['a', 2]]));
        $keyView = $single->keys();
        same($keyView->toList(), ['a', 'a']);
        raises(LogicException::class, static fn () => $single->contains(2));
        $typed = LazyCollection::from(static fn () => ['name' => 1], ValueConstraint::ints());
        same($typed->keys()->toList(), ['name']);
        same($typed->values()->constraint, $typed->constraint);
    },
    'type-changing contracts and filtering keep concrete result semantics' => static function (): void {
        $map = static function (\Componenta\Collection\Mappable $collection): Traversable {
            return $collection->map(static fn (int $n): string => 'n' . $n);
        };
        $flat = static function (\Componenta\Collection\FlatMappable $collection): Traversable {
            return $collection->flatMap(static fn (int $n): array => [$n, -$n]);
        };
        $reject = static function (\Componenta\Collection\Rejectable $collection): \Componenta\Collection\Rejectable {
            return $collection->reject(static fn (int $n): bool => $n === 2);
        };
        foreach ([Collection::ofInts(['a' => 1, 'b' => 2]), ListCollection::ofInts([1, 2]), LazyCollection::from(static fn () => ['a' => 1, 'b' => 2], ValueConstraint::ints())] as $source) {
            $mapped = $map($source);
            same(iterator_to_array($mapped, false), ['n1', 'n2']);
            same($mapped instanceof \Componenta\Collection\Mappable, true);
            same(iterator_to_array($flat($source)), [1, -1, 2, -2]);
            same(iterator_to_array($reject($source), false), [1]);
            same(iterator_to_array($source, false), [1, 2]);
        }
    },
    'runtime guards determine the output type independently of untyped input' => static function (): void {
        $typed = Collection::checked(ValueConstraint::ints(), ['a' => 2, 'b' => 3]);
        same($typed->toArray(), ['a' => 2, 'b' => 3]);
        $object = new CollectionFixture(1);
        same(ListCollection::of(CollectionFixture::class, ['id' => $object])->toList(), [$object]);
        raises(TypeMismatchException::class, static fn () => Collection::of(CollectionFixture::class, ['id' => 1]));
        raises(TypeMismatchException::class, static fn () => ListCollection::checked(ValueConstraint::ints(), ['1']));
        $mapper = static fn (mixed $value): mixed => $value;
        foreach ([$typed, $typed->values(), $typed->lazy()] as $source) {
            same($source->mapTo(ValueConstraint::ints(), $mapper)->toList(), [2, 3]);
            raises(TypeMismatchException::class, static fn () => $source->mapTo(ValueConstraint::strings(), $mapper)->toList());
        }
    },
    'native array construction never retains top-level references or bypasses constraints' => static function (): void {
        $external = 1;
        $items = ['x' => &$external, 7 => 2];
        $sources = [
            Collection::from($items),
            Collection::checked(ValueConstraint::ints(), $items),
            ListCollection::from($items),
            ListCollection::checked(ValueConstraint::ints(), $items),
        ];
        $external = 99;
        foreach ($sources as $collection) {
            same($collection->toList(), [1, 2]);
            $snapshot = $collection->toArray();
            $firstKey = array_key_first($snapshot);
            $snapshot[$firstKey] = -1;
            same($collection->toList(), [1, 2]);
        }

        $external = 'not int';
        raises(TypeMismatchException::class, static fn () => Collection::ofInts($items));
        raises(TypeMismatchException::class, static fn () => ListCollection::ofInts($items));
        foreach ([
            static fn () => Collection::from(entries([['a', 1], ['a', 2]])),
            static fn () => Collection::checked(ValueConstraint::ints(), entries([['a', 1], ['a', 2]])),
        ] as $construct) {
            raises(DuplicateKeyException::class, $construct);
        }
    },
    'finite snapshots become lazy views without rechecking accepted elements' => static function (): void {
        $checks = 0;
        $constraint = ValueConstraint::matching('int', static function (mixed $value) use (&$checks): bool {
            ++$checks;
            return is_int($value);
        });
        $finite = Collection::checked($constraint, ['a' => 1, 'b' => 2, 'c' => 3]);
        same($checks, 3);
        $lazy = $finite->lazy();
        same($lazy->constraint, $constraint);
        same($checks, 3);
        same($lazy->take(1)->toArray(), ['a' => 1]);
        same($lazy->toList(), [1, 2, 3]);
        same($checks, 3);
        $view = $finite->values()->lazy();
        same($view->constraint, $constraint);
        same($view->toArray(), [1, 2, 3]);
        same($checks, 3);
        $materialized = $lazy->collect();
        same($materialized->constraint, $constraint);
        same($materialized->toArray(), $finite->toArray());
        same($checks, 6);
        $unchecked = LazyCollection::fromCollection(Collection::from(['x' => null]));
        same($unchecked->constraint, null);
        same($unchecked->toArray(), ['x' => null]);
    },
    'contains stops immediately on the first strict match' => static function (): void {
        $reads = 0;
        $sequence = LazyCollection::once((static function () use (&$reads): Generator {
            ++$reads;
            yield 'a' => '1';
            ++$reads;
            yield 'a' => 1;
            throw new RuntimeException('contains must not request an entry after a strict match');
        })());
        same($sequence->contains(1), true);
        same($reads, 2);
        raises(LogicException::class, static fn () => $sequence->contains(1));
        same(LazyCollection::from(static fn () => [false, null])->contains(0), false);
    },
    'set-like operations ignore every input key and retain repeated values correctly' => static function (): void {
        $other = static function (): Generator {
            yield 'duplicate' => 1;
            yield 'duplicate' => 2;
            yield 3 => '1';
            yield 3 => null;
        };
        $source = Collection::from(['x' => 1, 'y' => 3, 5 => 2, 'z' => 1, 's' => '1', 'n' => null]);
        same($source->intersect($other())->toArray(), ['x' => 1, 5 => 2, 'z' => 1, 's' => '1', 'n' => null]);
        same($source->diff($other())->toArray(), ['y' => 3]);
        $list = $source->values();
        same($list->intersect($other())->toList(), [1, 2, 1, '1', null]);
        same($list->diff($other())->toList(), [3]);
        $arbitrary = static function (): Generator {
            yield new stdClass() => 1;
            yield null => 3;
        };
        same($source->intersect($arbitrary())->toArray(), ['x' => 1, 'y' => 3, 'z' => 1]);
        same($source->diff($arbitrary())->toArray(), [5 => 2, 's' => '1', 'n' => null]);
        same($source->intersect([])->toArray(), []);
        same($source->diff([])->toArray(), $source->toArray());
    },
    'by-reference callbacks cannot change the entry keys or bypass the value constraint' => static function (): void {
        $items = ['a' => 3, 'b' => 1, 'c' => 2];
        $source = Collection::ofInts($items);
        $mapper = static function (mixed &$value, mixed &$key): string {
            $result = $key . ':' . $value;
            $value = 'bad';
            $key = 'duplicate';
            return $result;
        };
        $selector = static function (mixed &$value, mixed &$key): string {
            $result = 'k' . $value;
            $value = 'bad';
            $key = null;
            return $result;
        };
        $predicate = static function (mixed &$value, mixed &$key): bool {
            $keep = $value !== 1;
            $value = 'bad';
            $key = null;
            return $keep;
        };
        same($source->map($mapper)->toArray(), ['a' => 'a:3', 'b' => 'b:1', 'c' => 'c:2']);
        same($source->mapTo(ValueConstraint::strings(), $mapper)->toArray(), ['a' => 'a:3', 'b' => 'b:1', 'c' => 'c:2']);
        same($source->filter($predicate)->toArray(), ['a' => 3, 'c' => 2]);
        same($source->reject($predicate)->toArray(), ['b' => 1]);
        [$kept, $removed] = $source->partition($predicate);
        same($kept->toArray(), ['a' => 3, 'c' => 2]);
        same($removed->toArray(), ['b' => 1]);
        $groups = $source->groupBy($selector);
        same($groups->get('k3')->toArray(), ['a' => 3]);
        same($groups->get('k1')->toArray(), ['b' => 1]);
        same($groups->get('k2')->toArray(), ['c' => 2]);
        same($groups->get('k3')->constraint, $source->constraint);
        $keyed = $source->keyBy($selector);
        same($keyed->toArray(), ['k3' => 3, 'k1' => 1, 'k2' => 2]);
        same($keyed->constraint, $source->constraint);
        same($source->uniqueBy($selector)->toArray(), $items);
        $byRefCompare = static function (mixed &$left, mixed &$right): int {
            $result = $left <=> $right;
            $left = $right = 'bad';
            return $result;
        };
        same($source->sortBy($selector, $byRefCompare)->toArray(), ['b' => 1, 'c' => 2, 'a' => 3]);
        same($source->sort($byRefCompare)->toArray(), ['b' => 1, 'c' => 2, 'a' => 3]);
        same($source->min($byRefCompare), 1);
        same($source->max($byRefCompare), 3);
        same($source->toArray(), $items);
        same($source->values()->keyBy($selector)->toArray(), ['k3' => 3, 'k1' => 1, 'k2' => 2]);
        same($source->values()->groupBy($selector)->get('k1')->toList(), [1]);
        same($source->values()->uniqueBy($selector)->toList(), [3, 1, 2]);
        same($source->values()->map($mapper)->toList(), ['0:3', '1:1', '2:2']);
        $lazy = LazyCollection::from(static fn () => $items, ValueConstraint::ints());
        same($lazy->map($mapper)->toArray(), ['a' => 'a:3', 'b' => 'b:1', 'c' => 'c:2']);
        same($lazy->mapTo(ValueConstraint::strings(), $mapper)->toArray(), ['a' => 'a:3', 'b' => 'b:1', 'c' => 'c:2']);
        same($lazy->filter($predicate)->toArray(), ['a' => 3, 'c' => 2]);
        same($lazy->toArray(), $items);
    },
    'callbacks retaining reference arguments cannot alias later traversal entries' => static function (): void {
        $entries = [];
        $collector = static function (mixed &$value, mixed &$key) use (&$entries): void {
            $entries[] = [&$key, &$value];
        };
        $items = ['a' => 2, 'b' => 3];
        foreach ([Collection::from($items), LazyCollection::from(static fn () => $items)] as $source) {
            $entries = [];
            $source->each($collector);
            same($entries, [['a', 2], ['b', 3]]);
            $entries[0][1] = 'changed';
            same($entries[1], ['b', 3]);
            same($source->toArray(), $items);
            $entries = [];
            same($source->sum(static function (mixed &$value, mixed &$key) use ($collector): int {
                $collector($value, $key);
                return $value;
            }), 5);
            same($entries, [['a', 2], ['b', 3]]);
            $entries = [];
            same($source->reduce(static function (mixed &$acc, mixed &$value, mixed &$key) use ($collector): int {
                $collector($value, $key);
                $acc += $value;
                return $acc;
            }, 0), 5);
            same($entries, [['a', 2], ['b', 3]]);
        }
    },
    'list construction exposes canonical indices through all access paths' => static function (): void {
        $input = ['first' => 10, 8 => 20, -3 => 30];
        foreach ([ListCollection::from($input), ListCollection::ofInts($input)] as $list) {
            same(iterator_to_array($list), [10, 20, 30]);
            same($list->toArray(), [10, 20, 30]);
            same($list->keys()->toList(), [0, 1, 2]);
            same($list->toCollection()->toArray(), [10, 20, 30]);
            same($list->get(0), 10);
            same($list->get(1), 20);
            same($list->has(8), false);
            same($list->has(-3), false);
            same($list->withAdded(40)->toArray(), [10, 20, 30, 40]);
        }
    },
    'lazy checked factories validate mixed values only when traversed' => static function (): void {
        $checks = 0;
        $constraint = ValueConstraint::matching('int', static function (mixed $value) use (&$checks): bool {
            ++$checks;
            return is_int($value);
        });
        $factory = static fn (): Generator => entries([['a', 1], ['b', 'invalid']]);
        $lazy = LazyCollection::from($factory, $constraint);
        same($checks, 0);
        same($lazy->take(1)->toArray(), ['a' => 1]);
        same($checks, 1);
        raises(TypeMismatchException::class, static fn () => $lazy->toArray());
        same($checks, 3);
        $once = LazyCollection::once($factory(), $constraint);
        same($checks, 3);
        raises(TypeMismatchException::class, static fn () => $once->toList());
        same($checks, 5);
        raises(LogicException::class, static fn () => $once->toList());
        same(LazyCollection::from($factory)->toList(), [1, 'invalid']);
        same(LazyCollection::once($factory())->toList(), [1, 'invalid']);
    },
    'set operations snapshot generator reference values at each yield' => static function (): void {
        $other = static function &(): Generator {
            $value = 1;
            yield 'same' => $value;
            $value = 2;
            yield 'same' => $value;
            $value = 3;
            yield 'same' => $value;
            $value = 4;
        };
        $source = Collection::from(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4]);
        same($source->intersect($other())->toArray(), ['a' => 1, 'b' => 2, 'c' => 3]);
        same($source->diff($other())->toArray(), ['d' => 4]);
        same($source->values()->intersect($other())->toList(), [1, 2, 3]);
        same($source->values()->diff($other())->toList(), [4]);
    },
    'strict membership index agrees with native strict comparison across PHP value types' => static function (): void {
        $a = new CollectionFixture(1);
        $b = new CollectionFixture(1);
        $open = fopen('php://temp', 'r+');
        $closed = fopen('php://temp', 'r+');
        if ($open === false || $closed === false) {
            throw new RuntimeException('Unable to allocate test resources.');
        }
        fclose($closed);
        try {
            $values = [
                0, '0', false, null, 0.0, -0.0, 1, '1', 1.0, true,
                -1, '-1', -1.0, '01', '', "s\0a", 'i1', 'b1', 'n',
                PHP_INT_MAX, (float) PHP_INT_MAX, PHP_INT_MIN, (float) PHP_INT_MIN,
                INF, -INF, NAN, NAN, PHP_FLOAT_MIN, 5e-324,
                1.0000000000000002, 1.0000000000000004, $a, $b, $a, $open, $closed,
                [1, 2], [1, 2], [2, 1], ['a' => 1, 'b' => 2], ['b' => 2, 'a' => 1],
                [1], ['1'], [$a], [$b], [NAN], [NAN],
            ];
            $keyed = [];
            foreach ([...$values, ...array_reverse($values)] as $key => $value) {
                $keyed['k' . $key] = $value;
            }
            $expected = [];
            foreach ($keyed as $key => $value) {
                if (!in_array($value, $expected, true)) {
                    $expected[$key] = $value;
                }
            }
            // Scalar NaN is deliberately non-reflexive. Compare retained
            // keys rather than asserting strict equality on NaN values.
            $source = Collection::from($keyed);
            same(array_keys($source->unique()->toArray()), array_keys($expected));
            same($source->unique()->count(), count($expected));

            $previousPrecision = ini_get('serialize_precision');
            ini_set('serialize_precision', '1');
            try {
                same(array_keys($source->unique()->toArray()), array_keys($expected));
            } finally {
                if ($previousPrecision !== false) {
                    ini_set('serialize_precision', $previousPrecision);
                }
            }

            mt_srand(32117);
            for ($round = 0; $round < 80; ++$round) {
                $other = [];
                for ($i = 0, $n = mt_rand(0, 40); $i < $n; ++$i) {
                    $other[] = $values[mt_rand(0, count($values) - 1)];
                }
                $yes = array_filter($keyed, static fn (mixed $value): bool => in_array($value, $other, true));
                $no = array_filter($keyed, static fn (mixed $value): bool => !in_array($value, $other, true));
                same(array_keys($source->intersect($other)->toArray()), array_keys($yes));
                same(array_keys($source->diff($other)->toArray()), array_keys($no));
            }
        } finally {
            fclose($open);
        }
    },
    'strict membership retains object identities from transient generator results' => static function (): void {
        $keep = new CollectionFixture(1);
        $released = null;
        $other = static function () use ($keep, &$released): Generator {
            $transient = new CollectionFixture(1);
            $released = WeakReference::create($transient);
            yield $transient;
            unset($transient);
            // The index must retain the actual object, not just its ID.
            same($released->get() instanceof CollectionFixture, true);
            yield $keep;
        };
        $source = Collection::from(['keep' => $keep, 'other' => new CollectionFixture(1)]);
        same($source->intersect($other())->toArray(), ['keep' => $keep]);
        same($released?->get(), null);
    },
    'checked lazy sources enforce canonical keys as well as value constraints' => static function (): void {
        $badKeys = static fn (): Generator => entries([['1', 2]]);
        $guard = ValueConstraint::ints();
        raises(InvalidArgumentException::class, static fn () => LazyCollection::from($badKeys, $guard)->toList());
        raises(InvalidArgumentException::class, static fn () => LazyCollection::once($badKeys(), $guard)->first());
        same(LazyCollection::from(static fn () => ['01' => 2], $guard)->toArray(), ['01' => 2]);
    },
    'strict membership distinguishes canonical integer strings and arbitrary binary strings' => static function (): void {
        $values = [
            0, '0', '-0', '00', 1, '1', '01', '+1', -1, '-1', '-01',
            PHP_INT_MAX, (string) PHP_INT_MAX, PHP_INT_MIN, (string) PHP_INT_MIN,
            false, true, null, '', '2', 2, 0.0, -0.0, 1.0, -1.0,
            "i1234567", "12345678", "sabcdefg", "fabcdefg", "00000000",
        ];
        // Float encodings can themselves be canonical integer strings.
        // Include both the binary string and the represented float,
        // along with every other type that could use the same array key.
        foreach (["12345678", "00000000", "sabcdefg", "i1234567", "\0\0\0\0\0\0\0\0"] as $binary) {
            $values[] = $binary;
            $values[] = unpack('Evalue', $binary)['value'];
        }
        mt_srand(87123);
        for ($i = 0; $i < 300; ++$i) {
            $bits = pack('N2', mt_rand(0, 2147483647), mt_rand(0, 2147483647));
            $values[] = $bits;
            $values[] = unpack('Evalue', $bits)['value'];
            $values[] = unpack('Evalue', $bits ^ "\x80\0\0\0\0\0\0\0")['value'];
        }
        $values[] = NAN;
        $values[] = NAN;
        $values[] = INF;
        $values[] = -INF;

        $items = [...$values, ...array_reverse($values)];
        $source = Collection::from($items);
        $expected = [];
        foreach ($items as $key => $value) {
            if (!in_array($value, $expected, true)) {
                $expected[$key] = $value;
            }
        }
        same(array_keys($source->unique()->toArray()), array_keys($expected));

        foreach ([
            array_filter($values, 'is_string'),
            array_filter($values, 'is_int'),
            array_filter($values, 'is_float'),
            array_filter($values, static fn (mixed $value): bool => $value === null || is_bool($value)),
            array_slice($values, 0, 26),
        ] as $other) {
            $matched = array_filter($items, static fn (mixed $value): bool => in_array($value, $other, true));
            $unmatched = array_filter($items, static fn (mixed $value): bool => !in_array($value, $other, true));
            same(array_keys($source->intersect($other)->toArray()), array_keys($matched));
            same(array_keys($source->diff($other)->toArray()), array_keys($unmatched));
        }
    },
    'strict index retains distinct long strings without conflating equal prefixes' => static function (): void {
        $prefix = str_repeat("abc\0", 4096);
        $items = [$prefix, $prefix . '1', $prefix . '2', $prefix, $prefix . '1', $prefix . "\0"];
        same(ListCollection::from($items)->unique()->toList(), [$prefix, $prefix . '1', $prefix . '2', $prefix . "\0"]);
        same(ListCollection::from($items)->intersect([$prefix, $prefix . '2'])->toList(), [$prefix, $prefix . '2', $prefix]);
        same(ListCollection::from($items)->diff([$prefix, $prefix . '2'])->toList(), [$prefix . '1', $prefix . '1', $prefix . "\0"]);
    },
    'short and indexed membership paths agree at their size boundaries' => static function (): void {
        $object = new CollectionFixture(1);
        $pool = [0, '0', false, null, 0.0, -0.0, NAN, NAN, 1, '1', 1.0, true, [1], ['1'], $object, new CollectionFixture(1), $object];
        foreach ([0, 1, 15, 16, 17, 31, 32, 33, 64, 129] as $size) {
            $items = [];
            for ($i = 0; $i < $size; ++$i) {
                $items['k' . $i] = $pool[$i % count($pool)];
            }
            $expected = [];
            foreach ($items as $key => $value) {
                if (!in_array($value, $expected, true)) {
                    $expected[$key] = $value;
                }
            }
            $collection = Collection::from($items);
            same(array_keys($collection->unique()->toArray()), array_keys($expected));
            same($collection->unique()->count(), count($expected));
            foreach ([0, 1, 15, 16, 17, 32] as $otherSize) {
                $other = [];
                for ($i = 0; $i < $otherSize; ++$i) {
                    $other['x' . $i] = $pool[($i + 3) % count($pool)];
                }
                $yes = array_filter($items, static fn (mixed $value): bool => in_array($value, $other, true));
                $no = array_filter($items, static fn (mixed $value): bool => !in_array($value, $other, true));
                same(array_keys($collection->intersect($other)->toArray()), array_keys($yes));
                same(array_keys($collection->diff($other)->toArray()), array_keys($no));
                same(array_keys($collection->intersect((static function () use ($other): Generator { yield from $other; })())->toArray()), array_keys($yes));
            }
        }

        foreach ([32, 33] as $size) {
            $items = array_fill(0, $size, 1);
            $items[$size - 1] = 2;
            $collection = Collection::ofInts($items);
            same($collection->unique()->toArray(), [0 => 1, $size - 1 => 2]);
            same($collection->unique()->constraint, $collection->constraint);
            same($collection->values()->unique()->toList(), [1, 2]);
        }
    },
    'set operation traits snapshot input and invoke custom filters exactly once' => static function (): void {
        $reference = 1;
        $calls = 0;
        $other = ['a' => &$reference, 'b' => 3];
        $custom = new class ([1, 2, 3], static function () use (&$reference, &$calls): void {
            ++$calls;
            $reference = 2;
        }) implements \Componenta\Collection\SetOperable {
            use \Componenta\Collection\Traits\SetOperations;

            public function __construct(public array $items, private Closure $beforeFilter)
            {
            }

            public function filter(callable $predicate): static
            {
                ($this->beforeFilter)();
                return new self(array_values(array_filter($this->items, $predicate)), $this->beforeFilter);
            }
        };
        same($custom->intersect($other)->items, [1, 3]);
        same($reference, 2);
        same($calls, 1);
        $reference = 1;
        same($custom->diff($other)->items, [2]);
        same($reference, 2);
        same($calls, 2);

        $reference = 1;
        $large = [...array_fill(0, 16, 9), &$reference, 3];
        same($custom->intersect($large)->items, [1, 3]);
        same($calls, 3);
        $reference = 1;
        same($custom->diff($large)->items, [2]);
        same($calls, 4);

        $reference = 1;
        $reads = 0;
        $generator = static function () use (&$reads, &$reference, &$calls): Generator {
            ++$reads;
            yield $reference;
            same($calls, 4);
            ++$reads;
            yield 3;
        };
        same($custom->intersect($generator())->items, [1, 3]);
        same($reads, 2);
        same($calls, 5);

        $error = new RuntimeException('membership source failed');
        $broken = static function () use ($error): Generator {
            yield 1;
            throw $error;
        };
        foreach ([
            static fn () => $custom->intersect($broken()),
            static fn () => $custom->diff($broken()),
        ] as $action) {
            try {
                $action();
                throw new LogicException('Expected source exception');
            } catch (RuntimeException $caught) {
                same($caught, $error);
            }
            same($calls, 5);
        }
        same($custom->items, [1, 2, 3]);
    },
    'strict membership preserves sparse native integers at signed and hash boundaries' => static function (): void {
        $strides = [1, 65536];
        if (PHP_INT_SIZE === 8) {
            $strides[] = 1 << 32;
            $strides[] = (1 << 32) + 1;
        }
        foreach ($strides as $stride) {
            $integers = [PHP_INT_MIN, PHP_INT_MAX, 0];
            for ($i = 1; $i <= 256; ++$i) {
                $integers[] = $i * $stride;
                $integers[] = -$i * $stride;
            }
            $items = [...$integers, ...array_reverse($integers)];
            $source = ListCollection::ofInts($items);
            $expected = [];
            foreach ($items as $value) {
                if (!in_array($value, $expected, true)) {
                    $expected[] = $value;
                }
            }
            same($source->unique()->toList(), $expected);
            $other = array_slice($integers, 0, 100);
            same($source->intersect($other)->toList(), array_values(array_filter($items, static fn (int $value): bool => in_array($value, $other, true))));
            same($source->diff($other)->toList(), array_values(array_filter($items, static fn (int $value): bool => !in_array($value, $other, true))));
        }
    },
    'unchecked finite collections serialize data without exposing internal representation' => static function (): void {
        $value = new CollectionFixture(7);
        $keyed = Collection::from(['x' => null, -2 => 1, '01' => $value]);
        $list = ListCollection::from([null, '1', 1, $value]);

        foreach ([$keyed, $list, Collection::from(), ListCollection::from()] as $source) {
            $restored = unserialize(serialize($source));
            same($restored::class, $source::class);
            same(array_keys(iterator_to_array($restored)), array_keys(iterator_to_array($source)));
            same($restored->count(), $source->count());
            same($restored->isEmpty(), $source->isEmpty());
            same($restored instanceof Collection ? $restored->constraint : $restored->constraint(), null);
            // The object is restored by PHP rather than kept by identity.
            foreach ($source as $key => $item) {
                if ($item instanceof CollectionFixture) {
                    same($restored->get($key)->id, $item->id);
                    same($restored->get($key) === $item, false);
                } else {
                    same($restored->get($key), $item);
                }
            }
        }

        $restored = unserialize(serialize($list));
        same($restored->withAdded(2)->take(2)->toArray(), [null, '1']);
        same($restored->keys()->toArray(), [0, 1, 2, 3]);

        // Serialization must not silently discard validation or consume
        // a lazy source. Runtime guards hold nonserializable closures.
        $reads = 0;
        $lazy = LazyCollection::from(static function () use (&$reads): Generator {
            ++$reads;
            yield 1;
        });
        foreach ([
            Collection::ofInts([1]),
            ListCollection::ofInts([1]),
            ValueConstraint::ints(),
            $lazy,
        ] as $unsupported) {
            raises(LogicException::class, static fn () => serialize($unsupported));
        }
        same($reads, 0);
        same($lazy->first(), 1);
    },
    'deserialization rejects forged internal state and restores independent entry values' => static function (): void {
        // Build an object payload from ordinary serialized data so that
        // __unserialize() is exercised by PHP, not just called directly.
        $payload = static function (string $class, array $data): string {
            return sprintf('O:%d:"%s":%s', strlen($class), $class, substr(serialize($data), 2));
        };
        foreach ([Collection::class, ListCollection::class] as $class) {
            foreach ([
                [],
                ['items' => null],
                ['items' => new ArrayObject([1])],
                ['items' => 'bad'],
                ['items' => [1], 'constraint' => null],
                ['collection' => Collection::from(['bad-key' => 1])],
            ] as $invalid) {
                raises(UnexpectedValueException::class, static fn () => unserialize($payload($class, $invalid)));
            }
        }
        foreach ([['wrong' => 1], [1 => 1], [0 => 1, 2 => 2]] as $invalidList) {
            raises(UnexpectedValueException::class, static fn () => unserialize($payload(ListCollection::class, ['items' => $invalidList])));
        }
        foreach ([LazyCollection::class, ValueConstraint::class] as $class) {
            raises(LogicException::class, static fn () => unserialize($payload($class, [])));
        }

        foreach ([Collection::class, ListCollection::class] as $class) {
            $reference = 7;
            $data = ['items' => [&$reference, &$reference]];
            $restored = unserialize($payload($class, $data));
            $copy = $restored->toArray();
            $copy[0] = 9;
            same($copy, [9, 7]);
            same($restored->toArray(), [7, 7]);

            // Calling the magic initializer on an already-constructed
            // object cannot replace either readonly storage property.
            raises(Error::class, static fn () => $restored->__unserialize(['items' => [9]]));
            same($restored->toArray(), [7, 7]);
        }
    },
    'serialization rejects resource loss in collection entries and nested arrays' => static function (): void {
        $open = fopen('php://temp', 'r+');
        $closed = fopen('php://temp', 'r+');
        if ($open === false || $closed === false) {
            throw new RuntimeException('Unable to allocate test resources.');
        }
        fclose($closed);
        try {
            foreach ([$open, $closed, ['nested' => [$open]], ['nested' => [$closed]]] as $value) {
                foreach ([Collection::from(['value' => $value]), ListCollection::from([$value])] as $source) {
                    raises(LogicException::class, static fn () => serialize($source));
                    same($source->first(), $value);
                }
            }

            // Repeated references and cycles must not be mistaken for
            // resources, and scanning them must terminate.
            $leaf = ['number' => 17];
            $shared = ['a' => &$leaf, 'b' => &$leaf];
            $cycle = ['number' => 23];
            $cycle['self'] = &$cycle;
            $left = [];
            $right = ['value' => 31, 'left' => &$left];
            $left['right'] = &$right;
            foreach ([Collection::from([$shared, $cycle, $left]), ListCollection::from([$shared, $cycle, $left])] as $source) {
                $restored = unserialize(serialize($source));
                same($restored->get(0)['a'], ['number' => 17]);
                same($restored->get(0)['b'], ['number' => 17]);
                same($restored->get(1)['self']['self']['number'], 23);
                same($restored->get(2)['right']['left']['right']['value'], 31);
            }

            $cycle['resource'] = $open;
            raises(LogicException::class, static fn () => serialize(Collection::from([$cycle])));
            $right['resource'] = $closed;
            raises(LogicException::class, static fn () => serialize(ListCollection::from([$left])));
            same(is_resource($open), true);
        } finally {
            fclose($open);
        }
    },
    'serialization validates entries after repeated references in the same array' => static function (): void {
        $resource = fopen('php://temp', 'r+');
        if ($resource === false) {
            throw new RuntimeException('Unable to allocate test resource.');
        }
        try {
            $shared = ['number' => 17];
            $nested = [
                'first' => &$shared,
                'repeat' => &$shared,
                'resource' => $resource,
            ];
            $cycle = [];
            $cycle['self'] = &$cycle;
            $cycle['second'] = &$cycle;
            $cycle['resource'] = $resource;

            // Both the repeated-reference branch and a subsequent sibling
            // must be visited. Replacing continue with break is incorrect.
            foreach ([$nested, $cycle, ['outer' => $nested]] as $value) {
                foreach ([Collection::from([$value]), ListCollection::from([$value])] as $source) {
                    raises(LogicException::class, static fn () => serialize($source));
                }
            }

            // Without a resource, repeated references do not prevent
            // visiting later nested arrays and restoring their values.
            unset($nested['resource'], $cycle['resource']);
            $nested['tail'] = ['number' => 23];
            $cycle['tail'] = ['number' => 31];
            $restored = unserialize(serialize(Collection::from([$nested, $cycle])));
            same($restored->get(0)['tail'], ['number' => 23]);
            same($restored->get(1)['tail'], ['number' => 31]);
            same(is_resource($resource), true);

            fclose($resource);
            $nested['closed'] = $resource;
            $cycle['closed'] = $resource;
            raises(LogicException::class, static fn () => serialize(Collection::from([$nested])));
            raises(LogicException::class, static fn () => serialize(ListCollection::from([$cycle])));
        } finally {
            if (is_resource($resource)) {
                fclose($resource);
            }
        }
    },
    'deterministic differential tests against native arrays' => static function (): void {
        mt_srand(424242);
        for ($round = 0; $round < 200; ++$round) {
            $items = [];
            for ($i = 0, $n = mt_rand(0, 50); $i < $n; ++$i) {
                $items['k' . $i] = mt_rand(-10, 10);
            }
            $c = Collection::ofInts($items);
            $l = ListCollection::ofInts($items);
            $predicate = static fn (int $v): bool => $v % 3 === 0;
            $map = static fn (int $v): int => -$v;
            $offset = mt_rand(0, 60);
            $size = mt_rand(0, 60);
            $expected = array_slice(array_map($map, array_filter($items, $predicate)), $offset, $size, true);
            same($c->filter($predicate)->map($map)->skip($offset)->take($size)->toArray(), $expected);
            same($c->lazy()->filter($predicate)->map($map)->skip($offset)->take($size)->toArray(), $expected);
            same($l->filter($predicate)->map($map)->skip($offset)->take($size)->toArray(), array_values($expected));
            $sorted = $items;
            uasort($sorted, static fn ($a, $b) => $a <=> $b);
            same($c->sort(static fn ($a, $b) => $a <=> $b)->toArray(), $sorted);
            same($l->sort(static fn ($a, $b) => $a <=> $b)->toArray(), array_values($sorted));
            same($c->toArray(), $items);
        }
    },
];
