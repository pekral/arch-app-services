<?php

declare(strict_types = 1);

use Pekral\Arch\PHPStan\Rules\NoDispatchInServicesRule;
use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const NO_DISPATCH_IN_SERVICES_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/NoDispatchInServicesRule';

const NO_DISPATCH_IN_SERVICES_ALIAS_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/NoDispatchInServicesRuleAliases';

const NO_DISPATCH_IN_SERVICES_ALIAS_NAMESPACE = 'Pekral\Arch\Tests\Fixtures\PHPStan\NoDispatchInServicesRuleAliases\\';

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

test('NoDispatchInServicesRule reports exactly the dispatching methods of the facades, dispatchers, pending chains and DispatchesJobs', function (): void {
    $facade = noDispatchInServiceFacade(...);
    $constructs = [
        $facade('Bus', 'dispatch'),
        $facade('Bus', 'dispatchSync'),
        $facade('Bus', 'dispatchNow'),
        $facade('Bus', 'dispatchAfterResponse'),
        $facade('Bus', 'dispatchToQueue'),
        $facade('Bus', 'bulk'),
        $facade('Event', 'dispatch'),
        $facade('Event', 'until'),
        $facade('Event', 'flush'),
        $facade('Queue', 'push'),
        $facade('Queue', 'pushOn'),
        $facade('Queue', 'pushRaw'),
        $facade('Queue', 'later'),
        $facade('Queue', 'laterOn'),
        $facade('Queue', 'bulk'),
        $facade('Broadcast', 'event'),
        $facade('Broadcast', 'queue'),
        $facade('Broadcast', 'broadcast'),
        'Illuminate\Contracts\Bus\Dispatcher::dispatch()',
        'Illuminate\Contracts\Bus\Dispatcher::dispatchSync()',
        'Illuminate\Contracts\Events\Dispatcher::dispatch()',
        'Illuminate\Contracts\Events\Dispatcher::until()',
        'Illuminate\Contracts\Events\Dispatcher::flush()',
        'Illuminate\Contracts\Queue\Queue::push()',
        'Illuminate\Contracts\Queue\Queue::laterOn()',
        'Illuminate\Contracts\Queue\Queue::push()',
        'Illuminate\Contracts\Queue\Queue::bulk()',
        'Illuminate\Broadcasting\AnonymousEvent::send()',
        'Illuminate\Broadcasting\AnonymousEvent::sendNow()',
        'Illuminate\Broadcasting\AnonymousEvent::send()',
        'Illuminate\Foundation\Bus\PendingChain::dispatch()',
        'Illuminate\Foundation\Bus\PendingChain::dispatchIf()',
        'Illuminate\Bus\PendingBatch::dispatch()',
        'Illuminate\Bus\PendingBatch::dispatchAfterResponse()',
        'Illuminate\Foundation\Bus\DispatchesJobs::dispatch()',
        'Illuminate\Foundation\Bus\DispatchesJobs::dispatchSync()',
        $facade('Bus', 'dispatch'),
        $facade('Event', 'dispatch'),
        $facade('Queue', 'push'),
        $facade('Broadcast', 'event'),
    ];

    expect(noDispatchInServiceFindings('OrchestratingModelService.php'))->toBe(array_map(
        static fn (string $construct): string => noDispatchInServiceMessage('OrchestratingModelService', $construct),
        $constructs,
    ));
});

test('NoDispatchInServicesRule checks a class marked with ArchService', function (): void {
    expect(noDispatchInServiceFindings('MarkedDispatchingService.php'))->toBe([
        noDispatchInServiceMessage('MarkedDispatchingService', noDispatchInServiceTarget('RefreshFeedJob', 'dispatch')),
    ]);
});

test('NoDispatchInServicesRule ignores fake-inspection and other non-dispatching methods inside a Service', function (): void {
    expect(noDispatchInServiceFindings('CleanModelService.php'))->toBe([]);
});

test('NoDispatchInServicesRule ignores dispatch in an Action, a Job and a class outside the architecture layers', function (): void {
    expect(noDispatchInServiceFindings('OutsideTheServiceLayer.php'))->toBe([]);
});

test('NoDispatchInServicesRule reports every violation with its ignore identifier', function (): void {
    $identifiers = PhpstanFixtureRunner::runIdentifiers(NO_DISPATCH_IN_SERVICES_FIXTURES);

    expect(array_count_values($identifiers['DispatchingModelService.php'] ?? [])[NoDispatchInServicesRule::IDENTIFIER] ?? 0)->toBe(16)
        ->and(array_count_values($identifiers['OrchestratingModelService.php'] ?? [])[NoDispatchInServicesRule::IDENTIFIER] ?? 0)->toBe(40)
        ->and($identifiers['MarkedDispatchingService.php'] ?? [])->toBe([NoDispatchInServicesRule::IDENTIFIER])
        ->and($identifiers)->not->toHaveKey('OutsideTheServiceLayer.php');
});

test('NoDispatchInServicesRule reports the global facade aliases in a Service with and without Larastan', function (string $config): void {
    $errors = PhpstanFixtureRunner::run(NO_DISPATCH_IN_SERVICES_ALIAS_FIXTURES, $config);

    expect(array_values(array_filter(
        $errors['AliasDispatchingService.php'] ?? [],
        static fn (string $message): bool => str_ends_with($message, NO_DISPATCH_IN_SERVICES_ADVICE),
    )))->toBe(array_map(
        static fn (string $construct): string => sprintf(
            'Service %sAliasDispatchingService must not dispatch a job or event with %s. %s',
            NO_DISPATCH_IN_SERVICES_ALIAS_NAMESPACE,
            $construct,
            NO_DISPATCH_IN_SERVICES_ADVICE,
        ),
        [
            noDispatchInServiceFacade('Bus', 'dispatch'),
            noDispatchInServiceFacade('Event', 'dispatch'),
            noDispatchInServiceFacade('Event', 'until'),
            noDispatchInServiceFacade('Event', 'flush'),
            noDispatchInServiceFacade('Queue', 'push'),
            noDispatchInServiceFacade('Broadcast', 'event'),
        ],
    ));
})->with([
    'with Larastan' => 'phpstan.test.neon',
    'without Larastan' => 'phpstan.test.no-larastan.neon',
]);
