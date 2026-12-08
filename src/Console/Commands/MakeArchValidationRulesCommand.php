<?php

declare(strict_types = 1);

namespace Pekral\Arch\Console\Commands;

use Illuminate\Console\GeneratorCommand;
use Pekral\Arch\Console\Commands\Concerns\ResolvesArchStub;

final class MakeArchValidationRulesCommand extends GeneratorCommand
{

    use ResolvesArchStub;

    /**
     * @var string
     */
    protected $signature = 'make:arch-validation-rules {name : The name of the validation rules class}';

    /**
     * @var string
     */
    protected $description = 'Create a new Arch validation rules class';

    /**
     * @var string
     */
    protected $type = 'ValidationRules';

    protected function getStub(): string
    {
        return $this->resolveArchStub('validation-rules.stub');
    }

    protected function getDefaultNamespace(mixed $rootNamespace): string
    {
        return $rootNamespace . '\Rules';
    }

}
