# Behavioral contracts

## Eager collections

Input is consumed once and copied at the top level. Native arrays already have canonical, unique keys, so construction skips redundant key checks while still detaching top-level references and applying any supplied value constraint. Iterators are independent. Returned arrays are shallow snapshots; referenced objects and nested references are not deep-copied. Predicate callbacks receive (value, key); reducers receive (accumulator, value, key); comparators receive (left, right). Wrap built-in functions that cannot accept the additional key argument in a closure. Callbacks are invoked in strict PHP scope; predicate results must be bool, comparators must return int, and flatMap callbacks must return iterable. Invalid argument or result types raise TypeError instead of being silently coerced or skipped. Callbacks receive entry-local copies even when their parameters are declared by reference; assignments to these parameters cannot rewrite the original entry or change a key selected by another operation. The return value determines mapping and selection. Object identity and nested PHP references are still shallow, not deeply immutable. Exceptions propagate. No partially updated collection is returned.

| Operation | Keyed collection | List |
| --- | --- | --- |
| from / checked / of | Preserve canonical keys; reject collisions | Discard input keys, append values |
| get / getOrDefault / has | Missing get throws; default only for absent key | Same for index |
| first / last | Throw UnderflowException when empty | Same |
| find / findKey | First match; find throws on absence, findKey returns null | Same |
| contains | Strict identity/value comparison (===) | Same |
| min / max | Exact numeric ordering without comparator; generic first extremum with comparator | Same |
| sum / product / average | NumericAggregate over values or an optional numeric selector | Same |
| some / every / none | Short-circuit; empty: false / true / true | Same |
| with | Replace or insert by key | Replace existing index only |
| withAdded / withAddedAll | Use explicit key with / concat | Append one / many |
| without / clear | Preserve remaining keys | Reindex |
| map / mapTo | Preserve keys; change generic type | Same; sequential indices |
| flatMap | Flatten values one level, discard nested keys, return list | Same |
| filter / reject | Preserve keys and constraint | Reindex |
| reduce / each | Traversal order, explicit initial accumulator / effect | Same |
| take / skip | Nonnegative counts; preserve keys | Reindex |
| slice | Native array_slice offset/length semantics, including negatives | Reindex |
| chunk | Positive size; list of keyed collections | List of lists |
| partition | Pair: matching then nonmatching | Pair of lists |
| groupBy | Canonical group key, first-seen group order | Keyed groups of lists |
| keyBy | Canonical selected key; reject collision | Return keyed collection |
| sort | Stable, explicit comparator | Reindex |
| sortBy | Evaluate selector once per item, stable comparator of selected values | Reindex |
| reverse | Reverse order, preserve keys | Reindex |
| concat | Reject duplicates across both sources | Append values |
| merge | Right-hand overwrite; preserve first insertion position | Use concat |
| unique | Strict equality; preserve first occurrence | Reindex |
| uniqueBy | Canonical key selected once per item | Reindex |
| intersect / diff | Strict value membership, preserve all qualifying occurrences | Reindex |
| keys / values / reindexed | Key list / value list / keyed collection with list indices | Already indexed |
| toArray / toList | Preserve keys / discard keys | Both return a list |
| lazy | Lazy view over finite snapshot | Same |

Array keys must be integers or strings whose representation is preserved by PHP arrays. For example, a generator key "1" is rejected, but "01" is accepted; a native array literal already normalizes "1" to integer 1. Direct scalar key/index arguments follow PHP's normal call-site coercion rules; enable strict_types in calling code. The key validation applied to iterable entries and selector results does not coerce values. Duplicate key errors use DuplicateKeyException. Type mismatch errors use TypeMismatchException. Invalid size/key errors use InvalidArgumentException.

The read-only interface intentionally excludes transformation methods; clients requiring only traversal should accept iterable or the minimal interface. Concrete classes are final; domain collections should use composition.

### Runtime constraints

Runtime constraints are strict native predicates: an int is not a float, a function-name string is still a string. Class constraints accept subclasses and interface implementations, including enums. The generic result of checked(), of(), the scalar convenience factories and mapTo() is determined by the runtime guard, not by the untrusted input or mapper's declared return type; they accept mixed input values and validate them before publishing a result. A custom predicate must be pure and stable; a predicate returning a non-boolean value is rejected. The constraint cannot guarantee deep immutability or arbitrary stateful domain invariants. Selection/sorting preserve guards; mapping changes them explicitly.

### Serialization

PHP object serialization is supported only for unchecked finite collections. Their explicit representation is a single items array; deserialization validates the representation, rejects non-list indices for ListCollection, and snapshots top-level references through the normal construction path. Runtime constraints, checked collections and lazy collections reject serialize/unserialize instead of losing validation or restoring a partially initialized object. Open and closed resources in collection entries or nested arrays are rejected before serialization, because PHP would otherwise silently turn them into integer zero. Recursive and shared array references are traversed without repeatedly visiting the same reference; skipping an already visited reference never skips its remaining siblings. Arbitrary objects are opaque to the collection; their internal values and serialization hooks follow PHP's native rules. This is not a general lossless graph serializer: native settings such as serialize_precision and object hooks can affect the restored values. Generic PHPDoc types are not persisted. No legacy private-property serialization format is accepted. Do not unserialize untrusted PHP object data; use an application-defined safe data format and the checked construction factories instead.

## Operation reference

The following matrix describes the built-in implementations. Public capability interfaces may also be implemented by third-party classes. A dash means that the operation is not part of the class's contract.

| Operations | Collection | ListCollection | LazyCollection |
| --- | --- | --- | --- |
| from | iterable | iterable | factory |
| checked, of, ofInts, ofStrings, ofFloats, ofBools, ofArrays, ofObjects | Yes | Yes | — |
| once | — | — | Yes |
| fromCollection | — | Yes | Yes |
| count, isEmpty, has, get, getOrDefault, last | Yes | Yes | — |
| first, find, findKey, contains, some, every, none | Yes | Yes | Yes |
| map, mapTo, flatMap, filter, reject, reduce, each | Yes | Yes | Yes |
| take, skip | Yes | Yes | Yes |
| slice, chunk, partition, groupBy, keyBy, sort, sortBy, reverse | Yes | Yes | — |
| with, without, clear, concat | Yes | Yes | — |
| merge, reindexed | Yes | — | — |
| withAdded, withAddedAll | — | Yes | — |
| unique, uniqueBy, intersect, diff | Yes | Yes | — |
| sum, product, average, min, max | Yes | Yes | Yes |
| toArray, toList, keys, values, getIterator | Yes | Yes | Yes |
| lazy | Yes | Yes | — |
| toCollection | — | Yes | — |
| collect, collectList | — | — | Yes |

Runtime constraints are available as the readonly constraint property on Collection and LazyCollection, and through constraint() on ListCollection. The lazy factories from() and once() accept an optional ValueConstraint; fromCollection() reuses the already validated finite snapshot.

### Error behavior

| Condition | Exception |
| --- | --- |
| Noncanonical key, invalid chunk size, negative take/skip count | InvalidArgumentException |
| Duplicate key during keyed construction, keyBy, concat or keyed lazy materialization | Componenta\\Collection\\DuplicateKeyException |
| Element violates a runtime constraint | Componenta\\Collection\\TypeMismatchException |
| get() on an absent key/index, list replacement at an absent index, find() without a match | OutOfBoundsException |
| first()/last() on empty input, comparator-based extrema on empty input | UnderflowException |
| One-shot sequence traversed again, unsupported serialization | LogicException |
| Invalid serialized finite collection representation, custom constraint predicate does not return bool | UnexpectedValueException |
| Invalid callback argument/return type or non-iterable source result | TypeError |
| Invalid native number, empty numeric mean/extrema, overflow or numeric resource limits | Componenta Number domain exceptions |

getOrDefault() applies its default only when a key is absent. findKey() returns null for no match; a matching null value is returned normally by find(). without() on a missing canonical key/index does not remove any other entry. Source exceptions and callback exceptions are not replaced with collection exceptions.

## Capability contracts

The finite CollectionInterface remains the minimal read contract. Optional operations are independent public interfaces in the root namespace, implemented explicitly by the concrete classes. LazyCollection implements only operations with meaningful sequence semantics; it does not pretend to support random access, sorting or counting.

| Capability | Operations |
| --- | --- |
| Filterable / Rejectable | filter / reject |
| Mappable / FlatMappable | map, mapTo / flatMap |
| Reducible / Visitable | reduce / each |
| Searchable / KeySearchable | find / findKey |
| Quantifiable / Containable | some, every, none / contains |
| FirstReadable / LastReadable | first / last (last is finite only) |
| Takeable / Skippable / Sliceable | take / skip / slice (finite only) |
| Chunkable / Partitionable / Groupable / Keyable | chunk / partition / groupBy / keyBy |
| Sortable / Reversible | sort, sortBy / reverse |
| Deduplicatable / SetOperable | unique, uniqueBy / intersect, diff |
| NumericAggregatable / Extremable | sum, product, average / min, max |
| KeyAccessible / IndexAccessible | has, get, getOrDefault with keyed or indexed access |
| KeyUpdatable / IndexUpdatable | with, without; keyed insertion differs from index replacement |
| Clearable / Appendable | clear / withAdded, withAddedAll |
| Concatenable / Mergeable | concat / merge |
| ListConvertible / KeysAccessible / ValuesAccessible | toList / keys / values |
| Reindexable / CollectionConvertible | reindexed / toCollection |
| LazyConvertible / Collectable | lazy / collect, collectList |

Read-only and callback-based capability interfaces are covariant in their key and value types: a consumer of a base-type capability can accept the corresponding capability for a subtype. Interfaces that accept new keys or values and the concrete collection implementations remain invariant where needed to preserve insertion contracts. Type-preserving transformations return static, not necessarily the same instance. Type-changing transformations return a traversable with a new generic type and the corresponding mapping capability. Grouping and chunking return finite read contracts. In particular Mappable does not require the receiver to implement CollectionInterface.

Public traits in Componenta\Collection\Traits implement reusable behavior. Finding, FindingKeys, Quantifying, CheckingContainment, ReadingFirst, Reducing, Visiting, NumericAggregating and Extremizing depend only on a protected itemsForTraversal(): iterable hook that must supply the receiver's entries in traversal order. Eager collections supply their internal array directly; lazy sequences supply an iterator without materializing the source. Rejecting and SetOperations require filter(callable): static; Windowing requires slice(int, ?int): static. These abstract methods express implementation dependencies, not inheritance between the public capability contracts. The traits are not required for implementing the interfaces.

Methods that depend on storage invariants (such as eager versus lazy mapping/filtering, indexed versus keyed mutation and deferred traversal) stay in the corresponding classes. Factories, the base traversal methods and constraint introspection are not separate capability contracts.

Lazy keys() and values() produce deferred reindexed sequences, and findKey() and contains() short-circuit. A repeated key remains an occurrence during lazy traversal; materializing keyed results still rejects duplicate keys.

## Lazy collections

The factory is invoked on the first pull of each iterator, not when constructing a pipeline. The repeatable factory must provide independent traversal. A one-shot source may be traversed only once, including after abandonment or error; even derived pipelines share the lease. The lease releases its stored source on acquisition; an abandoned active iterator releases the source when it is destroyed unless another owner retains it. take(0) does not acquire it. take(n) does not request item n+1. Operations retain keys until values() or flatMap() reindexes. Duplicate keys can be traversed, but collecting into a keyed collection rejects them; list materialization preserves all values. Noncanonical keys are rejected during traversal. When supplied to from() or once(), a constraint determines the lazy sequence's generic value type independently of the untrusted source's declared type. A checked lazy sequence validates at its input or mapTo stage, not on every intermediate pipeline stage. A lazy view created from an immutable finite collection reuses its already-validated snapshot, including its constraint, without checking the same entries again. Array and list materialization use already-validated values directly. Materializing a checked finite collection through collect or collectList validates again to establish its invariant. A lazy source factory must actually return iterable; other results raise TypeError.

Supported lazy operations: map, mapTo, flatMap, filter, reject, take, skip, keys, values, first, find, findKey, contains, some, every, none, reduce, each, sum, product, average, min, max, collect, collectList, toArray, toList. No count, random access, sort or unbounded caching. Use take before materializing potentially infinite sources. Source and callback exceptions propagate.

## Complexity

Eager lookup is amortized O(1), traversal and ordinary transformations O(n), stable sorting O(n log n), uniqueBy and grouping amortized O(n) plus callback costs. Strict equality over arbitrary values makes unique O(n²) worst-case and intersect/diff O(n*m). Structural updates copy PHP arrays when modified; use withAddedAll or concat rather than repeated per-item immutable appends. Lazy map/filter/take retain no full result, with memory bounded by the source, callbacks and pipeline depth. Materialization uses O(n) memory.

Mutable collections, sets, queues, stacks, memoization and domain-specific collection subclasses remain outside the initial implementation.

## Numeric aggregation

All arithmetic and numeric comparison delegate to Componenta Number's NumericAggregate. The optional selector on sum, product and average receives (value, key) once per item and must return a finite native int or float. Without a selector, values are passed as-is. The aggregate rejects invalid numbers rather than coercing or skipping them. Empty sum and product return integer 0 and 1; empty average, min and max without a comparator throw NumberDomainException. An explicit comparator on min/max accepts arbitrary element types and returns the first tied original element; empty comparator-based extrema throw UnderflowException as before. Product accepts the Number coefficient budget as an optional second argument; resource and arithmetic exceptions propagate unchanged. Lazy aggregation consumes the source once and never requires a materialized collection. For unbounded sources, bound traversal explicitly.

## Strict value membership

For unique(), intersect() and diff(), scalar and object identity lookup uses separate internal membership tables by type for larger inputs. Bounded short inputs may use a native strict scan to avoid index allocation. Both paths preserve the same equality and snapshot semantics; the internal crossover thresholds are implementation details. SetOperations consumes the other iterable once before invoking the receiver's filter exactly once. If consuming the source throws, the exception propagates and the receiver's filter is not called. Native string keys reuse the string contents rather than constructing prefixed copies, including for large binary strings. Any PHP numeric-key normalization remains confined to its own type-specific table. Numeric strings, integers, floats and booleans remain distinct; signed floating zero compares equal, and scalar NaN never matches. Object identity is preserved without invoking object methods. Array and resource comparisons fall back to PHP's native strict comparison, including its limitations for recursive arrays. Other iterable keys are ignored; top-level reference values are copied at each yield. Indexing uses additional memory proportional to the distinct indexed values and fallback entries. It provides amortized linear time for scalar/object collections (excluding the cost of hashing string contents). This is not a worst-case or adversarial-input guarantee: native PHP hash tables can degrade on colliding keys, including sparse integers with identical low bits. Arrays and resources may also require quadratic comparison work. Bound the size of untrusted inputs before invoking expensive collection operations. The benchmark suite includes dense and sparse integer cases to make this trade-off observable.
