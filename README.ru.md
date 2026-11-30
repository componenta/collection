# Componenta Collection

Неизменяемые коллекции, списки и ленивые последовательности для PHP 8.5+.
Поддерживаются обобщённые типы PHPDoc и необязательная проверка типа во время выполнения.

```bash
composer require componenta/collection
```

- `Collection<TKey, TValue>` — упорядоченная ключевая коллекция.
- `ListCollection<TValue>` — список с последовательными индексами.
- `LazyCollection<TKey, TValue>` — ленивая последовательность.
- `CollectionInterface<TKey, TValue>` — минимальный контракт чтения конечной коллекции.
- `ValueConstraint<T>` — проверка допустимого типа элементов.

```php
use Componenta\Collection\ListCollection;
use Componenta\Collection\ValueConstraint;

$users = ListCollection::of(User::class, $items);
$names = $users->mapTo(
    ValueConstraint::strings(),
    static fn (User $user): string => $user->name,
);

$numbers = ListCollection::ofInts([1, 2, 3]);
$result = $numbers->filter(static fn (int $n): bool => $n > 1)
    ->withAdded(4);
```

Исходная коллекция не изменяется. Типизированная коллекция проверяет новые элементы, а операции отбора сохраняют ограничение. Обычный метод `map` может менять тип; `mapTo` проверяет тип результата.

Ключевая коллекция сохраняет ключи, список переиндексирует элементы. Повторный ключ запрещён при создании и при операциях, которые не предусматривают явную замену. `merge` и `with` явно разрешают замену. Значение null не означает отсутствие элемента.

Ленивый источник задаётся фабрикой, возвращающей новый или независимо обходимый источник. Для однократного обхода используется `LazyCollection::once`. Ленивый обход не создаёт неявный кэш. Полная материализация бесконечного источника недопустима.

Подробные правила методов: [контракты](docs/contracts.md). Команды проверок: [английская документация](README.md#development).
