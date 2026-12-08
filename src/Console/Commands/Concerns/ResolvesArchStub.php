<?php

declare(strict_types = 1);

namespace Pekral\Arch\Console\Commands\Concerns;

use Pekral\Arch\ArchServiceProvider;

use function is_file;

/**
 * Resolves a stub path: the application's published stub wins over the bundled one.
 *
 * @property \Illuminate\Contracts\Foundation\Application $laravel
 */
trait ResolvesArchStub
{

    protected function resolveArchStub(string $stubFileName): string
    {
        $publishedStub = $this->laravel->basePath(ArchServiceProvider::PUBLISHED_STUBS_PATH . '/' . $stubFileName);

        return is_file($publishedStub)
            ? $publishedStub
            : ArchServiceProvider::BUNDLED_STUBS_PATH . '/' . $stubFileName;
    }

}
