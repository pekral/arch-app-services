<?php

declare(strict_types = 1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\CreateFeedAction;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedModelManager;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedRepository;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedService;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\StoreFeedController;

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

Route::bind('feed', static fn (string $value): bool => FeedService::make() === null);

Route::get('/feeds/action', [FeedService::class, 'create']);

Route::match(['get', 'post'], '/feeds/match', [FeedModelManager::class, 'store']);

Route::middleware('auth')->post('/feeds/auth', [FeedService::class, 'find']);

Route::get('/feeds/controller', [StoreFeedController::class, 'store']);

Schedule::call(static function (FeedService $feeds): void {
    $feeds->create();
});

$outsideRoutes = static function (FeedService $feeds): void {
    $feeds->create();
};
