<?php

declare(strict_types=1);

namespace Componenta\Collection\Tests\Types;

use Componenta\Collection\Collection;
use Componenta\Collection\ListCollection;
use Componenta\Collection\ValueConstraint;
use function PHPStan\Testing\assertType;

final class User
{
    public function __construct(public string $name) {}
}

function checkTypes(): void
{
    $users = ListCollection::of(User::class, [new User('Ada')]);
    assertType('Componenta\Collection\ListCollection<Componenta\Collection\Tests\Types\User>', $users);
    assertType('Componenta\Collection\Tests\Types\User', $users->first());
    $names = $users->map(static fn (User $u): string => $u->name);
    assertType('Componenta\Collection\ListCollection<string>', $names);
    assertType('list<string>', $names->toArray());

    $ints = ListCollection::checked(ValueConstraint::ints(), [1, 2]);
    assertType('Componenta\Collection\ListCollection<int>', $ints);
    assertType('int', $ints->filter(static fn (int $n): bool => $n > 1)->first());

    assertType('float|int', $ints->sum());
    assertType('float', $ints->average());
    assertType('float|int', $ints->min());
    assertType('Componenta\Collection\Tests\Types\User', $users->max(static fn (User $a, User $b): int => $a->name <=> $b->name));
    assertType('float|int', $users->sum(static fn (User $u): int => strlen($u->name)));
    assertType('float', $ints->lazy()->average());

    $keyed = Collection::from(['first' => new User('Ada')]);
    assertType('Componenta\Collection\Tests\Types\User', $keyed->first());
    $lazy = $users->lazy()->map(static fn (User $u): string => $u->name);
    assertType('list<string>', $lazy->toList());
}


/**
 * @param \Componenta\Collection\Mappable<string, User> $source
 * @return iterable<string, string>
 */
function mappedCapability(\Componenta\Collection\Mappable $source): iterable
{
    return $source->map(static fn (User $user): string => $user->name);
}

/**
 * @param \Componenta\Collection\FlatMappable<string, User> $source
 * @return iterable<int, string>
 */
function flattenedCapability(\Componenta\Collection\FlatMappable $source): iterable
{
    return $source->flatMap(static fn (User $user): array => [$user->name]);
}

/** @param \Componenta\Collection\KeySearchable<string, User> $source */
function searchCapability(\Componenta\Collection\KeySearchable $source): void
{
    assertType('string|null', $source->findKey(static fn (User $user): bool => $user->name === 'Ada'));
}

/** @param \Componenta\Collection\Searchable<string, User> $source */
function valueSearchCapability(\Componenta\Collection\Searchable $source): void
{
    assertType('Componenta\Collection\Tests\Types\User', $source->find(static fn (User $user): bool => $user->name === 'Ada'));
}


/**
 * @param iterable<string, mixed> $raw
 */
function guardedBoundary(iterable $raw): void
{
    $checked = Collection::checked(ValueConstraint::ints(), $raw);
    assertType('Componenta\Collection\Collection<string, int>', $checked);
    assertType('int', $checked->first());
    $users = ListCollection::of(User::class, $raw);
    assertType('Componenta\Collection\ListCollection<Componenta\Collection\Tests\Types\User>', $users);
    assertType('Componenta\Collection\Tests\Types\User', $users->first());
    assertType('Componenta\Collection\ListCollection<int>', ListCollection::checked(ValueConstraint::ints(), $raw));
    $convert = static fn (mixed $value): mixed => $value;
    assertType('Componenta\Collection\Collection<string, string>', $checked->mapTo(ValueConstraint::strings(), $convert));
    assertType('Componenta\Collection\ListCollection<string>', $users->mapTo(ValueConstraint::strings(), $convert));
    assertType('Componenta\Collection\LazyCollection<string, string>', $checked->lazy()->mapTo(ValueConstraint::strings(), $convert));
}

/**
 * @param \Componenta\Collection\Concatenable<mixed, int> $target
 * @return \Componenta\Collection\Concatenable<mixed, int>
 */
function appendArbitraryInputKeys(\Componenta\Collection\Concatenable $target): \Componenta\Collection\Concatenable
{
    return $target->concat(['a' => 1, 'b' => 2]);
}

function listAcceptsArbitraryInputKeys(): void
{
    appendArbitraryInputKeys(ListCollection::ofInts([1, 2]));
}


/** @param iterable<string, mixed> $raw */
function checkLazyGuardInference(iterable $raw): void
{
    $from = \Componenta\Collection\LazyCollection::from(static fn (): iterable => $raw, ValueConstraint::ints());
    assertType('Componenta\Collection\LazyCollection<string, int>', $from);
    assertType('int', $from->first());
    $once = \Componenta\Collection\LazyCollection::once($raw, ValueConstraint::strings());
    assertType('Componenta\Collection\LazyCollection<string, string>', $once);
    assertType('string', $once->first());
    $plain = \Componenta\Collection\LazyCollection::from(static fn (): iterable => $raw);
    assertType('Componenta\Collection\LazyCollection<string, mixed>', $plain);
    assertType('Componenta\Collection\LazyCollection<string, mixed>', \Componenta\Collection\LazyCollection::once($raw));
    assertType('Componenta\Collection\Collection<string, int>', Collection::ofInts($raw));
    assertType('Componenta\Collection\ListCollection<string>', ListCollection::ofStrings($raw));
}
