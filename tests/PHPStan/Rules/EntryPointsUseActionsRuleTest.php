<?php

declare(strict_types = 1);

use Pekral\Arch\PHPStan\Rules\EntryPointsUseActionsRule;
use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const ENTRY_POINTS_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/EntryPointsUseActionsRule';

const ENTRY_POINTS_ALIAS_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/EntryPointsUseActionsRuleAliases';

const ENTRY_POINTS_ROUTE_CLOSURE = 'route closure';

const ENTRY_POINTS_ROUTE_ACTION = 'route action';

const ENTRY_POINTS_NAMESPACE = 'Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\\';

const ENTRY_POINTS_ADVICE = 'Inject an Action and let it reach the Service or Model Manager. A Repository read is allowed.';

function entryPointService(string $class): string
{
    return sprintf('the Service %s%s', ENTRY_POINTS_NAMESPACE, $class);
}

function entryPointPropertyHolding(string $entryPoint, string $layer, string $property): string
{
    return sprintf('Entry point %s must not hold %s in the property $%s. %s', $entryPoint, $layer, $property, ENTRY_POINTS_ADVICE);
}

function entryPointModelManager(): string
{
    return sprintf('the Model Manager %sFeedModelManager', ENTRY_POINTS_NAMESPACE);
}

function entryPointInjection(string $entryPoint, string $layer, string $parameter): string
{
    return sprintf('Entry point %s must not depend on %s through the parameter $%s. %s', $entryPoint, $layer, $parameter, ENTRY_POINTS_ADVICE);
}

function entryPointCall(string $entryPoint, string $method, string $layer): string
{
    return sprintf('Entry point %s must not call %s() on %s. %s', $entryPoint, $method, $layer, ENTRY_POINTS_ADVICE);
}

/**
 * @return array<string>
 */
function entryPointFindings(string $fixture, string $directory = ENTRY_POINTS_FIXTURES, string $config = 'phpstan.test.neon'): array
{
    return array_values(array_filter(
        PhpstanFixtureRunner::run($directory, $config)[$fixture] ?? [],
        static fn (string $message): bool => str_ends_with($message, ENTRY_POINTS_ADVICE),
    ));
}

test('EntryPointsUseActionsRule reports a controller that injects or calls a Service or a Model Manager', function (): void {
    $controller = ENTRY_POINTS_NAMESPACE . 'StoreFeedController';

    expect(entryPointFindings('StoreFeedController.php'))->toBe([
        entryPointInjection($controller, entryPointModelManager(), 'managers'),
        entryPointInjection($controller, entryPointService('FeedService'), 'feeds'),
        entryPointInjection($controller, entryPointService('FeedModelService'), 'modelService'),
        entryPointCall($controller, 'create', entryPointService('FeedService')),
        entryPointCall($controller, 'store', entryPointModelManager()),
        entryPointCall($controller, 'create', entryPointService('FeedModelService')),
        entryPointCall($controller, 'make', entryPointService('FeedService')),
        entryPointCall($controller, '{dynamic}', entryPointService('FeedService')),
    ]);
});

test('EntryPointsUseActionsRule reports a console command that injects or calls a Service or a Model Manager', function (): void {
    $command = ENTRY_POINTS_NAMESPACE . 'ImportFeedsCommand';

    expect(entryPointFindings('ImportFeedsCommand.php'))->toBe([
        entryPointInjection($command, entryPointModelManager(), 'managers'),
        entryPointInjection($command, entryPointService('FeedService'), 'feeds'),
        entryPointCall($command, 'store', entryPointModelManager()),
        entryPointCall($command, 'find', entryPointService('FeedService')),
    ]);
});

test('EntryPointsUseActionsRule does not report an entry point that calls Actions and reads through a Repository', function (): void {
    expect(entryPointFindings('ShowFeedController.php'))->toBe([]);
});

test('EntryPointsUseActionsRule reports a class in a configured entry point namespace', function (): void {
    $listener = ENTRY_POINTS_NAMESPACE . 'Listeners\FeedCreatedListener';

    expect(entryPointFindings('FeedCreatedListener.php'))->toBe([
        entryPointInjection($listener, entryPointService('FeedService'), 'feeds'),
        entryPointInjection($listener, entryPointModelManager(), 'managers'),
        entryPointCall($listener, 'create', entryPointService('FeedService')),
        entryPointCall($listener, 'store', entryPointModelManager()),
    ]);
});

test('EntryPointsUseActionsRule reports a class in the default controller namespace, with or without configuration', function (): void {
    $controller = 'App\\Http\\Controllers\\PlainController';
    $expected = [
        entryPointInjection($controller, entryPointService('FeedService'), 'feeds'),
        entryPointCall($controller, 'create', entryPointService('FeedService')),
    ];

    expect(entryPointFindings('PlainController.php'))->toBe($expected)
        ->and(array_values(array_filter(
            PhpstanFixtureRunner::runWithDefaultArguments(ENTRY_POINTS_FIXTURES)['PlainController.php'] ?? [],
            static fn (string $message): bool => str_ends_with($message, ENTRY_POINTS_ADVICE),
        )))->toBe($expected);
});

test(
    'EntryPointsUseActionsRule reports a static call on an expression receiver and a Service resolved through app() or resolve() with and without Larastan',
    function (string $config): void {
        $controller = ENTRY_POINTS_NAMESPACE . 'ExpressionReceiverController';
    
        expect(entryPointFindings('ExpressionReceiverController.php', ENTRY_POINTS_FIXTURES, $config))->toBe([
            entryPointCall($controller, 'make', entryPointService('FeedService')),
            entryPointCall($controller, 'find', entryPointService('FeedService')),
            entryPointCall($controller, 'create', entryPointService('FeedService')),
            entryPointCall($controller, 'find', entryPointService('FeedService')),
        ]);
    },
)->with([
    'with Larastan' => 'phpstan.test.neon',
    'without Larastan' => 'phpstan.test.no-larastan.neon',
]);

test('EntryPointsUseActionsRule reports first-class callables and array callables of a Service', function (): void {
    $controller = ENTRY_POINTS_NAMESPACE . 'CallableFormsController';

    expect(entryPointFindings('CallableFormsController.php'))->toBe([
        entryPointCall($controller, 'create', entryPointService('FeedService')),
        entryPointCall($controller, 'make', entryPointService('FeedService')),
        entryPointCall($controller, 'create', entryPointService('FeedService')),
        entryPointCall($controller, 'make', entryPointService('FeedService')),
    ]);
});

test('EntryPointsUseActionsRule reports a property typed as a Service or a Model Manager', function (): void {
    $controller = ENTRY_POINTS_NAMESPACE . 'PropertyHoldingController';

    expect(entryPointFindings('PropertyHoldingController.php'))->toBe([
        entryPointPropertyHolding($controller, entryPointService('FeedService'), 'feeds'),
        entryPointPropertyHolding($controller, entryPointModelManager(), 'managers'),
        entryPointPropertyHolding($controller, entryPointService('FeedModelService'), 'modelService'),
        entryPointPropertyHolding($controller, entryPointService('FeedService'), 'shared'),
    ]);
});

test('EntryPointsUseActionsRule reports closure and arrow function parameters typed as a Service or a Model Manager', function (): void {
    $controller = ENTRY_POINTS_NAMESPACE . 'ClosureParametersController';

    expect(entryPointFindings('ClosureParametersController.php'))->toBe([
        entryPointInjection($controller, entryPointService('FeedService'), 'feeds'),
        entryPointInjection($controller, entryPointModelManager(), 'managers'),
    ]);
});

test(
    'EntryPointsUseActionsRule reports route closures and route actions but not the scheduler, with and without Larastan',
    function (string $config): void {
        expect(entryPointFindings('RouteClosures.php', ENTRY_POINTS_FIXTURES, $config))->toEqualCanonicalizing([
            entryPointInjection(ENTRY_POINTS_ROUTE_CLOSURE, entryPointService('FeedService'), 'feeds'),
            entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'create', entryPointService('FeedService')),
            entryPointInjection(ENTRY_POINTS_ROUTE_CLOSURE, entryPointModelManager(), 'managers'),
            entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'store', entryPointModelManager()),
            entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'make', entryPointService('FeedService')),
            entryPointInjection(ENTRY_POINTS_ROUTE_CLOSURE, entryPointService('FeedService'), 'feeds'),
            entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'find', entryPointService('FeedService')),
            entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'make', entryPointService('FeedService')),
            entryPointCall(ENTRY_POINTS_ROUTE_ACTION, 'create', entryPointService('FeedService')),
            entryPointCall(ENTRY_POINTS_ROUTE_ACTION, 'store', entryPointModelManager()),
            entryPointCall(ENTRY_POINTS_ROUTE_ACTION, 'find', entryPointService('FeedService')),
        ]);
    },
)->with([
    'with Larastan' => 'phpstan.test.neon',
    'without Larastan' => 'phpstan.test.no-larastan.neon',
]);

test('EntryPointsUseActionsRule reports the global Route and Artisan aliases in closures with Larastan', function (): void {
    $service = 'the Service Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRuleAliases\AliasFeedService';

    expect(entryPointFindings('AliasRouteClosures.php', ENTRY_POINTS_ALIAS_FIXTURES))->toEqualCanonicalizing([
        entryPointInjection(ENTRY_POINTS_ROUTE_CLOSURE, $service, 'feeds'),
        entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'create', $service),
        entryPointInjection(ENTRY_POINTS_ROUTE_CLOSURE, $service, 'feeds'),
        entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'create', $service),
        entryPointInjection(ENTRY_POINTS_ROUTE_CLOSURE, $service, 'feeds'),
        entryPointCall(ENTRY_POINTS_ROUTE_CLOSURE, 'create', $service),
    ]);
});

test('EntryPointsUseActionsRule ignores an Action in an entry point namespace and a class outside the entry points', function (string $fixture): void {
    expect(entryPointFindings($fixture))->toBe([]);
})->with(['ListenerAction.php', 'CreateFeedAction.php', 'OutsideEntryPoints.php']);

test('EntryPointsUseActionsRule reports every violation with its ignore identifier', function (): void {
    $identifiers = PhpstanFixtureRunner::runIdentifiers(ENTRY_POINTS_FIXTURES);

    expect(array_count_values($identifiers['StoreFeedController.php'] ?? [])[EntryPointsUseActionsRule::IDENTIFIER] ?? 0)->toBe(8)
        ->and(array_count_values($identifiers['ImportFeedsCommand.php'] ?? [])[EntryPointsUseActionsRule::IDENTIFIER] ?? 0)->toBe(4)
        ->and(array_count_values($identifiers['ShowFeedController.php'] ?? [])[EntryPointsUseActionsRule::IDENTIFIER] ?? 0)->toBe(0);
});

test('EntryPointsUseActionsRule treats only controllers and console commands as entry points without configured namespaces', function (): void {
    $errors = PhpstanFixtureRunner::runWithDefaultArguments(ENTRY_POINTS_FIXTURES);

    expect($errors)->toHaveKey('StoreFeedController.php')
        ->and($errors)->toHaveKey('ImportFeedsCommand.php')
        ->and($errors)->not->toHaveKey('FeedCreatedListener.php');
});
