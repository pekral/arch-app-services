<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Pekral\Arch\Service\ArchService;

final readonly class FeedService implements ArchService
{

    public static function make(): void
    {
    }

    public function create(): void
    {
    }

    public function find(): int
    {
        return 1;
    }

}
