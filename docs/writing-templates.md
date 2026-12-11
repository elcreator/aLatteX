# Writing templates

Templates are written in the admin panel (*Elements → Templates*), or in a file, using standard Latte syntax. EVO tags can appear anywhere alongside Latte tags.

## See it in action

[![Database template with Latte and EVO tags](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/03-db-template-latte-evo.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/03-db-template-latte-evo.mp4)

[![The Template code switch](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/05-template-code-switch.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/05-template-code-switch.mp4)

[![Move a template into a file](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/06-file-template.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/06-file-template.mp4)

## In the database, or in a file

The template form's **Template code** switch has three settings:

| Setting | Where the code lives |
|---|---|
| *In the database* | the `site_templates` row, edited in the manager |
| *In a file* | `views/<templatealias>.latte`, edited wherever you edit code |
| *Automatic* | the file if one matches the alias, the database otherwise (the default) |

Choosing *In a file* with **Latte (.latte)** scaffolds the file and hands rendering to this plugin's view engine. The two routes are otherwise the same: same Latte, same EVO tags, same output. The core skips its parser for a view-rendered document, so aLatteX asks for it back — set `'evo_tags' => false` in `core/custom/config/alattex.php` if your `.latte` files are pure Latte and should be left alone; see [interop.md](interop.md#rendering-from-a-latte-file). The one thing a file template does not get is Evolution's page cache, which that code path never writes.

The switch and the engine dropdown need Evolution CMS 3.5.9 or newer. On older cores a template whose alias matches `views/<alias>.latte` is still rendered from that file — the CMS has always preferred a matching view — there is simply no UI for creating one.

## Layouts and chunk partials

Template references are flat and match the files Evolution manages:

```latte
{layout 'base.latte'}
{include 'navigation.latte'}
{include 'chunk:ProductCard', product: $product}
```

`base.latte` and `navigation.latte` resolve under `views/`; directory and
traversal names are rejected. A CMS-managed layout can be a non-selectable
file template with alias `base`. The explicit `chunk:` prefix compiles that
chunk as Latte and passes native Latte arguments. Without it, `{{ProductCard}}`
keeps the existing EVO behavior and Latte source in the chunk stays literal.

## Available variables

| Variable                         | Description |
|----------------------------------|---|
| `$evo`                           | Evolution CMS core object |
| `$documentObject`                | Full document array (all fields + TVs) |
| `$pagetitle`, `$alias`, `$id`, … | All document fields spread as top-level variables |
| `$content`                       | Raw document content (also available as `[*content*]`) |

The booted application is available too: templates may call `$evo` methods,
`app()`, application services, or Eloquent models. Prefer a snippet/service
that returns arrays or DTOs for production queries; see
[Eloquent and Laravel services](interop.md#eloquent-and-laravel-services).

## Example template

See the [quick start](../README.md#quick-start) in the README.

## Native Latte helper functions

These are registered by the plugin as first-class Latte functions and can be used anywhere in `{...}` expressions:

| Function | Description                                                       |
|---|-------------------------------------------------------------------|
| `{evoChunk('name')}` | Render an HTML chunk immediately                                  |
| `{evoSnippet('name', ['p' => 'v'])}` | Output a cacheable `[[snippet]]` EVO tag for later processing     |
| `{evoUncachedSnippet('name', ['p' => 'v'])}` | Output a non-cacheable `[!snippet!]` EVO tag for later processing |
| `{evoTv('name')}` | Current document TV / field value                                 |
| `{evoSetting('name')}` | System setting value                                              |
| `{evoPlaceholder('name')}` | Placeholder previously set via `evo()->setPlaceholder()`          |

> **Tip:** `evoSnippet` and `evoUncachedSnippet` return the raw EVO tag string, not the snippet output. This ensures snippet caching behaviour is preserved — the tag is resolved in EVO's own parsing pass after Latte finishes.

## Supported EVO syntax (pass-through)

The following tags are transparently passed through Latte and resolved by Evolution CMS after Latte rendering:

| Syntax | Meaning |
|---|---|
| `{{chunkName}}` | HTML chunk |
| `[[snippetName]]` | Cacheable PHP snippet |
| `[!snippetName!]` | Non-cacheable PHP snippet |
| `[*templateVariable*]` | Template variable / document field |
| `[(configSetting)]` | System setting |
| `[+placeholder+]` | Placeholder |

Parameters follow standard EVO syntax:

```
[[snippetName?&param1=`value1`&param2=`value2`]]
```
