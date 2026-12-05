# Images and illustrations: design

## Intent

Illustrate the project and ship default images, all generated with Codex.

## Approaches

| Option | Trade-off |
|---|---|
| A. Core set (8) | Fast to review; later images needed anyway |
| **B. Full set (28), chosen** | Covers future needs; much stays unused until components exist; package grows |
| C. Codex illustrations, hand-drawn SVG logo and icons | Sharper small assets; not all made with Codex |

## Images

Shipped with the bundle, `assets/images/` (15):

| File | Size (px) | Background |
|---|---|---|
| `logo.png`, `logo-dark.png` | 512x512 | transparent |
| `favicon.png` | 64x64 | transparent |
| `avatar.webp`, `placeholder.webp` | 512x512 | opaque |
| `empty/default.webp`, `empty/search.webp`, `empty/notifications.webp`, `empty/chart.webp` | 640x480 | transparent |
| `error/403.webp`, `error/404.webp`, `error/500.webp` | 800x600 | transparent |
| `login-light.webp`, `login-dark.webp` | 1920x1080 | opaque |
| `maintenance.webp` | 800x600 | transparent |

Documentation only, `docs/images/` (15):

| File | Size (px) |
|---|---|
| `hero.webp` (README) | 1600x640 |
| `social-preview.png` (GitHub) | 1280x640 |
| `contexts/{action,auth,form,infolist,notification,panel,resource,schema,shared,table,testing,transfer,widget}.webp` | 960x480 |

Total: 30.

## Style

- Realistic photography, like images a client would use: real places, objects and light.
- Subtle blue and amber accents matching the themes; lighthouse or coast motif where it fits.
- No text inside images, no recognisable real people or brands, no fake product screenshots.
- Logo, dark logo and favicon: photographic lighthouse emblem, simple enough to read small (my call).
- Avatar: neutral photographic subject, not a synthetic face (my call).
- Photos with a scene are opaque; empty states and errors are object cut-outs on transparency.

## Replacing the default images

Requirement: users can replace any default image.

| Option | Trade-off |
|---|---|
| **1. YAML `beacon_admin.images` (recommended)** | Same pattern as themes; small PHP and test change |
| 2. Overwrite by same file path | No config, but depends on asset path override and is hard to discover |
| 3. Upload from the admin UI | Best for non-developers; needs a panel, storage and authorization that do not exist |

Chosen: options 1 and 2 together. Precedence: YAML value, then a file in the application's mirrored folder, then the bundled default.

Mirrored folder: `assets/beacon/images/<same relative path and name>`, for example `assets/beacon/images/error/404.webp`. The bundle checks it at container build. Option 2 as first described (same asset logical path) was tested and the bundle file still won.

YAML:

```yaml
beacon_admin:
    images:
        logo: images/my-logo.png
        empty_search: images/nothing.webp
```

- Keys not set keep the bundled default. Unknown keys fail at container build.
- Templates read `beacon_images.logo`.
- "User" means the developer of the host application. Runtime upload is out of scope.

## How

- `codex exec` with the built-in `imagegen` skill, one call per image. No API key.
- Generate logo and hero first as a style check, show them, then the rest using them as references.
- Resize and compress to the sizes above. Photos ship as WebP where possible (favicon, logos and social preview stay PNG). Target under 150 KB per shipped file.
- Prompts saved in `docs/images/prompts.md` so images can be regenerated.

## Wiring

- README: hero image. Each context `index.md`: its illustration.
- Add the `beacon_admin.images` setting, the `beacon_images` Twig global, tests, and README and CHANGELOG notes. No component consumes the images yet.
- GitHub social preview is uploaded by the maintainer in repository settings.
- Nothing is committed without a request.

## Done when

All 30 files exist at the listed sizes, links resolve, and cut-outs were checked on all three theme backgrounds, and a config override test passes.

## Left to the builder

Composition of each image, within the style above.
