# Videos

aLatteX in Evolution CMS 3.5.12 (Docker, sqlite, PHP 8.4) with the plugin's own [demo set](demo.md). Click a clip
for the MP4. The files live in [elcreator/videoassets](https://github.com/elcreator/videoassets/tree/main/aLatteX), where
[the gallery](https://github.com/elcreator/videoassets/blob/main/aLatteX/README.md) also has screenshots.

## Setup

See [Installation](../README.md#installation) and [the demo set](demo.md).

### Install the demo set
`php artisan alattex:demo:install` puts eight pages, eight templates, six chunks, five snippets, three TVs and two layout files into one "aLatteX demo" category.

[![Install the demo set](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/01-install-demo.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/01-install-demo.mp4)

### Enable the parser
Choose **aLatteX** as the *Chunks processing class* in System Settings > Site. The page that showed raw Latte a moment earlier now renders.

[![Enable the parser](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/02-enable-parser.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/02-enable-parser.mp4)

### Remove the demo
`php artisan alattex:demo:remove` takes everything out again, by name.

[![Remove the demo](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/28-remove-demo.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/28-remove-demo.mp4)

## Templates in the database and in files

See [Writing templates](writing-templates.md#in-the-database-or-in-a-file).

### A database template with Latte and EVO tags
A new template written in the manager, with Latte (`{$pagetitle|upper}`, `{if}`, `n:foreach`) and classic EVO tags side by side.

[![Database template with Latte and EVO tags](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/03-db-template-latte-evo.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/03-db-template-latte-evo.mp4)

### A page using that template
Latte renders first, then the CMS resolves `[*content*]`, `[(site_name)]`, the chunk and the uncached snippet.

[![A page using the template](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/04-db-template-page.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/04-db-template-page.mp4)

### The Template code switch
*Automatic*, *In the database* or *In a file*. aLatteX adds **Latte (.latte)** to the list of file engines.

[![The Template code switch](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/05-template-code-switch.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/05-template-code-switch.mp4)

### Move a template into a file
Choosing *In a file* with Latte writes the template to `views/my-latte-page.latte`. The page renders the same from the file.

[![Move a template into a file](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/06-file-template.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/06-file-template.mp4)

### `evo_tags => false` for pure-Latte files
One config line stops the EVO parser pass on `.latte` file templates.

[![evo_tags config](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/27-evo-tags-config.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/27-evo-tags-config.mp4)

## Layouts and partials

See [Layouts and chunk partials](writing-templates.md#layouts-and-chunk-partials).

### Layouts: `{extends}` across files and records
A database template extends `views/base-article.latte`, which in turn extends `views/base.latte`.

[![Layouts](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/07-layouts-extends.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/07-layouts-extends.mp4)

### Chunks as Latte partials
`{include 'chunk:aLatteXDemoPartial', title: ..., items: ...}` compiles a chunk as Latte with native arguments. A plain `{{chunk}}` keeps its EVO behaviour.

[![Chunk partials](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/08-chunk-partials.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/08-chunk-partials.mp4)

## EVO syntax and helpers

See [EVO syntax](evo-syntax.md) and [where the two parsers meet](interop.md).

### The evo* helper functions
`evoChunk()`, `evoSnippet()`, `evoUncachedSnippet()`, `evoTv()`, `evoSetting()` and `evoPlaceholder()` inside Latte expressions.

[![evo* helper functions](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/09-evo-helper-functions.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/09-evo-helper-functions.mp4)

### Demo page: EVO syntax
All six EVO tag forms passed through untouched, then the same six through the evo* functions.

[![EVO syntax page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/12-page-evo-syntax.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/12-page-evo-syntax.mp4)

### Demo page: chunks and snippets
Why Latte in an ordinary chunk prints literally, the ways round it, and snippets that return arrays.

[![Chunks and snippets page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/13-page-chunks-snippets.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/13-page-chunks-snippets.mp4)

### Demo page: fields and TVs
Document fields, three TV types, `$documentObject` and `$evo` as Latte values.

[![Fields and TVs page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/17-page-fields-tvs.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/17-page-fields-tvs.mp4)

## Demo pages

See [the pages](demo.md#the-pages) of the demo set.

### Demo page: index
One `{define}` layout filled per section, with the page index built both in Latte and by a snippet.

[![Demo index page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/10-page-home.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/10-page-home.mp4)

### Demo page: Latte basics
Printing, branching, loops, blocks and statements: Latte 3 in full, rendered inside the CMS.

[![Latte basics page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/11-page-basics.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/11-page-basics.mp4)

### Demo page: raw output
`{l}`/`{r}`, `{syntax off}`, escaping contexts, and the two brace traps.

[![Raw output page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/14-page-raw-output.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/14-page-raw-output.mp4)

### Demo page: extending a layout
A database template extending `views/base.latte`. The repeated paragraph comes from a bug in the demo content, explained in the caption.

[![Extending a layout page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/15-page-extends-page.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/15-page-extends-page.mp4)

### Demo page: three levels deep
`base.latte`, then `base-article.latte`, then the record, with `{include parent}` and a chunk partial at the bottom.

[![Three levels deep page](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/16-page-extends-article.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/16-page-extends-article.mp4)

## Caching

See [Caching](architecture.md#caching).

### Edits show up at once
The compiled cache is keyed by the template source, so a saved edit is live on the next request.

[![Template cache refresh](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/21-template-cache-refresh.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/21-template-cache-refresh.mp4)

### EVO page caching still works
`[[cacheable]]` and `[!non-cacheable!]` snippet calls behave as usual on a Latte-rendered page.

[![Cacheable snippets](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/22-cacheable-snippets.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/22-cacheable-snippets.mp4)

## Manager editor

See [Admin panel](admin-panel.md).

### Latte highlighting in the template editor
Tags, variables, filters, `n:attributes` and comments get their own colours, on top of the core's EVO highlighting.

[![Template editor highlighting](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/18-editor-highlighting.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/18-editor-highlighting.mp4)

### Filter completion
Typing `|` in the template editor lists the filters the installed Latte engine provides.

[![Filter completion](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/19-editor-completion.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/19-editor-completion.mp4)

### The Resource editor highlights EVO tags only
Page content is substituted after Latte has finished, so only EVO tags are coloured there.

[![Resource editor](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/20-resource-editor-evo-only.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/20-resource-editor-evo-only.mp4)

## Debugging and errors

See [Debugging](architecture.md#debugging) and [Debugging with Tracy](latte-syntax.md#debugging-with-tracy).

### Tracy: the aLatteX panel
With Tracy switched on in `core/config/tracy.php`, the bar gets an aLatteX tab listing the templates the request rendered.

[![Tracy panel](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/23-tracy-panel.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/23-tracy-panel.mp4)

### Tracy: `{dump}`
`{dump $pagetitle}` and a bare `{dump}` send values to Tracy's dump panel.

[![Tracy dump](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/24-tracy-dump.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/24-tracy-dump.mp4)

### Tracy: Latte compile errors on the BlueScreen
A broken `views/*.latte` file is reported against the template source and line.

[![Tracy BlueScreen](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/25-tracy-bluescreen.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/25-tracy-bluescreen.mp4)

### Errors without Tracy
A Latte error in a database template does not take the site down: the page comes back unrendered and the error goes to the event log.

[![Error in the event log](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/26-error-event-log.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/26-error-event-log.mp4)
