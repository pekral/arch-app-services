<?php

declare(strict_types = 1);

namespace Pekral\Arch\Console\Commands;

use Illuminate\Console\GeneratorCommand;
use Pekral\Arch\Console\Commands\Concerns\ResolvesArchStub;

final class MakeArchDtoCommand extends GeneratorCommand
{

    use ResolvesArchStub;

    /**
     * @var string
     */
    protected $signature = 'make:arch-dto {name : The name of the DTO class}';

    /**
     * @var string
     */
    protected $description = 'Create a new Arch DTO class';

    /**
     * @var string
     */
    protected $type = 'DTO';

    protected function getStub(): string
    {
        return $this->resolveArchStub('dto.stub');
    }

    protected function getDefaultNamespace(mixed $rootNamespace): string
    {
        return $rootNamespace . '\DTO';
    }

}
