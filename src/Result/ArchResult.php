<?php

declare(strict_types = 1);

namespace Pekral\Arch\Result;

/**
 * Marker interface for Result classes.
 *
 * Marks a class as a Result by type, so PHPStan rules can recognise it
 * even when it does not extend Result.
 */
interface ArchResult
{

}
