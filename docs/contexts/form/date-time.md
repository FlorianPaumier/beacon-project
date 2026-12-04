# Date and time

Context: Form · Phase: 2 · Status: planned

## Filament concept
Date, time and date-time pickers, native by default with an optional JavaScript calendar, with storage format, timezone and limits. Sources: `forms/date-time.md`.

## Laravel mechanics
A state cast converts between the input format, the storage format and timezones using Carbon. The custom calendar is an Alpine component with a date library.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `TemporalKind` | `date`, `time`, `dateTime` |
| Domain | `DateTimeDefinition` | Seconds, timezone, limits, step |
| UI | `Builder\DatePicker`, `TimePicker`, `DateTimePicker` | Fluent builders |
| UI | `FormType\TemporalCompiler` | `DateType`, `TimeType`, `DateTimeType` with a single native widget |

### Rules
- Inputs will be the browser's native `date`, `time` and `datetime-local`, as proposed in the [dependencies](../../dependencies.md).
- Values will be `DateTimeImmutable` objects; storage format is Doctrine's concern.
- `timezone()` will set the display timezone of date-time fields; the model timezone comes from configuration. Date-only and time-only values will never be shifted.
- `minDate()` and `maxDate()` will emit HTML limits and server constraints. Date-only limits ignore the time part.
- A time range with a minimum after the maximum will be rejected at build time.
- `seconds(false)` hides seconds; `step()` sets the HTML step and is validated on the server.

## Usage
```php
DatePicker::make('birthday')->maxDate(new \DateTimeImmutable('today'))->required();

DateTimePicker::make('published_at')->seconds(false)->timezone('Europe/Paris');

TimePicker::make('opens')->seconds(false)->minDate('08:00')->maxDate('20:00');

DatePicker::make('ends_on')->after('starts_on');
```

```twig
<div class="bk-field bk-field--date">{{ form_row(form) }}</div>
```

## Differences and gaps
- The JavaScript calendar (`native(false)`) is deferred. With it go disabled dates, first day of week, display formats, calendar locale, default focused date and close-on-select.
- PHP storage `format()` strings and epoch storage are dropped; use a data transformer or the entity type.
- Native widgets display according to the browser locale, which the server cannot control.
- Behaviour of `datetime-local` with timezones and daylight saving gaps must be tested (unverified).
- Datalist suggestions are deferred.
