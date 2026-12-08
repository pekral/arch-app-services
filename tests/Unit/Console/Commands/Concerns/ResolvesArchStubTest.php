<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Unit\Console\Commands\Concerns;

use Illuminate\Support\Facades\File;
use Iterator;
use Pekral\Arch\Tests\Support\PublishesStubs;
use Pekral\Arch\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function bin2hex;
use function file_get_contents;
use function mkdir;
use function random_bytes;
use function sys_get_temp_dir;

final class ResolvesArchStubTest extends TestCase
{

    use PublishesStubs;

    /**
     * @param array<string, bool|string> $arguments
     */
    #[DataProvider(methodName: 'providePublishedStubCases')]
    public function testGeneratorUsesPublishedStub(string $stubFileName, string $command, array $arguments, string $generatedFile): void
    {
        $marker = '// Published ' . $stubFileName;
        $isolatedBasePath = sys_get_temp_dir() . '/arch-published-stubs-' . bin2hex(random_bytes(8));

        mkdir($isolatedBasePath, 0700);

        $this->app->getNamespace();
        $this->app->setBasePath($isolatedBasePath);

        try {
            $this->publishStub($stubFileName, $marker);

            $this->artisan($command, $arguments)->assertSuccessful();

            $content = (string) file_get_contents($isolatedBasePath . '/' . $generatedFile);

            $this->assertStringContainsString($marker, $content);
        } finally {
            File::deleteDirectory($isolatedBasePath);
        }
    }

    /**
     * @return \Iterator<string, array{string, string, array<string, bool|string>, string}>
     */
    public static function providePublishedStubCases(): Iterator
    {
        $service = 'make:arch-service';
        $name = ['name' => 'PublishedStubProbe/Probe'];
        $model = ['model' => 'App\Models\PublishedStubProbe'];
        $bare = ['--no-model-manager' => true, '--no-repository' => true];
        $file = 'app/Services/PublishedStubProbe/PublishedStubProbeModelService.php';

        yield 'action' => ['action.stub', 'make:arch-action', $name, 'app/Actions/PublishedStubProbe/Probe.php'];

        yield 'dto' => ['dto.stub', 'make:arch-dto', $name, 'app/DTO/PublishedStubProbe/Probe.php'];

        yield 'validation rules' => ['validation-rules.stub', 'make:arch-validation-rules', $name, 'app/Rules/PublishedStubProbe/Probe.php'];

        yield 'model manager' => ['model-manager.stub', $service, $model, 'app/Services/PublishedStubProbe/PublishedStubProbeModelManager.php'];

        yield 'repository' => ['repository.stub', $service, $model, 'app/Services/PublishedStubProbe/PublishedStubProbeRepository.php'];

        yield 'service' => ['service.stub', $service, $model, $file];

        yield 'service without model manager' => ['service-repository-only.stub', $service, $model + ['--no-model-manager' => true], $file];

        yield 'service without repository' => ['service-model-manager-only.stub', $service, $model + ['--no-repository' => true], $file];

        yield 'minimal service' => ['service-minimal.stub', $service, $model + $bare, $file];
    }

}
