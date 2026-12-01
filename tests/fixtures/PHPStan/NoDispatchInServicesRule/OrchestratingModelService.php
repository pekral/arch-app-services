<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Illuminate\Bus\Dispatcher as ConcreteBusDispatcher;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Events\Dispatcher as ConcreteEventDispatcher;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\Service\BaseModelService;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\Service\BaseModelService<\Pekral\Arch\Tests\Models\User>
 */
abstract readonly class OrchestratingModelService extends BaseModelService
{

    use DispatchesJobs;

    public function __construct(
        private BusDispatcher $bus,
        private ConcreteBusDispatcher $concreteBus,
        private EventDispatcher $events,
        private ConcreteEventDispatcher $concreteEvents,
        private QueueContract $queue,
    ) {
    }

    public function busFacade(RefreshFeedJob $job): void
    {
        Bus::dispatch($job);
        Bus::dispatchSync($job);
        Bus::dispatchNow($job);
        Bus::dispatchAfterResponse($job);
        Bus::dispatchToQueue($job);
        Bus::bulk([$job]);
    }

    public function eventFacade(FeedCreated $event): void
    {
        Event::dispatch($event);
        Event::until($event);
        Event::flush('feed.created');
    }

    public function queueFacade(RefreshFeedJob $job): void
    {
        Queue::push($job);
        Queue::pushOn('imports', $job);
        Queue::pushRaw('{}');
        Queue::later(60, $job);
        Queue::laterOn('imports', 60, $job);
        Queue::bulk([$job]);
    }

    public function broadcastFacade(FeedCreated $event): void
    {
        Broadcast::event($event);
        Broadcast::queue($event);
        Broadcast::broadcast([], 'feed.created');
    }

    public function injectedDispatchers(RefreshFeedJob $job, FeedCreated $event): void
    {
        $this->bus->dispatch($job);
        $this->concreteBus->dispatchSync($job);
        $this->events->dispatch($event);
        $this->concreteEvents->until($event);
        $this->events->flush('feed.created');
        $this->queue->push($job);
        $this->queue->laterOn('imports', 60, $job);
    }

    public function queueConnectionAndAnonymousBroadcast(RefreshFeedJob $job): void
    {
        Queue::connection('imports')->push($job);
        Queue::connection('imports')->bulk([$job]);
        Broadcast::on('feeds')->send();
        Broadcast::private('feeds')->sendNow();
        Broadcast::presence('feeds')->send();
    }

    public function pendingChainAndBatch(RefreshFeedJob $job): void
    {
        Bus::chain([$job])->dispatch();
        Bus::chain([$job])->dispatchIf(true);
        Bus::batch([$job])->dispatch();
        Bus::batch([$job])->dispatchAfterResponse();
    }

    public function dispatchesJobsTrait(RefreshFeedJob $job): void
    {
        $this->dispatch($job);
        $this->dispatchSync($job);
    }

    public function globalFacadeAliases(RefreshFeedJob $job, FeedCreated $event): void
    {
        \Bus::dispatch($job);
        \Event::dispatch($event);
        \Queue::push($job);
        \Broadcast::event($event);
    }

    protected function getModelClass(): string
    {
        return User::class;
    }

}
