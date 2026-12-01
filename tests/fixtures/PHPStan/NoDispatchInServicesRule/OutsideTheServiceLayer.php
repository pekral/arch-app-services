<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\Action\ArchAction;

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

final readonly class OrchestratingAction implements ArchAction
{

    use DispatchesJobs;

    public function __construct(private BusDispatcher $bus, private EventDispatcher $events, private QueueContract $queue)
    {
    }

    public function __invoke(RefreshFeedJob $job, FeedCreated $event): void
    {
        $this->bus->dispatch($job);
        $this->events->dispatch($event);
        $this->dispatch($job);
        $this->dispatchSync($job);
        Bus::chain([$job])->dispatch();
        Bus::batch([$job])->dispatch();
        Bus::bulk([$job]);
        Queue::later(60, $job);
        Queue::connection('imports')->push($job);
        $this->queue->push($job);
        $this->events->flush('feed.created');
        Event::flush('feed.created');
        Broadcast::broadcast([], 'feed.created');
        Broadcast::on('feeds')->send();
        Broadcast::private('feeds')->sendNow();
        Broadcast::event($event);
        \Bus::dispatch($job);
        \Event::dispatch($event);
        \Queue::push($job);
        \Broadcast::event($event);
    }

}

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
