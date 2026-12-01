<?php

declare(strict_types = 1);

use Pekral\Arch\PHPStan\Rules\NoDataBuildersInArchitectureLayersRule;
use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const NO_DATA_BUILDERS_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/NoDataBuildersInArchitectureLayersRule';

const NO_DATA_BUILDERS_NAMESPACE = 'Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule\\';

const NO_DATA_BUILDERS_ADVICE = ' Build the payload in the Action and pass the ready data to the Model Manager, Service or Repository.';

/**
 * Every message of the rule per fixture file, from a single PHPStan run shared by the tests of this file.
 *
 * @return array<string, array<string>>
 */
function noDataBuilderFindings(): array
{
    static $findings = null;

    $findings ??= array_filter(array_map(
        static fn (array $messages): array => array_values(array_filter(
            $messages,
            static fn (string $message): bool => str_ends_with($message, NO_DATA_BUILDERS_ADVICE),
        )),
        PhpstanFixtureRunner::run(NO_DATA_BUILDERS_FIXTURES),
    ));

    return $findings;
}

/**
 * @return array<string>
 */
function noDataBuilderTraitFindings(string $trait, string $usingClass): array
{
    return noDataBuilderFindings()[sprintf('%s.php (in context of class %s%s)', $trait, NO_DATA_BUILDERS_NAMESPACE, $usingClass)] ?? [];
}

function noDataBuilderParameterMessage(string $class, string $method): string
{
    return sprintf(
        'Parameter $payloadBuilder of %s%s::%s() is typed as a Data Builder.%s',
        NO_DATA_BUILDERS_NAMESPACE,
        $class,
        $method,
        NO_DATA_BUILDERS_ADVICE,
    );
}

test(
    'NoDataBuildersInArchitectureLayersRule reports an injected Data Builder in every Model Manager, Service and Repository',
    function (string $fixture): void {
        expect(noDataBuilderFindings()[$fixture . '.php'] ?? [])->toBe([noDataBuilderParameterMessage($fixture, '__construct')]);
    },
)->with([
    'DynamoDB Model Manager' => 'InjectedBuilderDynamoModelManager',
    'DynamoDB Repository' => 'InjectedBuilderDynamoRepository',
    'MySQL Model Manager' => 'InjectedBuilderModelManager',
    'MySQL Repository' => 'InjectedBuilderRepository',
    'Repository marked with ArchRepository' => 'MarkedRepositoryWithBuilderParameter',
    'Service' => 'InjectedBuilderModelService',
    'Service marked with ArchService' => 'MarkedServiceWithBuilderParameter',
]);

test('NoDataBuildersInArchitectureLayersRule reports a property typed as a Data Builder', function (): void {
    expect(noDataBuilderFindings()['MarkedModelManagerWithBuilderProperty.php'] ?? [])->toBe([
        sprintf(
            'Property %sMarkedModelManagerWithBuilderProperty::$payloadBuilder is typed as a Data Builder.%s',
            NO_DATA_BUILDERS_NAMESPACE,
            NO_DATA_BUILDERS_ADVICE,
        ),
    ]);
});

test('NoDataBuildersInArchitectureLayersRule reports a method parameter typed as a Data Builder, nullable included', function (): void {
    expect(noDataBuilderFindings()['ModelManagerWithBuilderMethodParameter.php'] ?? [])
        ->toBe([noDataBuilderParameterMessage('ModelManagerWithBuilderMethodParameter', 'prepare')]);
});

test('NoDataBuildersInArchitectureLayersRule reports new of a Data Builder', function (): void {
    expect(noDataBuilderFindings()['InstantiatingBuilderModelManager.php'] ?? [])->toBe([
        sprintf(
            '%1$sInstantiatingBuilderModelManager instantiates a Data Builder with "new".%2$s',
            NO_DATA_BUILDERS_NAMESPACE,
            NO_DATA_BUILDERS_ADVICE,
        ),
    ]);
});

test('NoDataBuildersInArchitectureLayersRule reports the DataBuilder trait in a target class', function (): void {
    expect(noDataBuilderFindings()['DataBuilderTraitModelService.php'] ?? [])->toBe([
        sprintf(
            '%sDataBuilderTraitModelService uses the Pekral\Arch\DataBuilder\DataBuilder trait.%s',
            NO_DATA_BUILDERS_NAMESPACE,
            NO_DATA_BUILDERS_ADVICE,
        ),
    ]);
});

test('NoDataBuildersInArchitectureLayersRule reports a method parameter typed as a Data Builder in a trait the target class uses', function (): void {
    expect(noDataBuilderTraitFindings('TraitBuilderParameter', 'TraitParameterModelManager'))
        ->toBe([noDataBuilderParameterMessage('TraitParameterModelManager', 'prepare')]);
});

test('NoDataBuildersInArchitectureLayersRule reports a constructor parameter typed as a Data Builder in a trait the target class uses', function (): void {
    expect(noDataBuilderTraitFindings('TraitBuilderConstructor', 'TraitConstructorService'))
        ->toBe([noDataBuilderParameterMessage('TraitConstructorService', '__construct')]);
});

test('NoDataBuildersInArchitectureLayersRule reports new of a Data Builder in a trait the target class uses', function (): void {
    expect(noDataBuilderTraitFindings('TraitBuilderInstantiation', 'TraitInstantiationRepository'))->toBe([
        sprintf(
            '%1$sTraitInstantiationRepository instantiates a Data Builder with "new".%2$s',
            NO_DATA_BUILDERS_NAMESPACE,
            NO_DATA_BUILDERS_ADVICE,
        ),
    ]);
});

test('NoDataBuildersInArchitectureLayersRule reports new of a Data Builder in a parameter default of a trait method', function (): void {
    expect(noDataBuilderTraitFindings('TraitBuilderParameterDefault', 'TraitParameterDefaultModelManager'))->toBe([
        sprintf(
            '%1$sTraitParameterDefaultModelManager instantiates a Data Builder with "new".%2$s',
            NO_DATA_BUILDERS_NAMESPACE,
            NO_DATA_BUILDERS_ADVICE,
        ),
    ]);
});

test('NoDataBuildersInArchitectureLayersRule reports a property typed as a Data Builder declared in a trait the target class uses', function (): void {
    expect(noDataBuilderTraitFindings('TraitBuilderProperty', 'TraitPropertyModelManager'))->toBe([
        sprintf(
            'Property %sTraitPropertyModelManager::$payloadBuilder is typed as a Data Builder.%s',
            NO_DATA_BUILDERS_NAMESPACE,
            NO_DATA_BUILDERS_ADVICE,
        ),
    ]);
});

test('NoDataBuildersInArchitectureLayersRule reports under a dedicated identifier', function (): void {
    $identifiers = PhpstanFixtureRunner::runIdentifiers(NO_DATA_BUILDERS_FIXTURES);

    expect(array_count_values($identifiers['InjectedBuilderModelManager.php'] ?? [])[NoDataBuildersInArchitectureLayersRule::IDENTIFIER] ?? 0)->toBe(1);
});

test(
    'NoDataBuildersInArchitectureLayersRule does not report an Action, a lookalike class or a class without a Data Builder',
    function (string $fixture): void {
        expect(array_filter(array_keys(noDataBuilderFindings()), static fn (string $reported): bool => str_starts_with($reported, $fixture)))->toBe([]);
    },
)->with([
    'Action injecting, instantiating and using a Data Builder' => 'BuildingAction.php',
    'Action using a trait with a Data Builder' => 'TraitUsingAction.php',
    'class named like a Data Builder that does not implement ArchDataBuilder' => 'LookalikeBuilderModelManager.php',
    'class outside the architecture layers using a trait with a Data Builder' => 'PlainClassUsingBuilderTrait.php',
    'Data Builder itself' => 'UserPayloadBuilder.php',
    'Model Manager without a Data Builder' => 'CleanModelManager.php',
    'trait used only by a class outside the architecture layers' => 'PlainBuilderTrait.php',
    'trait used only by an Action' => 'ActionOnlyBuilderTrait.php',
]);
