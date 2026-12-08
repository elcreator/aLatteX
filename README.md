# aLatteX

**A Latte eXtended template parser for Evolution CMS.**

Adds [Latte 3.x](https://latte.nette.org) as a third template-parser option alongside the built-in *DocumentParser* and *DLTemplate*. Templates are compiled to PHP by Latte and cached, and they can live wherever suits the project: written in the admin panel and stored in the database, or kept in `views/<alias>.latte` as files under version control. The manager's *Template code* switch chooses per template, and aLatteX registers itself as one of the engines it can create a file for.

All existing Evolution CMS template syntax is fully supported alongside Latte syntax in the same template.

---

## Features

- Templates written in the admin panel and stored in the database, or kept in `views/<alias>.latte` files, chosen per template with the *Template code* switch.
- Compiled to PHP and cached; the cache invalidates as soon as the template changes.
- Layouts and partials: `{layout}`, `{include}`, and chunks compiled as Latte with `chunk:<name>`.
- `evo*` Latte functions for chunks, snippets, TVs, settings and placeholders.
- Latte highlighting and completion in the manager's template editor.
- An **aLatteX** panel on the Tracy bar, working `{dump}`, and a BlueScreen for Latte compile errors.
- A demo set, installed with one command, that is also the test suite's fixtures.

---

## Requirements

- PHP 8.3+
- Evolution CMS 3.5.2+
- `latte/latte` ^3.1 (pulled in automatically via Composer)

---

## Installation

```bash
php artisan package:installrequire elcreator/alattex "*"
```

Then open **System Settings → Site** and select **aLatteX** in the *Chunk processor* radio group.

---

## Quick start

Templates are written in the admin panel (*Elements → Templates*), or in a file, using standard Latte syntax. EVO tags can appear anywhere alongside Latte tags.

```latte
<!DOCTYPE html>
<html lang="{evoSetting('manager_language')}">
<head>
    <meta charset="utf-8">
    <title>{$pagetitle} — {evoSetting('site_name')}</title>
    {{head_chunk}}
</head>
<body>

{* Latte conditional *}
{if $longtitle}
    <h1>{$longtitle}</h1>
{else}
    <h1>{$pagetitle}</h1>
{/if}

{* Classic EVO chunk — processed after Latte *}
{{nav_chunk}}

{* EVO template variable *}
<main>[*content*]</main>

{* EVO cacheable snippet *}
[[Breadcrumbs?&id=`[*id*]`]]

{* EVO non-cacheable snippet *}
[!RandomBanner!]

{* EVO placeholder set by a snippet *}
[+some_placeholder+]

{{footer_chunk}}

</body>
</html>
```

---

## Demo content

A working example of every construct in [the documentation](docs/README.md) — eight pages, eight templates, six
chunks, five snippets, three template variables and two layout files — can be
installed into the site:

```bash
composer demo:install     # or: cd core && php artisan alattex:demo:install
composer demo:remove      # or: cd core && php artisan alattex:demo:remove
```

Everything lands in an **aLatteX demo** category and under `/alattex-demo`, so
it is one folder in each manager tree and one subtree in the resource tree.
Both commands are idempotent, address elements by name, and prompt before
running; pass `--force` to skip the prompt.

The same files are this package's test fixtures — see [docs/demo.md](docs/demo.md).

---

## Documentation

| Page | Contents |
|---|---|
| [docs/README.md](docs/README.md) | An overview of the pages, the one rule both parsers follow, and a quick reference |
| [docs/writing-templates.md](docs/writing-templates.md) | Templates in the database or in a file, layouts and chunk partials, variables, the `evo*` helpers |
| [docs/latte-syntax.md](docs/latte-syntax.md) | Latte 3 as it behaves inside Evolution CMS, and the few features that are unavailable here |
| [docs/evo-syntax.md](docs/evo-syntax.md) | The six EVO tag forms and the `evo*` Latte functions |
| [docs/interop.md](docs/interop.md) | Parse order and everything that follows from it — chunks, snippets, raw output, caching |
| [docs/demo.md](docs/demo.md) | The demo set, and how the test suite reuses it |
| [docs/architecture.md](docs/architecture.md) | How it works: the rendering pipeline, caching, debugging, and the file structure |
| [docs/admin-panel.md](docs/admin-panel.md) | The *Chunk processor* setting, and Latte highlighting and completion in the template editor |

---

## Videos

All 28 demo clips, by topic: [docs/videos.md](docs/videos.md).

[![A page using a Latte template](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/04-db-template-page.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/04-db-template-page.mp4)

---

## License

GPL-3.0-or-later
