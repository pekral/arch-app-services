<?php

declare(strict_types = 1);

namespace Pekral\Arch\Service;

/**
 * Marker interface for Service classes.
 *
 * A class implementing it is recognised as a Service by the package PHPStan rules,
 * even when it does not extend BaseModelService.
 */
interface ArchService
{

}
