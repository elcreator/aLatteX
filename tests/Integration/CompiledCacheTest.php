<?php

declare(strict_types=1);

use Elcreator\aLatteX\LattexEngine;

function compiledCacheDirectory(): string
{
    return ALATTEX_TEST_STORAGE . '/framework/cache/latte';
}

/** @return list<string> */
function compiledCacheFiles(): array
{
    return array_values(array_diff(scandir(compiledCacheDirectory()) ?: [], ['.', '..']));
}

/**
 * Each engine stands for a request: the in-process class cache is per engine
 * only in the sense that the class name follows the source, so a fresh engine
 * over the same directory is what a second request sees.
 */
function renderChunkPartial(string $chunkSource, ?LattexEngine $engine = null): string
{
    useFakeEvo(chunks: ['Badge' => $chunkSource]);

    return ($engine ?? new LattexEngine([]))->render("{include 'chunk:Badge'}");
}

test('a chunk partial follows its source back and forth', function (): void {
    if (!class_exists(\Latte\Engine::class)) {
        skip('Latte dependency is not installed; run composer install first.');
    }

    $old = '<b class="old">{=1+1}</b>';
    $new = '<i class="new">{=2+2}</i>';

    assertSame('<b class="old">2</b>', renderChunkPartial($old));
    assertSame('<i class="new">4</i>', renderChunkPartial($new));
    // Restored to the first version: the compiled copy of it is still on disk
    // and is the right one to reuse.
    assertSame('<b class="old">2</b>', renderChunkPartial($old));

    $engine = new LattexEngine([]);
    assertSame('<i class="new">4</i>', renderChunkPartial($new, $engine));
    assertSame('<b class="old">2</b>', renderChunkPartial($old, $engine));
});

test('clearing the compiled templates removes only what Latte wrote', function (): void {
    if (!class_exists(\Latte\Engine::class)) {
        skip('Latte dependency is not installed; run composer install first.');
    }

    renderChunkPartial('<p>{="cached"}</p>');
    expect(array_filter(compiledCacheFiles(), static fn(string $file): bool => str_ends_with($file, '.php')))
        ->not->toBeEmpty();

    $foreign = compiledCacheDirectory() . '/keep.txt';
    file_put_contents($foreign, 'not ours');
    mkdir(compiledCacheDirectory() . '/nested-latte--0.php');

    expect(LattexEngine::clearCompiledTemplates())->toBeGreaterThan(0);

    assertSame(['keep.txt', 'nested-latte--0.php'], compiledCacheFiles());
    expect(is_dir(compiledCacheDirectory()))->toBeTrue();

    unlink($foreign);
    rmdir(compiledCacheDirectory() . '/nested-latte--0.php');

    // Same process, so Latte still has the class loaded and does not write the
    // file again; what matters is that rendering is unaffected.
    assertSame('<p>cached</p>', renderChunkPartial('<p>{="cached"}</p>'));
    assertSame('<p>fresh</p>', renderChunkPartial('<p>{="fresh"}</p>'));
    expect(compiledCacheFiles())->not->toBeEmpty();
});

test('clearing an empty or missing cache is not an error', function (): void {
    foreach (compiledCacheFiles() as $file) {
        unlink(compiledCacheDirectory() . '/' . $file);
    }

    expect(LattexEngine::clearCompiledTemplates())->toBe(0);
});

test('a Latte expression inside an EVO tag is reported once, when it compiles', function (): void {
    if (!class_exists(\Latte\Engine::class)) {
        skip('Latte dependency is not installed; run composer install first.');
    }

    $template = "<p>{\$pagetitle}</p>\n[!StockBadge? &id=`{\$id}`!] [[Fine? &id=`[*id*]`]]\n<!-- " . uniqid() . ' -->';

    $evo = useFakeEvo(documentObject: ['pagetitle' => 'Warned', 'id' => 7]);
    $rendered = (new LattexEngine([]))->render($template, $evo->documentObject);

    // Behaviour is unchanged: the tag still goes to the CMS as written.
    assertStringContains('[!StockBadge? &id=`{$id}`!]', $rendered);
    assertStringContains('<p>Warned</p>', $rendered);

    expect($evo->events)->toHaveCount(1);
    assertSame(2, $evo->events[0]['type']);
    assertSame('aLatteX', $evo->events[0]['source']);
    assertStringContains(htmlspecialchars('[!StockBadge? &id=`{$id}`!]'), $evo->events[0]['message']);
    assertStringContains(htmlspecialchars("{evoUncachedSnippet('StockBadge', ['param' => \$value])}"), $evo->events[0]['message']);
    assertStringContains('Evolution template', $evo->events[0]['message']);

    // The next request finds the compiled copy and says nothing.
    $evo = useFakeEvo(documentObject: ['pagetitle' => 'Warned', 'id' => 7]);
    (new LattexEngine([]))->render($template, $evo->documentObject);
    expect($evo->events)->toBe([]);
});

test('a chunk partial with a Latte expression in an EVO tag is named in the warning', function (): void {
    if (!class_exists(\Latte\Engine::class)) {
        skip('Latte dependency is not installed; run composer install first.');
    }

    $evo = useFakeEvo(chunks: ['Row' => '<li>{$label}</li> [[Count? &of=`{$label}`]] <!-- ' . uniqid() . ' -->']);
    (new LattexEngine([]))->render("{include 'chunk:Row', label: 'x'}");

    expect($evo->events)->toHaveCount(1);
    assertStringContains('chunk:Row', $evo->events[0]['message']);
    assertStringContains('evoSnippet(', $evo->events[0]['message']);
});

/**
 * The listener itself, run in a child process the way PluginReloadTest runs
 * the plugin: it needs its own `Event` class.
 */
test('the plugin clears compiled templates when the CMS rebuilds its cache', function (): void {
    $plugin = dirname(__DIR__, 2) . '/plugins/aLattexPlugin.php';
    $bootstrap = dirname(__DIR__) . '/bootstrap.php';
    $script = tempnam(sys_get_temp_dir(), 'alattex-cache-');
    file_put_contents($script, '<?php
require ' . var_export($bootstrap, true) . ';
class Event { public static array $listeners = []; public static function listen(string $name, mixed $listener = null): void { self::$listeners[$name] = $listener; } }
useFakeEvo();
include ' . var_export($plugin, true) . ';
$dir = ALATTEX_TEST_STORAGE . "/framework/cache/latte";
file_put_contents("$dir/page-latte--0123456789abcdef.php", "<?php");
file_put_contents("$dir/page-latte--0123456789abcdef.php.lock", "");
echo count(glob("$dir/*")), " files, ";
(Event::$listeners["evolution.OnCacheUpdate"])();
echo glob("$dir/*") === [] ? "cleared" : "left: " . implode(", ", glob("$dir/*"));
');

    try {
        $output = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1');
    } finally {
        unlink($script);
    }

    assertStringContains('2 files, cleared', $output);
});
