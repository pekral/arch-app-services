<?php

declare(strict_types = 1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\CreateFeedAction;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedModelManager;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedRepository;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedService;

Route::get('/feeds', static function (FeedService $feeds): void {
    $feeds->create();
});

Route::post('/feeds', static fn (FeedModelManager $managers): bool => $managers->store() === null);

Route::middleware('auth')->group(static function (): void {
    Route::get('/feeds/count', static fn (FeedRepository $repository, CreateFeedAction $action): int => $repository->countFeeds());
    Route::get('/feeds/find', static fn (): bool => FeedService::make() === null);
});

Artisan::command('feeds:import', static function (FeedService $feeds): void {
    $feeds->find();
});

$outsideRoutes = static function (FeedService $feeds): void {
    $feeds->create();
};
