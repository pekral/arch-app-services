# PHPStan Architecture Rules

This project includes custom PHPStan rules to enforce architectural patterns and best practices.

## Rule summary

The package ships **30 rules** in the `Pekral\Arch\PHPStan\Rules` namespace. Register the rules you want in your PHPStan configuration; installation alone does not enable them. See [Configuration](#configuration).

Each example below is a shortened fragment that the rule **reports**, in the context described by its TL;DR. Rule names link to their implementation.

### Actions

#### [ActionsMustImplementArchActionRule](../phpstan/Rules/ActionsMustImplementArchActionRule.php)

**TL;DR:** Classes in configured Action namespaces must implement `ArchAction`. Without configured namespaces, this rule reports nothing.

**Example reported:** In a configured `App\Actions\` namespace.

```php
class CreateUser {}
```

#### [ActionClassModifiersRule](../phpstan/Rules/ActionClassModifiersRule.php)

**TL;DR:** Concrete, named `ArchAction` classes must be `final readonly`.

**Example reported:** Without `readonly`.

```php
final class CreateUser implements ArchAction
```

#### [ActionInvokeMethodRule](../phpstan/Rules/ActionInvokeMethodRule.php)

**TL;DR:** An `ArchAction` must declare only one public method besides its constructor: `__invoke()` with an explicit return type.

**Example reported:** Instead of `__invoke()`.

```php
public function execute(): void
```

#### [ActionInvokeArgumentsRule](../phpstan/Rules/ActionInvokeArgumentsRule.php)

**TL;DR:** Invoke an `ArchAction` without arguments; supply inputs through its constructor.

**Example reported:**

```php
$action($data)
```

**Preferred form:**

```php
$action()
```

#### [ActionReturnDtoRule](../phpstan/Rules/ActionReturnDtoRule.php)

**TL;DR:** An `ArchAction::__invoke()` must not declare an array return type; use a Spatie Data DTO for structured output. Other non-array results, including `void`, remain allowed.

**Example reported:**

```php
public function __invoke(): array
```

#### [NoHttpResponseInActionsRule](../phpstan/Rules/NoHttpResponseInActionsRule.php)

**TL;DR:** Actions return data; controllers build HTTP responses. Checks declared types and returned expressions, including responses hidden behind `mixed`.

**Example reported:** Inside an Action.

```php
return response()->json($data);
```

#### [NoHttpExceptionsInActionsRule](../phpstan/Rules/NoHttpExceptionsInActionsRule.php)

**TL;DR:** Actions must not produce HTTP exceptions or call `abort*()`; throw domain exceptions for the entry point to translate.

**Example reported:** Inside an Action.

```php
abort(404);
```

#### [NoLaravelHelpersForActionsRule](../phpstan/Rules/NoLaravelHelpersForActionsRule.php)

**TL;DR:** Inside an Action, inject other Actions through the constructor instead of resolving them with `app()`, `resolve()` or `make()`.

**Example reported:** Inside another Action.

```php
app(CreateUser::class)
```

#### [NoEloquentStorageMethodsInActionsRule](../phpstan/Rules/NoEloquentStorageMethodsInActionsRule.php)

**TL;DR:** An Action must delegate Eloquent model writes to a Model Manager rather than call storage methods directly. Error identifier: `arch.noEloquentStorageInAction`.

**Example reported:** Inside an Action.

```php
$user->save();
User::create($attributes);
$modelClass::create($attributes);
$user::create($attributes);
```

#### [NoDirectDatabaseQueriesInActionsRule](../phpstan/Rules/NoDirectDatabaseQueriesInActionsRule.php)

**TL;DR:** Keep filtering, query-builder operations and builder scopes out of Actions. Unfiltered retrieval alone is allowed by this rule.

**Example reported:** Inside an Action.

```php
User::query()->where('name', 'test')->get();
```

#### [NoSimpleLogicActionsRule](../phpstan/Rules/NoSimpleLogicActionsRule.php)

**TL;DR:** An Action whose methods hold no branching, no transaction, no validation or authorization and at most one collaborator is reported; keep that logic inline at its call site.

**Example reported:** A whole Action.

```php
public function __invoke(): void
{
    $this->accountRepository->lazyAllAccounts()->each(static fn (User $account) => dispatch(new DeleteExpiredCoupons($account->name)));
}
```

`ActionInvokeArgumentsRule` is stricter than the runtime API: enabling it requires adapting argument-based Actions such as the `UpdateUserName` example in the [README](../README.md#quick-start) to constructor-supplied inputs.

### Services

#### [NoDispatchInServicesRule](../phpstan/Rules/NoDispatchInServicesRule.php)

**TL;DR:** A Service (extends `BaseModelService` or implements `ArchService`) must not dispatch a job or an event; the orchestration of side effects belongs to an Action. Error identifier: `arch.noDispatchInService`.

**Example reported:** In a Service.

```php
dispatch(new RefreshRssFeed($feed->uid));
```

### Entry points

#### [EntryPointsUseActionsRule](../phpstan/Rules/EntryPointsUseActionsRule.php)

**TL;DR:** A controller, a console command, a route or Artisan command closure or a class in a configured namespace must not depend on a Service or a Model Manager; it calls an Action. A Repository read is allowed. Error identifier: `arch.entryPointUsesAction`.

**Example reported:** In a controller.

```php
$this->feeds->create($data);
```

### Data access

#### [OnlyRepositoriesCanQueryDataRule](../phpstan/Rules/OnlyRepositoriesCanQueryDataRule.php)

**TL;DR:** Block listed Eloquent read/query methods inside Actions, including unfiltered retrieval. DynamoDB models are exempt.

**Example reported:** Inside an Action.

```php
User::all();
```

#### [OnlyModelManagersCanPersistDataRule](../phpstan/Rules/OnlyModelManagersCanPersistDataRule.php)

**TL;DR:** SQL model persistence belongs in classes extending the SQL `BaseModelManager` or `BaseModelService`. DynamoDB models are exempt.

**Example reported:** Inside a controller.

```php
$user->save();
```

#### [WhereRawBindingsRule](../phpstan/Rules/WhereRawBindingsRule.php)

**TL;DR:** Dynamic `whereRaw()` and `orWhereRaw()` expressions require a bindings argument; plain string literals are allowed.

**Example reported:** Without bindings.

```php
$query->whereRaw("price > {$column}");
```

`OnlyRepositoriesCanQueryDataRule` is stricter than `NoDirectDatabaseQueriesInActionsRule`: it also reports unfiltered reads such as `User::all()` inside Actions. Despite its name, it does not restrict reads in every other class.

### Data building

#### [NoDataBuildersInArchitectureLayersRule](../phpstan/Rules/NoDataBuildersInArchitectureLayersRule.php)

**TL;DR:** A Model Manager, Service or Repository receives ready data; the Action builds it. A class implementing `ArchDataBuilder` is not injected, received, instantiated (also inside a trait the class uses) or used through the `DataBuilder` trait in those layers. Actions are not reported. Register it together with `NoDataBuildersInTraitMethodsRule`, which checks the methods of the traits a class uses; without it only the class body and the properties of its traits are checked.

**Example reported:** In a Model Manager.

```php
public function __construct(private UserPayloadBuilder $payloadBuilder) {}
```

#### [DataBuilderReturnDtoRule](../phpstan/Rules/DataBuilderReturnDtoRule.php)

**TL;DR:** A public method of a Data Builder (a class implementing `ArchDataBuilder`) returns a DTO extending `Spatie\LaravelData\Data`, never an array. The `build()` method of the `DataBuilder` trait is not reported; use its typed variant `buildDto()`.

**Example reported:** In a Data Builder.

```php
public function build(array $data): array
```

### Dependencies and state

These four rules recognize Actions, Model Services, Repositories and Model Managers by their interfaces or base classes, not by naming alone.

#### [ImmutableDependenciesRule](../phpstan/Rules/ImmutableDependenciesRule.php)

**TL;DR:** Object dependencies must be readonly and assigned only in the constructor. DTO and Eloquent model properties are treated as data, not dependencies.

**Example reported:** Without `readonly`.

```php
private PaymentGateway $gateway;
```

#### [NoManualArchitectureServiceInstantiationRule](../phpstan/Rules/NoManualArchitectureServiceInstantiationRule.php)

**TL;DR:** Inject architecture-layer collaborators instead of constructing them with `new`. DTOs, models and anonymous classes remain constructible.

**Example reported:**

```php
new UserModelService($manager, $repository)
```

#### [NoMutableStaticStateRule](../phpstan/Rules/NoMutableStaticStateRule.php)

**TL;DR:** Architecture classes must not hold static properties shared across instances and requests. Constants and static methods are allowed.

**Example reported:** In a Repository.

```php
private static array $cache = [];
```

#### [NoPublicMutablePropertiesRule](../phpstan/Rules/NoPublicMutablePropertiesRule.php)

**TL;DR:** Do not expose mutable public instance properties in architecture classes. Readonly properties and restricted setters are allowed; DTOs and models are outside its scope.

**Example reported:** In a Repository.

```php
public int $defaultLimit = 15;
```

### Naming and validation rules

#### [ModelNamingSuffixRule](../phpstan/Rules/ModelNamingSuffixRule.php)

**TL;DR:** Eloquent model class names must end in `Model`.

**Example reported:** Instead of `UserModel`.

```php
class User extends Model
```

#### [ServiceNamingConventionRule](../phpstan/Rules/ServiceNamingConventionRule.php)

**TL;DR:** Classes directly extending `BaseModelService` must have names ending in `ModelService`.

**Example reported:**

```php
class UserService extends BaseModelService
```

#### [ValidationRulesMethodNamingRule](../phpstan/Rules/ValidationRulesMethodNamingRule.php)

**TL;DR:** `ValidationRules` implementations must have no constructor; their methods must be static and end in `Rules`.

**Example reported:**

```php
public function email(): array
```

**Preferred form:**

```php
public static function emailRules(): array
```

#### [ValidationRulesNoInstantiationRule](../phpstan/Rules/ValidationRulesNoInstantiationRule.php)

**TL;DR:** Call static methods on `ValidationRules` implementations instead of creating instances.

**Example reported:**

```php
new UserValidationRules()
```

### Data Validators and jobs

Data Validator rules recognize class names ending in `DataValidator`, optionally limited to configured namespaces.

#### [DataValidatorReturnTypeRule](../phpstan/Rules/DataValidatorReturnTypeRule.php)

**TL;DR:** Public Data Validator methods must declare native `bool` or `void` return types. Constructors and non-public helpers are excluded.

**Example reported:** In a Data Validator.

```php
public function validate(): array
```

#### [NoHttpExceptionsInDataValidatorsRule](../phpstan/Rules/NoHttpExceptionsInDataValidatorsRule.php)

**TL;DR:** Data Validators must not produce HTTP exceptions or call `abort*()`; use validation or domain exceptions.

**Example reported:** Inside a Data Validator.

```php
abort(422);
```

#### [JobRoutingOutsideJobRule](../phpstan/Rules/JobRoutingOutsideJobRule.php)

**TL;DR:** Configure queued-job routing inside the job. By default, `onConnection()`, `onQueue()` and `onGroup()` calls on pending dispatches or external job instances are reported.

**Example reported:** Outside the job.

```php
ImportSubscribersJob::dispatch($url, $listId, $host)->onQueue('imports');
```

## Overview

The custom rules enforce strict architectural separation to maintain clean, testable, and maintainable code.

### Architecture Layers & Responsibilities

```
┌─────────────────────────────────────────────────────────┐
│                       ACTION LAYER                       │
│  • Business logic orchestration                         │
│  • Simple retrieval without conditions (User::get())   │
│  • Delegates to Service layer                           │
└─────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────┐
│                      SERVICE LAYER                       │
│  • Coordinates Repository and ModelManager              │
│  • Transaction handling                                  │
│  • Complex business operations                           │
└─────────────────────────────────────────────────────────┘
            ↓                                    ↓
┌──────────────────────────┐      ┌──────────────────────────┐
│    REPOSITORY LAYER      │      │   MODELMANAGER LAYER     │
│  • Data RETRIEVAL        │      │  • Data PERSISTENCE      │
│  • SELECT with WHERE     │      │  • INSERT operations     │
│  • Query conditions      │      │  • UPDATE operations     │
│  • Eloquent scopes       │      │  • DELETE operations     │
│  • Aggregates with WHERE │      │  • Bulk operations       │
└──────────────────────────┘      └──────────────────────────┘
            ↓                                    ↓
            └──────────────┬─────────────────────┘
                          ↓
                   ┌──────────────┐
                   │   DATABASE   │
                   └──────────────┘
```

**Key Principles:**
- **Repository** → Data retrieval with conditions (SELECT queries with WHERE)
- **ModelManager** → Data persistence (INSERT, UPDATE, DELETE operations)
- **Actions** → Business logic coordination (NO direct database queries with conditions)

This ensures:
- Clear separation of concerns
- Improved testability
- Consistent data access patterns
- Easy to maintain and refactor

## Rules

### 1. NoEloquentStorageMethodsInActionsRule

**Purpose:** Prevents direct Eloquent storage method calls in Action classes.

**Rationale:** Actions should delegate data persistence to ModelManager classes. All INSERT, UPDATE, and DELETE operations must be encapsulated in ModelManager classes to maintain separation of concerns and ensure consistent data persistence patterns.

**Violations detected:**
- Calling `save()`, `create()`, `update()`, `delete()`, `forceDelete()` on Eloquent models in Action classes
- Calling `insert()`, `insertOrIgnore()`, `upsert()` on Eloquent models in Action classes
- Calling `updateOrCreate()`, `updateOrInsert()`, `firstOrCreate()`, `firstOrNew()` on Eloquent models in Action classes
- Calling `forceCreate()`, `destroy()`, `forceDestroy()`, `restore()`, `truncate()` on Eloquent models in Action classes
- The same methods called statically on a class name, a `class-string` of a model or a model instance

**Error identifier:** `arch.noEloquentStorageInAction`

**Example violation:**

```php
final readonly class CreateUser implements ArchAction
{
    public function __invoke(array $data): User
    {
        // ❌ Violation: Direct save() call in Action
        $user = new User($data);
        $user->save();
        
        return $user;
    }
}
```

**Correct approach:**

```php
final readonly class CreateUser implements ArchAction
{
    public function __construct(
        private UserModelService $userModelService
    ) {}
    
    public function __invoke(array $data): User
    {
        // ✅ Correct: Data persistence through ModelManager
        // Service delegates to ModelManager internally
        return $this->userModelService->create($data);
    }
}
```

**Architecture flow:**
```
Action → Service → ModelManager → Database (INSERT/UPDATE/DELETE)
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the Action file, in the consuming project:

```neon
parameters:
    ignoreErrors:
        -
            identifier: arch.noEloquentStorageInAction
            path: app/Actions/Import/LegacyImport.php
```

### 2. NoDirectDatabaseQueriesInActionsRule

**Purpose:** Prevents SQL queries with conditions (WHERE clauses or Eloquent scopes) in Action classes.

**Rationale:** Actions must delegate data operations to appropriate layers:
- **Repository classes** - for data retrieval with conditions (SELECT queries with WHERE)
- **ModelManager classes** - for data persistence (INSERT, UPDATE, DELETE operations)

Simple retrieval methods (`get()`, `all()`, `count()`, etc.) are allowed WITHOUT conditions. Any query with WHERE clauses or scopes must be encapsulated in Repository classes.

**Rule logic:**
1. **Allowed without conditions:** `get()`, `all()`, `first()`, `find()`, `count()`, `sum()`, `avg()`, `min()`, `max()`, `exists()`, `pluck()`
2. **Always forbidden:** `where()`, `whereIn()`, `orderBy()`, `limit()`, `join()`, `select()`, `with()`, `has()`, and all other query builder methods
3. **Eloquent scopes forbidden:** Any custom scope (e.g., `->active()`, `->published()`) cannot be used in Actions

**Violations detected:**

**Type 1: Direct query builder methods**
```php
// ❌ where(), whereIn(), orderBy(), etc. are always forbidden
User::where('active', true)->get();
User::whereIn('status', ['active', 'pending'])->count();
User::orderBy('created_at')->get();
```

**Type 2: Retrieval methods after conditions**
```php
// ❌ get(), count(), sum() etc. after WHERE or scopes
User::where('verified', true)->count();
User::active()->sum('points');  // active() is a scope
```

**Type 3: Eloquent scopes**
```php
// ❌ Custom scopes cannot be called in Actions
User::active()->get();
User::published()->count();
User::verified()->first();
```

**Allowed patterns:**

```php
final readonly class GetAllUsers implements ArchAction
{
    public function __invoke(): Collection
    {
        // ✅ Simple get() without conditions is allowed
        return User::get();
    }
}
```

```php
final readonly class CountAllUsers implements ArchAction
{
    public function __invoke(): int
    {
        // ✅ Simple count() without conditions is allowed
        return User::count();
    }
}
```

```php
final readonly class GetUserById implements ArchAction
{
    public function __invoke(int $id): ?User
    {
        // ✅ Simple find() is allowed
        return User::find($id);
    }
}
```

**Correct approach for queries with conditions:**

```php
// In the existing caller, use the service directly.
// The service delegates to its Repository internally.
$activeUsers = $this->userModelService->findByParams(['active' => true]);
$verifiedUsers = $this->userModelService->countByParams(['verified' => true]);
```

An Action is justified when it orchestrates the operation. Do not add an Action
only to forward one service call.

Do not create a placeholder Action for an email that is not sent. Add an Action
when the email operation coordinates a real mail collaborator with other work.

**Architecture layers:**
```
Action → Service → Repository (for data retrieval with conditions)
Action → Service → ModelManager (for data persistence)
```

### 3. OnlyModelManagersCanPersistDataRule

**Purpose:** Ensures data persistence operations are only performed in ModelManager or ModelService classes.

**Rationale:** Centralizes data persistence logic in dedicated ModelManager or ModelService classes, making it easier to maintain, test, and audit database operations.

**Violations detected:**
- Any persistence method (`save()`, `create()`, `update()`, `delete()`, etc.) called outside of classes extending `BaseModelManager` or `BaseModelService`

**Example violation:**

```php
final readonly class SomeRandomClass
{
    public function updateUser(User $user, array $data): void
    {
        // ❌ Violation: Direct save() call outside allowed classes
        $user->fill($data);
        $user->save();
    }
}
```

**Correct approaches:**

```php
// ✅ Correct: Persistence logic in ModelManager
final class UserModelManager extends BaseModelManager
{
    protected function getModelClassName(): string
    {
        return User::class;
    }
    
    public function updateUser(User $user, array $data): bool
    {
        return $this->update($user, $data);
    }
}

// ✅ Also correct: Persistence logic in ModelService
final readonly class UserModelService extends BaseModelService
{
    public function deleteModel(Model $model): bool
    {
        $result = $model->delete();
        return $result !== null && $result;
    }
}
```

### 4. NoLaravelHelpersForActionsRule

**Purpose:** Prevents using Laravel helper functions (`app()`, `resolve()`, `make()`) to resolve Action classes. Actions must be injected via constructor dependency injection.

**Rationale:** Enforces proper dependency injection pattern for Action classes. Using service locator pattern (helper functions) makes code harder to test, less explicit, and violates dependency inversion principle. Constructor injection makes dependencies explicit and enables better testability.

**Violations detected:**
- Using `app()`, `resolve()`, or `make()` helper functions to resolve Action classes in Action classes
- Works with both class constants (`GetUser::class`) and variables containing Action class names

**Example violations:**

```php
final readonly class ProcessUser implements ArchAction
{
    public function __invoke(User $user): void
    {
        // ❌ Violation: Using app() helper with class constant
        $action = app(GetUser::class);
        
        // ❌ Violation: Using resolve() helper with class constant
        $action2 = resolve(GetUser::class);
        
        // ❌ Violation: Using make() helper with class constant
        $action3 = make(GetUser::class);
        
        // ❌ Violation: Using helper with variable containing Action class
        $actionClass = GetUser::class;
        $action4 = app($actionClass);
    }
}
```

**Correct approach:**

```php
final readonly class ProcessUser implements ArchAction
{
    public function __construct(
        private GetUser $getUserAction
    ) {}
    
    public function __invoke(User $user): void
    {
        // ✅ Correct: Action injected via constructor
        $user = ($this->getUserAction)(['id' => $user->id]);
    }
}
```

**Note:** This rule only applies within Action classes (classes implementing `ArchAction` interface). Using Laravel helpers for non-Action classes is not restricted by this rule.

### 5. ServiceNamingConventionRule

**Purpose:** Ensures that all Service classes extending `BaseModelService` follow a consistent naming convention by ending with `ModelService`.

**Rationale:** Enforces consistent naming conventions across the codebase, making it easier to identify Service classes and maintain code organization. This convention helps developers quickly recognize Service classes and their purpose.

**Violations detected:**
- Service classes extending `BaseModelService` that do not end with `ModelService` suffix

**Example violation:**

```php
// ❌ Violation: Service class does not end with ModelService
final readonly class UserService extends BaseModelService
{
    // ...
}
```

**Correct approach:**

```php
// ✅ Correct: Service class ends with ModelService
final readonly class UserModelService extends BaseModelService
{
    // ...
}
```

**Note:** This rule only applies to classes that extend `BaseModelService`. The base class itself (`BaseModelService`) is excluded from this check.

### 6. ActionInvokeMethodRule

**Purpose:** Guarantees that every Action class is invokable: it exposes exactly one public instance method, `__invoke()`, and no other public methods (the constructor is ignored).

**Rationale:** Actions should provide a single callable entry point. Extra public methods make orchestration unclear and encourage bypassing the intended flow.

The `final readonly` class modifiers are checked by [ActionClassModifiersRule](#13-actionclassmodifiersrule).

**Violations detected:**
- Missing the public `__invoke()` method
- Having any other public method (e.g., `execute()`, `handle()`, `process()`, helper methods)

**Example violation:**

```php
final readonly class ProcessUser implements ArchAction
{
    public function __invoke(User $user): void
    {
        // ...
    }

    public function notify(User $user): void
    {
        // ❌ Extra public method
    }
}
```

**Correct approach:**

```php
final readonly class ProcessUser implements ArchAction
{
    public function __invoke(User $user): void
    {
        // ✅ Single public entrypoint (invokable action)
    }
}
```

### 7. ValidationRulesMethodNamingRule

**Purpose:** Ensures that classes implementing `ValidationRules` interface follow strict conventions for method naming and structure.

**Rationale:** ValidationRules classes should be stateless utility classes with only static methods. All methods must end with `Rules` suffix for consistency and clarity. No constructor is allowed as these classes should never be instantiated.

**Violations detected:**
- Having a constructor in ValidationRules class
- Having non-static methods
- Methods not ending with `Rules` suffix

**Example violations:**

```php
final class UserValidationRules implements ValidationRules
{
    // ❌ Violation: Constructor not allowed
    public function __construct() {}
    
    // ❌ Violation: Method must be static
    public function email(): array {}
    
    // ❌ Violation: Method must end with "Rules" suffix
    public static function getEmail(): array {}
}
```

**Correct approach:**

```php
final class UserValidationRules implements ValidationRules
{
    public static function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'name' => ['required', 'max:255'],
        ];
    }
    
    public static function emailRules(): array
    {
        return ['required', 'email'];
    }
    
    public static function nameRules(): array
    {
        return ['required', 'max:255'];
    }
}
```

### 8. ValidationRulesNoInstantiationRule

**Purpose:** Prevents instantiation of classes implementing `ValidationRules` interface via `new` keyword.

**Rationale:** ValidationRules classes should be used statically only. Creating instances would be meaningless as all methods are static.

**Violations detected:**
- Creating instance of ValidationRules class using `new` keyword

**Example violation:**

```php
// ❌ Violation: ValidationRules class should not be instantiated
$rules = new UserValidationRules();
```

**Correct approach:**

```php
// ✅ Correct: Use static methods directly
$rules = UserValidationRules::rules();
$emailRules = UserValidationRules::emailRules();
```

### 9. NoHttpResponseInActionsRule

**Purpose:** Guarantees that no method of an Action returns an HTTP response.

**Rationale:** An Action returns data (a DTO, a model, a scalar). The controller owns the HTTP layer and builds the response from that data. An Action that returns a response is coupled to HTTP and cannot be reused from a job, a command, or another Action.

**Layers:** an Action is a class implementing `ArchAction`. A project whose Actions do not all implement `ArchAction` yet lists the namespaces that hold them with the optional `actionNamespaces` argument. A class in one of those namespaces counts as an Action even without `ArchAction`. Without the argument the rule inspects `ArchAction` implementations only. The argument works the same way as in `NoHttpExceptionsInActionsRule`.

**Inspected types:** the rule reads the declared (or PHPDoc) return type of every method regardless of visibility, and the type of every expression the method returns. A broad declaration such as `mixed`, `object`, or `\Stringable` therefore cannot hide a returned response. Nullable and union members are included. A method without a body (abstract or interface) is not inspected.

**Reported types:**
- `Symfony\Component\HttpFoundation\Response` and every subclass (`Illuminate\Http\JsonResponse`, `RedirectResponse`, `StreamedResponse`, `BinaryFileResponse`, ...)
- `Illuminate\Contracts\Support\Responsable` (for example `JsonResource`)
- `Illuminate\Contracts\View\View`
- `Illuminate\Contracts\Routing\ResponseFactory`
- `Inertia\Response` (matched by class name; the package does not depend on Inertia)

**Not reported:** a `spatie/laravel-data` DTO. It implements `Responsable`, but a DTO is the sanctioned Action result (see `ActionReturnDtoRule`). A method declared `mixed` that returns a scalar or a DTO is not reported either.

**Error identifier:** `arch.noHttpResponseInAction`

**Example violation:**

```php
final readonly class ShowReport implements ArchAction
{
    public function __invoke(int $id): JsonResponse
    {
        return new JsonResponse($this->reports->find($id)); // ❌ HTTP response in an Action
    }
}
```

**Correct approach:**

```php
final readonly class ShowReport implements ArchAction
{
    public function __invoke(int $id): ReportData
    {
        return ReportData::from($this->reports->find($id)); // ✅ data; the controller builds the response
    }
}
```

**Configuration of `actionNamespaces` (optional):**

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\NoHttpResponseInActionsRule
        arguments:
            actionNamespaces:
                - App\Actions\
        tags:
            - phpstan.rules.rule
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the Action file, in the consuming project:

```neon
parameters:
    ignoreErrors:
        -
            identifier: arch.noHttpResponseInAction
            path: app/Actions/Export/StreamExport.php
```

### 10. NoHttpExceptionsInActionsRule

**Purpose:** Guarantees that an Action never produces an HTTP response exception.

**Rationale:** An Action is not an HTTP entry point. It signals a failure with a domain exception, and the entry point (controller, exception handler) translates it into an HTTP response. An HTTP exception thrown in an Action couples it to HTTP and changes the response body of every caller.

**Layer:** an Action is a class implementing `ArchAction`. A project whose Actions do not all implement `ArchAction` yet lists the namespaces that hold them with the optional `actionNamespaces` argument.

**Reported:**
- `throw` of a Symfony `HttpExceptionInterface` or an Illuminate `HttpResponseException` (or a subclass)
- `throw_if()` / `throw_unless()` with such an exception as a class-string or as an instance
- every call of `abort()`, `abort_if()` and `abort_unless()`

**Error identifier:** `arch.noHttpExceptionInAction`

**Example violation:**

```php
final readonly class ShowReport implements ArchAction
{
    public function __invoke(int $id): ReportData
    {
        return ReportData::from($this->reports->find($id) ?? throw new NotFoundHttpException()); // ❌ HTTP exception in an Action
    }
}
```

**Correct approach:**

```php
final readonly class ShowReport implements ArchAction
{
    public function __invoke(int $id): ReportData
    {
        return ReportData::from($this->reports->findOrFail($id)); // ✅ ModelNotFoundException; the handler renders the 404
    }
}
```

**Configuration:** register the rule with the Action namespaces of the project (optional):

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\NoHttpExceptionsInActionsRule
        arguments:
            actionNamespaces:
                - App\Actions\
        tags:
            - phpstan.rules.rule
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file. A path-scoped entry that no longer matches is reported, so the exception list shrinks as the code is fixed.

### 11. NoHttpExceptionsInDataValidatorsRule

**Purpose:** Guarantees that a Data Validator never produces an HTTP response exception.

**Rationale:** A Data Validator is not an HTTP entry point. It rejects input with a validation or domain exception, and the entry point translates it into an HTTP response.

**Layer:** a Data Validator is a class whose name ends with `DataValidator`. The optional `dataValidatorNamespaces` argument limits the rule to the listed namespace prefixes. Without the argument the rule inspects every class with the suffix.

**Reported:** the same constructs as `NoHttpExceptionsInActionsRule`.

**Error identifier:** `arch.noHttpExceptionInDataValidator`

**Example violation:**

```php
final class OrderDataValidator
{
    public function assertPayable(Order $order): void
    {
        abort_if($order->isPaid(), 409); // ❌ HTTP exception in a Data Validator
    }
}
```

**Correct approach:**

```php
final class OrderDataValidator
{
    public function assertPayable(Order $order): void
    {
        throw_if($order->isPaid(), OrderAlreadyPaidException::class); // ✅ domain exception; the handler renders the 409
    }
}
```

**Configuration:** register the rule, limited to the namespaces of the project (optional):

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\NoHttpExceptionsInDataValidatorsRule
        arguments:
            dataValidatorNamespaces:
                - App\
        tags:
            - phpstan.rules.rule
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file.

### 12. ActionsMustImplementArchActionRule

**Purpose:** Guarantees that every class declared in an Actions namespace implements `ArchAction`.

**Rationale:** Every other Action rule recognises an Action by the `ArchAction` interface. A class in the Actions namespace that does not implement it silently escapes all of them.

**Configuration:** the rule reports nothing until the namespaces are configured:

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\ActionsMustImplementArchActionRule
        arguments:
            actionNamespaces:
                - App\Actions\
        tags:
            - phpstan.rules.rule
```

**Error identifier:** `arch.actionMustImplementInterface`

**Not reported:** an anonymous class, an interface, a trait, an enum, and a class outside the configured namespaces.

**Example violation:**

```php
namespace App\Actions;

final readonly class SendInvoice // ❌ does not implement ArchAction
{
    public function __invoke(int $id): void {}
}
```

### 13. ActionClassModifiersRule

**Purpose:** Guarantees that every concrete Action class is declared `final readonly`.

**Rationale:** A `final` Action cannot be modified through inheritance, and a `readonly` Action cannot replace its injected dependencies after construction. `ActionInvokeMethodRule` owns the public method contract; this rule owns only the class modifiers.

**Error identifiers:** `arch.actionNotFinal`, `arch.actionNotReadonly`

**Not reported:** an abstract class, an interface, a trait, an enum, and an anonymous class implementing `ArchAction`.

**Example violation:**

```php
final class CreateUserAction implements ArchAction // ❌ not readonly
{
    public function __invoke(): void {}
}

readonly class SendInvoiceAction implements ArchAction // ❌ not final
{
    public function __invoke(): void {}
}
```

**Correct approach:**

```php
final readonly class CreateUserAction implements ArchAction // ✅
{
    public function __construct(private UserModelService $users) {}

    public function __invoke(CreateUserDTO $data): User
    {
        // ...
    }
}
```

Actions generated by `php artisan make:arch-action` are already `final readonly`.

### 14. ImmutableDependenciesRule

**Purpose:** Guarantees that architecture-layer classes receive their dependencies through the constructor and never replace them afterwards.

**Applies to:** Actions (`ArchAction`), Services (`BaseModelService`), Repositories (`Repository`) and Model Managers (`ModelManager`). Layers are recognised by type, never by class-name suffix. DTOs, Eloquent models, value objects and any other class outside these layers are not checked.

**Rationale:** Explicit, immutable constructor injection keeps the object graph predictable. Setter or property injection lets a dependency be swapped after construction, which hides the real collaborators and breaks long-running workers.

**Violations detected:**
- A dependency stored in a property that is not `readonly` (a `readonly` class makes every property readonly) — identifier `arch.mutableDependency`
- A dependency assigned anywhere except the constructor: setter injection and reassignment — identifier `arch.dependencyAssignedOutsideConstructor`

A dependency is an instance property typed as an object; static properties are covered by `NoMutableStaticStateRule`. Properties typed as a DTO (`Spatie\LaravelData\Data`) or an Eloquent model hold data, not collaborators, and are not dependencies. Objects created inside a method are not dependencies either.

**Example violation:**

```php
final class CreateOrderAction implements ArchAction
{
    private PaymentService $paymentService; // ❌ not readonly

    public function setPaymentService(PaymentService $paymentService): void
    {
        $this->paymentService = $paymentService; // ❌ setter injection
    }
}
```

**Correct approach:**

```php
final readonly class CreateOrderAction implements ArchAction
{
    public function __construct(private PaymentService $paymentService) {} // ✅
}

final class OrderModelManager extends BaseModelManager
{
    public function __construct(private readonly AuditLog $auditLog) {} // ✅ readonly property in a non-readonly class
}
```

### 15. NoMutableStaticStateRule

**Purpose:** Forbids static properties in Actions, Services, Repositories and Model Managers.

**Rationale:** A static property is state shared by every instance. In long-running Laravel processes (queue workers, Octane) it survives between jobs and requests and leaks data from one to the next.

**Error identifier:** `arch.mutableStaticState`

**Behavior:** PHP cannot declare a `readonly` static property, so every static property is mutable and the rule reports all of them. Class constants and static methods (`public static function format(...)`) are allowed. Classes outside the four architecture layers are not checked. Services and Repositories built on the package `readonly` base classes cannot declare a static property at all, because PHP forbids static properties in a readonly class.

**Example violation:**

```php
final class ProcessOrderModelManager extends BaseModelManager
{
    private static ?PriceList $priceList = null; // ❌ shared mutable state
}
```

**Correct approach:**

```php
final class ProcessOrderModelManager extends BaseModelManager
{
    private const string DEFAULT_CURRENCY = 'CZK'; // ✅ constant

    public static function format(int $amount): string // ✅ stateless static method
    {
        return number_format($amount, 0, ',', ' ');
    }
}
```

### 16. NoPublicMutablePropertiesRule

**Purpose:** Forbids public properties that can be modified after construction in Actions, Services, Repositories and Model Managers.

**Rationale:** An architecture object owns its state and its dependencies. A public mutable property turns it into a bag of values any caller can rewrite.

**Error identifier:** `arch.publicMutableProperty`

**Allowed:**
- `public readonly` properties (a `readonly` class makes every property readonly)
- public properties with a restricted setter: `public private(set)`, `public protected(set)`
- non-public mutable state (`private int $processed = 0`)

Static properties are covered by `NoMutableStaticStateRule`. Only the four architecture layers are checked, so DTOs, Eloquent models and other data classes keep their public properties.

**Configuration:** `excludedClasses` excludes further classes, typically value objects. An entry ending with `\` is a namespace prefix; any other entry is a class or interface, and every class that is or implements it is excluded:

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\NoPublicMutablePropertiesRule
        arguments:
            excludedClasses:
                - App\ValueObjects\
                - App\Contracts\ValueObject
        tags:
            - phpstan.rules.rule
```

**Example violation:**

```php
final class CalculatePriceModelManager extends BaseModelManager
{
    public float $discount = 0; // ❌ any caller can change it
}
```

**Correct approach:**

```php
final class CalculatePriceModelManager extends BaseModelManager
{
    public private(set) int $processed = 0; // ✅ readable, changed only by the class

    public function __construct(public readonly string $currency) {} // ✅ readonly
}
```

### 17. NoManualArchitectureServiceInstantiationRule

**Purpose:** Forbids constructing an Action, Service, Repository or Model Manager with `new`.

**Rationale:** Architecture classes are resolved by the container through constructor injection, so their own dependencies stay explicit and container-managed. It complements `NoLaravelHelpersForActionsRule`, which forbids resolving Actions through `app()`, `resolve()` and `make()`.

**Error identifier:** `arch.manualArchitectureInstantiation`

**Behavior:**
- The instantiated class is recognised by type (`ArchAction`, `BaseModelService`, `Repository`, `ModelManager`), never by a name suffix. `new X`, `new static` and `new $className` are all covered.
- DTOs, value objects, Eloquent models and any other class stay constructible. Anonymous classes are not reported.
- The package itself constructs none of these classes, so it needs no bootstrap exception.
- Tests and factories that build these classes by hand are not excluded automatically. Leave them out of the analysed paths, or ignore the identifier for them:

```neon
parameters:
    ignoreErrors:
        -
            identifier: arch.manualArchitectureInstantiation
            path: tests/*
```

**Example violation:**

```php
final readonly class CreateUserAction implements ArchAction
{
    public function __invoke(): void
    {
        $users = new UserModelService(new UserModelManager(), new UserRepository()); // ❌
    }
}
```

**Correct approach:**

```php
final readonly class CreateUserAction implements ArchAction
{
    public function __construct(private UserModelService $users) {} // ✅ injected

    public function __invoke(): void
    {
        $data = new CreateUserDTO(email: 'john@example.com', name: 'John'); // ✅ DTOs stay constructible
    }
}
```

### 18. DataValidatorReturnTypeRule

**Purpose:** Restricts every public method of a Data Validator to the native return type `bool` or `void`.

**Rationale:** A Data Validator answers whether input is valid (`bool`) or asserts that it is (`void`, failure signalled by an exception). Returning data turns it into a transformer or loader, which belongs to DataBuilder, a Repository or a Service.

**Layer:** a Data Validator is a class whose name ends with `DataValidator`, recognised the same way as in `NoHttpExceptionsInDataValidatorsRule`. The optional `dataValidatorNamespaces` argument limits the rule to the listed namespace prefixes.

**Error identifier:** `arch.dataValidatorReturnType`

**Behavior:**
- Only public methods are checked; the constructor and `private` / `protected` helpers may declare any return type.
- Any other return type is reported, including `?bool`, `true`, `false`, `mixed`, arrays and objects, and so is a missing return type.
- Thrown exceptions are not restricted by this rule. HTTP response exceptions stay forbidden by `NoHttpExceptionsInDataValidatorsRule`.

**Example violation:**

```php
final class OrderDataValidator
{
    public function validate(array $data): array // ❌ returns data
    {
        // ...
    }
}
```

**Correct approach:**

```php
final class OrderDataValidator
{
    public function isPayable(Order $order): bool // ✅
    {
        return !$order->isPaid();
    }

    public function assertPayable(Order $order): void // ✅ any domain exception may be thrown
    {
        throw_if($order->isPaid(), OrderAlreadyPaidException::class);
    }
}
```

**Configuration:** register the rule, limited to the namespaces of the project (optional):

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\DataValidatorReturnTypeRule
        arguments:
            dataValidatorNamespaces:
                - App\
        tags:
            - phpstan.rules.rule
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file.

### 19. JobRoutingOutsideJobRule

**Purpose:** Requires a queued job to configure its own queue routing. The connection, the queue and the message group are set inside the job class; a call site only passes data and dispatches.

**Rationale:** Queue routing is a property of the job, not of the caller. With routing in the job, a change of the queue is a change of one line, a new call site cannot forget it (an omitted chain silently sends the job to the default connection, or to a FIFO queue without a message group), and N call sites do not carry N drifting copies of the same chain.

**Layer:** a job is a class that implements `Illuminate\Contracts\Queue\ShouldQueue`. The routing methods are `onConnection`, `onQueue` and `onGroup` by default; the optional `routingMethods` argument replaces the list, so a project can add its own helpers (for example trait methods that derive a message group).

**Error identifier:** `arch.jobRoutingOutsideJob`

**Behavior:**
- A routing method called on an `Illuminate\Foundation\Bus\PendingDispatch` is reported: `dispatch(new SomeJob())->onConnection(...)`, `SomeJob::dispatch()->onQueue(...)`. This includes a job that dispatches itself (`dispatch(new self(...))->onConnection(...)`).
- A routing method called on a job instance outside the job's own class is reported: `(new SomeJob())->onConnection(...)`, `$job->onQueue(...)`.
- A routing method called inside the job class (`$this->onConnection(...)`) and the `$connection` / `$queue` properties declared on the job are allowed.
- `delay()`, `afterCommit()`, `beforeCommit()`, `chain()` and every other method that is not in `routingMethods` are not restricted; the time of the dispatch belongs to the caller.
- Routing that depends on the caller's context needs no exception: the caller passes the deciding value (a host, a tenant key, a shard number) to the job constructor and the job derives the routing from it.

**Example violation:**

```php
final class ImportController
{
    public function __invoke(): Response
    {
        dispatch(new ImportSubscribersJob($fileUrl, $listId))->onConnection('imports'); // ❌ routing at the call site

        ImportSubscribersJob::dispatch($fileUrl, $listId)->onQueue('imports'); // ❌

        $job = new ImportSubscribersJob($fileUrl, $listId);
        $job->onGroup('group-1'); // ❌ outside the job class

        // ...
    }
}
```

**Correct approach:**

```php
final class ImportSubscribersJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(private readonly string $fileUrl, private readonly int $listId, string $dbHost)
    {
        $this->onConnection(QueueName::IMPORTS->value); // ✅ the job routes itself
        $this->onGroup(sprintf('%s:%d', $dbHost, $listId % 4)); // ✅ derived from a constructor value
    }
}

ImportSubscribersJob::dispatch($fileUrl, $listId, $dbHost); // ✅
ImportSubscribersJob::dispatch($fileUrl, $listId, $dbHost)->delay(60); // ✅ delay is not routing
```

**Configuration:** register the rule, optionally with the project's own routing helpers:

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\JobRoutingOutsideJobRule
        arguments:
            routingMethods:
                - onConnection
                - onQueue
                - onGroup
                - onTenantGroup
        tags:
            - phpstan.rules.rule
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file.

### 20. NoSimpleLogicActionsRule

**Purpose:** Reports an Action that holds only simple logic, so the logic stays inline at its call site instead of getting its own class.

**Rationale:** A class that forwards one call behind one caller adds a file, a name and a jump for the reader and returns nothing for them. An Action earns its class when it orchestrates: it branches, wraps a transaction, guards the use case with validation or authorization, or coordinates two or more collaborators.

**Layer:** an Action is a class implementing `ArchAction`. A project whose Actions do not all implement `ArchAction` yet lists the namespaces that hold them in the optional `actionNamespaces` argument, recognised the same way as in `NoHttpExceptionsInActionsRule`.

**Error identifier:** `arch.simpleLogicAction`

**Behavior:** every method of the Action except the constructor is inspected, including closures inside them. The Action is not reported when any of these holds:
- it branches: `if`, `switch`, `match`, a ternary, `??` / `??=`, `&&` / `||` / `and` / `or`, `while`, `do`, `for`, `try` or `throw`, a conditional helper (`throw_if()`, `throw_unless()`, `abort()`, `abort_if()`, `abort_unless()`, `rescue()`) or a `when()` / `unless()` method call;
- it runs in a transaction: a call named `transaction()`, `beginTransaction()` or `savepoint()`, or `#[InTransaction]` on a method;
- it validates or authorizes: a call named `validate()`, `authorize()`, `authorizeForUser()`, `allows()`, `denies()`, `can()` or `cannot()`, any call on the `Gate` or `Validator` facade, or a call on a property whose type is a Data Validator (a class whose name ends with `DataValidator`);
- it calls two or more collaborators. A collaborator is a property of the Action (`$this->repository->...`, `($this->otherAction)()`), a method the Action inherits or takes from a trait (`$this->build()`), or a class called statically (`Str::upper()`).

These do not count as logic: a `foreach` (a condition inside its body still counts), a private method of the Action itself (its body is inspected instead), a call to `self::` / `static::`, a function call such as `dispatch()`, `new`, and calls on local variables or parameters. An abstract Action and an Action without `__invoke()` are skipped.

**Example violation:**

```php
final readonly class DispatchExpiredCouponsDeletionAction implements ArchAction
{
    public function __construct(private AccountRepository $accountRepository)
    {
    }

    public function __invoke(): void // ❌ one collaborator, no branching
    {
        $this->accountRepository
            ->lazyAllAccounts()
            ->each(static function (User $account): void {
                dispatch(new DeleteExpiredCouponsForAccount($account->name));
            });
    }
}
```

**Correct approach:** inline the loop into its only caller and delete the Action.

```php
final class DeleteExpiredCoupons extends Command
{
    public function handle(AccountRepository $accountRepository): void
    {
        $accountRepository
            ->lazyAllAccounts()
            ->each(static function (User $account): void {
                dispatch(new DeleteExpiredCouponsForAccount($account->name)); // ✅
            });
    }
}
```

**Configuration:** register the rule, optionally with the project's own Action namespaces:

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\NoSimpleLogicActionsRule
        arguments:
            actionNamespaces:
                - App\Actions\
        tags:
            - phpstan.rules.rule
```

This package does not register the rule in its own `phpstan.neon`: the Actions in `examples/` each demonstrate one package API call on purpose.

**Legitimate exception:** a simple Action that several call sites reuse is silenced with PHPStan's standard `ignoreErrors` on the identifier, scoped to the file.

### 21. NoDataBuildersInArchitectureLayersRule

**Purpose:** Keeps Data Builders out of Model Managers, Services and Repositories. These layers receive a payload that is already built; the Action builds it.

**Rationale:** A Model Manager only persists data (`create(array $data)`, `update(Model $model, array $data)`), a Repository only reads, and a Service combines the two. Building the payload belongs to the Action, which already owns data transformation. A Model Manager that injects a Data Builder builds its own input and hides that step from the Action that calls it.

**Layer:** a target class is a Model Manager, a Service or a Repository: it extends or implements `BaseModelManager` (MySQL and DynamoDB), `ModelManager`, `BaseModelService`, `BaseRepository` (MySQL and DynamoDB), `Repository`, or one of the markers `ArchModelManager`, `ArchService`, `ArchRepository`. An Action (`ArchAction`) is never a target. A Data Builder is a class that implements `Pekral\Arch\DataBuilder\ArchDataBuilder`. The rule never looks at a class name, so a class called `UserDataBuilder` that does not implement the interface is not a Data Builder.

**Error identifier:** `arch.noDataBuilderInLayer`

**Behavior:** a target class is reported when it
- declares a property typed as a Data Builder (a promoted constructor property is reported once, as its constructor parameter);
- declares a constructor or method parameter typed as a Data Builder, including a nullable one;
- instantiates a Data Builder with `new`;
- uses the `Pekral\Arch\DataBuilder\DataBuilder` trait.

A trait the target class uses is part of the class. A property typed as a Data Builder that the trait declares is reported by this rule. A trait method that declares a Data Builder parameter, or instantiates a Data Builder with `new` (a parameter default included), is reported by `NoDataBuildersInTraitMethodsRule`, a companion rule, so register both rules. Both report in the trait file, at the line of the trait code, in the context of the class that uses the trait. A trait used only by an Action or by a class outside the architecture layers is not reported.

**Example violation:**

```php
final class UserModelManager extends BaseModelManager
{
    public function __construct(private readonly UserPayloadBuilder $payloadBuilder) // ❌
    {
    }
}
```

**Correct approach:** the Action builds the payload and passes the ready data on.

```php
final readonly class CreateUser implements ArchAction
{
    use DataBuilder; // ✅ an Action may build data

    public function __construct(private UserModelService $userModelService)
    {
    }

    public function __invoke(array $data): User
    {
        return $this->userModelService->create($this->build($data, [LowercaseEmailPipe::class]));
    }
}
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file.

### 22. DataBuilderReturnDtoRule

**Purpose:** Makes the public result of a Data Builder a DTO instead of an array.

**Rationale:** An array carries its shape only in keys the consumer must know, and any step after the builder can change it. A DTO makes the shape part of the type. The rule mirrors `ActionReturnDtoRule`, which asks the same of an Action.

**Layer:** a Data Builder is a class that implements `Pekral\Arch\DataBuilder\ArchDataBuilder`. The rule never looks at a class name, so a class without the interface is not a Data Builder.

**Error identifier:** `arch.dataBuilderReturnDto`

**Behavior:** a public method of a Data Builder is reported when its return type is an array, whether declared natively or in PHPDoc (`array<string, mixed>`, `list<string>`, `?array`). A method that returns a DTO or a scalar is not reported. Protected and private methods are not reported.

The `build()` method that the `Pekral\Arch\DataBuilder\DataBuilder` trait supplies returns an array by design and is not reported. A public array method that the class declares itself, or that another trait supplies, is reported.

**Example violation:**

```php
final readonly class UserPayloadBuilder implements ArchDataBuilder
{
    public function build(array $data): array // ❌
    {
        return $data;
    }
}
```

**Correct approach:** return a DTO. A Data Builder that uses the `DataBuilder` trait calls `buildDto()`; the pipes keep working on arrays.

```php
final class UserPayloadBuilder implements ArchDataBuilder
{
    use DataBuilder;

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): CreateUserDTO // ✅
    {
        return $this->buildDto($data, CreateUserDTO::class, [LowercaseEmailPipe::class]);
    }
}
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file.

### 23. NoDispatchInServicesRule

**Purpose:** Keeps job and event dispatch out of the Service layer.

**Rationale:** A Service combines a Repository (reads) with a Model Manager (writes). A Service method that checks a precondition, persists data and dispatches a job in one call is a use case. The orchestration of a business operation (guards, side effects, job and event dispatch) belongs to an Action, the entry point of data into the application.

**Layer:** a Service is a class that extends `Pekral\Arch\Service\BaseModelService` or implements `Pekral\Arch\Service\ArchService`, the same classes `ArchitectureLayerMatcher` recognises as a Service. The rule never looks at a class name.

**Error identifier:** `arch.noDispatchInService`

**Behavior:** every construct below is reported inside a Service under the one identifier. The method lists are exact, never prefixes:
- the helpers `dispatch()`, `dispatch_sync()`, `event()` and `broadcast()`;
- the `Bus` facade and an injected `Illuminate\Contracts\Bus\Dispatcher` (also `Illuminate\Bus\Dispatcher`): `dispatch`, `dispatchSync`, `dispatchNow`, `dispatchAfterResponse`, `dispatchToQueue`, `bulk`;
- the `Event` facade and an injected `Illuminate\Contracts\Events\Dispatcher` (also `Illuminate\Events\Dispatcher`): `dispatch`, `until`, `flush`;
- the `Queue` facade, and a receiver typed `Illuminate\Contracts\Queue\Queue` (an injected queue, or `Queue::connection(...)`): `push`, `pushOn`, `pushRaw`, `later`, `laterOn`, `bulk`;
- the `Broadcast` facade: `event`, `queue`, `broadcast`;
- `send` and `sendNow` on an anonymous broadcast (`Broadcast::on(...)`, `Broadcast::private(...)`, `Broadcast::presence(...)`, an `Illuminate\Broadcasting\AnonymousEvent`);
- `dispatch`, `dispatchIf`, `dispatchUnless` on a pending chain (`Bus::chain(...)`) and `dispatch`, `dispatchIf`, `dispatchUnless`, `dispatchAfterResponse` on a pending batch (`Bus::batch(...)`);
- `dispatch` and `dispatchSync` of the `Illuminate\Foundation\Bus\DispatchesJobs` trait, called on a class that uses the trait (`$this->dispatch($job)`);
- a static `dispatch*()` call (`dispatch()`, `dispatchSync()`, `dispatchIf()`, ...) on a class that implements `Illuminate\Contracts\Queue\ShouldQueue` or uses the `Illuminate\Foundation\Bus\Dispatchable` or `Illuminate\Foundation\Events\Dispatchable` trait, directly or through a parent class;
- the creation of an `Illuminate\Foundation\Bus\PendingDispatch` with `new`.

The global facade aliases `\Bus`, `\Event`, `\Queue` and `\Broadcast` resolve to their facade classes and are checked the same way, unless the project declares a class of that name.

The same constructs in an Action, in a Job or in a class outside the architecture layers are not reported. Methods that do not dispatch are not reported, for example the fake-inspection methods (`Bus::dispatched()`, `Bus::dispatchFakeBatch()`, `Event::dispatchedEvents()`, `Queue::pushed()`, `Queue::pushedJobs()`), `Bus::batch()`, `Bus::chain()` without `dispatch()`, `Event::push()`, `Queue::size()`, `Queue::connection(...)->size()`, an anonymous broadcast without `send()` or `sendNow()`, and a `dispatch*()` method of a class that is neither a queued job nor `Dispatchable`.

**Example violation:**

```php
final readonly class RssFeedModelService extends BaseModelService
{
    public function createFeed(User $account, string $url): RssFeed
    {
        $account->checkMarketerFunctions();

        $feed = $this->modelManager->create(['url' => $url]);

        dispatch(new RefreshRssFeed($feed->uid)); // ❌ orchestration in a Service

        return $feed;
    }
}
```

**Correct approach:** the Action orchestrates; the Service method does one read or one write.

```php
final readonly class CreateRssFeed implements ArchAction
{
    public function __construct(private RssFeedModelService $feeds) {}

    public function __invoke(User $account, string $url): RssFeed
    {
        $account->checkMarketerFunctions();

        $feed = $this->feeds->create(['url' => $url]);

        RefreshRssFeed::dispatch($feed->uid); // ✅

        return $feed;
    }
}
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file:

```neon
parameters:
    ignoreErrors:
        -
            identifier: arch.noDispatchInService
            path: app/Services/LegacyFeedModelService.php
```

### 24. EntryPointsUseActionsRule

**Purpose:** Makes an Action the only way an entry point reaches the Service and the Model Manager layers.

**Rationale:** An Action is the entry point of data into the application. A controller or a command that calls a Service write or a Model Manager itself puts an orchestration step outside the Action layer, where `NoDispatchInServicesRule` and `NoSimpleLogicActionsRule` no longer apply.

**Entry points:** an entry point is
- a class that extends `Illuminate\Routing\Controller` (a controller);
- a class in the namespace `App\Http\Controllers\`, without any configuration (a Laravel 12 or 13 controller extends no base class);
- a class that extends `Illuminate\Console\Command` (a console command);
- a class in a namespace listed in the optional `entryPointNamespaces` argument, in addition to `App\Http\Controllers\` (jobs, listeners, Livewire components are entry points only this way);
- a closure or an arrow function passed to a method declared by `Illuminate\Routing\Router`, `Illuminate\Routing\RouteRegistrar`, the `Illuminate\Support\Facades\Route` and `Illuminate\Support\Facades\Artisan` facades or `Illuminate\Foundation\Console\Kernel`: `Route::get('/feeds', function (...) {...})`, `Route::middleware('auth')->group(function () {...})`, `Artisan::command('feeds:import', function (...) {...})`. A parameter of such a closure and every call inside it, also in a nested closure, is checked. The error says `route closure`. This includes the `Route::bind()` binder closure, which runs on a request. The scheduler is not an entry point: a closure passed to `Schedule::call()` is not checked;
- an array passed as the action of `get`, `post`, `put`, `patch`, `delete`, `options`, `any` or `match` of the same registrars, such as `Route::get('/feeds', [FeedService::class, 'create'])` or `Route::middleware('auth')->post(...)`. The error says `route action`. `[FeedController::class, 'store']` is not reported, because a controller is not a Service or a Model Manager.

A class that is an Action, a Service, a Repository or a Model Manager is never an entry point, even inside a listed namespace.

**Layers:** a Service is a class that extends `BaseModelService` or implements `ArchService`; a Model Manager implements `ModelManager` or `ArchModelManager`. Both are the types `ArchitectureLayerMatcher` recognises; the rule never looks at a class name. A parameter, property or receiver typed as an interface of these layers counts as well.

**Error identifier:** `arch.entryPointUsesAction`

**Behavior:** reported under the one identifier, in an entry point:
- a parameter of a constructor, a method, a closure or an arrow function typed as a Service or a Model Manager (also nullable);
- a property typed as a Service or a Model Manager, declared (`private FeedService $feeds;`, also through `@var`) or promoted (reported as the constructor parameter);
- a method call (`$this->feeds->create()`, `$managers->store()`, `$feeds?->find()`), a static call (`FeedService::make()`, `$this->feeds()::make()`) and a call with a dynamic method name (reported as `{dynamic}()`);
- a first-class callable (`$feeds->create(...)`, `FeedService::make(...)`);
- an array callable: a list of exactly two elements without keys, whose first element is typed as a Service or a Model Manager (also a class-string) and whose second element is a string (`[$feeds, 'create']`, `[FeedService::class, 'make']`). An array with keys (`['type' => FeedService::class, 'label' => 'Feeds']`) or with a third element is not a callable and is not reported.

**Exception:** a Repository is allowed in an entry point. A Repository is read-only, so a read-only controller action such as `show()` keeps one Repository read without an Action. A Service is reported even for a read, because a Service combines the Repository with the Model Manager; read through the Repository instead. A call through a type PHPStan cannot resolve (`mixed`) is not reported; `app(FeedService::class)->create()` and `resolve(FeedService::class)->find()` resolve to the Service and are reported, with and without Larastan.

**Facades and aliases:** a route closure is found through the method PHPStan resolves for the call. Import the facade (`use Illuminate\Support\Facades\Route;`) and it works with and without Larastan. The global aliases `\Route` and `\Artisan` need Larastan; without it PHPStan cannot resolve them and the closure is not checked.

**Example violation:**

```php
final class FeedController extends Controller
{
    public function __construct(private readonly RssFeedModelService $feeds) {} // ❌ Service injected

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->feeds->create($request->validated())); // ❌ Service write
    }
}
```

**Correct approach:**

```php
final class FeedController extends Controller
{
    public function __construct(
        private readonly CreateRssFeed $createFeed,
        private readonly RssFeedRepository $feeds,
    ) {}

    public function store(Request $request): JsonResponse
    {
        return response()->json(($this->createFeed)()); // ✅ Action
    }

    public function show(string $uid): JsonResponse
    {
        return response()->json($this->feeds->getOneByParams(['uid' => $uid])); // ✅ Repository read
    }
}
```

**Configuration of `entryPointNamespaces` (optional):**

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\EntryPointsUseActionsRule
        arguments:
            entryPointNamespaces:
                - App\Jobs\
                - App\Listeners\
                - App\Livewire\
        tags:
            - phpstan.rules.rule
```

**Legitimate exception:** use PHPStan's standard `ignoreErrors` on the identifier, scoped to the file:

```neon
parameters:
    ignoreErrors:
        -
            identifier: arch.entryPointUsesAction
            path: app/Http/Controllers/LegacyFeedController.php
```

## Configuration

The rules are configured in `phpstan.neon`:

```neon
services:
    -
        class: Pekral\Arch\PHPStan\Rules\NoEloquentStorageMethodsInActionsRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoDirectDatabaseQueriesInActionsRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\OnlyModelManagersCanPersistDataRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoLaravelHelpersForActionsRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\ServiceNamingConventionRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\ActionInvokeMethodRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\ActionClassModifiersRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\ImmutableDependenciesRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoMutableStaticStateRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoPublicMutablePropertiesRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoManualArchitectureServiceInstantiationRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\ValidationRulesMethodNamingRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\ValidationRulesNoInstantiationRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoHttpResponseInActionsRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoHttpExceptionsInActionsRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoHttpExceptionsInDataValidatorsRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\DataValidatorReturnTypeRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\JobRoutingOutsideJobRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoDataBuildersInArchitectureLayersRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoDataBuildersInTraitMethodsRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\DataBuilderReturnDtoRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\NoDispatchInServicesRule
        tags:
            - phpstan.rules.rule
    -
        class: Pekral\Arch\PHPStan\Rules\EntryPointsUseActionsRule
        tags:
            - phpstan.rules.rule
```

## Exceptions

Some violations are intentionally ignored:

1. **Examples directory** (`examples/*`): Demo code may show both correct and incorrect patterns for educational purposes
2. **BaseModelManager** and **BaseModelService**: These base classes need to call Eloquent methods to implement the patterns

## Running the Rules

```bash
# Run full PHPStan analysis with custom rules
composer analyse

# Or directly with vendor binary
vendor/bin/phpstan analyse --memory-limit=2G
```

## Benefits

These rules provide:

1. **Architectural consistency**: Enforces separation of concerns across the codebase
2. **Maintainability**: Changes to data access logic are isolated to specific layers
3. **Testability**: Actions become easier to test by mocking Services/Repositories instead of database
4. **Code review**: Automatically catches architectural violations during development
5. **Documentation**: Rules serve as living documentation of architectural decisions

## See Also

- [Repository Caching](repository-caching.md)
- [Model Manager](model-manager.md)
- [Data Builder](data-builder.md)

