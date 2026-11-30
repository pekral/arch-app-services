<?php

declare(strict_types = 1);

namespace Pekral\Arch\Repository;

/**
 * Marker interface for Repository classes.
 *
 * A class implementing it is recognised as a Repository by the package PHPStan rules,
 * even when it does not implement the Repository contract.
 */
interface ArchRepository
{

}
