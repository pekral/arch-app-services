<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule;

final class DraftStore
{

    public function save(): void
    {
    }

    public static function create(): self
    {
        return new self();
    }

}
