<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Pekral\Arch\Repository\ArchRepository;

final readonly class FeedRepository implements ArchRepository
{

    public function countFeeds(): int
    {
        return 1;
    }

}
