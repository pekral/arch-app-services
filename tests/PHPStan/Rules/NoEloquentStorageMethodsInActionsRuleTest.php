<?php

declare(strict_types = 1);

use Pekral\Arch\PHPStan\Rules\NoEloquentStorageMethodsInActionsRule;
use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const NO_ELOQUENT_STORAGE_METHODS_IN_ACTIONS_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/NoEloquentStorageMethodsInActionsRule';

function eloquentStorageMessage(string $method): string
{
    return sprintf('Eloquent storage method "%s()" cannot be called directly in Action classes. Use ModelManager instead.', $method);
}

/**
 * @param array<string> $messages
 * @return array<int, string>
 */
function eloquentStorageErrors(array $messages): array
{
    return array_values(array_filter(
        $messages,
        static fn (string $message): bool => str_starts_with($message, 'Eloquent storage method'),
    ));
}

test('NoEloquentStorageMethodsInActionsRule reports a static storage call on a class name, a class-string and an instance', function (): void {
    $errors = PhpstanFixtureRunner::run(NO_ELOQUENT_STORAGE_METHODS_IN_ACTIONS_FIXTURES);

    expect(eloquentStorageErrors($errors['ActionWithStaticStorageCalls.php'] ?? []))->toBe([
        eloquentStorageMessage('create'),
        eloquentStorageMessage('updateOrCreate'),
        eloquentStorageMessage('firstOrNew'),
    ]);
});

test('NoEloquentStorageMethodsInActionsRule reports destroy, forceDestroy, restore, truncate and forceCreate in an Action', function (): void {
    $errors = PhpstanFixtureRunner::run(NO_ELOQUENT_STORAGE_METHODS_IN_ACTIONS_FIXTURES);

    expect(eloquentStorageErrors($errors['ActionWithDestructiveStorageCalls.php'] ?? []))->toBe([
        eloquentStorageMessage('destroy'),
        eloquentStorageMessage('forceDestroy'),
        eloquentStorageMessage('restore'),
        eloquentStorageMessage('truncate'),
        eloquentStorageMessage('forceCreate'),
        eloquentStorageMessage('forceCreate'),
        eloquentStorageMessage('forceCreate'),
    ]);
});

test('NoEloquentStorageMethodsInActionsRule reports every error under its identifier', function (): void {
    $identifiers = PhpstanFixtureRunner::runIdentifiers(NO_ELOQUENT_STORAGE_METHODS_IN_ACTIONS_FIXTURES);

    $ruleIdentifiers = array_values(array_filter(
        $identifiers['ActionWithStaticStorageCalls.php'] ?? [],
        static fn (string $identifier): bool => $identifier === NoEloquentStorageMethodsInActionsRule::IDENTIFIER,
    ));

    expect(NoEloquentStorageMethodsInActionsRule::IDENTIFIER)->toBe('arch.noEloquentStorageInAction')
        ->and($ruleIdentifiers)->toHaveCount(3);
});

test('NoEloquentStorageMethodsInActionsRule keeps reporting storage calls on a model instance in an Action', function (): void {
    $errors = PhpstanFixtureRunner::run(NO_ELOQUENT_STORAGE_METHODS_IN_ACTIONS_FIXTURES);

    expect(eloquentStorageErrors($errors['ActionWithInstanceStorageCalls.php'] ?? []))->toBe([
        eloquentStorageMessage('save'),
        eloquentStorageMessage('delete'),
    ]);
});

test('NoEloquentStorageMethodsInActionsRule allows other static calls and a non-model receiver in an Action', function (): void {
    $errors = PhpstanFixtureRunner::run(NO_ELOQUENT_STORAGE_METHODS_IN_ACTIONS_FIXTURES);

    expect(eloquentStorageErrors($errors['ActionWithAllowedStaticCalls.php'] ?? []))->toBeEmpty();
});

test('NoEloquentStorageMethodsInActionsRule does not report storage calls outside an Action', function (): void {
    $errors = PhpstanFixtureRunner::run(NO_ELOQUENT_STORAGE_METHODS_IN_ACTIONS_FIXTURES);

    expect(eloquentStorageErrors($errors['ClassWithStaticStorageCalls.php'] ?? []))->toBeEmpty();
});
