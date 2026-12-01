<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

use Pekral\Arch\DataBuilder\ArchDataBuilder;

// Invalid: the array-returning method comes from a project trait, so it is reported.
final class TraitUsingDataBuilder implements ArchDataBuilder
{

    use TraitDeclaringArrayMethod;

}
