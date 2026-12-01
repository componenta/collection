<?php

declare(strict_types=1);

namespace Componenta\Collection\Tests\TypeErrors;

use Componenta\Collection\Collection;
use Componenta\Collection\CollectionInterface;
use Componenta\Collection\KeyUpdatable;
use Componenta\Collection\LazyCollection;
use Componenta\Collection\ListCollection;
use Componenta\Collection\Filterable;
use Componenta\Collection\ValueConstraint;

class BaseValue {}
final class SpecificValue extends BaseValue {}

/** @param ListCollection<int> $list */
function wrongAppend(ListCollection $list): void
{
    $result = $list->withAdded('wrong'); // expect: argument.type
}

/** @param Collection<string, int> $collection */
function wrongKey(Collection $collection): void
{
    $result = $collection->with(5, 1); // expect: argument.type
}

/** @param ListCollection<int> $list */
function wrongConcat(ListCollection $list): void
{
    $result = $list->concat(['wrong']); // expect: argument.type
}

/** @param ListCollection<int> $list */
function wrongPredicate(ListCollection $list): void
{
    $result = $list->filter(static fn (string $value): bool => $value !== ''); // expect: argument.type
}

/** @param ListCollection<int> $list */
function wrongComparator(ListCollection $list): void
{
    $result = $list->sort(static fn (int $a, int $b): bool => $a < $b); // expect: argument.type
}

/** @param CollectionInterface<int, int> $collection */
function baseDoesNotPromiseTransformations(CollectionInterface $collection): void
{
    $result = $collection->reject(static fn (int $value): bool => $value === 1); // expect: method.notFound
}

/** @param LazyCollection<int, int> $sequence */
function noImplicitCount(LazyCollection $sequence): void
{
    $result = $sequence->count(); // expect: method.notFound
}

/** @param KeyUpdatable<string, BaseValue> $source */
function acceptsNewBaseValues(KeyUpdatable $source): void
{
    $result = $source->with('base', new BaseValue());
}

/** @param KeyUpdatable<string, SpecificValue> $source */
function insertionIsInvariant(KeyUpdatable $source): void
{
    acceptsNewBaseValues($source); // expect: argument.type
}

/** @param Filterable<string, SpecificValue> $source */
function acceptsSpecific(Filterable $source): void
{
    $result = $source->filter(static fn (SpecificValue $value): bool => true);
}

/** @param Filterable<string, BaseValue> $source */
function covarianceIsNotReversible(Filterable $source): void
{
    acceptsSpecific($source); // expect: argument.type
}

/** @param ListCollection<int> $source */
function guardDefinesOutput(ListCollection $source): void
{
    $strings = $source->mapTo(ValueConstraint::strings(), static fn (int $value): mixed => (string) $value);
    $result = $strings->withAdded(1); // expect: argument.type
}
