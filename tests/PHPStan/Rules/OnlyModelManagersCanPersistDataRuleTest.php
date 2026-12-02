<?php

declare(strict_types = 1);

use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const ONLY_MODEL_MANAGERS_CAN_PERSIST_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/OnlyModelManagersCanPersistDataRule';

function persistenceMethodMessage(string $method, string $className): string
{
    return sprintf(
        'Eloquent persistence method "%s()" can only be called in classes extending BaseModelManager or BaseModelService. Found in: %s',
        $method,
        'Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule\\' . $className,
    );
}

test('OnlyModelManagersCanPersistDataRule reports persistence methods called on a model or a model class name', function (): void {
    $errors = PhpstanFixtureRunner::run(ONLY_MODEL_MANAGERS_CAN_PERSIST_FIXTURES);

    expect($errors['ControllerWithPersistence.php'] ?? [])->toBe([
        persistenceMethodMessage('save', 'ControllerWithPersistence'),
        persistenceMethodMessage('update', 'ControllerWithPersistence'),
        persistenceMethodMessage('create', 'ControllerWithPersistence'),
    ]);
});

test('OnlyModelManagersCanPersistDataRule reports a static call on a class-string and on a model instance', function (): void {
    $errors = PhpstanFixtureRunner::run(ONLY_MODEL_MANAGERS_CAN_PERSIST_FIXTURES);

    expect($errors['ClassWithExpressionStaticCall.php'] ?? [])->toBe([
        persistenceMethodMessage('create', 'ClassWithExpressionStaticCall'),
        persistenceMethodMessage('create', 'ClassWithExpressionStaticCall'),
    ]);
});

test('OnlyModelManagersCanPersistDataRule allows persistence in a model manager, on a DynamoDB model and on a non-model receiver', function (): void {
    $errors = PhpstanFixtureRunner::run(ONLY_MODEL_MANAGERS_CAN_PERSIST_FIXTURES);

    expect($errors)
        ->not->toHaveKey('ModelManagerWithPersistence.php')
        ->not->toHaveKey('ClassWithAllowedCalls.php')
        ->not->toHaveKey('DraftStore.php');
});
