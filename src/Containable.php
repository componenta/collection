<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Test strict value membership (===).
 */
interface Containable
{
    public function contains(mixed $value): bool;
}
