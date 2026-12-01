<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedService;

final class PlainController
{

    public function __construct(private readonly FeedService $feeds)
    {
    }

    public function store(): void
    {
        $this->feeds->create();
    }

}
