# Admin panel

When the plugin is installed, opening **System Settings** shows an **aLatteX** radio button added to the *Chunk processor* group next to *DocumentParser* and *DLTemplate*.

## See it in action

[![Enable the parser](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/02-enable-parser.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/02-enable-parser.mp4)

[![Template editor highlighting](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/18-editor-highlighting.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/18-editor-highlighting.mp4)

[![Resource editor](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/20-resource-editor-evo-only.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aLatteX/20-resource-editor-evo-only.mp4)

Selecting **aLatteX** and saving enables Latte template processing site-wide.

## Editing templates

With aLatteX active, the manager's template editor understands Latte as well as
EVO tags. It is the CMS's own CodeMirror, with a second overlay layered on the
one the core installs - tags, `{$variables}`, filters, `n:attributes` and
`{* comments *}` are coloured alongside `{{chunks}}` and `[[snippets]]` - in a
template kept in `views/<alias>.latte` exactly as in one kept in the database,
because the two run the same two parsers.

A tag is read in two registers. The structure Latte owns - the braces, the tag
name, filters, function calls - is in the plugin's own colour; the expression
inside it is tokenised as the PHP-ish expression it is, and returned under
CodeMirror's own token names, so strings, numbers, arrays, operators, `true`,
and `$variables` follow the manager's theme in light and in dark exactly as
they do in the snippet editor. Tags spanning several lines - a `{var $rows = [
… ]}` written over four of them, a multi-line `{* comment *}` - keep their
highlighting all the way through.

The Resource editor is deliberately different: it highlights EVO tags only.
Latte renders the template and `[*content*]` is substituted afterwards, so a
`{$var}` typed into a page body is printed verbatim - see
[interop.md](interop.md#what-latte-does-not-see).

Completion is offered through the same dropdown the manager already uses for
chunk and snippet names. Typing `{` offers Latte's tags and functions - the
`evo*` helpers among them - `{$` offers the document fields aLatteX spreads as
variables, `|` offers filters and `n:` offers the attribute forms. The list is
asked of the engine at render time, so it is whatever the installed Latte and
its extensions really provide.
