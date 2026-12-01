<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\Service\BaseModelService;
use Pekral\Arch\Tests\Models\User;

// Valid: calls that only look like a dispatch are not reported.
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

    public function dynamicNamesAreNotResolved(string $function, string $method): void
    {
        $function('feed.created');
        PlainReporter::{$method}();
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
