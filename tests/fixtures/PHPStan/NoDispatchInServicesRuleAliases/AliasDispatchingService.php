<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRuleAliases;

use Pekral\Arch\Service\ArchService;

final readonly class AliasDispatchingService implements ArchService
{

    public function dispatchThroughGlobalAliases(object $job, object $event): void
    {
        \Bus::dispatch($job);
        \Event::dispatch($event);
        \Event::until($event);
        \Event::flush('feed.created');
        \Queue::push($job);
        \Broadcast::event($event);
    }

}
