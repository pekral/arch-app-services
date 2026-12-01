<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\Listeners;

use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedModelManager;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedService;

final class FeedCreatedListener
{

    public function __construct(private readonly FeedService $feeds)
    {
    }

    public function handle(FeedModelManager $managers): void
    {
        $this->feeds->create();
        $managers->store();
    }

}
