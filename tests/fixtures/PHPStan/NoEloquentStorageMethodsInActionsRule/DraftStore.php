<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoEloquentStorageMethodsInActionsRule;

final class DraftStore
{

    public static function create(): self
    {
        return new self();
    }

}
