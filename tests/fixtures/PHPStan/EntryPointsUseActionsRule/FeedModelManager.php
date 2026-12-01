<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Pekral\Arch\ModelManager\ArchModelManager;

final readonly class FeedModelManager implements ArchModelManager
{

    public function store(): void
    {
    }

}
