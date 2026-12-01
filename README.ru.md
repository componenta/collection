# Componenta Collection

Неизменяемые упорядоченные коллекции для PHP 8.5+. Ключевые коллекции, списки и ленивые последовательности с независимыми интерфейсами операций. Обобщённые типы описаны в PHPDoc и проверяются PHPStan; для контроля входных значений предусмотрены ограничения типов во время выполнения.

[English](README.md) · [Справочник операций и контракты](docs/contracts.md) · [Автоматические проверки](https://github.com/componenta/collection/actions)

## Установка

Библиотека находится в разработке, стабильный релиз пока не опубликован. Требуется PHP 8.5, `componenta/arrayable:^1.0` и `componenta/number:dev-main`. В проекте-потребителе добавьте репозитории разрабатываемых пакетов и явно укажите версии:

```bash
composer config repositories.componenta-collection vcs https://github.com/componenta/collection
composer config repositories.componenta-number vcs https://github.com/componenta/number
composer require componenta/collection:dev-main componenta/number:dev-main
```

Composer не наследует настройки репозиториев зависимостей: они должны быть указаны в корневом проекте. После публикации совместимых стабильных версий следует использовать их.

## Виды коллекций

| Тип | Назначение |
| --- | --- |
| `Collection<TKey, TValue>` | Конечная коллекция, сохраняющая целочисленные и строковые ключи. |
| `ListCollection<TValue>` | Конечный упорядоченный список с последовательными индексами от нуля. |
| `LazyCollection<TKey, TValue>` | Отложенный обход больших или потенциально бесконечных источников. |

```php
<?php
declare(strict_types=1);

use Componenta\Collection\Collection;

$stock = Collection::ofInts(['a' => 2, 'b' => 0, 'c' => 3]);
$available = $stock->filter(static fn (int $n): bool => $n > 0);

$list = $available->values()->withAdded(4);

echo json_encode($available->toArray(), JSON_THROW_ON_ERROR), PHP_EOL;
echo json_encode($list->toArray(), JSON_THROW_ON_ERROR), PHP_EOL;
echo $stock->count(), PHP_EOL;
```

```text
{"a":2,"c":3}
[2,3,4]
3
```

Исходная коллекция не изменяется. Ключевая коллекция сохраняет ключи, список переиндексирует результат. Преобразование values() сохраняет ограничение типа элементов.

## Проверка типов элементов

Для коллекций без проверки используется `from()`. Методы `of(ClassName::class, $items)` и `checked($constraint, $items)` проверяют входные значения. У конечных коллекций также есть фабрики `ofInts()`, `ofStrings()`, `ofFloats()`, `ofBools()`, `ofArrays()` и `ofObjects()`. Ограничение класса допускает его подклассы и реализации интерфейсов, включая перечисления. Метод `nullable()` разрешает null, а `matching()` принимает предикат, который должен быть чистым и устойчивым.

```php
<?php
declare(strict_types=1);

use Componenta\Collection\ListCollection;
use Componenta\Collection\ValueConstraint;

final readonly class Item
{
    public function __construct(public string $name, public int $price) {}
}

$items = ListCollection::of(Item::class, [
    new Item('A', 15),
    new Item('B', 20),
]);

$names = $items->mapTo(
    ValueConstraint::strings(),
    static fn (Item $item): string => $item->name,
);

echo json_encode($names->toList(), JSON_THROW_ON_ERROR), PHP_EOL;
echo $items->sum(static fn (Item $item): int => $item->price), PHP_EOL;
```

```text
["A","B"]
35
```

Типы при проверке не преобразуются: числовая строка не является целым числом. Отбор и добавление сохраняют ограничение исходной коллекции. Методы `map()` и `flatMap()` снимают прежнее ограничение, а `mapTo()` проверяет результат по новому. Аннотации PHPDoc сами по себе не проверяют значения во время выполнения.

## Ленивые последовательности

```php
<?php
declare(strict_types=1);

use Componenta\Collection\LazyCollection;

$numbers = LazyCollection::from(static function (): Generator {
    for ($n = 1; ; ++$n) {
        yield $n;
    }
});

$result = $numbers
    ->filter(static fn (int $n): bool => $n % 2 === 0)
    ->take(3)
    ->toList();

echo json_encode($result, JSON_THROW_ON_ERROR), PHP_EOL;
```

```text
[2,4,6]
```

Фабрика вызывается только при начале обхода и должна каждый раз возвращать независимо обходимый источник. Для однократного обхода используется `LazyCollection::once($source)`; производные последовательности разделяют право на единственный обход. Ленивые коллекции не создают неявный кэш, не подсчитывают и не сортируют элементы. Перед полной обработкой или материализацией потенциально бесконечного источника ограничьте его с помощью `take()`.

## Операции

| Назначение | Методы |
| --- | --- |
| Чтение и поиск | `first`, `last`, `contains`, `find`, `findKey`, `some`, `every`, `none` |
| Преобразование и отбор | `map`, `mapTo`, `flatMap`, `filter`, `reject`, `reduce`, `each` |
| Разбиение и упорядочение | `take`, `skip`, `slice`, `chunk`, `partition`, `groupBy`, `keyBy`, `sort`, `sortBy`, `reverse` |
| Объединение и удаление повторов | `concat`, `merge`, `unique`, `uniqueBy`, `intersect`, `diff` |
| Преобразование представления | `toArray`, `toList`, `keys`, `values`, `lazy`, `collect`, `collectList` |

Конечные коллекции также поддерживают доступ по ключу или индексу и неизменяемые обновления. Не все операции доступны у каждого вида коллекций: точный перечень и поведение описаны в [справочнике](docs/contracts.md#operation-reference).

## Числовые агрегаты

```php
<?php
declare(strict_types=1);

use Componenta\Collection\ListCollection;

$numbers = ListCollection::ofInts([1, 2, 3]);

echo json_encode([
    $numbers->sum(),
    $numbers->product(),
    $numbers->average(),
    $numbers->min(),
    $numbers->max(),
], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), PHP_EOL;
```

```text
[6,6,2.0,1,3]
```

Все числовые операции делегируются [Componenta Number](https://github.com/componenta/number). Сумма, произведение и среднее принимают необязательную функцию извлечения числа, получающую значение и ключ. Без неё принимаются только конечные числа типа int или float. Сумма и произведение пустой последовательности возвращают целые 0 и 1; среднее, числовой минимум и максимум выбрасывают исключение области определения. При передаче компаратора min/max возвращают исходный элемент, в том числе нечисловой.

## Независимые интерфейсы и трейты

`CollectionInterface<TKey, TValue>` — минимальный ковариантный контракт чтения конечной коллекции. Дополнительные интерфейсы (`Rejectable`, `Mappable`, `Reducible`, `NumericAggregatable` и другие) описывают отдельные возможности. Каждый класс явно реализует только поддерживаемые операции. Контракты чтения ковариантны там, где это не нарушает типобезопасность.

Трейты из `Componenta\Collection\Traits` могут применяться без наследования от готовых коллекций:

```php
<?php
declare(strict_types=1);

use Componenta\Collection\Reducible;
use Componenta\Collection\Traits\Reducing;

/** @implements Reducible<int, int> */
final readonly class Scores implements Reducible
{
    /** @use Reducing<int, int> */
    use Reducing;

    /** @param list<int> $scores */
    public function __construct(private array $scores) {}

    /** @return iterable<int, int> */
    protected function itemsForTraversal(): iterable
    {
        return $this->scores;
    }
}

echo (new Scores([1, 2, 3]))->reduce(
    static fn (int $sum, int $score): int => $sum + $score,
    0,
), PHP_EOL;
```

```text
6
```

Полный перечень интерфейсов и требования к трейтам приведены в [контрактах](docs/contracts.md#capability-contracts).

## Гарантии и ограничения

- Неизменяемость поверхностная: вложенные объекты и ссылки не копируются рекурсивно.
- Создание ключевой коллекции, concat и keyBy запрещают повторные ключи; with и merge разрешают явную замену. Списки игнорируют входные ключи. Null не означает отсутствие элемента.
- При поиске используется строгое равенство PHP. Сортировка устойчивая, с явным компаратором.
- Пользовательские функции получают значение и ключ; функция свёртки дополнительно получает накопитель. Ошибки типов и исключения источника распространяются вызывающему коду.
- PHP-сериализация поддерживается только для конечных коллекций без ограничения типа. Ленивые коллекции, ограничения типов и массивы с ресурсами не сериализуются. Не восстанавливайте недоверенные данные через unserialize().
- Для больших наборов скалярных значений и объектов применяется индекс поиска; массивы и ресурсы сравниваются нативно. Хеш-коллизии и рекурсивное сравнение массивов имеют ограничения PHP. Ограничивайте размер недоверенных входных данных.

Подробные правила исключений, материализации, сериализации и вычислительной сложности — в [контрактах](docs/contracts.md).

## Разработка

Выполняйте эти команды в рабочей копии исходного репозитория, а не в установленном пакете:

```bash
composer install
composer test
composer test:standalone
composer test:docs
composer analyse
composer test:types
composer coverage
composer mutate
composer bench
```

Автоматические проверки выполняются на PHP 8.5. PHPStan работает на максимальном уровне, минимальные пороги покрытия кода и мутационного показателя — 90%. Проверка документации исполняет примеры из обеих версий README. Отдельно проверяется установка экспортированного пакета в чистый проект. Для измерения покрытия и мутационного тестирования необходим соответствующий драйвер.

[Лицензия MIT](LICENSE).
