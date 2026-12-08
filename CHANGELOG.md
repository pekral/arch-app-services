# Changelog

All notable changes to `arch-app-services` will be documented in this file.

## [Unreleased]

- 🗑️ **Removed**: `EntryPointsUseActionsRule` (`arch.entryPointUsesAction`) with its `EntryPointViolations` support class, tests, fixtures, registrations and documentation. An entry point that depends on a Service or a Model Manager is no longer reported, and the `entryPointNamespaces` argument no longer exists. A project that registered the rule or ignores its identifier in its own PHPStan configuration must remove those entries. `ArchitectureLayerMatcher::isServiceType()` and `isModelManagerType()`, which only this rule used, are removed
- 🗑️ **Removed**: `ActionInvokeArgumentsRule`, its tests and fixtures, its registration in `phpstan.neon` and its documentation. Invoking an `ArchAction` with arguments (`$action($data)`) is no longer reported. A project that registered the rule in its own PHPStan configuration must remove that entry
- 🐛 **Fixed**: `NoEloquentStorageMethodsInActionsRule` now also reports a static storage call in an Action: on a class name (`User::create()`), on a `class-string` of a model (`$modelClass::create()`) and on a model instance (`$user::create()`), resolved through `CallReceiverResolver`. The rule also reports `forceCreate`, `destroy`, `forceDestroy`, `restore` and `truncate`, for static and for instance calls, next to the methods it reported before (`save`, `create`, `update`, `delete`, `forceDelete`, `insert`, `insertOrIgnore`, `upsert`, `updateOrCreate`, `updateOrInsert`, `firstOrCreate`, `firstOrNew`). Every error carries the identifier `arch.noEloquentStorageInAction`, so a project can silence one Action with PHPStan's `ignoreErrors`. DynamoDB models are reported like any other model. The rule reports more than before, so an existing project can see new errors in its Actions; where `OnlyModelManagersCanPersistDataRule` also reports the call, both rules report the same line. The same calls outside an Action and non-model receivers are still not reported (#189)
- 🔧 **Changed**: `CallReceiverResolver::callerType()` accepts only a method call or a static call and always returns a `Type`; the unreachable `null` branch and the `null` checks of the caller type in `WhereRawBindingsRule`, `OnlyModelManagersCanPersistDataRule`, `NoDirectDatabaseQueriesInActionsRule` and `OnlyRepositoriesCanQueryDataRule` are removed. The reported errors are unchanged (#190)
- 🐛 **Fixed**: `OnlyModelManagersCanPersistDataRule`, `NoDirectDatabaseQueriesInActionsRule`, `OnlyRepositoriesCanQueryDataRule` and `WhereRawBindingsRule` now resolve the receiver of a static call on an expression through `CallReceiverResolver::staticCallReceiver()`, the way they resolve a named class. `$modelClass::create()` on a `class-string` of a model and `$user::create()` on a model instance are reported like `User::create()`; the same holds for the query and `whereRaw()` forms. The rules report more than before, so an existing project can see new errors where it called a model through an expression. DynamoDB models, non-model receivers, allowed calls and classes outside the rules' scope are still not reported (#187)
- 🔧 **Changed**: `WhereRawBindingsRule`, `OnlyModelManagersCanPersistDataRule`, `NoDirectDatabaseQueriesInActionsRule` and `OnlyRepositoriesCanQueryDataRule` share one `CallReceiverResolver::callerType()` instead of four identical private `getCallerType()` copies; the reported errors are unchanged (#183)
- 🔧 **Changed**: `composer test:coverage` and the Checkers workflow measure coverage with TurboCov 0.1.2 in its PCOV compatibility mode instead of PCOV. `composer coverage:install` builds the pinned release from its SHA-256 verified source archive, `scripts/run-with-turbocov.php` runs the suite with a private ini and stops when TurboCov is missing, is not the loaded engine or collects no data. The Clover and HTML outputs, the `src` filter and the 100% threshold are unchanged (#171)
- ✨ **Added**: `EntryPointsUseActionsRule` (`arch.entryPointUsesAction`) reports an entry point that depends on a Service or a Model Manager: a constructor, method, closure or arrow function parameter typed as one, a property typed as one, a method call, a static call (also on an expression receiver) or a dynamic-name call on one, a first-class callable (`$feeds->create(...)`), an array callable (`[$feeds, 'create']`, exactly two elements without keys) and a route action given as such an array (`Route::get('/feeds', [FeedService::class, 'create'])`). Entry points are classes extending `Illuminate\Routing\Controller` or `Illuminate\Console\Command`, every class in `App\Http\Controllers\` without configuration, closures and arrow functions passed to `Route`, `Router`, `RouteRegistrar` (also `Route::bind()`) or `Artisan::command()`, and the classes in the namespaces listed in the optional `entryPointNamespaces` argument; jobs, listeners and Livewire components are entry points only through that argument. A Repository is allowed and a Service is reported even for a read; an Action, Service, Repository or Model Manager is never an entry point. The scheduler is not an entry point. `ArchitectureLayerMatcher` gains `isServiceType()` and `isModelManagerType()`, which also accept an interface, and `CallReceiverResolver` is shared with `NoDispatchInServicesRule` (#175)
- ✨ **Added**: `NoDispatchInServicesRule` (`arch.noDispatchInService`) reports a job or event dispatch inside a Service (a class extending `BaseModelService` or implementing `ArchService`): the helpers `dispatch()`, `dispatch_sync()`, `event()`, `broadcast()`; the exact dispatching methods of the `Bus` (`dispatch`, `dispatchSync`, `dispatchNow`, `dispatchAfterResponse`, `dispatchToQueue`, `bulk`), `Event` (`dispatch`, `until`, `flush`), `Queue` (`push`, `pushOn`, `pushRaw`, `later`, `laterOn`, `bulk`) and `Broadcast` (`event`, `queue`, `broadcast`) facades, also through the global aliases, and of an injected `Illuminate\Contracts\Bus\Dispatcher` / `Illuminate\Contracts\Events\Dispatcher`; the same `Queue` methods on a receiver typed `Illuminate\Contracts\Queue\Queue` (an injected queue or `Queue::connection(...)`); `send` / `sendNow` on an anonymous broadcast (`Broadcast::on()`, `private()`, `presence()`); `dispatch*` on `Bus::chain()` and `Bus::batch()`; `dispatch` / `dispatchSync` of `DispatchesJobs`; a static `dispatch*()` call on a `ShouldQueue` or `Dispatchable` class; and `new PendingDispatch`. Fake-inspection methods are not reported, and neither are the same constructs in an Action, a Job or a class outside the architecture layers (#174)
- ✨ **Added**: `DataBuilderReturnDtoRule` (`arch.dataBuilderReturnDto`) reports a public method of a Data Builder (a class implementing `ArchDataBuilder`) that returns an array; a method that returns a `Spatie\LaravelData\Data` DTO, and a class without the marker, are not reported. The `build()` method that the `DataBuilder` trait supplies is not reported (#176)
- ✨ **Added**: `DataBuilder::buildDto(mixed $data, string $dtoClass, array $pipelines = []): Data` runs the pipes like `build()` and returns the result as a DTO; `build()` is unchanged and the pipes keep working on arrays (#176)
- ✨ **Added**: `NoDataBuildersInArchitectureLayersRule` (`arch.noDataBuilderInLayer`) reports a Model Manager, Service or Repository (base class or `ArchModelManager` / `ArchService` / `ArchRepository` marker) that injects, receives or instantiates an `ArchDataBuilder` class, in the class itself or in a method of a trait it uses (checked by the companion `NoDataBuildersInTraitMethodsRule`, which must be registered together with it), or uses the `DataBuilder` trait; Actions are not reported and a class is a Data Builder only when it implements `ArchDataBuilder` (#179)
- ✨ **Added**: empty marker interfaces `ArchDataBuilder`, `ArchDataValidator`, `ArchModelManager`, `ArchRepository`, `ArchResult` and `ArchService`, in the style of `ArchAction`; the architecture-layer rules recognise a class marked with `ArchService`, `ArchRepository` or `ArchModelManager`, and the Data Validator rules recognise a class marked with `ArchDataValidator` whatever its name (#173)

## [0.5.3] - 2026-11-21

- ✨ **Added**: package PHPStan now registers `NoSimpleLogicActionsRule`; simple one-call examples were removed so `composer analyse` passes without `ignoreErrors` (#156)
- 🔧 **Changed**: Composer dependencies were updated and bumped (#156)
- ✨ **Added**: `NoSimpleLogicActionsRule` (`arch.simpleLogicAction`) reports an Action whose methods hold no branching, no transaction, no validation or authorization and at most one collaborator, so simple logic stays inline at its call site; `actionNamespaces` widens the Action detection (#150)
- **Changed:** `baopham/dynamodb` is now an optional integration instead of a required runtime dependency. Applications using the DynamoDB Repositories and Model Managers must explicitly install `baopham/dynamodb:^7.1`. The driver remains a development dependency for integration tests; the DynamoDB API is unchanged.
- **Removed:** the `action_logging` config block (`ARCH_ACTION_LOG_CHANNEL`, `ARCH_ACTION_LOGGING_ENABLED`). Nothing in the package read it, so enabling it never logged anything; a published `config/arch.php` that still carries the block is harmless (#160)

## [0.5.2] - 2026-11-11

- ✨ **Added**: `ActionClassModifiersRule` requires Actions to be `final readonly` (#132)
- ✨ **Added**: `ImmutableDependenciesRule` requires constructor-injected dependencies to be immutable (#133)
- ✨ **Added**: `NoMutableStaticStateRule` forbids mutable static state in architecture layers (#134)
- ✨ **Added**: `NoPublicMutablePropertiesRule` forbids public mutable properties in architecture layers (#135)
- ✨ **Added**: `NoManualArchitectureServiceInstantiationRule` forbids manual `new` of architecture services (#136)
- ✨ **Added**: `DataValidatorReturnTypeRule` (`arch.dataValidatorReturnType`) restricts public Data Validator methods to the `bool` or `void` return type; Data Validator detection is shared with `NoHttpExceptionsInDataValidatorsRule` (#138)
- ✨ **Added**: `JobRoutingOutsideJobRule` (`arch.jobRoutingOutsideJob`) requires a queued job to configure its own queue routing; `onConnection` / `onQueue` / `onGroup` (configurable via `routingMethods`) on a `PendingDispatch` or on a job instance outside the job class are reported (#140)
- 🔧 **Changed**: update Composer dependencies (#137)
- 🔧 **Changed**: the DynamoDB Docker container is renamed to avoid name collisions with other projects
- 🔧 **Changed**: `composer test:coverage` runs Pest in parallel (#142)

## [0.5.1] - 2026-10-20

- ⚠️ **Breaking**: `NoHttpExceptionsInActionsAndDataValidatorsRule` is removed. Register `NoHttpExceptionsInActionsRule` and `NoHttpExceptionsInDataValidatorsRule` instead; the identifiers `arch.noHttpExceptionInAction` and `arch.noHttpExceptionInDataValidator` are unchanged, so existing `ignoreErrors` entries keep working (PR #130)
- ✨ **Added**: `NoHttpExceptionsInDataValidatorsRule` accepts an optional `dataValidatorNamespaces` argument that limits the rule to the listed namespace prefixes (PR #130)
- 🔧 **Changed**: a class that is both an Action and a Data Validator now gets one error from each rule (PR #130)
- 📝 **Changed**: README documents transactions, the Result pattern, the new PHPStan rules and `__invoke()` arguments

## [Unreleased] - 2026-02-14 (PR #67)


- ⚠️ **Breaking**: `ArchAction` implementations use `__invoke()` only (no `execute()`); PHPStan `ActionInvokeMethodRule` replaces `ActionExecuteMethodRule`
- 🔧 **Changed**: update
- 🔧 **Changed**: update dependencies

## [Unreleased] - 2026-01-25


- 🔧 **Changed**: update dependencies
- 🔧 **Changed**: fix composer content
- 📝 **Changed**: fixed #7 - artisan commands

## [Unreleased] - 2026-01-11 (PR #66)


- 🔧 **Changed**: fix composer content
- 📝 **Changed**: fixed #7 - artisan commands

## [Unreleased] - 2026-01-11 (PR #64)


- 📝 **Changed**: fixed #53 - dto

## [Unreleased] - 2026-01-11 (PR #61)


- 📝 **Changed**: fixed #59 - new phpstan rule or model naming conventions
- ♻️ **Refactored**: DataBuilder::class and ignore DynamoDB instance in git
- 📝 **Changed**: tests: fix tests
- 🔧 **Changed**: composer update dependencies
- 🔧 **Changed**: composer update dependencies
- 🔧 **Changed**: CLAUDE.md file added
- 🔧 **Changed**: update cursor rules
- 🐛 **Fixed**: fix coerrect namespace for BuilderPipe::class
- 📝 **Changed**: chore - composer update dependencies
- 📝 **Changed**: WIP feat - apply dynamodb use cases

## [Unreleased] - 2026-01-10


- ♻️ **Refactored**: DataBuilder::class and ignore DynamoDB instance in git
- 📝 **Changed**: tests: fix tests
- 🔧 **Changed**: composer update dependencies
- 🔧 **Changed**: composer update dependencies
- 🔧 **Changed**: CLAUDE.md file added
- 🔧 **Changed**: update cursor rules
- 🐛 **Fixed**: fix coerrect namespace for BuilderPipe::class
- 📝 **Changed**: chore - composer update dependencies
- 📝 **Changed**: WIP feat - apply dynamodb use cases
- 📝 **Changed**: fix - docker restart
- ✨ **Added**: DynamoDb example with UserDynamoModel::class
- 📝 **Changed**: fix - dynamodb migrations

## [Unreleased] - 2025-11-23 (PR #58)


- 📝 **Changed**: fix - docker restart
- ✨ **Added**: DynamoDb example with UserDynamoModel::class
- 📝 **Changed**: fix - dynamodb migrations

## [Unreleased] - 2025-11-23 (PR #57)


- 🔧 **Changed**: prepare db dynamodb migrations
- 📝 **Changed**: refactor - small app cleanup
- 🔧 **Changed**: composer update dependencies
- 🔧 **Changed**: composer update dependencies

## [Unreleased] - 2025-11-22


- 📝 **Changed**: refactor - small app cleanup
- 🔧 **Changed**: composer update dependencies
- 🔧 **Changed**: composer update dependencies
- 🔧 **Changed**: init docker for dynamodb

## [Unreleased] - 2025-11-22 (PR #54)


- 🔧 **Changed**: init docker for dynamodb

## [Unreleased] - 2025-11-22 (PR #47)


- 📝 **Changed**: fix - phpstan errors

## [Unreleased] - 2025-11-21 (PR #46)


- 📝 **Changed**: refactoring - cleanup

## [Unreleased] - 2025-11-21 (PR #45)


- 📝 **Changed**: fix - example models

## [Unreleased] - 2025-11-21 (PR #44)


- 📝 **Changed**: refactor - interface for model managers
- 📝 **Changed**: refactoring - create repository interface

## [Unreleased] - 2025-11-21 (PR #43)


- 🐛 **Fixed**: phpstan ServiceNamingConventionRule fixed

## [Unreleased] - 2025-11-21 (PR #42)


- 📝 **Changed**: ActionExecuteMethodRule::class
- 🔧 **Changed**: composer update dependencies

## [Unreleased] - 2025-11-21


- 🔧 **Changed**: composer update dependencies
- 📝 **Changed**: resolve #31 feat: new phpstan rule

## [Unreleased] - 2025-11-13 (PR #38)


- 📝 **Changed**: resolve #31 feat: new phpstan rule

## [Unreleased] - 2025-11-13 (PR #37)


- 📝 **Changed**: resolve #32 feat: batch delete by params

## [Unreleased] - 2025-11-13 (PR #35)


- 🔧 **Changed**: new NoLaravelHelpersForActionsRule for PHPStan

## [Unreleased] - 2025-11-13 (PR #36)


- 📝 **Changed**: resolve #33 feat: ModelManager::class support direct remove model  # Please enter the commit message for your changes. Lines starting
- 🐛 **Fixed**: remove bad command
- 🔧 **Changed**: composer update dependencies
- 📚 **Documentation**: refresh docs

## [Unreleased] - 2025-11-13


- 🐛 **Fixed**: remove bad command
- 🔧 **Changed**: composer update dependencies
- 📚 **Documentation**: refresh docs
- 🐛 **Fixed**: more tests
- 🐛 **Fixed**: phpstan ignore treatPhpDocTypesAsCertain
- 🐛 **Fixed**: phpstan erros fix
- 🐛 **Fixed**: modify phpstan rules
- 🐛 **Fixed**: phpstan errors in test has gone away
- ✨ **Added**: beta of PHPStan rules for check arch
- 🐛 **Fixed**: test in PEST style now

## [Unreleased] - 2025-11-12


- 📚 **Documentation**: refresh docs
- 🐛 **Fixed**: more tests
- 🐛 **Fixed**: phpstan ignore treatPhpDocTypesAsCertain
- 🐛 **Fixed**: phpstan erros fix
- 🐛 **Fixed**: modify phpstan rules
- 🐛 **Fixed**: phpstan errors in test has gone away
- ✨ **Added**: beta of PHPStan rules for check arch
- 🐛 **Fixed**: test in PEST style now

## [Unreleased] - 2025-11-12 (PR #29)


- 🐛 **Fixed**: more tests
- 🐛 **Fixed**: phpstan ignore treatPhpDocTypesAsCertain
- 🐛 **Fixed**: phpstan erros fix
- 🐛 **Fixed**: modify phpstan rules
- 🐛 **Fixed**: phpstan errors in test has gone away
- ✨ **Added**: beta of PHPStan rules for check arch
- 🐛 **Fixed**: test in PEST style now

## [Unreleased] - 2025-11-12


- 🐛 **Fixed**: test in PEST style now
- 📝 **Changed**: resolve #18 feat: package check commands
- 🐛 **Fixed**: running pest coverage
- ✨ **Added**: Custom PHPStan rules for enforcing architectural patterns
  - NoEloquentStorageMethodsInActionsRule: Prevents direct Eloquent storage method calls in Actions
  - NoDirectDatabaseQueriesInActionsRule: Prevents direct database queries in Actions
  - OnlyModelManagersCanPersistDataRule: Ensures data persistence only in ModelManager or ModelService classes
- 📝 **Added**: PHPStan rules documentation in docs/phpstan-rules.md
- 🔧 **Changed**: OnlyModelManagersCanPersistDataRule now allows persistence methods in BaseModelService classes

## [Unreleased] - 2025-11-12 (PR #28)


- 📝 **Changed**: resolve #18 feat: package check commands
- 🐛 **Fixed**: running pest coverage

## [Unreleased] - 2025-11-12


- 🐛 **Fixed**: running pest coverage
- 📝 **Changed**: solve #25 feat: BaseModelService::getOrCreate method

## [Unreleased] - 2025-11-12 (PR #26)


- 📝 **Changed**: solve #25 feat: BaseModelService::getOrCreate method

## [Unreleased] - 2025-11-12 (PR #27)


- 📝 **Changed**: resolve #23 feat: cache repository support driver now

## [Unreleased] - 2025-11-12 (PR #20)


- ✨ **Added**: support mass update from iksaku/laravel-mass-update package

## [Unreleased] - 2025-11-11 (PR #19)


- ♻️ **Refactored**: use PEST instead of PHPUnit
- 🔧 **Changed**: composer update dependencies

## [Unreleased] - 2025-11-11


- 🔧 **Changed**: composer update dependencies
- 📝 **Changed**: resolve #11 feat: UpdateOrCreate method in service model created

## [Unreleased] - 2025-11-02 (PR #16)


- 📝 **Changed**: resolve #11 feat: UpdateOrCreate method in service model created

## [Unreleased] - 2025-11-02 (PR #14)


- 📝 **Changed**: solve #10 feat: update model via model manager now

## [Unreleased] - 2025-11-02 (PR #13)


- ✨ **Added**: create new model instace have public visilibility now

## [Unreleased] - 2025-11-02 (PR #12)


- 🔧 **Changed**: composer update dependecnies
- 🔧 **Changed**: composer update via github action now
- 🔧 **Changed**: update dependencies
- ✨ **Added**: model manager support insert or ignore action

## [Unreleased] - 2025-10-26


- 🔧 **Changed**: update dependencies
- ✨ **Added**: model manager support insert or ignore action
- 📝 **Changed**: resolved #5 feat: apply cache layer for repository

## [Unreleased] - 2025-10-19


- ✨ **Added**: model manager support insert or ignore action
- 📝 **Changed**: resolved #5 feat: apply cache layer for repository

## [Unreleased] - 2025-10-19 (PR #9)


- 📝 **Changed**: resolved #5 feat: apply cache layer for repository

## [Unreleased] - 2025-10-19 (PR #8)


- 🐛 **Fixed**: phpcs errors
- ✨ **Added**: action have logging support now
- 🐛 **Fixed**: change abstracts methods visibility
- 🔧 **Changed**: composer update dependencies
- ✨ **Added**: repositories support query as fluent interface
- 📚 **Documentation**: update docs
- ✨ **Added**: builder support specific pipelines
- ✨ **Added**: support simple validation
- 📝 **Changed**: chore - update dependencies
- 🔧 **Changed**: more todos
- ♻️ **Refactored**: cleanup old comments
- 🔧 **Changed**: refresh todo list
- 🔧 **Changed**: update readme.md
- 📝 **Changed**: tests: more tests
- 📝 **Changed**: tests: more tests
- 📝 **Changed**: tests: import users have tests now
- 🔧 **Changed**: cleanup dead codey
- 📝 **Changed**: tests: count by params for users have tests now
- 📝 **Changed**: tests: test for paginated users
- 📝 **Changed**: tests: get one uder by paramas test
- 📝 **Changed**: tests: tests for filter user by params
- ✅ **Tests**: Delte user via action now
- ✅ **Tests**: user can update only name via ation now
- ♻️ **Refactored**: verify user model via action now
- 📚 **Documentation**: refresh docs for DataBuilde::class
- ♻️ **Refactored**: renamed parameter for finally closure in DataBuildeR::class
- ✨ **Added**: DataBuilder::class support finally closure
- ♻️ **Refactored**: simplify action executes
- 🔧 **Changed**: composer update dependencies

## [Unreleased] - 2025-10-19


- 🐛 **Fixed**: change abstracts methods visibility
- 🔧 **Changed**: composer update dependencies
- ✨ **Added**: repositories support query as fluent interface
- 📚 **Documentation**: update docs
- ✨ **Added**: builder support specific pipelines
- ✨ **Added**: support simple validation
- 📝 **Changed**: chore - update dependencies
- 🔧 **Changed**: more todos
- ♻️ **Refactored**: cleanup old comments
- 🔧 **Changed**: refresh todo list
- 🔧 **Changed**: update readme.md
- 📝 **Changed**: tests: more tests
- 📝 **Changed**: tests: more tests
- 📝 **Changed**: tests: import users have tests now
- 🔧 **Changed**: cleanup dead codey
- 📝 **Changed**: tests: count by params for users have tests now
- 📝 **Changed**: tests: test for paginated users
- 📝 **Changed**: tests: get one uder by paramas test
- 📝 **Changed**: tests: tests for filter user by params
- ✅ **Tests**: Delte user via action now
- ✅ **Tests**: user can update only name via ation now
- ♻️ **Refactored**: verify user model via action now
- 📚 **Documentation**: refresh docs for DataBuilde::class
- ♻️ **Refactored**: renamed parameter for finally closure in DataBuildeR::class
- ✨ **Added**: DataBuilder::class support finally closure
- ♻️ **Refactored**: simplify action executes
- 🔧 **Changed**: composer update dependencies
- ✨ **Added**: Update user action
- ✨ **Added**: create new with with notification now
- 🔧 **Changed**: composer update dependencies
- 📝 **Changed**: feature(builder) - build data via builder now in execute action

## [Unreleased] - 2025-10-03


- 📚 **Documentation**: refresh docs for DataBuilde::class
- ♻️ **Refactored**: renamed parameter for finally closure in DataBuildeR::class
- ✨ **Added**: DataBuilder::class support finally closure
- ♻️ **Refactored**: simplify action executes
- 🔧 **Changed**: composer update dependencies
- ✨ **Added**: Update user action
- ✨ **Added**: create new with with notification now
- 🔧 **Changed**: composer update dependencies
- 📝 **Changed**: feature(builder) - build data via builder now in execute action

## [Unreleased] - 2025-10-01 (PR #3)


- ✨ **Added**: Update user action
- ✨ **Added**: create new with with notification now
- 🔧 **Changed**: composer update dependencies
- 📝 **Changed**: feature(builder) - build data via builder now in execute action

## [Unreleased] - 2025-09-24 (PR #2)


- 📝 **Changed**: feature(data builders) - init basic data builders
- 📝 **Changed**: tests(user) - more tests in examples folder
- 📝 **Changed**: chore(composer) - update dependencies
- 📝 **Changed**: feat(repository) - more options

## [Unreleased] - 2025-09-19 (PR #1)


- 📝 **Changed**: 

## [Unreleased] - 2025-09-19


- 📝 **Changed**: App - init
- 📝 **Changed**: Initial commit

## 1.0.0 - 2025-09-18

### Added
- Initial release
- Abstract Facade pattern implementation
- Repository pattern with MySQL support
- Model Manager with CRUD operations
- Laravel 12 compatibility
- Comprehensive type annotations
- Pest testing framework integration
- PHPStan level max analysis
- Service provider auto-discovery
- Configuration publishing
