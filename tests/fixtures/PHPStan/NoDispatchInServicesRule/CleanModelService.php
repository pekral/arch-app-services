<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\Service\BaseModelService;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\Service\BaseModelService<\Pekral\Arch\Tests\Models\User>
 */
abstract readonly class CleanModelService extends BaseModelService
{

    public function notDispatches(): void
    {
        PlainReporter::dispatchReport();
        Bus::chain([]);
        Event::listen('feed.created', static fn (): null => null);
        Queue::size();
        $this->dispatchQuietly();
    }

    public function __construct(private BusDispatcher $bus, private EventDispatcher $events, private QueueContract $queue)
    {
    }

    public function fakeInspectionAndOtherMethods(): void
    {
        Bus::dispatched(RefreshFeedJob::class);
        Bus::dispatchedSync(RefreshFeedJob::class);
        Bus::dispatchFakeBatch();
        Bus::batch([]);
        Bus::findBatch('batch-id');
        Event::dispatched(FeedCreated::class);
        Event::dispatchedEvents();
        Event::hasDispatched(FeedCreated::class);
        Event::push('feed.created');
        Queue::pushed(RefreshFeedJob::class);
        Queue::pushedJobs();
        Queue::hasPushed(RefreshFeedJob::class);
        Broadcast::routes();
        Broadcast::channel('feeds', static fn (): bool => true);
        $this->bus->hasCommandHandler(new RefreshFeedJob());
        $this->events->listen('feed.created', static fn (): null => null);
        Bus::chain([]);
        Queue::connection('imports')->size();
        $this->queue->pop();
        Broadcast::on('feeds')->as('feed.created');
        \Bus::dispatched(RefreshFeedJob::class);
    }

    public function dynamicNamesAreNotResolved(string $function, string $method): void
    {
        $function('feed.created');
        PlainReporter::{$method}();
        $this->{$method}();
    }

    public function createsJobWithoutDispatching(): RefreshFeedJob
    {
        return new RefreshFeedJob();
    }

    protected function getModelClass(): string
    {
        return User::class;
    }

    private function dispatchQuietly(): void
    {
    }

}
