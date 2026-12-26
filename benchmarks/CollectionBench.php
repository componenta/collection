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

    #[Bench\BeforeMethods('setUp')]
    public function benchUniqueNativeScan(): void
    {
        $result = [];
        foreach ($this->input as $key => $value) {
            if (!in_array($value, $result, true)) {
                $result[$key] = $value;
            }
        }
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchUniqueIndexed(): void
    {
        $result = $this->collection->unique();
    }

    public function prepareIntersection(): void
    {
        $this->setUp();
        $expected = range(5000, 10000);
        if ($this->benchIntersectNativeScan() !== $expected || $this->benchIntersectIndexed() !== $expected) {
            throw new LogicException('Both intersections must produce the expected reindexed list.');
        }
    }

    /** @return list<int> */
    #[Bench\BeforeMethods('prepareIntersection')]
    public function benchIntersectNativeScan(): array
    {
        $other = range(5000, 15000);
        return array_values(array_filter($this->input, static fn (int $value): bool => in_array($value, $other, true)));
    }

    /** @return list<int> */
    #[Bench\BeforeMethods('prepareIntersection')]
    public function benchIntersectIndexed(): array
    {
        $other = range(5000, 15000);
        return $this->collection->intersect($other)->toArray();
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchUniqueLongStrings(): void
    {
        $prefix = str_repeat('x', 4096);
        $input = array_map(static fn (int $n): string => $prefix . $n, $this->input);
        $result = ListCollection::from($input)->unique();
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchUniqueShort(): void
    {
        $result = $this->collection->take(32)->unique();
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchIntersectShort(): void
    {
        $result = $this->collection->intersect(range(1, 8));
    }

    #[Bench\BeforeMethods('setUp')]
    public function benchUniqueSparseIntegers(): void
    {
        // Distinct values with identical low 16 bits exercise native
        // hash-table collisions rather than the dense integer fast path.
        $input = array_map(static fn (int $n): int => $n * 65536, $this->input);
        $result = ListCollection::from($input)->unique();
    }
}
