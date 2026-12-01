<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Illuminate\Routing\Controller;

final class CallableFormsController extends Controller
{

    /**
     * @return array<int, array<int, string|object>|callable>
     */
    public function store(): array
    {
        return [
            $this->service()->create(...),
            FeedService::make(...),
            [$this->service(), 'create'],
            [FeedService::class, 'make'],
            [$this->service(), $this->methodName()],
            ['status', 'create'],
            ['type' => FeedService::class, 'label' => 'Feeds'],
            [$this->service(), 'create', 'extra'],
            ['receiver' => $this->service(), 'create'],
            [new FeedRepository(), 'countFeeds'],
        ];
    }

    private function methodName(): string
    {
        return 'create';
    }

    private function service(): FeedService
    {
        return new FeedService();
    }

}
