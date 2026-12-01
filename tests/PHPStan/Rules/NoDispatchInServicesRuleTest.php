<?php

declare(strict_types = 1);

use Pekral\Arch\PHPStan\Rules\NoDispatchInServicesRule;
use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const NO_DISPATCH_IN_SERVICES_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/NoDispatchInServicesRule';

const NO_DISPATCH_IN_SERVICES_NAMESPACE = 'Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRule\\';

const NO_DISPATCH_IN_SERVICES_ADVICE = 'Move the orchestration into an Action and keep the Service method to one read or one write.';

function noDispatchInServiceMessage(string $service, string $construct): string
{
    return sprintf(
        'Service %s%s must not dispatch a job or event with %s. %s',
        NO_DISPATCH_IN_SERVICES_NAMESPACE,
        $service,
        $construct,
        NO_DISPATCH_IN_SERVICES_ADVICE,
    );
}

function noDispatchInServiceFacade(string $facade, string $method): string
{
    return sprintf('Illuminate\Support\Facades\%s::%s()', $facade, $method);
}

function noDispatchInServiceTarget(string $class, string $method): string
{
    return sprintf('%s%s::%s()', NO_DISPATCH_IN_SERVICES_NAMESPACE, $class, $method);
}

/**
 * @return array<string>
 */
function noDispatchInServiceFindings(string $fixture): array
{
    return array_values(array_filter(
        PhpstanFixtureRunner::run(NO_DISPATCH_IN_SERVICES_FIXTURES)[$fixture] ?? [],
        static fn (string $message): bool => str_ends_with($message, NO_DISPATCH_IN_SERVICES_ADVICE),
    ));
}

test('NoDispatchInServicesRule reports every dispatch construct inside a Service extending BaseModelService', function (): void {
    expect(noDispatchInServiceFindings('DispatchingModelService.php'))->toBe([
        noDispatchInServiceMessage('DispatchingModelService', 'dispatch()'),
        noDispatchInServiceMessage('DispatchingModelService', 'dispatch_sync()'),
        noDispatchInServiceMessage('DispatchingModelService', 'event()'),
        noDispatchInServiceMessage('DispatchingModelService', 'broadcast()'),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceFacade('Bus', 'dispatch')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceFacade('Bus', 'dispatchSync')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceFacade('Event', 'dispatch')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceFacade('Queue', 'push')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceFacade('Queue', 'pushOn')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceTarget('RefreshFeedJob', 'dispatch')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceTarget('RefreshFeedJob', 'dispatchSync')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceTarget('InheritedDispatchableJob', 'dispatch')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceTarget('QueuedWithoutTraitJob', 'dispatchLater')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceTarget('FeedCreated', 'dispatch')),
        noDispatchInServiceMessage('DispatchingModelService', noDispatchInServiceTarget('RefreshFeedJob', 'dispatch')),
        noDispatchInServiceMessage('DispatchingModelService', 'new PendingDispatch'),
    ]);
});

test('NoDispatchInServicesRule checks a class marked with ArchService', function (): void {
    expect(noDispatchInServiceFindings('MarkedDispatchingService.php'))->toBe([
        noDispatchInServiceMessage('MarkedDispatchingService', noDispatchInServiceTarget('RefreshFeedJob', 'dispatch')),
    ]);
});

test('NoDispatchInServicesRule ignores calls that only resemble a dispatch inside a Service', function (): void {
    expect(noDispatchInServiceFindings('CleanModelService.php'))->toBe([]);
});

test('NoDispatchInServicesRule ignores dispatch in an Action, a Job and a class outside the architecture layers', function (): void {
    expect(noDispatchInServiceFindings('OutsideTheServiceLayer.php'))->toBe([]);
});

test('NoDispatchInServicesRule reports every violation with its ignore identifier', function (): void {
    $identifiers = PhpstanFixtureRunner::runIdentifiers(NO_DISPATCH_IN_SERVICES_FIXTURES);

    expect(array_count_values($identifiers['DispatchingModelService.php'] ?? [])[NoDispatchInServicesRule::IDENTIFIER] ?? 0)->toBe(16)
        ->and($identifiers['MarkedDispatchingService.php'] ?? [])->toBe([NoDispatchInServicesRule::IDENTIFIER])
        ->and($identifiers)->not->toHaveKey('OutsideTheServiceLayer.php');
});
