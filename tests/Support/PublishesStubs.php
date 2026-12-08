<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Support;

use Pekral\Arch\ArchServiceProvider;

use function count;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function str_replace;
use function unlink;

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

    /**
     * @param array<int, string> $files
     * @param array<int, string> $directories
     */
    protected function removeGeneratedFiles(array $files, array $directories): void
    {
        foreach ($files as $file) {
            $this->removeFileIfExists($file);
        }

        foreach ($directories as $directory) {
            $this->removeDirectoryIfEmpty($directory);
        }
    }

    protected function removeFileIfExists(string $file): void
    {
        if (file_exists($file)) {
            unlink($file);
        }
    }

    protected function removeDirectoryIfEmpty(string $directory): void
    {
        if (is_dir($directory) && $this->isDirectoryEmpty($directory)) {
            rmdir($directory);
        }
    }

    private function isDirectoryEmpty(string $directory): bool
    {
        $files = scandir($directory);

        return $files !== false && count($files) === 2;
    }

}
