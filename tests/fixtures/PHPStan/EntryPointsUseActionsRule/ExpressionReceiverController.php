<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Illuminate\Routing\Controller;

final class ExpressionReceiverController extends Controller
{

    public function store(): void
    {
        $this->service()::make();
        $this->service()->find();
        app(FeedService::class)->create();
        resolve(FeedService::class)->find();
    }

    private function service(): FeedService
    {
        return new FeedService();
    }

}
