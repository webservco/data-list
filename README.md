# webservco/data-list

A PHP component/library. Please see [webservco/sandbox](https://webservco.github.io/sandbox/) for an example project using these types of components.

Defines fields, validates list state and pages ordered query results.

---

## Installation

```shell
composer require webservco/data-list
```

---

## Usage

Define a list once per set of permitted fields. Use stable keys for fields and layouts. Keep translated labels in the application.

```php
use WebServCo\DataList\Model\DataTransfer\Field;
use WebServCo\DataList\Model\DataTransfer\Filter\TextFilter;
use WebServCo\DataList\Model\DataTransfer\ListDefinition;
use WebServCo\DataList\Model\DataTransfer\ListPreferences;
use WebServCo\DataList\Model\DataTransfer\ListState;
use WebServCo\DataList\Model\Enum\FieldType;
use WebServCo\DataList\Model\Enum\FieldUse;
use WebServCo\DataList\Model\Enum\ListCapability;
use WebServCo\DataList\Model\Enum\SortDirection;
use WebServCo\DataList\Service\ListPreferenceCodec;
use WebServCo\DataList\Service\ListReader;
use WebServCo\DataList\Service\ListSort;

$definition = new ListDefinition(
    recordKey: 'id',
    fields: [
        'id' => new Field(FieldType::Number, []),
        'name' => new Field(FieldType::Text, [FieldUse::Select, FieldUse::Sort, FieldUse::Filter, FieldUse::Export]),
        'photo' => new Field(FieldType::Text, [FieldUse::Select]),
    ],
    layouts: ['rows' => [], 'cards' => ['photo']],
    defaults: new ListPreferences(['name'], ['name' => SortDirection::Ascending]),
    capabilities: [ListCapability::ChooseFields, ListCapability::Export],
);

$state = new ListState($definition);
$state = $state->withFilters(['name' => new TextFilter('Vale')]);
$state = $state->withPage(2);

// \WebServCo\DataList\Contract\ListReaderInterface
$reader = new ListReader();
// $query implements PageQueryInterface for the application's record type.
$result = $reader->readPage($query, $state);
```

The result contains `records` and a `pager`. Use the pager's effective `page` when the result set shrinks. Its `offset` is zero-based, and the inclusive `first` and `last` positions start at one. Both positions are zero for no matches. `getPageNumbers()` returns up to five page numbers, or none when the results fit on one page.

### State

- `ListPreferences` holds selected keys in display order, an ordered map of sort directions, page size and optional layout. Page sizes default to 10, 25, 50 and 100. A list can supply its own sizes and default.
- `ListState` adds the current page and a map of filters keyed by field. It checks preferences and filters against the definition and throws `InvalidArgumentException` for invalid combinations. Validate input types before building these objects. Rebuild saved state against the current definition.
- `withFilters()` replaces the filters and starts at page one. Pass an empty array to clear them. `withPreferences()` resets the page when the size or sort changes. Changing fields or layout alone keeps the page. Each method returns a new state.
- The query needs the selected fields, fields used to filter and sort, and the layout's extra fields. A null layout keeps the requirements of every layout available so the application can choose responsively.

### Editing the sort order

Use `WebServCo\DataList\Service\ListSort` with the current state. Each operation returns a new state. Create the next editor from that result.

```php
$sort = new ListSort($state);
$state = $sort->primary('name');
```

`primary()` replaces the order with one ascending field, switching to descending when that field is already first and ascending. Use `add($key, $direction)`, `reverse($key)` or `remove($key)` to change individual priorities. `apply($sort)` replaces the whole map. An explicit record key moves to the end because it is unique. An empty map leaves the query’s default tie-breaker in effect.

### Saving preferences

`WebServCo\DataList\Service\ListPreferenceCodec` encodes selected fields, layout, page size and sort priorities as JSON. It leaves out the page and filters. Decode against the current definition before reusing saved preferences.

```php
$codec = new ListPreferenceCodec();
$json = $codec->encode($state->preferences);
$preferences = $codec->decode($json, $definition);
```

Malformed JSON raises `JsonException`. Invalid or outdated preferences raise `InvalidArgumentException`. The application decides which columns must stay visible and how to handle invalid data.

### Filters

All active filters must match. `TextFilter` trims text. The state ignores blank text and keeps `0`. Use `TextMatch::Contains` (default), `StartsWith` or `Exact`. `NumberRange` and `DateRange` take inclusive bounds, at least one per range. Dates use `YYYY-MM-DD`. `ChoiceFilter` takes a boolean or a string from the enumeration's declared choices.

---

## Contracts

Namespaces are relative to `WebServCo\DataList\`.

| Interface | Implementation | Purpose |
| --- | --- | --- |
| `Contract\ListReaderInterface` | `Service\ListReader` | Count matches and read a page, or request the export iterator. |
| `Contract\PageQueryInterface` | Application | Count and fetch the same matches using `ListCriteria`. Apply the pager's offset and size only to the fetch. |
| `Contract\ExportQueryInterface` | Application | Iterate all matches in the same order. No count or pager is needed. |
| `Contract\FilterInterface` | `Model\DataTransfer\Filter\` classes | Check whether a filter fits a field. |

The application authorizes each query, maps keys to allowed expressions and binds values. Compare text case-insensitively and literally, escaping any pattern characters before adding wildcards. Apply the full sort map in order. It includes the unique record key as a final tie-breaker unless the user already sorted by that key.

To export, pass the displayed state to `readExport()` and write only the keys in `ListCriteria::$exportFields`, in order. The reader throws `LogicException` if export is disabled or no selected field is exportable. See the [query fixture](tests/Unit/WebServCo/DataList/Service/SampleQuery.php) for the call signatures.

---

## Development

```shell
ddev start
ddev c u
ddev c c
ddev xdebug on && ddev c test:dox; ddev xdebug off
```

---

## License

[MIT](LICENSE.md)
