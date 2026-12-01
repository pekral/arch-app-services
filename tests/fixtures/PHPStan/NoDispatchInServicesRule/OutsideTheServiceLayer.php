<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\Action\ArchAction;

// Valid: an Action orchestrates side effects, so it may dispatch jobs and events.
final readonly class DispatchingAction implements ArchAction
{

    public function __invoke(RefreshFeedJob $job, FeedCreated $event): void
    {
        dispatch($job);
        dispatch_sync($job);
        event($event);
        broadcast($event);
        Bus::dispatch($job);
        Event::dispatch($event);
        Queue::push($job);
        RefreshFeedJob::dispatch();
        new PendingDispatch($job);
    }

}

// Valid: a Job and a class outside the architecture layers may dispatch as well.
final class ChainingJob
{

    public function handle(RefreshFeedJob $job): void
    {
        dispatch($job);
        RefreshFeedJob::dispatch();
    }

}

final class FeedController
{

    public function __invoke(RefreshFeedJob $job, FeedCreated $event): void
    {
        dispatch($job);
        event($event);
        Bus::dispatch($job);
        FeedCreated::dispatch();
    }

}
