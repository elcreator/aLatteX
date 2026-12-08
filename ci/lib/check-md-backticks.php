<?php

/**
 * Fail when Markdown cuts an Evolution CMS snippet parameter out of inline code.
 *
 * In `[!name? &key=`value`!]` the single backtick before "value" closes the
 * code span, so GitHub shows the value as plain text and drops the backticks.
 * Such a snippet must sit in a double-backtick span: `` [!name? &key=`value`!] ``.
 * Spans that merely end on "=" (`--id=`, `&return=`) are left alone.
 *
 * Usage: php check-md-backticks.php [repository-dir]
 */

$root = rtrim($argv[1] ?? dirname(__DIR__, 2), '/\\');

/** @return int[] line numbers holding a one-backtick span that ends on "=" and is continued by a backticked value */
function brokenSnippetSpans(string $markdown): array
{
    $hits = [];
    $fence = false;
    foreach (preg_split('/\R/', $markdown) as $i => $line) {
        if (preg_match('/^\s*(```|~~~)/', $line)) {
            $fence = !$fence;
            continue;
        }
        if ($fence) {
            continue;
        }
        // CommonMark: a span opened by n backticks closes at the next run of exactly n.
        preg_match_all('/`+/', $line, $m, PREG_OFFSET_CAPTURE);
        $runs = $m[0];
        $count = count($runs);
        for ($r = 0; $r < $count; $r++) {
            $n = strlen($runs[$r][0]);
            for ($c = $r + 1; $c < $count && strlen($runs[$c][0]) !== $n; $c++);
            if ($c === $count) {
                continue;
            }
            $start = $runs[$r][1] + $n;
            $body = substr($line, $start, $runs[$c][1] - $start);
            $after = substr($line, $runs[$c][1] + $n);
            if ($n === 1 && preg_match('/=\\\\?$/', $body) && preg_match('/^[^\s`|,.;:)][^`|]*`/', $after)) {
                $hits[] = $i + 1;
            }
            $r = $c;
        }
    }

    return $hits;
}

$items = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    static fn (SplFileInfo $file): bool => !in_array($file->getFilename(), ['.git', 'vendor', 'node_modules', 'tmp', 'dist', '.phpunit.cache'], true),
));

$failed = false;
foreach ($items as $item) {
    if (!$item->isFile() || strtolower($item->getExtension()) !== 'md') {
        continue;
    }
    foreach (brokenSnippetSpans((string) file_get_contents($item->getPathname())) as $line) {
        $failed = true;
        $path = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
        echo "{$path}:{$line}: snippet parameter cut out of inline code; use `` [!name? &key=`value`!] ``\n";
    }
}

exit($failed ? 1 : 0);
