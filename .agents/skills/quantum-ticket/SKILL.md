---
name: quantum-ticket
description: >
  Takes a Quantum framework issue from the ticket to a finished, reviewed
  branch: picks the base branch from the milestone, plans checkpoints,
  writes failing tests first, makes the change, runs the checks and
  prepares each commit for approval. Use when the user asks to start,
  plan, pick up or fix an issue (for example "start #741" or "work on
  issue 712"), or to make any code change in this repository.
---

# Working on a ticket

The rules in `AGENTS.md` apply at every step; when this skill and `AGENTS.md` disagree, `AGENTS.md` wins. Pull requests are covered by `.agents/skills/quantum-pull-request/SKILL.md`.

## Checklist

- [ ] 1. Read the issue
- [ ] 2. Pick the base branch
- [ ] 3. Create the branch
- [ ] 4. Write the plan and wait for approval
- [ ] 5. Work one checkpoint at a time, tests first
- [ ] 6. Run the checks
- [ ] 7. Ask for a code review
- [ ] 8. Push and open the pull request

Whenever a step says **wait**, only a clear yes for that step lets you go on. Anything else is a no: stop and ask.

## 1. Read the issue

- `gh issue view <n> --json title,body,milestone,labels,comments`.
- Read the code the issue is about before you trust the issue's description of it. Reproduce the problem with a test or a small probe.
- If the issue has no milestone, stop and ask which one applies.

## 2. Pick the base branch

| Milestone | Base branch | Pull request into |
|---|---|---|
| `X.Y.Z` with a release line `X.Y.x` | `upstream/X.Y.x` | `X.Y.x` |
| the minor after the newest release line | `upstream/master` | `master` |
| none | ask | ask |

- A patch milestone (`X.Y.1` and later) must not break anything. If the right fix is breaking, say so and ask to move the issue to the next minor.
- An `X.Y.0` milestone may break, with a `BREAKING` changelog entry and a migration note.

## 3. Create the branch

```sh
git fetch upstream
git checkout -b issue/<n>-<slug> upstream/<base>
git branch --unset-upstream
```

If there is no `upstream` remote, add it first: `git remote add upstream https://github.com/quantum-php/framework.git`.

One issue, one branch, one bounded change. If the working tree is not clean, stop and say what is in it; do not stash, move or commit someone else's changes.

## 4. Write the plan

Show the plan before changing any file, then **wait**. The plan has:

- **Base branch** and why.
- **Checkpoints**, numbered. Each one can be committed on its own: its tests and the checks pass without any later checkpoint. Say why each boundary sits where it does.
- **Tests per checkpoint**: which fail before the change (new behavior, the bug) and which must pass before and after (behavior to keep).
- **Docs check**: the pages in `quantum-php/docs` the change affects (search `v3.0/` for the changed names), or one line saying nothing needs documenting and why.
- **Starter project check**: what `quantum/project` needs (its `shared/config`, `.env.example`, `tests/_root`, `phpunit.xml`, `composer.json` scripts, CI workflow, README), or one line saying nothing changes and why.

Do not change code during planning, and do not propose new classes, config keys or public methods without naming them in the plan.

## 5. One checkpoint at a time

1. **Baseline.** Run the tests of the area before changing anything and note the result.
2. **Tests first.** Write the new tests and run them. A test for a bug or new behavior must fail; note how it fails. A test that pins behavior to keep must pass.
3. **Change.** Make the change, and add the `CHANGELOG.md` entry if users can see it.
4. **After.** Run the new tests and the area's tests again. All pass, and the baseline still passes.
5. **Show** the diff, both test runs and the checks (step 6), then **wait** for "commit". Before committing, `git diff --cached --name-only` must list only this checkpoint's files.

Then go to the next checkpoint. Never start one before the previous one is committed.

## 6. Run the checks

Take the scope from the diff against the base branch (`git diff --name-only upstream/<base>...HEAD` plus uncommitted changes):

1. `vendor/bin/phpunit <test paths for the changed files>`; the whole suite when the change is broad.
2. `composer cs:check`
3. `composer phpstan`
4. `composer rector:check`

Stop at the first failure. Name the command and the error, fix it if the current change caused it, and rerun. Checks never stage or commit anything. Report in this form, and only for commands you ran:

- `vendor/bin/phpunit <path>` passed: `<tests>` tests, `<assertions>` assertions
- `composer cs:check` passed
- `composer phpstan` passed
- `composer rector:check` passed

Redis and Memcached adapter tests need running services; if they fail for that reason, say so instead of calling it a pass.

## 7. Ask for a code review

After the last checkpoint is committed, ask the maintainer to run a code review of the branch (in Claude Code: `/code-review`). Report each finding with a short opinion. Fix only the findings the maintainer picks, as a new checkpoint with a test that fails without the fix.

A finding about a bug the branch did not add is not fixed on the branch and is not part of the plan: propose a separate issue for it, and create it only after a yes.

## 8. Push and open the pull request

Push and the pull request each need their own yes. Follow `.agents/skills/quantum-pull-request/SKILL.md`.

## Follow-up tickets

- **Starter project.** When the starter project check finds a needed change, propose an issue in `quantum-php/project` with the same milestone that links the core issue, and create it only after a yes. Start it after the core pull request is merged. Until the framework is released, the project's `composer.json` requires the release line (for example `"3.2.*@dev"`).
- **Docs.** When the docs check finds pages to change, propose an issue in `quantum-php/docs`, created only after a yes. Start it after the code is pushed; if there is a project ticket too, after the project pull request is merged, so the docs describe both. Branch `docs/<topic>` from `staging`, commit `docs: <description>`, pull request into `staging`. Check every statement against the code, and use only names that really exist.

Order: core, then the starter project, then the docs.

## Maintainers

When the branch exists, assign the issue (`gh issue edit <n> --add-assignee @me`) and set its Status on the "Quantum PHP Framework" project board to In Progress.
