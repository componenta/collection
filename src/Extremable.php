<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Return the first minimum or maximum by numeric ordering or an explicit comparator.
 *
 * @template-covariant TValue
 */
interface Extremable
{
    /**
     * @param (callable(TValue, TValue): int)|null $compare
     * @return ($compare is null ? int|float : TValue)
     * @throws \Componenta\Number\Exception\InvalidNumberException|\Componenta\Number\Exception\NumberDomainException|\UnderflowException
     */
    public function min(?callable $compare = null): mixed;

    /**
     * @param (callable(TValue, TValue): int)|null $compare
     * @return ($compare is null ? int|float : TValue)
     * @throws \Componenta\Number\Exception\InvalidNumberException|\Componenta\Number\Exception\NumberDomainException|\UnderflowException
     */
    public function max(?callable $compare = null): mixed;
}
