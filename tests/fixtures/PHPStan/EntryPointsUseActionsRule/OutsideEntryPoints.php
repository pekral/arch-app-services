<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\Support;

use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedModelManager;
use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedService;

final class OutsideEntryPoints
{

    private FeedModelManager $held;

    public function __construct(private readonly FeedService $feeds)
    {
    }

    public function handle(FeedModelManager $managers): void
    {
        $this->feeds->create();
        $managers->store();
        $this->feeds::make();
        $this->feeds->create(...);
        FeedService::make(...);
        $callables = [[$this->feeds, 'create'], [FeedService::class, 'make']];
        $closure = static fn (FeedService $feeds): bool => $feeds->find() > 0;
    }

}
