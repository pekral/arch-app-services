<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule;

use Illuminate\Console\Command;

final class ImportFeedsCommand extends Command
{

    public function handle(FeedModelManager $managers, FeedService $feeds): int
    {
        $managers->store();

        return $feeds->find();
    }

}
