<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Support;

use Pekral\Arch\ArchServiceProvider;

use function count;
use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function scandir;
use function str_replace;

/**
 * @property \Illuminate\Foundation\Application $app
 */
trait PublishesStubs
{

    protected function publishStub(string $stubFileName, string $marker): void
    {
        $publishedStubDirectory = $this->app->basePath(ArchServiceProvider::PUBLISHED_STUBS_PATH);

        mkdir($publishedStubDirectory, 0755, recursive: true);

        $bundledContents = (string) file_get_contents(ArchServiceProvider::BUNDLED_STUBS_PATH . '/' . $stubFileName);

        file_put_contents(
            $publishedStubDirectory . '/' . $stubFileName,
            str_replace("<?php\n", "<?php\n\n" . $marker . "\n", $bundledContents),
        );
    }

    protected function isDirectoryEmpty(string $directory): bool
    {
        $files = scandir($directory);

        return $files !== false && count($files) === 2;
    }

}
