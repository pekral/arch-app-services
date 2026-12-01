<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

// Valid: no ArchDataBuilder marker, so the class is not a Data Builder whatever its name.
final readonly class NotADataBuilder
{

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        return [];
    }

}
