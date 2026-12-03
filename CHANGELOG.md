# Changelog

All notable changes to this project will be documented in this file.

The format is based on Keep a Changelog.

## [Unreleased]

### Added
- `Quantum\Config\ConfigSection`, a read-only slice of the config, and `Config::section($key)`, which returns it: `config()->section('cache.redis')`. A section has `get()`, `has()`, `getBool()`, `getInt()`, `all()` and `section()`, and nothing that loads or changes values. It keeps the values it was created with; a key that is missing or not an array gives an empty section. `Config` and `ConfigSection` read with the same code, the new `ReadTrait` and `TypedValuesTrait`, so `Config` can cut out a section as well. `ConfigInterface` declares `section()`, so a class of your own that implements it must add the method (#672)
- The environment name can come from `APP_ENV` in the real environment (read with `getenv()`, then `$_SERVER`), set by the web server, the container or the shell, so the same code runs as `staging` on one server and `production` on another. The order is: a name given with `Environment::setAppEnv()` before `load()`, `APP_ENV`, `app_env` in `shared/config/env.php`, `production`. `setAppEnv()` after `load()` throws `EnvException::environmentAlreadyLoaded()`. An empty `APP_ENV`, and an `app_env` that is empty or not text, count as not set. A missing `shared/config/env.php` is no longer an error: without `APP_ENV` the environment is `production` and `.env` is loaded. A name that is empty or contains `/`, `\`, `..` or a null byte throws `EnvException::invalidEnvironmentName()` (#714)
- `php qt` commands accept a global `--env=<name>` option (also `--env <name>`, before or after the command name), which chooses the environment ahead of `APP_ENV`: `php qt core:key --env=staging` loads and writes `.env.staging`, and `php qt core:env --env=staging` creates `.env.staging` from `.env.example`. An empty `--env=` counts as not given. `php qt serve` starts the built-in server with `APP_ENV` set to the chosen environment, so `php qt serve --env=staging` serves the requests as `staging`. The console boot loads the environment once and keeps it for the command. An application command that declares its own `env` option clashes with the global one, and Symfony refuses to run it: rename that option (#714)

### Changed
- **BREAKING:** `APP_ENV` in the real environment now chooses the environment, ahead of `app_env` in `shared/config/env.php`. An application whose web server, container or shell already sets `APP_ENV` for another purpose now loads `.env.<that name>` (or `.env` for `production`), and fails with `EnvException::fileNotFound()` when that file does not exist. Remove `APP_ENV` there, or set it to the environment the application should run in (#714)
- `php qt core:env` creates the env file of the environment the application loads, chosen as for every command (`--env`, `APP_ENV`, `app_env` in `shared/config/env.php`, `production`); it always created `.env`. In a project whose `env.php` names another environment, such as `staging`, it now creates `.env.staging`. `Environment::resolveAppEnv()` and `Environment::getEnvFileName()` are public, so the command reuses the same choice and the same name check (#714)
- **BREAKING:** PHP 8.2 or newer is required: `composer.json` requires `php` `^8.2`, and CI tests PHP 8.2, 8.3 and 8.4. Applications on PHP 8.1 stay on 3.1.x. `Pipeline`, `MatchedRoute` and `RouteFinder` are `readonly` classes now; they are `final`, so nothing changes for applications (#687)
- **BREAKING:** `composer.json` requires `psr/log` `^3.0` (it allowed `^2.0`), `firebase/php-jwt` `^7.0` (it allowed `^6.0`) and, for development, `mockery/mockery` `^1.6`. An application whose own `composer.json` pins `psr/log` 2 or `firebase/php-jwt` 6 must allow the newer major. `firebase/php-jwt` 7 rejects an HMAC key shorter than its algorithm needs (32 bytes for HS256) with `Provided key is too short`; the JWT authentication signs with `APP_KEY`, so an application with a shorter key must generate a new one with `php qt core:key` (#687)
- **BREAKING:** `gumlet/php-image-resize` is updated to 3.0. `UploadedFile::modify()` works as before, numbers given as text included. The library's methods are typed now, so an application that calls `Gumlet\ImageResize` itself with values of the wrong type gets a `TypeError`. Installing the framework now requires the `gd` PHP extension, which the library always used (#687)
- **BREAKING:** `psr/simple-cache` is updated to 3.0, so the cache adapters (`FileAdapter`, `DatabaseAdapter`, `RedisAdapter`, `MemcachedAdapter`) declare its typed signatures, for example `get(string $key, mixed $default = null): mixed` and `setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool`. `getMultiple()`, `setMultiple()` and `deleteMultiple()` accept any iterable, not only an array; a value that is not iterable raises PHP's `TypeError` instead of `\InvalidArgumentException`, so `ExceptionMessages::ARGUMENT_NOT_ITERABLE` is no longer used. `get()`, `set()`, `has()` and `delete()` require the key as a string, so `cache()->get(42)` must become `cache()->get('42')`; the `*Multiple()` methods still accept numeric keys, which PHP turns into integers in arrays; any other key that is not a string raises `Quantum\Cache\Exceptions\InvalidCacheKeyException`, which implements `Psr\SimpleCache\InvalidArgumentException`. A cache adapter of your own that implements `Psr\SimpleCache\CacheInterface`, or a class that extends one of the adapters and overrides these methods, must declare the same types (#687)
- `symfony/console`, `symfony/var-dumper` and `symfony/var-exporter` are updated to 7.4, the current long-term support line. `CliCommand` already declares the signatures Symfony 7 requires, so commands that extend it need no change. The framework registers commands with `Application::addCommand()`, because Symfony 7.4 deprecates `Application::add()`; an application that calls `add()` itself logs that deprecation and should switch to `addCommand()` (#687)
- **BREAKING:** `php-debugbar/php-debugbar` is updated to 3.8. Its browser files moved to the package's `resources` folder, and the toolbar now loads one bundled file each, `dist/debugbar.min.css` and `dist/debugbar.min.js`; `php qt install:debugbar` copies them from the new folder (it copied from a folder 3.x no longer has, and reported success anyway). An application that already published the 2.x files must run `php qt install:debugbar` again, or the toolbar loads without its styles and scripts; the command now checks for the 3.x files, copies over the 2.x ones and keeps the application's own files such as `custom_debugbar.css`. It also creates `public/assets/DebugBar/Resources` when the folder is missing, and fails when the package's folder cannot be found or a file cannot be copied instead of reporting success (#687)
- **BREAKING:** `zircote/swagger-php` is updated to 7.8. It removed the static `OpenApi\Generator::scan()`, so the OpenAPI command builds the spec with `(new Generator())->generate()`; the generated `spec.json` is unchanged and still declares OpenAPI 3.0.0. The attributes in the `DefaultApi` and `DemoApi` templates work as they are. An application that calls `Generator::scan()` itself must switch to `(new Generator())->generate()` (#687)
- `vaibhavpandeyvpz/phemail`, which `MailTrap` uses to read saved emails, is updated to 2.0. Its API is unchanged, and `MailTrap` behaves as before (#687)
- The test suite runs on PHPUnit `^11.5` (a development dependency). Its tests use attributes such as `#[DataProvider]` instead of doc-comment markers, which PHPUnit 12 no longer reads (#687)
- **BREAKING:** The `single` and `daily` log adapters write the context of a log call after the message, as one line of JSON, for example `[2026-11-23 14:02:11] Info: Order paid {"order":1042}`; they ignored it, so a failed cron task lost its `exception`, `file` and `line`. A `trace` that is text stays on its own lines, an exception in the context is written as its class, message, file and line, and a context value that cannot be converted never makes the log call fail. A line without a context is unchanged. A tool that parses log lines must allow the JSON at the end, and passwords or tokens passed in the context now reach the log file. The message stays `string|Stringable`, as PSR-3 defines: `logger()->info([...])` throws a `TypeError`, so put structured data in the context, and a custom adapter that uses `LoggerTrait` must pass `formatMessage()` a string (#613)
- **BREAKING:** The hierarchy flag of `Quantum\Config\Setup`, deprecated in 3.1.2, is removed: the `$hierarchical` constructor argument, `setHierarchy()` and `getHierarchy()`. A module's config file that does not exist always falls back to `shared/config`. The constructor takes `($pathPrefix, $fileName, $module, $exceptionMessage)`, so the module and the exception message move up one position: `new Setup('config', 'app', true, 'Admin')` must become `new Setup('config', 'app', module: 'Admin')`. In a file that declares `strict_types`, the old call fails with a `TypeError`. Without it, PHP turns `true` into the module `1` and `false` into no module, which means the current request's module, and the module name becomes the exception message, so the config is read from `shared` or from the wrong module without an error. Calls that pass only the first two arguments, or the module as a named argument, are unaffected (#619)
- **BREAKING:** `Config::all()` returns the values as an array, and `[]` when the config is empty; it returned the internal `Dflydev\DotAccessData\Data` object, or `null`, through which the config could be changed without `set()`. Code that reads the result, such as `foreach (config()->all() as ...)` or `empty(config()->all())`, keeps working. Code that calls methods on it, such as `config()->all()->get('app.name')`, must use `config()->get('app.name')`, and a check for `null` must check for `[]` (#672)
- **BREAKING:** `ConfigInterface` declares `section(string $key): ConfigSection` and types `all(): array`. A class of your own that implements it must add `section()` and return an array from `all()` (#672)
- **BREAKING:** `getBool()` and `getInt()`, on `Config` and on `ConfigSection`, require the key when they are called without a default: a missing or `null` key throws `ConfigException::missingKey()` ("The config key `x` is missing."). They returned `false` and `0`. Empty text, such as `KEY=` in `.env`, counts as not set: with a default, the default is used. Before, `getInt()` threw for empty text and `getBool()` returned `false`. Pass the default when the key is optional, such as `config()->getBool('app.debug', false)`; the framework's own optional reads do (#672)
- **BREAKING:** The traits of `Quantum\Config\Config` are split by what they do: the new `ReadTrait` has `get()`, `has()`, `all()` and `section()` and is shared with `ConfigSection`; `ValueTrait` is renamed `WriteTrait` and keeps `set()`, `delete()` and `flush()`; `ConfigFileTrait` is removed, and its code (`import()`, `importIfExists()` and the file lookup) is part of `Config` again, since loading files is what `Config` is for and no other class used it. A class of your own that uses `Quantum\Config\Traits\ValueTrait` must use both new traits, and one that uses `ConfigFileTrait` must extend or use `Config`. `Config` itself is unchanged for callers (#672)
- **BREAKING:** The cache adapters (`FileAdapter`, `DatabaseAdapter`, `RedisAdapter`, `MemcachedAdapter`), the rate limit adapters (`FileRateLimitAdapter`, `RedisRateLimitAdapter`), the mailer adapters (`SmtpAdapter`, `MailgunAdapter`, `MandrillAdapter`, `ResendAdapter`, `SendgridAdapter`, `SendinblueAdapter`), the captcha adapters (`RecaptchaAdapter`, `HcaptchaAdapter`), the file log adapters (`SingleAdapter`, `DailyAdapter`), the renderer adapters (`HtmlAdapter`, `TwigAdapter`), the session adapters (`NativeSessionAdapter`, `DatabaseSessionAdapter`), the lang adapters (`Quantum\Lang\Adapters\FileAdapter`, `DeepLAdapter`, `GoogleTranslateAdapter`, as their second argument) and the auth adapters (`SessionAuthAdapter`, `JwtAuthAdapter`, as their last argument, with the whole `auth` config) take a `Quantum\Config\ConfigSection` instead of an array, and their factories pass `config()->section(...)`. Code that builds an adapter itself must wrap its array: `new RedisAdapter(new ConfigSection([...]))`. The renderer and session adapters can still be built without an argument; passing `null` is no longer accepted. The auth adapters require their config again: since 3.0.0 it was optional, so an auth adapter built without one ran with two-factor authentication off without an error; now leaving it out fails with an `ArgumentCountError`. A log adapter of your own that uses `LoggerTrait` must declare `initialize(ConfigSection $config)` instead of `initialize(array $params)`. The session `timeout` is read as a whole number, so `'1800'` works and a missing or `null` `timeout` or `table` keeps its default. The remote lang adapters read `cache.enabled` and `use_source_catalog` with the rules of `getBool()`, as before, and `cache.ttl` as a whole number: an unset `ttl` still uses the cache's default, and one that is not a whole number throws a `ConfigException`; it became `0`, so translations were silently not cached. The auth adapters read `two_fa` with the rules of `getBool()`, as before, and `otp_expires` and `session.remember_lifetime` as whole numbers, keeping their defaults (2 minutes and 30 days) when missing. The three settings are read when the adapter is built, so text that is not a whole number throws a `ConfigException` there, even while two-factor authentication is off, and before a sign-in changes anything. Before, an `otp_expires` such as `'abc'` failed with PHP's "Unknown or bad format", and a `remember_lifetime` such as `'abc'` became `0`, a remember cookie that expired at once. The SMTP `port` is read as a whole number like the cache ports: `'587'` works and `'abc'` throws a `ConfigException`; it was handed to PHPMailer as it was. A missing or empty SMTP `port`, such as `MAIL_PORT=` in the `.env` of a project created before 3.1.2, uses 25, PHPMailer's default. The `ttl` and the `port` may be given as text, such as `'600'` from an environment variable; the `ttl` failed with a `TypeError`. A `port` that is not a whole number, such as `'abc'`, throws a `ConfigException`; it became `0`, which Redis and Memcached read as their default port, so a typo connected to the default server without an error. A missing `ttl`, or a missing cache or rate limit `port`, throws a `ConfigException` that names the key (#672)
- **BREAKING:** `Environment` loads the `.env` file itself, reads through `Quantum\Environment\Traits\ReadTrait` (renamed from `ValueTrait`) and writes through the new `WriteTrait` (`updateRow()`). `EnvFileTrait` is removed: its loading methods are private methods of `Environment` now. `Environment`'s public methods and `EnvironmentInterface` are unchanged. A class of your own that uses `ValueTrait` or `EnvFileTrait` must switch to `ReadTrait` and `WriteTrait`, and declare what they use, as `Environment` does: the properties `$loaded`, `$envContent`, `$isMutable` and `$appEnv`, and the methods `getEnvFilePath()` and `getEnvFileName()`, which `WriteTrait` declares abstract (#709)
- **BREAKING:** `env_bool()` and `env_int()` (`Environment::getBool()` and `getInt()`) treat an empty `.env` value (`KEY=`, or a `KEY` line without `=`) as not set and return the default: with `TWO_FA=`, `env_bool('TWO_FA', true)` gives `true` (it gave `false`), and with `REDIS_PORT=`, `env_int('REDIS_PORT', 6379)` gives `6379` (it threw `EnvException`). Without a default they give `false` and `0`, as for a variable that is missing. A value that is not a whole number, such as `abc`, still makes `env_int()` throw, and `env()` still returns the empty string. An empty value that was meant to switch a setting off whose default is on, such as `TWO_FA=` with `env_bool('TWO_FA', true)` in the auth config of the `DemoWeb` and `DemoApi` templates, now leaves it on: write `TWO_FA=false` (#709)
- The global helper files in `src/*/Helpers` declare `declare(strict_types=1);`, as the class files do, and Rector's `SafeDeclareStrictTypesRector` checks them too; `src/Encryption/Helpers/encryption.php` follows separately. `strict_types` applies only to the calls made inside those files and to the values their functions return, so code that calls `config()`, `env()`, `cache()` or any other helper behaves the same (#712)
- The `DemoWeb` module template registers the post delete, the post image delete, the comment delete and sign-out as `POST` routes, so a link alone can no longer run them. Sign-out in the navbar and the side menu, and the "Yes" of the delete dialog, submit a form with the CSRF token. Its `Editor` middleware validates the post form only for the `create` and `amend` actions, not for every `POST`, because the delete routes are `POST` routes too. The `Toolkit` module template registers the email delete and the database row delete as `POST` routes, and its delete dialog submits a form with the CSRF token. A module generated from an earlier template keeps its `GET` routes until it is generated again or changed by hand (#719)
- **BREAKING:** `php qt core:version` renders its banner with the new `Quantum\Console\Figlet`, which reads the same FIGlet fonts from `public/assets/shared/fonts/figlet` and prints the same banner, so `povils/figlet` is no longer a dependency of the framework: it had no release since 2016 and its last version cannot be installed with Symfony Console 7. An application that uses `Povils\Figlet\Figlet` itself must require `povils/figlet` in its own `composer.json` (#688)
- The framework's helper files are listed in `autoload.files` of `composer.json`, so `config()`, `env()` and the other helpers are available as soon as `vendor/autoload.php` is included, and IDEs and static analysis see them without booting the application. The boot no longer scans `src/*/Helpers`; it still loads the application's `helpers` folder and each module's `helpers` folder, after the framework's helpers. `t()` and `_t()` declare their nullable `$params` explicitly, so loading the helpers raises no deprecation on PHP 8.4 (#650)

### Deprecated
- `shared/config/env.php` is deprecated and will be removed in 3.3.0: set the environment with `APP_ENV` in the web server, the container or the shell, or with `--env` on `php qt` commands. It still works as the fallback after `APP_ENV`. In debug mode, while the file exists, every request and every `php qt` command logs a deprecation warning through the application's error handler; outside debug mode nothing is reported (#714)

### Fixed
- The storage adapters no longer raise PHP warnings where they return `false`: `LocalFileSystemAdapter::listDirectory()` returns `false` for a folder that does not exist without calling `scandir()`, `DropboxFileSystemAdapter::put()` returns `false` when the response has no `size`, and `DropboxFileSystemAdapter::isFile()` and `GoogleDriveFileSystemAdapter::isFile()` return `false` when the metadata lacks `.tag`, `kind` or `mimeType` (#687)
- `php qt install:debugbar` copies the toolbar files through the local filesystem. It used the application's default storage, so with `fs.default` set to `dropbox` or `gdrive` it looked for the local files in the cloud and failed. Its message for an installation that is already complete reads "The debug bar is already installed" (#691)
- The `@method` annotations of the `Cache` facade declare the PSR-16 types the adapters have, so static analysis and IDEs report `cache()->get(42)`, which throws a `TypeError` at runtime. The `*Multiple()` methods document integer keys and `InvalidCacheKeyException` (#691)
- `MemcachedAdapter::set()` handles the TTL as PSR-16 and the other adapters do. A TTL of zero, or a `DateInterval` in the past, removes the item: Memcached read the resulting `0` as "never expires" and kept it. A TTL of more than 30 days is sent as an absolute time: Memcached reads a longer number of seconds as a Unix timestamp, so the item expired at once although `set()` returned `true` (#692)
- The Dropbox and Google Drive storage adapters refresh an expired access token at most once per request. The request after the refresh called the same method again without a limit, so a 401 that came back after the refresh, or a 401 from the token request itself, repeated the requests without end. When the retried request or the token request fails, the adapter throws its `Exception`. The retried request keeps its HTTP method; it was always sent as `POST` (#694)
- Dropbox refreshes the access token only for a 401 without a body or with an error tagged `invalid_access_token` or `expired_access_token`. It refreshed for every 401 with an error tag, such as `no_account` or a missing permission, and an error body that was plain text raised a `TypeError`. Any other 401 now throws the adapter's `Exception` (#694)
- The `Exception` of a failed Dropbox or Google Drive request carries a plain text error body as it is, and the HTTP client's error when the response has no body; a text body was JSON encoded, and an error body that was plain text raised a `TypeError` in the check for an expired access token (#694)
- `config()->set()` with a dotted key on an empty config, such as `set('cache.redis', [...])`, nests the value as it does on a config that has values; it stored the literal key `cache.redis`, so `get('cache.redis.port')` returned `null` (#672)
- `Environment::updateRow()` finds the line of the key as the `.env` file has it: a quoted value (`APP_NAME="My App"`, `APP_NAME='My App'`, and a double-quoted value over several lines), an empty one (`APP_NAME=""`) and a `KEY` line without `=` are replaced now; they were left unchanged in the file, and `APP_NAME=""` became `APP_NAME=new""`. A comment after the value stays. The value is written as it is given: a `$` or `\` in it, such as `$1` or `\0`, was read by `preg_replace()` as a reference to the match and changed the written value. A line that cannot be found as it was read, such as `export KEY=value` or a value with `\"` in it, is still left unchanged. When the replacement fails, `updateRow()` throws `EnvException::fileNotFound()`, as it does when the file cannot be read, and keeps the file; it wrote an empty `.env` (#709)
- **Security:** with two-factor authentication on, `SessionAuthAdapter` issues the remember-me token and cookie only after `verifyOtp()` accepts the OTP, in the browser that asked for "remember me". `signin()` issued them before the OTP step, so a remember cookie from a sign-in whose OTP was never entered signed the browser in once the owner completed an OTP sign-in elsewhere, and a failure while storing the OTP left a working remember token. With two-factor authentication off, nothing changes. Remember tokens issued before the upgrade are not revoked; clear the remember token field of your users to sign remembered browsers out (#707)
- **Security:** `SessionAuthAdapter::verifyOtp()` gives the session a new ID before it signs the user in, as `signin()` does without two-factor authentication. It kept the ID the browser had before the sign-in, so a session ID planted in the browser before a two-factor sign-in stayed valid for the signed-in user (#707)
- **Security:** a sign-in through the remember-me cookie (`SessionAuthAdapter::user()`) also gives the session a new ID before it signs the user in. It kept the ID the browser had, so a session ID planted in the browser of a remembered user stayed valid for that user once the cookie signed them in (#707)
- `SessionAuthAdapter::signout()` removes the remember-me cookie and its stored token also when the session holds no signed-in user, for example after the session expired. It removed them only for a signed-in session, so the next request signed the remembered user back in through the cookie. It still returns `true` only when it ended a signed-in session (#707)
- `SessionAuthAdapter` handles a dead remember-me cookie instead of keeping it or failing. A cookie that cannot be decrypted, for example after `APP_KEY` was changed with `php qt core:key`, made `user()` and `signout()` throw `CryptorException` ("The cipher is invalid") on every request until the cookie expired; it is now deleted and the visitor is treated as not remembered. A cookie whose token no user has, for example after the user was deleted or the token cleared, is deleted from the browser instead of being looked up on every request. A valid cookie that is refused while an OTP is pending is kept. `SymmetricEncryptionAdapter::decrypt()` rejects an IV of the wrong length with `CryptorException` before calling `openssl_decrypt()`, which raised a PHP warning that the error handler turned into an `ErrorException` (#707)
- The email list and the email page of the `Toolkit` module template failed with "The dependency `Quantum\Mailer\MailTrap` is not registered." in every request that had not sent a mail, because its `EmailService` got `MailTrap` from the container without registering it. Its constructor now registers it first, as the mailer does. A Toolkit module generated earlier keeps the old files: to get this fix and the ones below, replace its `src/Services/EmailService.php` and `src/Views/partials/email-item.php` with the files of the 3.2 template (drop the `.tpl` extension), or generate the module again (#728)
- `MailTrap::getParsedToAddresses()`, `getParsedCcAddresses()`, `getParsedBccAddresses()` and `getParsedReplyToAddresses()` return an empty array when the message has no such header; they threw a `TypeError`, so the Toolkit email list failed on a saved message without a `To` header (#728)
- The Toolkit email list takes each email's ID from its file name, which the view and delete links use; it read the ID from the `Message-ID` header, so a message without one broke the whole list, and an ID with a character such as `.` or `-` came back escaped and its links found no email. `EmailService::getEmail()` returns a new `MailTrap` for each email, so a later call no longer changes an email returned before. The list is empty instead of failing when `shared/emails` does not exist, a message without `Date` or `Subject` no longer raises PHP deprecations, and the view and delete links encode the ID, so an ID with characters such as `#`, `?` or a space works too. The list escapes the ID, recipient, subject and date it prints into the page (#728)

## [3.1.2] - 2026-11-19

### Added
- Added `RouteBuilder::patch()`, a route helper for the `PATCH` method next to `get()`, `post()`, `put()` and `delete()`. Routes declared with `add($path, 'PATCH', ...)` keep working (#653)
- Added `getBool()` and `getInt()` to `Environment` and `EnvironmentInterface`, and the `env_bool()` and `env_int()` helpers next to `env()`, to read the text values of `.env` as a boolean or an integer. `getBool()` reads `true`, `1`, `on` and `yes` as `true` and `false`, `0`, an empty value, `off`, `no` and any other text as `false`, ignoring case. `getInt()` throws the new `EnvException::invalidValue()` for text that is not a whole number. `getValue()` and `env()` still return the raw value (#615)
- Added `getBool()` and `getInt()` to `Quantum\Config\Config`, with the rules written once in the new `Quantum\Config\Traits\TypedValuesTrait`. A missing key or a key set to `null` returns the default. `getBool()` reads `true`, `1`, `on` and `yes` as `true` and every other value as `false`, ignoring case. `getInt()` throws the new `ConfigException::invalidValue()` for a value that is not a whole number. `ConfigInterface` is unchanged. The framework reads `app.debug`, `resource_cache`, `view_cache.ttl`, `view_cache.minify`, `mailer.mail_trap`, `mailer.transport_log_limit`, `lang.url_segment` and `logging.message.limit` through them, instead of `filter_var()` and `(int)`, and the `DemoApi` and `DemoWeb` module templates read `auth.two_fa` the same way. These whole-number settings now throw `ConfigException` for text such as `abc`, where `(int)` turned it into `0`; a key set to `null` now returns the default instead of `0` or `false` (#616)

### Changed
- The `DemoApi` and `DemoWeb` module templates read `remember_lifetime` and `two_fa` of the `auth` config, and the `DemoApi` template reads the Redis `port` of the `rate_limit` config, with `env_int()` and `env_bool()` instead of `env()`, so a generated module stores a real integer and boolean instead of the `.env` text. A generated module needs 3.1.2 or newer; modules that are already generated keep their config (#617)
- `LocalFileSystemAdapter::glob()` declares its return type, `array|false`, which Rector 2.8.4 requires. A class that extends the adapter and overrides `glob()` without a return type must declare it too. `LocalFilesystemAdapterInterface` is unchanged (#656)
- `CurlAdapter` is split to lower its complexity: the request body building moved to the new `Quantum\HttpClient\PostDataBuilder`, and the parsing of response headers, cookies and body to the new `Quantum\HttpClient\ResponseParser`. Its default curl options and its error state are set in private methods. The behavior and the public methods of `CurlAdapter` and `CurlAdapterInterface` are unchanged (#661)
- `Quantum\Environment\Environment` is split into a contract and traits: the new `Quantum\Environment\Contracts\EnvironmentInterface` declares its public methods, and the code moved to `AppEnvTrait`, `ValueTrait` and `EnvFileTrait` in `Quantum\Environment\Traits`. `Environment` keeps its state and `load()`. The behavior and the public methods are unchanged (#614)
- `Quantum\Config\Config` is split into traits in `Quantum\Config\Traits`: `ConfigFileTrait` (`import()`, `importIfExists()` and the file lookup), `ValueTrait` (`get()`, `has()`, `set()`, `delete()`, `all()` and `flush()`) and the existing `TypedValuesTrait`. `Config` keeps its state and `load()`. The behavior, the public methods and `ConfigInterface` are unchanged (#673)
- The `DemoWeb` and `DemoApi` module templates read their texts from topic files instead of one `common` file: `pages`, `auth`, `account`, `posts`, `comments`, `actions` and `lang`, for example `t('auth.signin')` instead of `t('common.signin')`. The keys the core reads by name stay in `common`: `activate_account`, `reset_password`, `otp`, `pagination.next`, `pagination.prev` and the field labels the validator reads as `common.<field>`. The two flash messages of the `DemoWeb` comment controller, `comment_added` and `comment_deleted`, were called but never defined; they are now `comments.added` and `comments.deleted`, with texts in the skeleton. A generated module needs the matching lang files from the `quantum/project` skeleton of 3.1.2 or newer; modules that are already generated keep their calls (#644)

### Deprecated
- The hierarchy flag of `Quantum\Config\Setup` is deprecated and will be removed in 3.2.0, when the fallback from a module's config file to `shared/config` will always be on: the `$hierarchical` constructor argument, `setHierarchy()` and `getHierarchy()`. Passing the argument or calling `setHierarchy()` raises `E_USER_DEPRECATED`; `getHierarchy()` is marked `@deprecated` only, because `Config` still calls it. The constructor argument is now `?bool` with `null` as the default, which means `true`; behavior is unchanged. To pass a module without the argument, use `new Setup($pathPrefix, $fileName, module: $module)` (#618)

### Fixed
- `cacheable()` on a route or a group works again: it had no effect since 3.0.0. When the request is prepared, the route's setting overrides the global `resource_cache` switch for that route, so `cacheable(true)` caches the page when `resource_cache` is off and `cacheable(false)` does not cache it when `resource_cache` is on, and its TTL, when given, replaces `view_cache.ttl`. Routes without `cacheable()` follow `resource_cache` as before (#681)
- `LangFactory::resolve()` returns the cached adapter before it detects the language, so `_t()` and `current_lang()` no longer repeat the query-parameter, URL-segment and `Accept-Language` checks on every call, and no longer throw `LangException::misconfiguredDefaultConfig()` when an adapter is already cached. No public signature changes (#654)

## [3.1.1] - 2026-11-03

### Added
- Added `Response::back()` and the `back()` helper, which redirect to the referrer and fall back to `base_url()` when the request has none, or when the referrer is not on the application origin (same scheme, host and port), which is compared with `base_url()`: behind a proxy that terminates TLS, or where the `Host` header is not pinned, set `app.base_url`. They take the old input to keep for the next request, read with `old()` as after `redirectWith()`, and an optional status code (`back($data, $code)`) (#540)
- The `DemoWeb` About page asks visitors to star Quantum on GitHub, at the top of the page: a button that links to `https://github.com/quantum-php/framework`, with the current star count from a shields.io badge, which the browser loads from the internet. The texts are translation keys, `common.star.message`, `common.star.button` and `common.star.badge_alt`, which the starter project adds to its `common` lang files in English and Spanish; until a project has them the page shows the key names. Modules generated before keep their page (#542)

### Changed
- **BREAKING:** Converted the constant classes `ReservedKeys`, `AuthKeys`, `Pagination` and the database `Type`, `Key` and `Relation` to PHP enums, and moved the table actions of `Table` into the new `TableAction` enum (#612). An enum case is not its value, so code that needs the text or number reads `->value`, and text that comes from outside is turned into a case with `::from()` or `::tryFrom()`:
  - `ReservedKeys`, `AuthKeys`, `Pagination`, `Type`, `Key` and `Relation` are string-backed enums with the same case names and values, so `Relation::BELONGS_TO`, `Type::INT` and `Key::INDEX` are written as before. An application that uses a case as an array key, compares it with text, or passes it to a `string` parameter must add `->value`, for example `$this->keyFields[AuthKeys::USERNAME->value]`. Code that reads the constants with `ReflectionClass::getConstants()` uses `AuthKeys::cases()`.
  - `Table::addIndex()` takes `Key` and `Table::setAction()` takes `TableAction`, and no longer accept text: `addIndex('name', 'unique')` throws a `TypeError`; write `Key::UNIQUE`. A subclass of `Table` that overrides these methods must declare the enum types.
  - `Table::addColumn()`, `Table::modifyColumn()` and `Column::__construct()` accept a `Type` case or the type as text. A text type is used as before, in upper case, so any SQL type name still works (`'integer'`, `'bigint'`, `'mediumtext'`), including those that `Type` has no case for. A subclass that overrides them must declare `Type|string`.
  - `Table::CREATE`, `Table::ALTER`, `Table::DROP` and `Table::RENAME` are removed: use `TableAction::CREATE`, `TableAction::ALTER`, `TableAction::DROP` and `TableAction::RENAME`.
  - The `type` of a model relation must be a `Relation` case. The text `'hasOne'` is rejected with the message "Relation type `hasOne` is not supported"; write `Relation::HAS_ONE`. `ModelException::unsupportedRelationType()` accepts a `Relation` or text.
  - `Pagination` keeps the four names (`PAGINATION_CLASS`, `PAGINATION_CLASS_ACTIVE`, `PER_PAGE`, `PAGE`) as a string-backed enum, read with `->value`. The numbers `FIRST_PAGE_NUMBER`, `MINIMUM_PAGE_ITEMS_COUNT` and `EDGE_PADDING` moved to `PaginationLimit`, an enum that holds them as constants, read without `->value`.
  - The adapter types, `StatusCode`, `ContentType`, `Env`, `ExitCode` and the `ExceptionMessages` classes stay constant classes.
- The `DemoWeb` and `Toolkit` module templates redirect back with `back()` instead of `redirect(get_referrer() ?? base_url())` and `redirectWith(get_referrer() ?? base_url(), $data)`, so generated code gets the same-origin check. Modules generated before keep their code (#541)
- Twig is a required dependency again: `twig/twig` `^3.27` is in `require` and no longer only suggested, which reverses the 3.0.3 change that made it optional while the framework supported PHP 8.0 (#532). Twig `^3.27` needs PHP 8.1, the minimum since 3.1.0. An application that pins an older Twig must allow `^3.27`. Removed `RendererException::twigNotInstalled()` and the check in `TwigAdapter` that threw it when Twig was missing, and the Twig tests no longer skip (#626)
- The test suite runs on PHPUnit `^10.5` (a development dependency) and `phpunit.xml` uses its schema. It now sets `error_reporting` to `-1`: it was the text `E_ALL & ~E_DEPRECATED`, which PHP reads as `0`, so every PHP warning was hidden in the tests (#622)
- `EnvCommand::exec()`, `Environment`, `Config` and `ViewCache` read the base directory once where they asked for it several times, and `LoadHelpersStage` builds the module helpers path with `modules_dir()`. No behavior change (#633)

### Fixed
- `php qt core:env` no longer prints `.env is successfully generated` and no longer tries to copy the file when `.env.example` is missing: it stops after the error message (#622)
- `flush()` of the session adapters no longer raises a warning when no session is active, so calling it twice, or before a session was started, no longer throws (#622)
- `listDirectory()` of the Dropbox and Google Drive adapters returns `false`, as its contract says, when the API response has no `entries` or `files`. It could return `null` when PHP warnings were not reported (#622)

## [3.1.0] - 2026-10-24

### Added
- Added `Request::expectsJson()`: true when the `Accept` header lists a JSON media type (`application/json` or a `+json` type, parameters and case ignored), or for an AJAX request that accepts any content type (#581)
- Added lifecycle events for the web and console runtime: the runtime stages declare `web.preflight`, `web.route`, `web.not_found`, `web.prepare`, `web.dispatch`, `web.send` and `console.command`, each with `.before` and `.after`, and the `Pipeline` dispatches them with the runtime context as a named `context` payload. A stage that does not run dispatches nothing, a stage that throws dispatches no `.after`, and the closing `web.send` events also follow an OPTIONS or not found response. Boot stages declare no events. `console.command.after` fires only with a Symfony application that does not exit after the command (#536, #538)
- Added adapter-based Lang provider support with `DeepL` and `Google Translate` adapters plus shared remote request/caching infrastructure (#533)
- Added the `is_web_app()` and `is_console_app()` helpers, which tell whether the running application is the web app or the console (#593)

### Changed
- **BREAKING:** Took the debugbar out of the app flow and out of the packages that feed it (#539): no package outside `Quantum\Debugger` references it. Each package keeps its own state, and `Debugger::render()` reads it when the toolbar renders: every tab shows the entries written with `debugbar()->addToStoreCell()`, followed by the event listeners, the matched route and the rendered view, the query log, the log messages and the mailer transport log as they are at that point. The debugger store keeps only those direct writes, and the debugbar builds no database connection or mailer the request did not use.
  - Removed `InitDebuggerStage` (`Quantum\App\Stages\InitDebuggerStage` in 3.0.3) from the web boot. The debugger store creates a tab on its first write; code that wants the tabs up front can call `debugbar()->initStore()`.
  - The `events` tab lists the listeners registered when the toolbar renders, so listeners added later in the request, for example in a controller, are listed too.
  - `View::__construct()` no longer takes a `Debugger`: it is `(Renderer, AssetManager, ViewCache)`. Code that gets the view through `view()` or `ViewFactory` is unaffected. Added `View::getViewFile()`, the last view rendered with `render()`.
  - `MessageAdapter`, the logger in debug mode, keeps its messages in memory (`getMessages()`) instead of writing them into the debugger store, and no longer reads `$context['tab']`: a message logged with a tab is listed in the `messages` tab, and `debugbar()->getStoreCell('messages')` returns only direct writes. It keeps the last `logging.message.limit` messages (default `1000`, `0` keeps every message) and drops the oldest (#593).
  - `MailerInterface` gains `getTransportLog()`, implemented in `MailerTrait`: the errors of failed sends and, for SMTP in debug mode, the exchange with the server. A custom adapter that implements the interface without the trait must add it. A failed send is still logged as a warning. At the start of each send the log is cut to its last `mailer.transport_log_limit` lines (default `1000`, `0` keeps every line), so it holds at most the limit plus the lines of the send in progress (#593).
- **BREAKING:** Reworked the app boot and runtime into pipelines of stages that the adapters run in explicit steps (#537, #538, #575, #576, #579, #583, #589, #593):
  - `AppInterface` gains `boot()`. The adapter constructors only store the context, and `AppFactory` calls `boot()` right after creating the adapter, so `AppFactory::create(...)->start()` is unchanged. Code that creates an adapter directly must call `boot()` before `start()`.
  - Removed the `AppAdapter` base class and the `WebAppTrait` and `ConsoleAppTrait` traits: `WebAppAdapter` and `ConsoleAppAdapter` implement `AppInterface` directly and moved to `Quantum\App\Adapters\Web` and `Quantum\App\Adapters\Console`. The stages are grouped by the adapter that runs them: the boot stages both adapters run in `Quantum\App\Stages\Boot`, the others in `Quantum\App\Adapters\Web\Stages\Boot`, `...\Web\Stages\Runtime`, `...\Console\Stages\Boot` and `...\Console\Stages\Runtime`. Code that goes through `AppFactory` is unaffected; code that references these classes directly must update its imports.
  - Replaced `BootPipeline` and `BootStageInterface` with one generic `Quantum\App\Pipeline<TContext>`, which runs `StageInterface<TContext>` stages in order and dispatches the `BEFORE`/`AFTER` events they declare. The context type is a PHPDoc template checked by PHPStan: a stage states it with `@implements StageInterface<AppContext>` (or `WebContext`, `ConsoleContext`) and takes `process(AppContext $context)`. A stage that calls `stop()` on the context ends the run; an optional closing stage, the second constructor argument, runs last, also after a stop, but not after a stage throws.
  - `AppContext` keeps `getBaseDir()`, `getContainer()`, `getEnvironment()` and `getConfig()`, and carries the state of a run: `stop()`, `isStopped()`, `getExitCode()` and `setExitCode()`. Removed `AppContext::getRequest()`, `getResponse()` and `getRoutes()`: use `WebContext::getRequest()` and `WebContext::getRoutes()`, and `response()` for the shared response. `AppContext` also records the app type: its constructor takes a third, required `$type` (`AppType::WEB` or `AppType::CONSOLE`) and `getType()` returns it. `AppFactory` passes it; code that creates an `AppContext` itself must pass it too.
  - The new `WebContext` and `ConsoleContext` extend `AppContext` with the same base directory, container and app type. `WebContext` reads the request, the routes and the view cache from the container and stores the response to send; `ConsoleContext` reads the Symfony `Application`, the input and the output from the container.
  - The web runtime runs the preflight, route resolution, not found, prepare and dispatch stages, with `SendResponseStage` as its closing stage. Behavior is unchanged.
  - The console boot registers the Symfony `Application`, the input and the output in the container (`InitConsoleStage`), loads the helpers, registers the core commands, loads the environment, the config and the error handler, names the application from `app.name` and `app.version` (`UNKNOWN` without them), and registers the app commands last, so their constructors can use `env()` and `config()`. The console runtime runs the command and rejects a missing or unknown one. Registration goes through the new `Quantum\Console\CommandRegistrar`. Removed `ConsoleAppAdapter::createApplication()`: get the application with `Di::get(Application::class)`.
  - The console no longer decides by the `core:env` command name. Added `CliCommand::$requiresEnvironment` (default `true`) with `CliCommand::requiresEnvironment()`. When the `.env` file is missing or malformed, the new `ResolveEnvironmentStage` stops the boot for a core command that sets it to `false` (`core:env`) and for Symfony's `list` and `help`, so they still run; every other command fails with the exception of the environment file. With a valid `.env`, `core:env` now runs the full boot. A core command constructor must not use the environment or any config, since the core commands are registered before the environment is loaded.
  - The console no longer makes the environment mutable for every command. `core:key` and the toolkit installer already do it themselves; a command outside the framework that calls `environment()->updateRow()` must call `setMutable(true)` first, or it gets `EnvException::environmentImmutable()`.
- **BREAKING:** Replaced the `Quantum\Hook` package with `Quantum\Event` (#536):
  - `hook()` is now `event()`; `on()` and `fire()` are now `listen()` and `dispatch()`, and no aliases remain. Listeners receive one named payload array, which is empty when none is given.
  - Event names no longer need to be registered, so `shared/config/hooks.php` is no longer read; dispatching a name without listeners does nothing and an empty name throws `EventException`.
  - Listeners stay registered after `dispatch()` instead of being removed after the first call.
  - Listeners can be registered from app helper files, which load before the config and before any runtime event.
  - Removed the unused `hooks_dir()` helper and renamed the debugger tab constant `Debugger::HOOKS` to `Debugger::EVENTS`; the debugbar tab is now `events` and lists only events that have listeners.
- **BREAKING:** Removed `Quantum\Loader` and moved its responsibilities to their owning packages (#535):
  - Moved `Setup` to `Quantum\Config\Setup`; required config failures now use `ConfigException`, and optional imports use `Config::importIfExists()`.
  - Config paths resolve from the application base directory, independent of the process working directory.
  - `Environment::load()` no longer accepts `Setup`, reads only `shared/config/env.php`, and reports missing files with `EnvException`.
  - App boot now loads component, app, and module helpers directly.
- Corrected cache adapter deserialization exception handling and `ModelCollection` key type declarations (#570)
- Refactored `HttpClient` internals behind explicit `CurlAdapter` and `MultiCurlAdapter` wrappers while preserving the existing facade methods and keeping `php-curl-class` as the underlying transport for this phase (#534)
- Replaced the single-request `HttpClient` `CurlAdapter` execution path with native PHP cURL (#566)
- Replaced the multi-request `HttpClient` `MultiCurlAdapter` execution path with native PHP multi-curl and removed the `php-curl-class` dependency while preserving facade, factory, helper, callback, and response aggregation behavior (#567)
- Refactored the Lang package to resolve adapter instances through `LangFactory` configuration and load file translations lazily on first use instead of preloading them during web boot (#533)
- **BREAKING:** Reshaped Lang configuration so `lang.default` now selects the adapter, locale fallback moved to `lang.default_locale`, and the unused `lang.enabled` toggle was removed (#533)
- **BREAKING:** Removed `Lang::isEnabled()` from the public Lang API because it no longer affected runtime behavior (#533)
- Applied the pending Rector refactors across `src/` (null-coalescing assignment for lazy initialization, explicit `instanceof` checks instead of truthiness checks on nullable objects, native return types on `env()`, `CurlAdapter::getId()` and `CurlAdapter::getResponseCookies()`) and added `composer rector:check` to the CI workflow after PHPStan (#587)
- In debug mode the console logs to the configured adapter, or the one a caller asks for, at every level. Before, debug mode always used the in-memory `message` adapter, so the console's log lines were never written anywhere, and `CronManager`'s `single` logger was replaced too. The web app keeps the `message` adapter for the debug toolbar (#593)
- The error handler chooses the console or the web output by the app type instead of checking `PHP_SAPI`; `php qt`, `php -S` and PHP-FPM behave as before (#593)
- **BREAKING:** Raised the minimum supported PHP version from `8.0` to `8.1` (#595). Applications on PHP `8.0` stay on 3.0.x.
  - CI tests PHP `8.1`, `8.2` and `8.3`. PHPStan analyses the code as PHP `8.1`, and Rector uses its PHP `8.1` level set.
  - `ResponseHeaders` (`offsetGet()`, `current()`, `key()`: `mixed`) and `DatabaseHandler::gc()` (`int|false`) declare the return types PHP `8.1` expects. Without them each raised a deprecation when the class loaded. A class that extends them and overrides these methods must declare compatible return types.
  - Applied the PHP `8.1` syntax Rector proposes: first-class callable syntax (`array_map(trim(...), $items)`, `$this->handleError(...)`) and `readonly` for 84 private properties that are only assigned in the constructor, so subclasses are unaffected. `ErrorHandler` registers closures with `set_error_handler()` and `set_exception_handler()` instead of array callables (#601).
- **BREAKING:** Moved `symfony/console`, `symfony/var-dumper` and `symfony/var-exporter` to the `^6.4` line and dropped `symfony/polyfill-php73`. An application that subclasses Symfony classes may need the stricter return types of Symfony 6 (#596)
- Allowed `psr/log` `^2.0 || ^3.0`. The nine PSR-3 methods of `Logger` declare `string|Stringable $message`. An override that keeps no parameter type or declares `string|Stringable` still works; PHP rejects one that narrows it, for example to `string`, as it did before (#599)
- **BREAKING:** The API module templates describe the OpenAPI documentation with `#[OA\...]` attributes instead of `@OA\...` docblocks, and `doctrine/annotations` is no longer a dependency (#597). The `DefaultApi` and `DemoApi` templates now document version `3.x`.
  - Modules generated before 3.1 keep their `@OA` docblocks, and without `doctrine/annotations` `install:openapi` fails with `Required @OA\PathItem() not found`. Convert them to attributes (`use OpenApi\Attributes as OA;` and `#[OA\Get(...)]`), or require `doctrine/annotations` in the application.
  - This replaces the 3.0.3 note that kept OpenAPI on annotations for the PHP `8.0` baseline.
- **BREAKING:** The error handler logs a reported deprecation (`E_DEPRECATED` or `E_USER_DEPRECATED`) as a warning (`<message> in <file>:<line>`) and lets the script go on, instead of throwing an `ErrorException` that stopped the request. Other reported errors still throw. Idiorm's query logging in debug mode raised such a deprecation on PHP `8.1` for every `NULL` bound value (#598)

### Fixed
- The page not found response is JSON for every client that asks for JSON, not only when the `Accept` header is exactly `application/json`: clients such as axios (`application/json, text/plain, */*`), a `charset` parameter, `+json` types and AJAX requests used to get the HTML page. `page_not_found_response()` decides with `Request::expectsJson()` and takes an optional request (#581)
- `core:env` now looks for the existing `.env` in the application base directory, so running it from another working directory asks for the confirmation instead of silently overwriting the file (#575)
- The file rate limiter creates the missing parent folders of its `path` (for example `cache/data` when `cache/` does not exist), instead of failing every request that goes through the rate limit middleware with `mkdir(): No such file or directory` (#585)
- The debugbar `routes` tab shows the matched route again (methods, pattern, module, controller, action or `Closure`, name, group, prefix, middlewares and params) next to the rendered view; since 3.0.0 it showed only the view path (#539)
- The debugbar `queries` tab lists the queries the request ran; it has been empty since 2.6.0 (#539)
- `SmtpAdapter` records the SMTP exchange in debug mode: it checked `config()->get('debug')`, which is never set, instead of `app.debug`, so the exchange never reached the `mails` tab (#539)
- Idiorm keeps no query log when debug mode is off. It received `app.debug` unconverted, and `DEBUG=false` from `.env` arrives as the text `"false"`, which PHP reads as true, so every query was kept in memory, also in production (#593)
- `mailer.mail_trap` set from `.env` is read as a boolean: `MAIL_TRAP=false` arrives as the text `"false"`, which kept every mail in the trap instead of sending it (#593)
- A "remember me" login works with `REMEMBER_LIFETIME` set in `.env`: the session auth adapter passed the text on to `Cookie::set()`, which takes an `int`, and threw a `TypeError` (#593)
- The Redis and Memcached cache adapters and the Redis rate limiter accept a `port` set from `.env`: `Memcached::addServer()` takes an `int` and threw a `TypeError` for the text (#593)
- `DatabaseHandler::gc()` returns the number of deleted sessions, as `SessionHandlerInterface::gc()` documents. It returned `0` after any successful delete and `false` when SleekDB had nothing to delete (#595)
- `install:openapi` creates the `resources` folder of a module that has none, for example one generated from the `DefaultApi` template, and the `public/assets/OpenApiUi` folder, instead of failing with `mkdir()` and `copy()` errors (#606)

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
