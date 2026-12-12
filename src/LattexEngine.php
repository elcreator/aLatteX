<?php

namespace Elcreator\aLatteX;

use Latte\Extension;

/**
 * Wraps the Latte 3.x engine for use as an Evolution CMS template processor.
 *
 * Rendering pipeline:
 *  1. EvoSyntaxBridge::protect()  – replace EVO tags with safe tokens
 *  2. Latte::renderToString()     – process Latte syntax
 *  3. EvoSyntaxBridge::restore()  – put EVO tags back
 *  4. EVO's parseDocumentSource() – EVO handles its own tags normally
 *
 * Template variables available in Latte:
 *  $x            – the Evolution CMS core object
 *  $documentObject  – associative array of the current document (all fields + TVs)
 *  All document fields are also spread as top-level variables so authors can write
 *  {$pagetitle}, {$alias}, {$longtitle}, {$content}, etc. directly.
 *
 * Native Latte helper functions (from EvoExtension):
 *  {evoChunk('name')}
 *  {evoSnippet('name', ['param' => 'value'])}
 *  {evoUncachedSnippet('name', ['param' => 'value'])}
 *  {evoTv('name')}
 *  {evoSetting('name')}
 *  {evoPlaceholder('name')}
 */
class LattexEngine
{
    private CompileAwareEngine $latte;
    private EvoSyntaxBridge $bridge;
    private SourceLoader $loader;

    /** @param list<string>|null $viewPaths */
    public function __construct(?array $viewPaths = null)
    {
        $this->bridge = new EvoSyntaxBridge();
        $this->latte  = new CompileAwareEngine($this->warnAboutLatteInEvoTags(...));
        $this->loader = new SourceLoader($this->bridge, $viewPaths ?? $this->resolveViewPaths());

        $cacheDir = self::cacheDirectory();
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        $this->latte->setTempDirectory($cacheDir);

        $this->latte->addExtension(new EvoExtension());

        // Templates are rendered under a readable name, while the loader still
        // reports the source as the unique cache key - so an edited template is
        // recompiled, and Tracy has something short to print. See SourceLoader.
        $this->latte->setLoader($this->loader);

        // On a site with Tracy switched on, list what was rendered and how long
        // it took on its bar. Null on every other site.
        if ($tracy = TracyBridge::extension()) {
            $this->latte->addExtension($tracy);
        }
    }

    /**
     * Add a Latte extension: another package's tags, filters and functions.
     *
     * Latte takes extensions only before its first compile, so a package
     * should add its own when the engine is resolved (afterResolving) rather
     * than from a later provider's boot().
     */
    public function addExtension(Extension $extension): void
    {
        $this->latte->addExtension($extension);
    }

    /**
     * Render a DB template string through Latte and return the result.
     * EVO syntax in the template is preserved and returned verbatim so that
     * Evolution CMS's own parseDocumentSource() can handle it afterwards.
     *
     * @param  string               $templateContent  Raw template code from site_templates
     * @param  array<string, mixed> $documentObject   Current document fields + TVs
     * @return string
     */
    public function render(string $templateContent, array $documentObject = []): string
    {
        // One render can load a root, layout and several partials. Their EVO
        // token maps live together until the complete output is restored.
        $this->bridge->beginRender();

        // 2. Build Latte params: spread document fields as top-level variables
        //    plus keep $evo and $documentObject for structured access.
        //    Template variables arrive from the core as [name, value, display,
        //    display_params, type]; DocumentObject::flatten() reduces each to
        //    its value, so {$alxSubtitle} means what [*alxSubtitle*] means.
        $fields = DocumentObject::flatten($documentObject);

        $params = array_merge(
            $fields,
            [
                'evo'            => evo(),
                'documentObject' => $fields,
            ]
        );

        // 3. Render through Latte, under a name that says which template this is
        $rendered = $this->latte->renderToString(
            $this->loader->add($this->templateName($fields), $templateContent),
            $params
        );

        // 4. Restore EVO tags
        return $this->bridge->restore($rendered);
    }

    /**
     * Render a .latte file for Laravel's view factory.
     *
     * EVO tags are protected during the Latte pass, the same as in render(),
     * and restored afterwards. The core would then leave them as text - it
     * skips parseDocumentSource() for a view-rendered document - so the plugin
     * asks for those passes once the view is back; see
     * alattexFinishViewRender() in plugins/aLattexPlugin.php. The effect is
     * that a template kept in views/<alias>.latte behaves exactly like the same
     * code kept in the database, which is the point: where a template lives is
     * a version-control decision, not a syntax one.
     *
     * @param  string               $path    Absolute path to the .latte file
     * @param  array<string, mixed> $data    View data shared by the CMS
     * @return string
     */
    public function renderView(string $path, array $data = []): string
    {
        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('aLatteX cannot read the template file: ' . $path);
        }

        $documentObject = [];
        if (isset($data['documentObject']) && is_array($data['documentObject'])) {
            $documentObject = $data['documentObject'];
        }

        // Document fields stay available as bare variables, the same way they
        // are in a template held in the database - TVs flattened to their
        // values just the same.
        $fields = DocumentObject::flatten($documentObject);

        $params = array_merge(
            $fields,
            $data,
            [
                'evo' => evo(),
                'documentObject' => $fields,
            ]
        );

        $this->bridge->beginRender();

        // The file's own path is the name here, so Tracy's panel and its
        // BlueScreen can offer to open the template in an editor.
        $rendered = $this->latte->renderToString(
            $this->loader->add($path, $contents),
            $params
        );

        return $this->bridge->restore($rendered);
    }

    /**
     * Every tag, filter and function this engine understands.
     *
     * Asked of the engine rather than written out, so it is the truth for the
     * Latte the site actually has and gains whatever an extension adds - the
     * six evo* functions of EvoExtension included. The manager's template
     * editor completes from it; see ManagerEditor.
     *
     * @return array{tags: list<string>, filters: list<string>, functions: list<string>}
     */
    public function vocabulary(): array
    {
        $tags = $filters = $functions = [];

        foreach ($this->latte->getExtensions() as $extension) {
            $tags[]      = array_keys($extension->getTags());
            $filters[]   = array_keys($extension->getFilters());
            $functions[] = array_keys($extension->getFunctions());
        }

        $flatten = static function (array $lists): array {
            $names = array_values(array_unique(array_merge(...$lists ?: [[]])));
            sort($names, SORT_NATURAL | SORT_FLAG_CASE);

            return $names;
        };

        return [
            'tags'      => $flatten($tags),
            'filters'   => $flatten($filters),
            'functions' => $flatten($functions),
        ];
    }

    /**
     * Delete the compiled templates, so that every template compiles again
     * from its source on its next render.
     *
     * Each compiled file is keyed by its source, so an edit never needs this
     * to show. It is the CMS's "Clear cache" made to mean what it says - the
     * core deletes Blade's compiled views at the same point - and the only
     * thing that removes copies of sources that have since changed.
     *
     * @return int how many files were deleted
     */
    public static function clearCompiledTemplates(): int
    {
        $dir = self::cacheDirectory();
        $deleted = 0;

        foreach (is_dir($dir) ? (scandir($dir) ?: []) : [] as $entry) {
            // Latte's names: <base>latte--<hash>.php, plus its .lock and .tmp.
            if (!preg_match('/latte--\w+\.php(?:\.lock|\.tmp)?$/D', $entry)) {
                continue;
            }

            $path = $dir . '/' . $entry;
            if (!is_file($path)) {
                continue;
            }

            if (str_ends_with($entry, '.php') && function_exists('opcache_invalidate')) {
                @opcache_invalidate($path, true);
            }

            // On Windows a lock held by a render in progress cannot be deleted;
            // that file is left for the next clear.
            if (@unlink($path)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    // -------------------------------------------------------------------------

    /**
     * Warn about a Latte expression written inside an EVO tag.
     *
     * The tag is set aside before Latte compiles, so the `{$id}` in
     * ``[!Badge? &id=`{$id}`!]`` reaches the snippet as literal text and
     * nothing fails. A warning, not an error: a snippet may be handed Latte
     * source on purpose, to render it itself.
     */
    private function warnAboutLatteInEvoTags(string $name): void
    {
        try {
            $tags = EvoSyntaxBridge::tagsWithLatteExpressions($this->loader->source($name));

            foreach ($tags as $tag) {
                self::warn(sprintf(
                    'aLatteX: %s: the Latte expression in %s is not evaluated. EVO tags are set aside'
                    . ' before Latte compiles, so it reaches the element as literal text. Use %s instead.',
                    $name,
                    $tag,
                    EvoSyntaxBridge::latteEquivalent($tag),
                ));
            }
        } catch (\Throwable) {
            // A diagnostic must not cost the page that compiled fine.
        }
    }

    private static function warn(string $message): void
    {
        $evo = function_exists('evo') ? evo() : null;

        if (is_object($evo) && method_exists($evo, 'logEvent')) {
            $evo->logEvent(0, 2, htmlspecialchars($message), 'aLatteX');

            return;
        }

        trigger_error($message, E_USER_WARNING);
    }

    /**
     * What to call a template held in the database.
     *
     * There is no file and no name in what the core hands over - only the
     * document's fields, one of which is the id of the template it was rendered
     * from. That id is what a developer needs to find the record, so it is the
     * name; where it is missing (a chunk rendered straight through the engine, a
     * fixture) the generic name still beats a source dump.
     *
     * @param  array<string, mixed> $fields  a flattened documentObject
     */
    private function templateName(array $fields): string
    {
        $id = $fields['template'] ?? null;

        return is_numeric($id)
            ? 'Evolution template #' . (int) $id
            : 'Evolution template';
    }

    private static function cacheDirectory(): string
    {
        // Prefer Laravel's storage_path() if available
        if (function_exists('storage_path')) {
            return storage_path('framework/cache/latte');
        }

        return rtrim(sys_get_temp_dir(), '/\\') . '/latte_cache';
    }

    /** @return list<string> */
    private function resolveViewPaths(): array
    {
        if (function_exists('config')) {
            try {
                $paths = array_values(array_filter(
                    (array) config('view.paths', []),
                    static fn(mixed $path): bool => is_string($path) && $path !== '',
                ));
                if ($paths !== []) {
                    return $paths;
                }
            } catch (\Throwable) {
                // A standalone test or console context can have Laravel's
                // helper without a booted config repository.
            }
        }

        return defined('EVO_BASE_PATH') ? [EVO_BASE_PATH . 'views/'] : [];
    }
}
