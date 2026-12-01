<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Pekral\Arch\Action\ArchAction;

final readonly class CreateFeedAction implements ArchAction
{

    public function __construct(private FeedService $feeds, private FeedModelManager $managers)
    {
    }

    public function __invoke(): void
    {
        $this->feeds->create();
        $this->managers->store();
    }

}
