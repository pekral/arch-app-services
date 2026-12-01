<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Events\Dispatchable as EventDispatchable;

final class RefreshFeedJob implements ShouldQueue
{

    use Dispatchable;

    public function handle(): void
    {
    }

}

class BaseTraitJob
{

    use Dispatchable;

}

final class InheritedDispatchableJob extends BaseTraitJob
{

}

final class QueuedWithoutTraitJob implements ShouldQueue
{

    public static function dispatchLater(): void
    {
    }

}

final class FeedCreated
{

    use EventDispatchable;

}

final class PlainReporter
{

    public static function dispatchReport(): void
    {
    }

}
