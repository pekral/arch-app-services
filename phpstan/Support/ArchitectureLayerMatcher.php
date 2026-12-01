<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Support;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\ModelManager\ArchModelManager;
use Pekral\Arch\ModelManager\ModelManager;
use Pekral\Arch\Repository\ArchRepository;
use Pekral\Arch\Repository\Repository;
use Pekral\Arch\Service\ArchService;
use Pekral\Arch\Service\BaseModelService;
use PHPStan\Reflection\ClassReflection;

/**
 * Decides whether a class belongs to one of the package architecture layers: an Action (implements
 * ArchAction), a Service (extends BaseModelService or implements ArchService), a Repository (implements
 * Repository or ArchRepository) or a Model Manager (implements ModelManager or ArchModelManager). The
 * decision uses type relationships, never class-name suffixes. The `is*Type()` methods also accept an
 * interface or an abstract class, so a rule can classify the declared type of a parameter or a receiver.
 *
 * Shared by every rule that guards the state and construction of architecture-layer objects, so all
 * of them recognise the same layers.
 */
final class ArchitectureLayerMatcher
{

    private const array SERVICE_TYPES = [
        BaseModelService::class,
        ArchService::class,
    ];

    private const array MODEL_MANAGER_TYPES = [
        ModelManager::class,
        ArchModelManager::class,
    ];

    private const array LAYER_TYPES = [
        ArchAction::class,
        ...self::SERVICE_TYPES,
        Repository::class,
        ArchRepository::class,
        ...self::MODEL_MANAGER_TYPES,
    ];

    public static function isArchitectureClass(ClassReflection $classReflection): bool
    {
        if (!$classReflection->isClass()) {
            return false;
        }

        return self::isOfAnyType($classReflection, self::LAYER_TYPES);
    }

    public static function isService(ClassReflection $classReflection): bool
    {
        return $classReflection->isClass() && self::isServiceType($classReflection);
    }

    public static function isServiceType(ClassReflection $classReflection): bool
    {
        return self::isOfAnyType($classReflection, self::SERVICE_TYPES);
    }

    public static function isModelManagerType(ClassReflection $classReflection): bool
    {
        return self::isOfAnyType($classReflection, self::MODEL_MANAGER_TYPES);
    }

    /**
     * @param list<class-string> $types
     */
    private static function isOfAnyType(ClassReflection $classReflection, array $types): bool
    {
        return array_any(
            $types,
            static fn (string $type): bool => $classReflection->is($type),
        );
    }

}
