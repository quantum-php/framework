---
name: quantum-pull-request
description: >
  Prepares, opens and follows up a pull request to the Quantum framework:
  reviews the branch against the repository rules, pushes it, writes the
  title and the body (Closes, What, Why, Changed paths, Testing), and
  answers review comments. Use when the user asks to push a branch, open
  or update a pull request, write a PR description, or reply to a review.
---

# Pull requests

The rules in `AGENTS.md` apply; when this skill and `AGENTS.md` disagree, `AGENTS.md` wins. The work before this point is in `.agents/skills/quantum-ticket/SKILL.md`.

## Checklist

- [ ] 1. Review your own branch
- [ ] 2. Push
- [ ] 3. Write the title and the body
- [ ] 4. Open the pull request
- [ ] 5. Watch CI and answer the review

Push, opening the pull request and every comment on GitHub each need their own clear yes. Anything else is a no.

## 1. Review your own branch

Read the whole diff against the base branch as a reviewer would, before anyone else does:

```sh
git log --oneline upstream/<base>..HEAD
git diff upstream/<base>...HEAD
```

- Every commit has a `[#<n>]` subject that matches its diff, and the branch holds only this issue's change.
- The checks of the ticket skill pass on the last commit. A test for a bug fails without the fix.
- `CHANGELOG.md` has the entry under `## [Unreleased]`, if users can see the change.
- No file that belongs to someone else, no debug output, no personal file.

Fix what this finds before pushing. Do not list it in the description as a known problem.

## 2. Push

Push the branch to your fork (the `origin` remote), never to `quantum-php/framework`:

```sh
git push -u origin issue/<n>-<slug>
```

## 3. Write the title and the body

**Title:** the issue tag and an imperative summary, as in the commits: `[#<n>] <Summary>`.

**Body**, in this order:

```markdown
Closes #<n>

## What
What changes, in plain sentences. Name the new or changed public API.

## Why
The problem it solves.

## Changed paths
- `src/...`
- `tests/Unit/...`

## Testing
```

- **What** describes the result, not the history of how you got there.
- **Testing** lists only what CI cannot show: which tests are new or changed, which of them fail without the change, manual or end-to-end checks with their before and after, and any gap with its reason. Do not paste test counts or the four check commands; CI runs them on the pull request.
- No tool or agent attribution, even when your tool adds a line like that by default; no local paths, no links to local notes or plans.
- A release-line issue (`X.Y.x`) closes only when the change reaches `master`, so its `Closes` line also goes into the merge-up (see `.agents/skills/quantum-merge-up/SKILL.md`). Keep it here too: it links the issue.

## 4. Open the pull request

Into the base branch the milestone picked (`X.Y.x` or `master`):

```sh
gh pr create --repo quantum-php/framework --base <base> \
  --head <your-github-user>:issue/<n>-<slug> \
  --title "[#<n>] <Summary>" --body-file <file>
```

Write the body to a temporary file outside the repository, so it can never be committed.

## 5. Watch CI and answer the review

- Watch the "Tests" and "Static analysis" workflows. A red check from this change is fixed with a new commit, never by skipping or weakening the check.
- Read each review comment against the code before answering it. Agree when the reviewer is right and fix it with a new commit; explain with evidence (the code, a test) when not. Do not resolve a thread you did not fix.
- Show every reply before posting it, and post only after a yes.
- Never force-push a branch after a review started, unless the maintainer asks for it.

After the merge into a release line, the maintainer brings it to `master` with a merge-up.
