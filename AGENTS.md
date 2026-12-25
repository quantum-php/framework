# AGENTS.md

Rules for coding agents working on the Quantum PHP Framework core (`quantum/framework`). Applications are built from the separate `quantum/project` starter, and the docs live in `quantum-php/docs`; neither is in this repository.

## Commands

- `composer install`: install dependencies.
- `vendor/bin/phpunit tests/Unit/Router/RouteTest.php`: one test file; add `--filter testMethodName` for one test.
- `vendor/bin/phpunit`: the whole suite. `composer test` runs it with coverage, as CI does. The Redis and Memcached adapter tests need those PHP extensions and running services. They empty the local Redis database 0 and the whole local Memcached after each test, so run them only against services that hold no data you need.
- `composer cs:check` / `composer cs:fix`: PHP-CS-Fixer.
- `composer phpstan`: PHPStan, level 8, on `src/`.
- `composer rector:check` / `composer rector:fix`: Rector.

## Branches and release lines

- Every minor version has a release line, a branch named `X.Y.x` (`3.2.x`), which carries all its tags (`3.2.0`, `3.2.1`, ...). `master` is the next minor after the newest line.
- The issue's milestone picks the base branch: a milestone `X.Y.Z` goes into `X.Y.x`; the minor after the newest line goes into `master`. No milestone: ask.
- A fix made on the newest release line reaches `master` through a merge-up; never write the same fix twice. Older release lines take security fixes only: each gets its own fix through the security advisory, and they are never merged up.
- A patch milestone (`X.Y.1` and later) must not break anything: no removed or renamed public name, no signature change that breaks a caller or a subclass. If the right fix breaks, say so and ask. Deprecate before removing.
- Code must run on its line's minimum PHP: 8.0 on `3.0.x`, 8.1 on `3.1.x`, 8.2 on `3.2.x` and `master`.

## Architecture rules

- An app is built by `AppFactory::create(AppType::WEB|CONSOLE, $baseDir)`. Booting and running are pipelines of stages. Add behavior as a new stage, not as code in an adapter. Adapters catch no exceptions.
- A stage implements `Quantum\App\Contracts\StageInterface` and names its context in the class docblock (`@implements StageInterface<WebContext>`). PHPStan fails if it is missing or wrong.
- Shared boot stages live in `src/App/Stages/Boot`; a stage only one adapter runs lives in `src/App/Adapters/<Web|Console>/Stages/<Boot|Runtime>`.
- Only runtime stages declare `BEFORE`/`AFTER` event constants. Boot stages declare none (a test guards this).
- A stage that calls `$context->stop()` skips the remaining stages. A pipeline's closing stage still runs, but not after a stage throws: in the web runtime that is `SendResponseStage`, which sends the response.
- Services resolve through the current `AppContext` and its container, via the `Di` facade. Resolve paths from `App::getBaseDir()`, never from the working directory.
- A package follows the same shape: `Factories/XFactory` maps an `Enums/XType` case to an adapter in `ADAPTERS`; a global helper in `Helpers/` (`cache()`, `config()`, ...) calls the factory. Copy that shape for a new adapter or package.
- A new helper file needs an entry in `composer.json` `autoload.files`, then `composer dump-autoload` (a test fails otherwise).
- Config is loaded with `config()->import(new Setup('config', '<name>'))`. A package's defaults ship in `src/<Package>/config/<name>.php`, passed as `defaultFile`.

## Style the tools do not check

- Class files start with `declare(strict_types=1);`, the standard Quantum file docblock, and a `Class X` / `@package Quantum\<Package>` docblock. Global helper files follow their neighbors.
- Order `use` imports by line length, longest first. Never reorder trait `use` lines.
- No constructor property promotion. No docblock that only repeats a native type.
- Exceptions extend `Quantum\App\Exceptions\BaseException` and are built by named static constructors (`XException::adapterNotSupported($name)`). Message templates go in the package's `Enums/ExceptionMessages.php`, formatted with `_message()`.
- Before adding a helper, class or abstraction, search `src/` for one that already does the job, and name new code after the patterns already there.

## Tests

- A test mirrors its source path: `src/Router/Route.php` -> `tests/Unit/Router/RouteTest.php`. Start from the nearest existing test and follow its style.
- Most tests extend `Quantum\Tests\Unit\AppTestCase`, which boots a web app against the fixture app in `tests/_root`. Use those fixtures, not new files on disk.
- Plain `setUp()`/`tearDown()` methods, no PHPUnit hook attributes.
- A test for a bug or new behavior must fail without the change. Run it before the change and note how it fails.
- A test must prove something: do not assert what PHP, a mock or another test already guarantees.

## Always

- Find the cause before you fix it, and keep the fix as small as possible.
- After a change, run the narrowest test path, then `composer cs:check`, `composer phpstan` and `composer rector:check`. Report only commands you really ran, with their results.
- Add a `CHANGELOG.md` entry under `## [Unreleased]` for a change users can see; a breaking change gets a `BREAKING` entry with its migration note.
- Stage only the files of the current step. Check with `git diff --cached --name-only` before every commit.

## Ask first

Stop and wait for an explicit yes before:

- a commit, a push, a pull request, or anything posted on GitHub (an issue, comment, label or milestone);
- a new class, public method, config key or helper;
- a breaking change, or one in a patch milestone;
- touching `master`, an `X.Y.x` branch or a tag;
- adding a dependency, or editing a CI workflow.

Anything other than a clear yes is a no. A yes covers the step that was asked about, nothing after it.

## Never

- Commit secrets, `.env` files or personal files (`CLAUDE.local.md`, `AGENTS.override.md`).
- Force-push or delete a release line or `master`.
- Put tool or agent attribution in a pull request title or description. (A `Co-Authored-By` trailer in a commit message is allowed, not required.)
- Work around a failing check (skipping hooks, disabling a rule, a baseline entry) instead of fixing the cause.

## Commits and pull requests

- Commit subject: `[#<issue>] <Imperative summary>`, for example `[#460] Introduce db() helper`. One change per commit.
- Branch: `issue/<n>-<slug>`, from the base branch the milestone picks.
- The pull request body starts with `Closes #<n>`, then What, Why, Changed paths and Testing. Testing lists only what CI cannot show: the new tests (and that they fail without the change), manual checks with before and after, and known gaps.
- The person who opens a pull request owns it and can explain every line of it, whatever tools wrote it.

## Flow and skills

An issue goes through these steps in order. Read each step's skill when the step starts:

1. Plan, change, check and ask for a code review: `.agents/skills/quantum-ticket/SKILL.md`, also for any code change.
2. Push, open the pull request, answer the review: `.agents/skills/quantum-pull-request/SKILL.md`.
3. Issue on the newest release line, after the merge: the merge-up into `master`, where the issue closes (maintainers): `.agents/skills/quantum-merge-up/SKILL.md`. Every merge-up, also a release's, follows that skill.
4. The follow-ups the plan found, the starter project and then the docs; they do not wait for the merge-up and start as "Follow-up tickets" in `quantum-ticket` says.
5. The issue's branches stay until its milestone is released: the cleanup after that release deletes them. Preparing a release and the cleanup (maintainers): `.agents/skills/quantum-release/SKILL.md`.

## This file

Change this file and the skills only when the maintainer asks. They state the current rules: no history, status notes, local paths, names or lessons from a single ticket. Personal instructions go in `CLAUDE.local.md` or `AGENTS.override.md`, which Git ignores.
