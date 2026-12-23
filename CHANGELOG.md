## [Unreleased]

## [3.0.5] - 2026-12-24

### Changed
- **BREAKING:** `old()` returns its value escaped for HTML, also inside an array. A view that escapes it itself, or prints it in Twig with `autoescape` on, escapes it twice: remove the extra escaping there (GHSA-qjxr-4mpw-fvfw)

### Fixed
- **Security:** `old()` returned what the visitor typed without escaping it, and the forms of the `DemoWeb` module template print it. Another website could submit the sign-up form with a script in a field, and the script ran on the page the visitor was sent back to (GHSA-qjxr-4mpw-fvfw)
- **Security:** The single post page of the `DemoWeb` module template escapes the post title and the author name; only the post content is printed as HTML. A script in a title ran for everyone who opened the post. Modules generated before keep the old code: in `PostController::post()`, wrap only `content` in `RawParam`, not the whole post (GHSA-qjxr-4mpw-fvfw)
- **Security:** The database page of the `Toolkit` module template escapes the values of the table rows. A script saved in a row, such as a post title, ran in the browser of whoever opened that table. Modules generated before keep the old code: in `partials/database-row.php`, print the cells with `htmlspecialchars((string) $row->$column)` and the id in the delete URL with `rawurlencode((string) $row->id)` (GHSA-qjxr-4mpw-fvfw)

## [3.0.4] - 2026-12-13

### Added
- `csrf(bool $enabled = true)` on routes and route groups: `->csrf(false)` switches CSRF verification off for a route or group, `->csrf()` switches it on, also for a controller that switches it off. The route's setting decides before the controller's `$csrfVerification` (GHSA-m6hv-x52f-vp2m)

### Changed
- **BREAKING:** A raw SQL criteria value is written with the new `Database::expression()`, which returns a `Quantum\Database\Expression`, instead of an array with an `fn` key, which is now an ordinary value: `->criteria('started_at', '>=', ['fn' => 'NOW()'])` must become `->criteria('started_at', '>=', db()->expression('NOW()'))`. An expression works in `criteria()` and in an OR group of `criterias()`. Its column must be a plain name, `column` or `table.column`: a column wrapped in SQL, such as `DATE(created_at)`, throws `DatabaseException::invalidColumnName()`, so put the SQL in the expression or write the query with `Database::query()`. The SleekDB adapter has no SQL and throws `DatabaseException::expressionNotSupported()` for an expression (GHSA-7pcj-h7j4-rgpg)
- **BREAKING:** `crypto_decode($data, CryptorType::ASYMMETRIC)` no longer rebuilds objects: an encrypted object comes back as `__PHP_Incomplete_Class`. Strings, numbers and arrays come back as before. Data for asymmetric encryption should be an array, not an object (GHSA-jvh2-285m-x49m)
- **BREAKING:** `cookie()->get()` and `cookie()->all()` no longer rebuild objects: an object stored with `cookie()->set()` comes back as `__PHP_Incomplete_Class`. Strings, numbers and arrays come back as before. Store an array in a cookie, not an object. `crypto_decode()` takes a third argument, `$allowObjects` (default `true`); the cookie passes `false` (GHSA-jvh2-285m-x49m)
- **BREAKING:** `cookie()->set()` signs the encrypted value, and `cookie()->get()` and `cookie()->all()` decrypt only a value whose signature is valid; any other value is returned as the text the browser sent. Cookies set before the upgrade are not signed, so they are no longer decrypted: users signed in with a remember-me cookie sign in once more. Plain cookies, such as ones set by JavaScript, are returned as before (GHSA-f4gr-6786-gmp8)
- **BREAKING:** A controller that does not declare `$csrfVerification` is checked for a CSRF token again on `POST`, `PUT`, `PATCH` and `DELETE`, as it was before 3.0.0. A controller route that receives such requests without a token, such as an API route or a webhook, must switch it off with `->csrf(false)` on the route or its group; `public bool $csrfVerification = false;` on the controller still works but is deprecated. Forms that send `csrf_token()`, as the `DemoWeb` templates do, need no change (GHSA-m6hv-x52f-vp2m)
- **BREAKING:** Closure routes are checked for a CSRF token on `POST`, `PUT`, `PATCH` and `DELETE`. A closure route that receives such requests without a token, such as an API route or a webhook, must add `->csrf(false)` (GHSA-m6hv-x52f-vp2m)
- The `DemoApi` module template switches CSRF verification off with `->csrf(false)` on its route groups, and the `DemoApi` and `DefaultApi` controllers no longer declare `$csrfVerification`. Modules generated before keep the property, which still works until 3.2.0 (GHSA-m6hv-x52f-vp2m)

### Deprecated
- The controller property `$csrfVerification` is deprecated and is removed in 3.2.0. Use `->csrf(false)` on the route or route group instead of `public bool $csrfVerification = false;` (GHSA-m6hv-x52f-vp2m)

### Fixed
- **Security:** A criteria value shaped like `['fn' => '...']` is no longer added to the SQL as written: the Idiorm adapter took any one-element array with an `fn` key as raw SQL, and such an array can come from request input. An array value with an operator other than `IN` or `NOT IN` throws `DatabaseException::arrayValueNotSupported()`, in `criteria()` and in an OR group of `criterias()`; it went into the SQL or failed inside PDO. See the `BREAKING` entry under Changed for the replacement (GHSA-7pcj-h7j4-rgpg)
- **Security:** The `#=#` criteria operator of the Idiorm adapter accepts only column names on both sides, `column` or `table.column` (letters, digits and `_`), and so does the column of a criteria whose value is an expression. Both were added to the SQL as written, so a value such as `events.country OR 1=1` changed the query. Any other name now throws `DatabaseException::invalidColumnName()`; a name in backticks or with a schema, such as `public.events.country`, is rejected as well (GHSA-7pcj-h7j4-rgpg)
- **Security:** An OR group passed to `criterias()` on the Idiorm adapter checks each operator and column. The operator must be one of the adapter's supported operators, as for `criteria()`, or `DatabaseException::operatorNotSupported()` is thrown; it was added to the SQL unchecked. The column must be `column` or `table.column`, or `DatabaseException::invalidColumnName()` is thrown; it was put in backticks without escaping. A `table.column` name now works in an OR group: it was quoted as one name, so the database reported a missing column (GHSA-7pcj-h7j4-rgpg)
- **Security:** `crypto_decode()` returns a value that is not encrypted as it is, and no longer unserializes it. It unserialized the value whenever decryption passed it through unchanged, so a cookie holding serialized PHP data, such as `O:8:"stdClass":...`, made `cookie()->get()` build objects from it without any key. A value encrypted by the app, such as one set with `cookie()->set()`, is decrypted and unserialized as before. A cookie that holds serialized data without being encrypted is now returned as text. The session reads its values through `crypto_decode()` too, so a session value that holds serialized data without being encrypted is also returned as text (GHSA-jvh2-285m-x49m)
- **Security:** Cookie values never rebuild objects, also when they are encrypted. The encryption has no signature, so an attacker could change an encrypted cookie without the key and make it hold a serialized object (GHSA-jvh2-285m-x49m)
- **Security:** `crypto_decode()` with asymmetric encryption unserializes without objects. Anyone with the public key can encrypt, so a decrypted value does not prove the app made it, and a serialized object in it was rebuilt and its code ran (GHSA-jvh2-285m-x49m)
- **Security:** Cookie values are signed with an HMAC-SHA256 derived from `APP_KEY`. They were only encrypted with AES-256-CBC, which does not protect integrity, so a client could change an encrypted cookie to decrypt to another value without the key (GHSA-f4gr-6786-gmp8)
- **Security:** CSRF verification was off for every controller that did not declare `$csrfVerification = true`: the routing rewrite in 3.0.0 removed the base controller that switched it on by default, so a wrong or missing token was accepted on web forms (GHSA-m6hv-x52f-vp2m)
- **Security:** Closure routes were never checked for a CSRF token, and there was no way to switch the check on for them (GHSA-m6hv-x52f-vp2m)
- A CSRF token sent only in the `X-csrf-token` header is accepted, as `request()->getCsrfToken()` reads it; the check failed with "CSRF Token is missing" unless the request also had a `csrf-token` field (GHSA-m6hv-x52f-vp2m)
- **Security:** `response()->jsonp()` accepts only a JavaScript function name as the callback, such as `handleData` or `app.handlers.done`, and throws `HttpException::invalidJsonpCallback()` for anything else. The callback was written into the response as given, so a callback taken from the request, such as `?callback=...`, could run any script on the site (GHSA-xj95-vqxx-66qw)

## [3.0.3] - 2026-07-10

### Changed
- **BREAKING:** Raised the minimum supported PHP version from `7.4` to `8.0` (#532)
- Updated CI coverage to test PHP `8.0`, `8.1`, and `8.2` (#532)
- Raised the static analysis baseline to PHPStan level `8` with PHP `8.0` target settings (#532)
- Kept Rector aligned to the PHP 8 baseline and applied bounded PHP 8-safe modernization updates (#532)
- Simplified the standard framework file banner across core sources, templates, and affected tests (#532)
- Made Twig an optional renderer dependency so the framework can retain PHP 8.0 support without requiring vulnerable Twig releases (#532)
- Upgraded the PHP 8.0-compatible runtime lines for `psr/log`, `php-curl-class`, `php-debugbar`, `phpmailer`, `voku/html-min`, `swagger-ui`, and `swagger-php` (#532)

### Notes
- OpenAPI metadata remains on Doctrine-style annotations for now because the currently used `swagger-php` attribute scanning path requires PHP `8.1+`; `doctrine/annotations` is intentionally retained on the PHP `8.0` baseline (#532)
- Twig rendering requires a separately installed, security-supported Twig release; Twig `^3.27` requires PHP 8.1 or later, while the default HTML renderer remains available on PHP 8.0 (#532)

## [3.0.0] - 2026-05-28

Upgrade guide: https://github.com/softberg/quantum-php-docs/blob/master/v3.0/upgrade-guide.md

### Changed
- **BREAKING:** Refactored app bootstrapping and DI ownership model (#373):
  - Introduced `AppContext` as the central execution state holder (mode, baseDir, DiContainer, Environment, Config, Request, Response, Routes)
  - Split `Di` into a static facade delegating to an instance-based `DiContainer`, one container per application execution
  - Added `Di::set()`, `Di::has()`, and `Di::isRegistered()` for explicit service management
  - `Di::get()` now enforces a strict contract: throws if the dependency is not explicitly registered (no more implicit auto-registration)
  - Introduced `BootPipeline` and `BootStageInterface` for explicit, ordered boot sequences
  - Extracted boot stages: `LoadHelpersStage`, `LoadEnvironmentStage`, `LoadAppConfigStage`, `SetupErrorHandlerStage`, `InitHttpStage`, `InitDebuggerStage`
  - Removed `AppTrait`; all adapter boot logic moved to pipeline stages and focused private methods in `WebAppTrait`/`ConsoleAppTrait`
- **BREAKING:** Converted `Request` and `Response` from static facades to instance-based classes (#454):
  - Merged `HttpRequest`/`HttpResponse` wrapper layer directly into `Request`/`Response`
  - All request/response access now goes through `request()` and `response()` helper functions
- **BREAKING:** Refactored request/response execution flow to explicit `Response` returns (#470, #471, #472, #473):
  - Route handlers (controller actions and closure routes) must now return `Quantum\Http\Response`; non-`Response` returns now fail fast
  - Response builder methods are now fluent and return `Response`/`self` (`json()`, `html()`, `xml()`, `jsonp()`, `set()`, `setHeader()`, `setStatusCode()`, `redirect()`)
  - Redirect helpers now return `Response` (`redirect()`, `redirectWith()`) instead of terminating execution implicitly
  - Middleware pipeline is now terminal/return-driven: middleware `apply()` must return `Response`, and middleware chaining no longer returns `[Request, Response]`
  - Web adapter flow no longer relies on `stop()` for normal control flow (`OPTIONS`, 404, cache-hit, route dispatch) and now sends a returned `Response`
  - Cached view lookup now returns `?Response` directly (`ViewCache::getCachedResponse()`)
  - Console adapter normal termination no longer relies on `StopExecutionException`; `start()` now returns explicit exit codes
- **BREAKING:** Removed all static singleton patterns from core services (#381, #382):
  - Migrated all 12 first-party factories (Auth, Archive, Cache, Captcha, Cryptor, FileSystem, Lang, Logger, Mailer, Renderer, Session, View) from static instance caches to DI-managed lifetimes
  - Migrated service singletons to DI ownership: Cookie, Config, Environment, Server, AssetManager, Csrf, Database, MailTrap, Debugger, ViewCache, ErrorHandler, HookManager, ModuleLoader
- **BREAKING:** `Environment` class is no longer a static singleton (#456):
  - Uses `Dotenv::createArrayBacked()` for isolated, deterministic env loading
  - New `environment()` helper function and shorthand check methods: `isProduction()`, `isTesting()`, `isStaging()`, `isDevelopment()`, `isLocal()`
  - `env()` helper now delegates through `environment()->getValue()`
- **BREAKING:** Renamed `Quantum\\Service\\QtService` to `Quantum\\Service\\Service` (#500)
- **BREAKING:** Renamed `Quantum\\Middleware\\QtMiddleware` to `Quantum\\Middleware\\Middleware` (#500)
- **BREAKING:** Renamed `Quantum\\Migration\\QtMigration` to `Quantum\\Migration\\Migration` (#500)
- **BREAKING:** Renamed `Quantum\\Console\\QtCommand` to `Quantum\\Console\\CliCommand` (#500)

- **BREAKING:** Minimum PHP version requirement raised from 7.3 to 7.4
- Modernized codebase with PHP 7.4+ syntax using Rector:
  - Array destructuring: `list()` → `[]`
  - Arrow functions for simple closures
  - Null coalescing assignment operator (`??=`)
  - Class constant references using `::class`
  - Secure random number generation with `random_int()`
  - Modern `setcookie()` array syntax
- Updated CI pipeline to test against PHP 7.4, 8.0, and 8.1
- CI now fails on PHP warnings and deprecations for stricter quality control
- Added `declare(strict_types=1)` to all Exception classes for improved type safety
- Static analysis baseline is now PHPStan level 7

- **BREAKING:** Refactored routing system internals:
  - Routes are now represented as first-class objects (`Route`, `RouteCollection`, `MatchedRoute`)
  - Introduced `RouteBuilder` as a fluent DSL interpreter and route composition engine
  - Introduced `PatternCompiler` for centralized route pattern compilation
  - Introduced `RouteDispatcher` for explicit controller / closure dispatching
  - Route matching now produces a `MatchedRoute` object containing the route and extracted parameters
  - Routing is executed once per request; matched route is stored on the `Request`
  - Global route helper functions (`current_*`, `route_*`) now rely on `MatchedRoute` instead of legacy static route state
  - Middleware ordering is strictly prepend-based (later middleware wraps earlier)
  - Route name uniqueness is now enforced at build time

- **BREAKING:** Controller resolution behavior changed:
  - Routes no longer implicitly resolve controller class names via legacy `RouteController` logic
  - Controllers are now instantiated directly based on the handler defined in the route
  - Projects relying on legacy controller resolution or `RouteController` static state must update accordingly

- **BREAKING:** Refactored model architecture:
  - Introduced a base Model class for non-database models
  - Refactored QtModel into DbModel with persistence-only responsibilities
  - Database fetch methods (first(), findOne(), findOneBy(), get()) now return new model instances instead of mutating existing ones
  - Calling create() resets model state to ensure clean inserts
  - Database-generated primary keys are now synced into the model after save()
  - Models are hydrated only on fetch operations, not implicitly via getters
- `DbModel::save()` now automatically applies timestamps when the model uses the `HasTimestamps` trait
- `SoftDeletes` now uses model timestamp format when available (datetime/unix) for `deleted_at`
- Routing DSL now supports first-class route rate limiting via `->rateLimit(int $limit, int $interval)`.
- Middleware execution pipeline now includes a framework-level middleware stage before module middleware resolution, used for route rate limit enforcement.

### Fixed
- PHP 8.1 compatibility: Fixed null parameter deprecations in `explode()`, `parse_url()`, and `str_replace()`
- PHP 8.4 forward compatibility: Fixed implicitly nullable parameters in database and auth adapters
- PHP 8.4 forward compatibility: Added missing type hint to `SleekDbal::__get()` magic method
- Fixed deprecated `E_STRICT` constant usage in test bootstrap
- Fixed cURL error message assertions for cross-version compatibility
- Fixed SleekDB paginator query-state regression where `count()` could clear criteria before paginated data fetch on the same model instance (#514)
- Standardized `defineValidationRules(Request $request): void` across DemoWeb and DemoApi middleware templates
- Fixed OpenAPI installer route generation to return `Response` objects via `response()->...` helpers and avoid undefined response-variable usage (#520)
- Standardized `defineValidationRules(Request $request): void` in Toolkit middleware templates
- Fixed request uploaded-file parsing to preserve multiple top-level multipart file fields in both real and internal request flows (#526)
- Fixed `ModuleLoader` to skip dependency registration for modules where `enabled` is `false`, aligning dependency loading with route loading behavior (#529)

### Added
- `AppContext` class representing the runtime identity of a single application execution
- `DiContainer` instance-based dependency injection container, isolated per execution
- `BootPipeline` and `BootStageInterface` for declarative, ordered boot sequences
- `environment()` global helper and `Environment` shorthand methods (`isProduction()`, `isTesting()`, etc.)
- Lazy registration guards (`Di::register()` + `Di::isRegistered()`) at all DI call sites for explicit dependency management
- Rector as dev dependency for automated code refactoring
- Additional PHP extensions required in CI: `bcmath`, `gd`, `zip`
- PHPUnit strict testing flags: `--fail-on-warning`, `--fail-on-risky`

- **Routing test coverage**:
  - Comprehensive unit tests for route building, grouping, middleware ordering, caching, and naming
  - Unit tests for route helpers and request–route integration
  - Unit tests for dispatcher behavior with controller and closure routes

- **Cron Scheduler**: New CLI command `php qt cron:run` for running scheduled tasks
  - Task definition via PHP files in `cron/` directory
  - Cron expression parsing using `dragonmantank/cron-expression` library
  - File-based task locking to prevent concurrent execution
  - Comprehensive logging of task execution and errors
  - Support for force mode and specific task execution
  - Automatic cleanup of stale locks (older than 24 hours)
  - Full documentation in `docs/cron-scheduler.md`

- **Opt-in Model Timestamps**: Introduced `HasTimestamps` trait for `DbModel`:
  - Automatically sets `created_at` on insert
  - Automatically sets `updated_at` on insert and update
  - Supports custom timestamp column names via model constants (`CREATED_AT`, `UPDATED_AT`)
  - Supports datetime and unix timestamp formats via `TIMESTAMP_TYPE`
- **Rate Limiting**:
  - Added `RateLimit` package with contract-first architecture (`RateLimitAdapterInterface`, `RateLimiter`, `RateLimiterFactory`)
  - Added file and redis rate limit adapters
  - Added `RateLimitMiddleware` for centralized `429 Too Many Requests` enforcement
  - Added rate limit response headers (`X-RateLimit-Limit`, `X-RateLimit-Remaining`, `Retry-After`)
  - Added route-level metadata support on `Route` and `RouteBuilder` for rate limiting
  - Added unit test coverage for router integration, middleware flow, adapters, factory resolution, and exception behavior
  - Updated `DemoApi` module templates to include default API route throttling and generated `config/rate_limit.php` (#510)
- SleekDB adapter now supports related-model criteria path filtering across join depths while preserving DBAL public API (#508)

### Removed
- Support for PHP 7.3 and earlier versions
- Legacy routing static state and implicit controller resolution via `RouteController`
- `AppTrait` — replaced by boot pipeline stages and adapter-specific traits
- Static singleton patterns from all core services and factories
- `Environment::getInstance()` static singleton accessor
- `HttpRequest`/`HttpResponse` static facade wrapper classes (merged into `Request`/`Response`)
- Implicit auto-registration in `Di::get()` — all dependencies must be explicitly registered
- `RegisterCoreDependenciesStage` and `dependencies.php` — replaced by lazy registration at call sites
