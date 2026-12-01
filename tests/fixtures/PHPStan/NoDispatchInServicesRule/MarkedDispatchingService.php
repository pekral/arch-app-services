<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule;

use Pekral\Arch\Service\ArchService;

final readonly class MarkedDispatchingService implements ArchService
{

    public function createFeed(): void
    {
        RefreshFeedJob::dispatch();
    }

}
