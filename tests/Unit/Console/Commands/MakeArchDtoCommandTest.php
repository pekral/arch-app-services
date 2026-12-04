<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Unit\Console\Commands;

use Pekral\Arch\Tests\TestCase;

use function dirname;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function unlink;

final class MakeArchDtoCommandTest extends TestCase
{

    private string $generatedPath;

    private ?string $existingPublishedDtoStubContents = null;

    private bool $createdPublishedStubDirectory = false;

    private bool $usesPublishedDtoStub = false;

    public function testCreatesDtoClass(): void
    {
        $this->artisan('make:arch-dto', ['name' => 'TestDto'])
            ->assertSuccessful();

        $filePath = $this->generatedPath . '/TestDto.php';
        $this->assertFileExists($filePath);

        $content = file_get_contents($filePath);
        $this->assertStringContainsString('namespace App\DTO;', $content);
        $this->assertStringContainsString('final class TestDto extends DataTransferObject', $content);
        $this->assertStringContainsString('use Pekral\Arch\DTO\DataTransferObject;', $content);
        $this->assertStringContainsString('public function __construct(', $content);
    }

    public function testCreatesDtoInSubdirectory(): void
    {
        $this->artisan('make:arch-dto', ['name' => 'User/CreateUserDto'])
            ->assertSuccessful();

        $filePath = $this->generatedPath . '/User/CreateUserDto.php';
        $this->assertFileExists($filePath);

        $content = file_get_contents($filePath);
        $this->assertStringContainsString('namespace App\DTO\User;', $content);
        $this->assertStringContainsString('final class CreateUserDto extends DataTransferObject', $content);
    }

    public function testUsesPublishedDtoStub(): void
    {
        $this->usesPublishedDtoStub = true;

        $publishedStubDirectory = $this->app->basePath('stubs/arch');
        $stubPath = $publishedStubDirectory . '/dto.stub';

        if (file_exists($stubPath)) {
            $this->existingPublishedDtoStubContents = file_get_contents($stubPath);
        } elseif (!is_dir($publishedStubDirectory)) {
            mkdir($publishedStubDirectory, 0755, recursive: true);
            $this->createdPublishedStubDirectory = true;
        }

        $marker = '// Published DTO stub';
        $stubContents = file_get_contents(dirname(__DIR__, 4) . '/src/stubs/dto.stub');

        file_put_contents($stubPath, str_replace("<?php\n", "<?php\n\n" . $marker . "\n", $stubContents));

        $this->artisan('make:arch-dto', ['name' => 'PublishedProbeDto'])
            ->assertSuccessful();

        $content = file_get_contents($this->generatedPath . '/PublishedProbeDto.php');

        $this->assertStringContainsString($marker, $content);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->generatedPath = $this->app->basePath('app/DTO');
    }

    protected function tearDown(): void
    {
        $this->cleanupGeneratedFiles();

        parent::tearDown();
    }

    private function cleanupGeneratedFiles(): void
    {
        $files = [
            $this->generatedPath . '/TestDto.php',
            $this->generatedPath . '/User/CreateUserDto.php',
            $this->generatedPath . '/PublishedProbeDto.php',
        ];

        foreach ($files as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        $directories = [
            $this->generatedPath . '/User',
            $this->generatedPath,
        ];

        foreach ($directories as $directory) {
            if (is_dir($directory) && $this->isDirectoryEmpty($directory)) {
                rmdir($directory);
            }
        }

        $this->cleanupPublishedDtoStub();
    }

    private function cleanupPublishedDtoStub(): void
    {
        if (!$this->usesPublishedDtoStub) {
            return;
        }

        $publishedStubDirectory = $this->app->basePath('stubs/arch');
        $publishedStubPath = $publishedStubDirectory . '/dto.stub';

        $this->restorePublishedDtoStub($publishedStubPath);
        $this->removeCreatedStubDirectories($publishedStubDirectory);
    }

    private function restorePublishedDtoStub(string $publishedStubPath): void
    {
        if ($this->existingPublishedDtoStubContents !== null) {
            file_put_contents($publishedStubPath, $this->existingPublishedDtoStubContents);

            return;
        }

        if (file_exists($publishedStubPath)) {
            unlink($publishedStubPath);
        }
    }

    private function removeCreatedStubDirectories(string $publishedStubDirectory): void
    {
        if (!$this->createdPublishedStubDirectory || !$this->isDirectoryEmpty($publishedStubDirectory)) {
            return;
        }

        rmdir($publishedStubDirectory);

        $stubsDirectory = $this->app->basePath('stubs');

        if ($this->isDirectoryEmpty($stubsDirectory)) {
            rmdir($stubsDirectory);
        }
    }

    private function isDirectoryEmpty(string $directory): bool
    {
        $files = scandir($directory);

        return $files !== false && count($files) === 2;
    }

}
