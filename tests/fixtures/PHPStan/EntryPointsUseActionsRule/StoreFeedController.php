<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Illuminate\Routing\Controller;

final class StoreFeedController extends Controller
{

    public function __construct(private readonly FeedService $feeds, private readonly FeedModelManager $managers)
    {
    }

    public function store(?FeedModelService $modelService): void
    {
        $this->feeds->create();
        $this->managers->store();
        $modelService?->create([]);
        FeedService::make();
        $method = 'create';
        $this->feeds->{$method}();
    }

}
