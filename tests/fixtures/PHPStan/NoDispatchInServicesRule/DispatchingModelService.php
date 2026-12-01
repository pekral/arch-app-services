<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\Service\BaseModelService;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\Service\BaseModelService<\Pekral\Arch\Tests\Models\User>
 */
abstract readonly class DispatchingModelService extends BaseModelService
{

    public function helpers(RefreshFeedJob $job, FeedCreated $event): void
    {
        dispatch($job);
        \dispatch_sync($job);
        event($event);
        broadcast($event);
    }

    public function facades(RefreshFeedJob $job, FeedCreated $event): void
    {
        Bus::dispatch($job);
        Bus::dispatchSync($job);
        Event::dispatch($event);
        Queue::push($job);
        Queue::pushOn('imports', $job);
    }

    public function staticDispatch(): void
    {
        RefreshFeedJob::dispatch();
        RefreshFeedJob::dispatchSync();
        InheritedDispatchableJob::dispatch();
        QueuedWithoutTraitJob::dispatchLater();
        FeedCreated::dispatch();
    }

    /**
     * @param class-string<\Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule\RefreshFeedJob> $jobClass
     */
    public function dynamicStaticDispatch(string $jobClass): void
    {
        $jobClass::dispatch();
    }

    public function pendingDispatch(RefreshFeedJob $job): void
    {
        new PendingDispatch($job);
    }

    protected function getModelClass(): string
    {
        return User::class;
    }

}
