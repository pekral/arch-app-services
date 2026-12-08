<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Unit\Console\Commands;

use Illuminate\Support\Facades\File;
use Iterator;
use Pekral\Arch\Tests\Support\PublishesStubs;
use Pekral\Arch\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function dirname;
use function file_get_contents;
use function is_dir;
use function rmdir;

/**
 * Every test that publishes a stub writes to the one shared stubs/arch directory,
 * so all of them live in this single file and never run concurrently under `pest --parallel`.
 */
final class PublishedArchStubsTest extends TestCase
{

    use PublishesStubs;

    /**
     * @param array<string, bool|string> $arguments
     */
    #[DataProvider(methodName: 'providePublishedStubCases')]
    public function testGeneratorUsesPublishedStub(
        string $stubFileName,
        string $command,
        array $arguments,
        string $generatedFile,
        string $probeDirectory,
    ): void {
        $marker = '// Published ' . $stubFileName;

        try {
            $this->withPublishedStub($stubFileName, $marker, function () use ($command, $arguments, $generatedFile, $marker): void {
                $this->artisan($command, $arguments)->assertSuccessful();

                $content = (string) file_get_contents($this->app->basePath($generatedFile));

                $this->assertStringContainsString($marker, $content);
            });
        } finally {
            $this->removeProbeDirectory($probeDirectory);
        }
    }

    /**
     * @return \Iterator<string, array{string, string, array<string, bool|string>, string, string}>
     */
    public static function providePublishedStubCases(): Iterator
    {
        $service = 'make:arch-service';
        $name = ['name' => 'PublishedStubProbe/Probe'];
        $model = ['model' => 'App\Models\PublishedStubProbe'];
        $bare = ['--no-model-manager' => true, '--no-repository' => true];
        $rules = 'app/Rules/PublishedStubProbe';
        $dir = 'app/Services/PublishedStubProbe';
        $file = $dir . '/PublishedStubProbeModelService.php';

        yield 'action' => ['action.stub', 'make:arch-action', $name, 'app/Actions/PublishedStubProbe/Probe.php', 'app/Actions/PublishedStubProbe'];

        yield 'dto' => ['dto.stub', 'make:arch-dto', $name, 'app/DTO/PublishedStubProbe/Probe.php', 'app/DTO/PublishedStubProbe'];

        yield 'validation rules' => ['validation-rules.stub', 'make:arch-validation-rules', $name, $rules . '/Probe.php', $rules];

        yield 'model manager' => ['model-manager.stub', $service, $model, $dir . '/PublishedStubProbeModelManager.php', $dir];

        yield 'repository' => ['repository.stub', $service, $model, $dir . '/PublishedStubProbeRepository.php', $dir];

        yield 'service' => ['service.stub', $service, $model, $file, $dir];

        yield 'service without model manager' => ['service-repository-only.stub', $service, $model + ['--no-model-manager' => true], $file, $dir];

        yield 'service without repository' => ['service-model-manager-only.stub', $service, $model + ['--no-repository' => true], $file, $dir];

        yield 'minimal service' => ['service-minimal.stub', $service, $model + $bare, $file, $dir];
    }

    private function removeProbeDirectory(string $probeDirectory): void
    {
        File::deleteDirectory($this->app->basePath($probeDirectory));

        $generatorDirectory = $this->app->basePath(dirname($probeDirectory));

        if (is_dir($generatorDirectory) && $this->isDirectoryEmpty($generatorDirectory)) {
            rmdir($generatorDirectory);
        }
    }

}
