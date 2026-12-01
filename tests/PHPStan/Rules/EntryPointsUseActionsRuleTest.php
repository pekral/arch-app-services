<?php

declare(strict_types = 1);

use Pekral\Arch\PHPStan\Rules\EntryPointsUseActionsRule;
use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const ENTRY_POINTS_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/EntryPointsUseActionsRule';

const ENTRY_POINTS_NAMESPACE = 'Pekral\Arch\Tests\Fixtures\PHPStan\EntryPointsUseActionsRule\\';

const ENTRY_POINTS_ADVICE = 'Inject an Action and let it reach the Service or Model Manager. A Repository read is allowed.';

function entryPointService(string $class): string
{
    return sprintf('the Service %s%s', ENTRY_POINTS_NAMESPACE, $class);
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
function entryPointFindings(string $fixture): array
{
    return array_values(array_filter(
        PhpstanFixtureRunner::run(ENTRY_POINTS_FIXTURES)[$fixture] ?? [],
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

test('EntryPointsUseActionsRule ignores an Action in an entry point namespace and a class outside the entry points', function (): void {
    $errors = PhpstanFixtureRunner::runIdentifiers(ENTRY_POINTS_FIXTURES);

    expect($errors)->not->toHaveKey('ListenerAction.php')
        ->and($errors)->not->toHaveKey('CreateFeedAction.php')
        ->and($errors)->not->toHaveKey('OutsideEntryPoints.php');
});

test('EntryPointsUseActionsRule reports every violation with its ignore identifier', function (): void {
    $identifiers = PhpstanFixtureRunner::runIdentifiers(ENTRY_POINTS_FIXTURES);

    expect(array_count_values($identifiers['StoreFeedController.php'] ?? [])[EntryPointsUseActionsRule::IDENTIFIER] ?? 0)->toBe(8)
        ->and(array_count_values($identifiers['ImportFeedsCommand.php'] ?? [])[EntryPointsUseActionsRule::IDENTIFIER] ?? 0)->toBe(4)
        ->and($identifiers)->not->toHaveKey('ShowFeedController.php');
});

test('EntryPointsUseActionsRule treats only controllers and console commands as entry points without configured namespaces', function (): void {
    $errors = PhpstanFixtureRunner::runWithDefaultArguments(ENTRY_POINTS_FIXTURES);

    expect($errors)->toHaveKey('StoreFeedController.php')
        ->and($errors)->toHaveKey('ImportFeedsCommand.php')
        ->and($errors)->not->toHaveKey('FeedCreatedListener.php');
});
