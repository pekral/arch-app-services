<?php

declare(strict_types = 1);

use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRuleAliases\AliasFeedService;

\Route::get('/feeds', static function (AliasFeedService $feeds): void {
    $feeds->create();
});

\Route::middleware('auth')->group(static function (): void {
    \Route::get('/feeds/all', static fn (AliasFeedService $feeds): bool => $feeds->create() === null);
});

\Artisan::command('feeds:import', static function (AliasFeedService $feeds): void {
    $feeds->create();
});
