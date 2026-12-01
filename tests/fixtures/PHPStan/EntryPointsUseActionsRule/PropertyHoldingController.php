<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Illuminate\Routing\Controller;

final class PropertyHoldingController extends Controller
{

    private FeedService $feeds;

    private ?FeedModelManager $managers = null;

    /**
     * @var \Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\FeedModelService
     */
    private $modelService;

    private static ?FeedService $shared = null;

    private FeedRepository $repository;

    private int $page = 1;

    public function page(): int
    {
        return $this->page;
    }

}
