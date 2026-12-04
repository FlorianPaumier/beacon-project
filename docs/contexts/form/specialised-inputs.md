# Specialised inputs

Context: Form · Phase: deferred · Status: deferred

## Filament concept
Inputs for particular value shapes: tags, key-value pairs, colors, numeric sliders and one-time codes. Sources: `forms/tags-input.md`, `forms/key-value.md`, `forms/color-picker.md`, `forms/slider.md`, `forms/one-time-code-input.md`.

## Laravel mechanics
Each is an Alpine component bound to Livewire state, with state casts for lists, maps and numbers, and third-party libraries for the slider and color picker.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `TagsDefinition`, `KeyValueDefinition`, `ColorDefinition`, `SliderDefinition`, `OneTimeCodeDefinition` | Field definitions |
| UI | `Builder\TagsInput`, `KeyValue`, `ColorPicker`, `Slider`, `OneTimeCodeInput` | Fluent builders |
| UI | `FormType` compilers | `ux-autocomplete` or collection; custom collection; `ColorType`; `RangeType`; text with a pattern |
| UI | Stimulus `bk-tags`, `bk-sortable`, `bk-one-time-code` | Browser behaviour |

### Intended rules
| Field | Value | Server rules |
|---|---|---|
| Tags | List, or delimited string with `separator()` | Count and per-tag constraints (`Count`, `All`) |
| Key-value | Map of strings | Row ceiling; duplicate keys reported, not silently merged |
| Color | String in one declared format | A format constraint is always added (Filament adds none) |
| Slider | Number or list of numbers | `Range`, step; handle count fixed |
| One-time code | Digit string, leading zeros kept | Exact length, digits only, rate limited by the caller |

## Usage
```php
TagsInput::make('keywords')->splitKeys([','])->eachRule(new Length(max: 20))->maxItems(10);

KeyValue::make('headers')->keyLabel('Header')->valueLabel('Value');

ColorPicker::make('brand')->hex();

Slider::make('volume')->range(0, 100)->step(5);

OneTimeCodeInput::make('code')->length(6)->required();
```

```twig
<div class="bk-one-time-code" data-controller="bk-one-time-code">{{ form_widget(form) }}</div>
```

## Differences and gaps
- Color and slider will use native inputs first. A popover picker, multi-handle sliders, non-linear scales, scale marks and custom JavaScript formatters are deferred; formatter strings are dropped.
- One-time code is expected with multi-factor login in Auth, which may use this context. A single input with `autocomplete="one-time-code"` would come before segmented boxes.
- Tag and key-value reordering must also work with the keyboard.
- Tag suggestions are bounded lists with explicit text.
- No slider library is in the [dependencies](../../dependencies.md).
