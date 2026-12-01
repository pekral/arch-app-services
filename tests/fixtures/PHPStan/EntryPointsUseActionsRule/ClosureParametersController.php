<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Illuminate\Routing\Controller;

final class ClosureParametersController extends Controller
{

    /**
     * @return array<int, callable>
     */
    public function callbacks(): array
    {
        return [
            static function (FeedService $feeds): void {
            },
            static fn (FeedModelManager $managers): bool => true,
            static fn (FeedRepository $repository): bool => true,
        ];
    }

}
