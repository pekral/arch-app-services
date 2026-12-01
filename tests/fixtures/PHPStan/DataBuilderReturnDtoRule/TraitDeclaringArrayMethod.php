<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

// A trait of the project (not the package DataBuilder trait) that supplies an array-returning public method.
trait TraitDeclaringArrayMethod
{

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [];
    }

}
