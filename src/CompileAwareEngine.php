<?php

declare(strict_types=1);

namespace Elcreator\aLatteX;

use Latte\Engine;

/**
 * Latte's engine, with a callback after each compile.
 *
 * A source is loaded on every render but compiled only once per version of
 * it, so a check on the source that reports from here reports once, not on
 * every page view.
 */
final class CompileAwareEngine extends Engine
{
    /** @param \Closure(string): void $afterCompile receives the template name */
    public function __construct(private readonly \Closure $afterCompile)
    {
        parent::__construct();
    }

    public function compile(string $name): string
    {
        $compiled = parent::compile($name);
        ($this->afterCompile)($name);

        return $compiled;
    }
}
