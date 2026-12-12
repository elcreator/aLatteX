# How it works

## Rendering pipeline

```
DB template
    │
    ▼
EvoSyntaxBridge::protect()   — EVO tags replaced with __ALATTEX_N__ tokens
    │
    ▼
Latte::renderToString()      — Latte processes {$vars}, {if}, {foreach}, etc.
    │
    ▼
EvoSyntaxBridge::restore()   — tokens replaced back with original EVO tags
    │
    ▼
EVO parseDocumentSource()    — EVO resolves {{chunks}}, [[snippets]], [*tvs*], etc.
```

The bridge ensures Latte never sees Evolution CMS tags, so neither parser interferes with the other.

## Compatibility with regular EVO template code

aLatteX works as a pre-processing layer before Evolution CMS's normal parser.
Classic EVO tags written directly in the template are protected while Latte is
rendering and restored before Evolution CMS calls `parseDocumentSource()`.

That means existing template code like this continues to be processed by
Evolution CMS after Latte finishes:

```html
{{chunk}}
[[snippet]]
[!snippet!]
[*pagetitle*]
[*content*]
[(site_name)]
[+placeholder+]
[[snippet?&id=`[*id*]`]]
```

Processing order:

```text
DB template
    -> aLatteX protects EVO tags
    -> Latte renders Latte syntax
    -> aLatteX restores EVO tags
    -> Evolution CMS parseDocumentSource() resolves EVO tags
```

Important caveats:

- Latte runs before Evolution CMS parses chunks, snippets, TVs, settings, and
  placeholders.
- Latte syntax inside ordinary `{{chunks}}` or snippet output is not processed
  later, because those values are generated after Latte has already finished.
  A chunk explicitly loaded as `chunk:<name>` is a Latte partial instead.
- Regular EVO tags written directly in the template are passed through for the
  default Evolution CMS parser to handle.
- A Latte expression inside an EVO tag is not evaluated, because the whole tag
  is set aside before Latte compiles: ``[!StockBadge? &id=`{$product['id']}`!]``
  passes the text `{$product['id']}` to the snippet. Use the Latte function
  instead, `{evoUncachedSnippet('StockBadge', ['id' => $product['id']])}`.
  aLatteX logs a warning in the event log, naming the template, the tag and the
  function, each time such a template is compiled.

## Caching

Latte compiles each template to a PHP file stored in `storage/framework/cache/latte/`. The cache key is derived from the template content itself, so the compiled cache invalidates as soon as the template changes - whether it was saved in the admin panel or edited as a file. A `chunk:` partial is keyed by the chunk's current code the same way.

The CMS's *Clear cache* empties that directory too: the plugin listens to `OnCacheUpdate`, which every `clearCache('full')` fires - the manager button, `artisan cache:clear-full`, element saves and code that calls it. A document save rebuilds the site cache as well, so templates recompile once after one.

Evolution CMS page-level caching (`enable_cache`) works as normal on top of this.

## Debugging

Evolution CMS bundles [Tracy](https://tracy.nette.org), and aLatteX puts itself
on its bar. Set `'active'` in `core/config/tracy.php` and a page rendered
through Latte gains an **aLatteX** panel listing the templates the request
rendered with their timings, working `{dump}` and `{dump $var}` tags, and a
BlueScreen that reports a Latte compile error against the template it came from.
Nothing to install, and nothing registered when Tracy is off - see
[latte-syntax.md](latte-syntax.md#debugging-with-tracy).

## File structure

```
aLatteX/
├── composer.json
├── bin/
│   └── alattex-demo.php            composer demo:install / demo:remove → artisan
├── demo/                           the demo set: manifest plus one file per element
│   ├── manifest.php
│   ├── chunks/  snippets/  templates/  documents/  views/
├── docs/                           syntax reference and interop notes
├── patches/                        fixes that belong in the CMS, until they land there
├── plugins/
│   └── aLattexPlugin.php           Event listeners (OnLoadWebDocument, OnManagerMainFrameHeaderHTMLBlock)
└── src/
    ├── aLattexServiceProvider.php  Laravel service provider
    ├── LattexEngine.php            Latte engine wrapper + render pipeline
    ├── CompileAwareEngine.php      Latte's engine with an after-compile hook
    ├── LatteViewEngine.php         renders views/<alias>.latte for the view factory
    ├── SourceLoader.php            names the template Latte is rendering
    ├── TracyBridge.php             wires the panel to the CMS's Tracy bar
    ├── TracyPanel.php              the aLatteX tab itself (Tracy\IBarPanel)
    ├── TemplateEditor.php          Latte highlighting + completion in the template editor
    ├── EvoSyntaxBridge.php         EVO tag protect/restore around Latte rendering
    ├── EvoExtension.php            Latte extension: evoChunk, evoSnippet, evoTv, …
    ├── Console/                    DemoInstallCommand, DemoRemoveCommand
    └── Demo/
        ├── DemoContent.php         loads demo/ as data — no CMS, no database
        └── DemoSeeder.php          writes it into a site, and takes it out again
```
