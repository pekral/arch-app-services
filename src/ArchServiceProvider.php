<?php

declare(strict_types = 1);

namespace Pekral\Arch;

use Illuminate\Support\ServiceProvider;
use Pekral\Arch\Console\Commands\MakeArchActionCommand;
use Pekral\Arch\Console\Commands\MakeArchDtoCommand;
use Pekral\Arch\Console\Commands\MakeArchServiceCommand;
use Pekral\Arch\Console\Commands\MakeArchValidationRulesCommand;

final class ArchServiceProvider extends ServiceProvider
{

    public const string BUNDLED_STUBS_PATH = __DIR__ . '/stubs';

    public const string PUBLISHED_STUBS_PATH = 'stubs/arch';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/arch.php', 'arch');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/arch.php' => config_path('arch.php'),
            ], 'arch-config');

            $this->publishes([
                self::BUNDLED_STUBS_PATH => base_path(self::PUBLISHED_STUBS_PATH),
            ], 'arch-stubs');

            $this->commands([
                MakeArchActionCommand::class,
                MakeArchDtoCommand::class,
                MakeArchServiceCommand::class,
                MakeArchValidationRulesCommand::class,
            ]);
        }
    }

}
