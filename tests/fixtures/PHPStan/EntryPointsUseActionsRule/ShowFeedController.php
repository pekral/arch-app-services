<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Illuminate\Routing\Controller;

final class ShowFeedController extends Controller
{

    public function __construct(private readonly CreateFeedAction $createFeed, private readonly FeedRepository $repository)
    {
    }

    public function show(): int
    {
        ($this->createFeed)();

        return $this->repository->countFeeds() + $this->plainHelper()->countFeeds();
    }

    public function find($id, int $page = 1): int
    {
        return $this->repository->countFeeds() + $page;
    }

    private function plainHelper(): FeedRepository
    {
        return $this->repository;
    }

}
