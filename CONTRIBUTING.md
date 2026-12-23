# Contributing to Quantum PHP Framework

Thanks for your interest in contributing to Quantum PHP Framework 💡 Whether you’re fixing a bug, adding a feature, or improving docs — every contribution helps make the framework stronger.

---

## Before You Start

- Familiarize yourself with the codebase: the framework core is one Composer package, `quantum/framework`, organized by feature under `/src` (for example `src/Cache`, `src/Router`). Application modules are not part of it: they live in apps built from the starter project, and `src/Module/Templates` holds the templates the module generator creates them from.
- Start with `src/App` (how an app boots and handles a request, as pipelines of stages), then `src/Router` and `src/Model`, to understand the framework flow. 
- Check existing issues and milestones: look for tickets labeled `good first issue`, `help wanted`, or assigned to an upcoming version. 
- Don’t hesitate to open a new issue if you find something worth improving.

---

## Local Setup (Fork-Based)

Quantum consists of **two repositories** that serve different purposes:

🧩 1. `framework` **(The core framework)**

If your goal is to contribute to the core framework (e.g., routing, DI, ORM, view engine, etc.):

1. Fork the repository on GitHub and clone your fork locally:

```bash
git clone https://github.com/your-username/framework.git
cd framework
git remote add upstream https://github.com/quantum-php/framework.git
composer install
vendor/bin/phpunit
```

The Redis and Memcached adapter tests need those PHP extensions and running services; without them, only those tests fail. They empty the local Redis database 0 and the whole local Memcached after each test, so run them only against services that hold no data you need.

🚀 2. `project` **(Starter Project)**

If you want to run Quantum project locally, see how modules work, or test the framework in action, use the starter project:

```bash
git clone https://github.com/quantum-php/project.git
cd project
composer install
php qt serve
```

You should see the demo project running on `http://127.0.0.1:8000`.

---

## Development Workflow

1. Pick the base branch from the issue's milestone: a milestone `X.Y.Z` goes into its release line `X.Y.x` (for example `3.2.x`), the next minor goes into `master`. Then create a branch for the issue:

```bash
git fetch upstream
git checkout -b issue/123-short-name upstream/3.2.x
```

2. Make your changes — keep code style consistent (PSR-12, no unnecessary dependencies), prefer anonymous functions when working with callbacks to preserve `$this` context, and add or update unit tests if your change affects logic.

3. Run tests:

```bash
vendor/bin/phpunit
```

4. Run Static Analysis:

```bash
composer phpstan
```

5. Run Code Style Checks

```bash
composer cs:check
```

6. Run Rector dry-run

```bash
composer rector:check
```

7. Commit and push your branch:

```bash
git commit -m "[#123] Add SoftDeletes trait for models"
git push origin issue/123-short-name
```

### Commit Message Style

Use commit subjects that match the repository history:

- Preferred format: `[#<issue-number>] <imperative summary>`
- Keep the summary concise and scoped to one change
- Use imperative mood (`Add`, `Fix`, `Refactor`, `Remove`, `Rename`, etc.)

Examples:

- `[#504] Refactor module route loading into boot stage`
- `[#502] Add post-response request-context cleanup`
- `[#500] Rename QtCommand to CliCommand across framework and templates`

Notes:

- If your change affects behavior, public APIs, or compatibility (especially breaking changes), update `CHANGELOG.md` in the same branch/PR.

8. Open a Pull Request from your fork into the same base branch of `quantum-php/framework`. Start the description with `Closes #<issue>` (always `Closes`, not `Fixes` or `Resolves`), then describe **what** you changed, **why**, the changed paths, and **how** it was tested. Always work in a branch, never directly on `master` of your fork.

---

## Testing

Quantum uses **PHPUnit** for tests. If you add new features, make sure they include unit tests — especially for database or HTTP-related components. For in-memory testing, use SQLite in-memory databases (for example, in tests using IdiormDbal).
All contributions must also pass **PHPStan** (static analysis), **PHP-CS-Fixer** (code style), and **Rector** dry-run checks.

---

## Code Guidelines

- Code must run on the minimum PHP version of its branch: 8.2 on `3.2.x` and `master`, 8.1 on `3.1.x`, 8.0 on `3.0.x`.  
- Keep class responsibilities clear — avoid bloated classes.  
- Follow the existing directory structure
- Always document public methods.  
- Avoid breaking backward compatibility unless discussed.

---

## Modules & Components

Modules in Quantum are self-contained MVC units, generated from the templates in `src/Module/Templates`. When changing a template, keep shared logic in the framework under `/src`, and test the generated module end-to-end in the starter project (its demo commands, such as `php qt install:demo`, set one up) before submitting.

---

## Working with AI Coding Agents

If you use a coding agent (Claude Code, Codex, Copilot, Cursor, Gemini CLI or another), point it at [`AGENTS.md`](AGENTS.md): it holds the commands, branch rules, coding style and boundaries for this repository, and the step-by-step workflows are in `.agents/skills/`. Claude Code loads them through `CLAUDE.md`. Personal instructions belong in `CLAUDE.local.md` or `AGENTS.override.md`, which Git ignores.

Any tool is welcome, but the pull request is yours: read and test what the agent wrote, and be ready to explain every line of it. A change you cannot explain is not ready for review.

---

## Communication

Open a GitHub issue for discussions or questions before large changes. Use clear and respectful communication — feedback is always welcome.

---

> “Code is written once, but read many times.” Keep it clean, minimal, and purposeful.

Happy coding ⚡  
— The Quantum PHP Team
