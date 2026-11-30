<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

use LogicException;

/** @internal */
trait NonSerializable
{
    public function __serialize(): never
    {
        throw new LogicException('This object cannot be serialized.');
    }

    /** @param array<array-key, mixed> $data */
    public function __unserialize(array $data): void
    {
        throw new LogicException('This object cannot be unserialized.');
    }
}
