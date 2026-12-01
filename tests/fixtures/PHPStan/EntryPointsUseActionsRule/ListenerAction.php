<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\Listeners;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedService;

final readonly class ListenerAction implements ArchAction
{

    public function __construct(private FeedService $feeds)
    {
    }

    public function __invoke(): void
    {
        $this->feeds->create();
    }

}
