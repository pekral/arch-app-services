<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataValidatorReturnTypeRule\Validators;

use Pekral\Arch\DataValidation\ArchDataValidator;

// Invalid: marked with ArchDataValidator, so it is a Data Validator although its name does not end with `DataValidator`.
final class MarkedOrderChecker implements ArchDataValidator
{

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return [];
    }

}
