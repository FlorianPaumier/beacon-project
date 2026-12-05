# Labels, translations and enums

Context: Shared · Phase: 1 · Status: built (0.3)

## Filament concept
All built-in text is translatable and overridable. PHP enums can describe their own label, color, icon and description, and components pick these up. Sources: `core/translations.md`, `core/enums.md`.

## Laravel mechanics
Packages register `lang/{locale}/*.php` files under namespaces such as `filament::`, read with `__()`; 65 locales ship with the support package. Apps override keys under `lang/vendor/`. `filament:check-translations` compares locales with English. Enum contracts are consumed when an Eloquent attribute is cast to the enum.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Label` | Either a literal string or a translation key with parameters and domain |
| Domain | `Contract/HasLabel` | `getLabel(): Label\|string\|null` |
| Domain | `Contract/HasColor` | `getColor(): Color\|string\|null` |
| Domain | `Contract/HasIcon` | `getIcon(): Icon\|string\|null` |
| Domain | `Contract/HasDescription` | `getDescription(): Label\|string\|null` |
| Domain | `EnumPresentation` | Pure rule that turns a backed enum into value, label, color, icon and description |
| Domain | `Humanizer` | Fallback text from a case or property name |
| UI | `Twig/LabelExtension` | Twig filter that translates a `Label` with the Symfony translator |

### Label rules
- `Label::literal('Draft')` will be printed as given and never sent to the translator.
- `Label::trans('invoice.status.draft', ['%n%' => 3])` will be translated at render time, so the request locale applies.
- A plain string passed to `->label()` will be treated as literal. Translation is explicit.
- Domain code never translates. Only UI and Infrastructure hold the translator.

### Catalogues
- Bundle text will live in the `beacon_admin` translation domain, in `translations/`.
- English and French first. Other locales are accepted as contributions; porting Filament's catalogues is deferred. If any text is copied from Filament, keep its license notice.
- Plural messages will use ICU message format. This needs `ext-intl`.
- Hosts override a key with a file of the same domain in their own `translations/` directory.
- Missing keys fall back according to the host's translator fallback setting.
- Every user-visible string must come from the catalogue, including `aria-label` text and strings passed to browser controllers as data attributes.
- Right-to-left support will use a `dir` attribute and logical CSS properties.

### Enums
An enum used for options will yield `[value => label]`. Without `HasLabel`, the humanised case name is used. A backed enum is required wherever a value is submitted or stored. Mapping an entity property to an enum is Doctrine's job (`enumType`).

## Usage

```php
enum InvoiceStatus: string implements HasLabel, HasColor
{
    case Draft = 'draft';
    case Paid = 'paid';

    public function getLabel(): Label
    {
        return Label::trans('invoice.status.'.$this->value, domain: 'messages');
    }

    public function getColor(): string
    {
        return match ($this) { self::Draft => 'gray', self::Paid => 'success' };
    }
}
```

```twig
{{ definition.label|bk_label }}
```

## Differences and gaps
- Translation keys are not compatible with Filament's. No key mapping will be provided.
- A custom check command is not planned: Symfony's `debug:translation` will be used. Its output for bundle domains is unverified.
- Model labels derived from class names (`get_model_label`) belong to Resource, which owns record titles.
- Symfony's `TranslatableInterface` is not pure PHP, so Domain contracts will not extend it. Whether UI also accepts enums implementing it is undecided.
- Pluralisation helpers for browser code are not planned: messages are rendered on the server.
- Editing record content in several locales (Filament's translatable content driver) is deferred.
