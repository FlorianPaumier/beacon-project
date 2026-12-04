# Assets and styling

Context: Shared · Phase: 0 · Status: spike

## Filament concept
Packages register scripts, styles, fonts and themes; compiled files are published to the app. Styling uses semantic hook classes with Tailwind applied inside CSS, runtime color variables and class-based dark mode in Filament. Sources: `core/assets-system.md`, `frontend/css-architecture.md`, `frontend/css-classes.md`, `frontend/build-pipeline.md`, `frontend/npm-dependencies.md`, `frontend/fonts-and-icons-frontend.md`.

## Laravel mechanics
`FilamentAsset` registers `Js`, `Css`, `Font`, `Theme` and `AlpineComponent` objects, printed by Blade directives and copied by `filament:assets`. esbuild and the Tailwind CLI build `dist/`. Apps compile a custom theme with Vite. Inter is subsetted at build time.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | `assets/src/<context>/` | TypeScript sources, one folder per context |
| UI | `assets/dist/` | Compiled JavaScript shipped in the bundle (proposed) |
| UI | `assets/styles/<context>.css` | One stylesheet per context |
| UI | `assets/package.json` | Declares controllers to StimulusBundle |

There will be no asset registry class. AssetMapper, the importmap and StimulusBundle already do that work. Plugins ship assets the same way, as bundles.

### JavaScript
- AssetMapper does not compile TypeScript. The bundle will compile while being developed, so hosts need no Node ([feasibility report](../../feasibility-report.md)). A spike item must prove it.
- This needs a build service in `compose.yaml`, type checking in `make check`, and a check that `dist` matches the sources.
- On-demand loading uses lazy Stimulus controllers.
- Server data reaches the browser through controller values, not a global object.

### CSS
- Twig contains only hook classes. Stylesheets are plain CSS using `--bk-*` variables, so hosts do not need Tailwind. `assets/styles/tailwind.css` is an optional bridge.
- Prefix `bk-`. Proposed context codes: `bk-` Shared, `bk-sc-` Schema, `bk-ac-` Action, `bk-fo-` Form, `bk-in-` Infolist, `bk-ta-` Table, `bk-no-` Notification, `bk-wi-` Widget, `bk-pa-` Panel, `bk-rs-` Resource, `bk-au-` Auth, `bk-tr-` Transfer.
- Abbreviations: `btn`, `col`, `ctn` (container), `wrp` (wrapper).
- State classes carry no context code: `bk-active`, `bk-disabled`, `bk-invalid`, `bk-collapsed`, `bk-hidden`, `bk-compact`, `bk-size-*`, `bk-width-*`, `bk-align-*`, `bk-color-*`, `bk-sr-only`.
- Layers: base, components, utilities. Hosts override a hook in their own CSS.
- Filament's class list will not be reproduced. Each component page defines its hooks when built. Filament themes will not apply to Beacon.

### Dark mode, direction, fonts
- The theme is a `data-bk-theme` attribute on the `.bk` element (`light`, `dark`, `monokai` or a custom name). Storing the user choice under `beacon:theme` and applying it before first paint (needs a CSP nonce) is not built.
- Use logical CSS properties for right-to-left layouts. Reduced motion clamps durations to a very small value, so transition events still fire.
- Default font: the system stack. Self-hosted fonts are set through `--bk-font-sans`, `--bk-font-mono`, `--bk-font-serif`. No third-party font host by default.

### Browser libraries
Kept as proposed in [dependencies](../../dependencies.md): Tailwind 4, Stimulus, Turbo, Floating UI, SortableJS, Tom Select, Tiptap, Chart.js, Cropper.js, CodeMirror 6. Date and color pickers will use native inputs.

Not carried over: Alpine and its plugins, Tippy, FilePond, Day.js, noUiSlider, vanilla-colorful, EasyMDE with CodeMirror 5, Mousetrap, Echo and Pusher, Luxon, md5, Inter subsetting, esbuild publishing scripts. A Markdown editor and a slider widget need their own decision in Form.

## Usage

```twig
{# host layout #}
{{ importmap('app') }}
```

```css
/* host override */
.bk-btn { border-radius: 2px; }
```


## Differences and gaps
- `filament:assets` has no equivalent; production uses `asset-map:compile`. Versioning comes from AssetMapper.
- `symfonycasts/tailwind-bundle` is listed as a development dependency; host setup with it is unverified.
- Remote assets, loose script attributes and unescaped HTML in asset definitions are dropped.
- Biome is proposed for linting. The build tool for TypeScript is not chosen.
