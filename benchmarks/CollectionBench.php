<?php

declare(strict_types=1);

use Componenta\Collection\Collection;
use Componenta\Collection\ListCollection;
use PhpBench\Attributes as Bench;

#[Bench\Revs(10)]
#[Bench\Iterations(5)]
final class CollectionBench
{
    /** @var list<int> */
    private array $input;

    /** @var ListCollection<int> */
    private ListCollection $collection;

    public function setUp(): void
    {
        $this->input = range(1, 10000);
        $this->collection = ListCollection::ofInts($this->input);
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchArray(): void
    {
        array_values(array_map(
            static fn (int $n): int => $n * 2,
            array_filter($this->input, static fn (int $n): bool => $n % 2 === 0),
        ));
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchEager(): void
    {
        $this->collection->filter(static fn (int $n): bool => $n % 2 === 0)
            ->map(static fn (int $n): int => $n * 2)->toArray();
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchLazyPrefix(): void
    {
        $this->collection->lazy()->filter(static fn (int $n): bool => $n % 2 === 0)
            ->map(static fn (int $n): int => $n * 2)->take(10)->toList();
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchEagerPrefix(): void
    {
        $this->collection->filter(static fn (int $n): bool => $n % 2 === 0)
            ->map(static fn (int $n): int => $n * 2)->take(10)->toList();
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchKeyedArrayConstruction(): void
    {
        Collection::from($this->input);
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchKeyedIterableConstruction(): void
    {
        Collection::from((static function (array $input): Generator {
            yield from $input;
        })($this->input));
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchCheckedConstruction(): void
    {
        ListCollection::ofInts($this->input);
    }
}
