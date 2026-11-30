<?php

declare(strict_types = 1);

namespace Pekral\Arch\DataValidation;

/**
 * Marker interface for Data Validator classes.
 *
 * A class implementing it is recognised as a Data Validator by the package PHPStan rules,
 * even when its name does not end with `DataValidator`.
 */
interface ArchDataValidator
{

}
