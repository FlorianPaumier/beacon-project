# Text inputs

Context: Form · Phase: 2 · Status: planned

## Filament concept
A single-line input covering text, email, password, number, phone and URL, plus a multi-line textarea, with affixes, length rules and trimming. Sources: `forms/text-inputs.md`.

## Laravel mechanics
HTML attributes and Laravel rules are set together. State casts handle numbers and trimming. Alpine provides password reveal, masks and autosize.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `TextInputDefinition`, `InputKind` | `text`, `email`, `password`, `number`, `integer`, `tel`, `url` |
| Domain | `TextareaDefinition` | Rows, columns, autosize |
| UI | `Builder\TextInput`, `Builder\Textarea` | Fluent builders |
| UI | `FormType\TextInputCompiler` | `TextType`, `EmailType`, `PasswordType`, `NumberType`, `IntegerType`, `TelType`, `UrlType` |
| UI | `FormType\TextareaCompiler` | `TextareaType` |
| UI | Stimulus `bk-password-reveal`, `bk-autosize`, `bk-copy` | Browser helpers |

### Options
| Method | Effect |
|---|---|
| `email()`, `url()`, `tel()` | Input kind plus matching constraint |
| `numeric()`, `integer()` | Number type, transformer and constraint |
| `minValue()`, `maxValue()`, `step()` | HTML attributes and range rules |
| `length()`, `minLength()`, `maxLength()` | HTML attributes and `Length` (digit count rules for numbers) |
| `password()`, `revealable()` | `revealable()` without `password()` will throw |
| `readOnly()` | Cannot be typed in, but is still submitted |
| `prefix()`, `suffix()`, `copyable()` | Affixes |
| `datalist()`, `autocomplete()`, `autocapitalize()`, `inputMode()` | HTML hints |
| `trim()`, `stripCharacters()` | Data transformer, applied before validation |
| `rows()`, `cols()`, `autosize()` | Textarea only |

## Usage
```php
TextInput::make('email')->email()->required()->maxLength(255);

TextInput::make('price')->numeric()->prefix('€')->minValue(0)->step(0.01);

TextInput::make('password')->password()->revealable()->minLength(12)
    ->required(fn (Operation $operation): bool => $operation->isCreate());

Textarea::make('bio')->rows(5)->autosize()->maxLength(500);
```

```twig
<div class="bk-input" data-controller="bk-password-reveal">
    {{ form_widget(form, {attr: {'data-bk-password-reveal-target': 'input'}}) }}
</div>
```

## Differences and gaps
- Symfony's text type trims by default; Beacon must set trimming explicitly so `trim()` means what it says. Passwords will never be trimmed silently.
- An empty password on an edit page must not overwrite the stored one. Hashing belongs to the host's use case, not the field.
- `readOnly()` is not protection: the user can still change the submitted value. Use `disabled()` or ignore it on the server.
- Input masks are deferred; no mask library is in the dependency list.
- A custom phone pattern (`telRegex()`) will map to `Regex`.
- Money will likely use the Symfony money type; not designed here.
- Disabling third-party grammar extensions is dropped; use `inputAttributes()`.
