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
