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
 * Publishes a marked copy of a bundled stub into the application's stubs/arch directory for the duration of a callback.
 *
 * @property \Illuminate\Foundation\Application $app
 */
trait PublishesStubs
{

    /**
     * @param callable(): void $callback
     */
    protected function withPublishedStub(string $stubFileName, string $marker, callable $callback): void
    {
        $publishedStubDirectory = $this->app->basePath(ArchServiceProvider::PUBLISHED_STUBS_PATH);
        $stubPath = $publishedStubDirectory . '/' . $stubFileName;
        $existingStubContents = file_exists($stubPath) ? file_get_contents($stubPath) : null;
        $createdStubDirectory = false;

        if (!is_dir($publishedStubDirectory)) {
            mkdir($publishedStubDirectory, 0755, recursive: true);
            $createdStubDirectory = true;
        }

        $bundledContents = (string) file_get_contents(ArchServiceProvider::BUNDLED_STUBS_PATH . '/' . $stubFileName);

        try {
            file_put_contents($stubPath, str_replace("<?php\n", "<?php\n\n" . $marker . "\n", $bundledContents));

            $callback();
        } finally {
            $this->restorePublishedStub($stubPath, $existingStubContents);

            if ($createdStubDirectory) {
                $this->removeCreatedStubDirectories($publishedStubDirectory);
            }
        }
    }

    private function restorePublishedStub(string $publishedStubPath, ?string $existingContents): void
    {
        if ($existingContents !== null) {
            file_put_contents($publishedStubPath, $existingContents);

            return;
        }

        if (file_exists($publishedStubPath)) {
            unlink($publishedStubPath);
        }
    }

    private function removeCreatedStubDirectories(string $publishedStubDirectory): void
    {
        if (!$this->isStubDirectoryEmpty($publishedStubDirectory)) {
            return;
        }

        rmdir($publishedStubDirectory);

        $stubsDirectory = $this->app->basePath('stubs');

        if ($this->isStubDirectoryEmpty($stubsDirectory)) {
            rmdir($stubsDirectory);
        }
    }

    private function isStubDirectoryEmpty(string $directory): bool
    {
        $files = scandir($directory);

        return $files !== false && count($files) === 2;
    }

}
