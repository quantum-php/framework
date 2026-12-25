---
name: quantum-release
description: >
  For maintainers of the Quantum framework: prepares a release across the
  framework, the starter project and the docs (changelog check, release
  date, upgrade guide, version bump, docs release) and cleans up the
  branches afterwards. The maintainer cuts every tag and publishes every
  release. Use when the user asks to prepare, cut or ship a release
  (for example "prepare 3.2.1"), or to clean up after one.
---

# Release

The rules in `AGENTS.md` apply; when this skill and `AGENTS.md` disagree, `AGENTS.md` wins.

Agents prepare; the maintainer tags, publishes and announces. Every pull request, tag and post in this skill needs its own clear yes. Anything else is a no.

## Checklist

- [ ] 0. Check the preconditions
- [ ] 1. Check the changelog
- [ ] 2. Set the release date in the framework
- [ ] 3. Add the upgrade guide to the docs
- [ ] 4. The maintainer tags the framework
- [ ] 5. Prepare the starter project
- [ ] 6. Release the docs
- [ ] 7. Draft the announcement
- [ ] 8. Clean up

## 0. Check the preconditions

```sh
git fetch upstream --tags
gh issue list --repo quantum-php/framework --milestone <X.Y.Z> --state open
git rev-list --count upstream/master..upstream/<X.Y>.x
```

- Every issue of the milestone is merged or moved to another milestone by the maintainer.
- The merge-up is done: the count is 0.

This count is for the newest release line. An older line takes security fixes only and has no merge-up, so it skips this check.

If one of these does not hold, say which one and stop. Do not move issues or open merge-ups to make it hold.

## 1. Check the changelog

List what the line got since the last tag, and compare it with `## [Unreleased]` in `CHANGELOG.md`:

```sh
git log --merges --format='%s' <last tag>..upstream/<X.Y>.x | grep -E '^Merge (pull request #|commit from fork)'
```

Without `--first-parent`, the log also shows what older merge-ups brought in. Skip the merge-ups themselves; a `Merge commit from fork` is a security fix and needs its entry too.

Every change users can see has an entry; a breaking change has a `BREAKING` entry with its migration note. Report missing entries; adding them is a normal pull request with a yes.

## 2. Set the release date in the framework

- Branch `release/<X.Y.Z>-date` from `upstream/<X.Y>.x`.
- In `CHANGELOG.md`, `## [Unreleased]` becomes `## [X.Y.Z] - <YYYY-MM-DD>`, with a new empty `## [Unreleased]` above it. Nothing else changes.
- Pull request into `<X.Y>.x`, then, on the newest line, its merge-up into `master`.
- Before the merge-up, compare `## [Unreleased]` on `master` with this line's new `## [X.Y.Z]` section. If `master` has entries that section lacks, stop and tell the maintainer: a clean merge can still put them under the release heading.
- A change that touches no code may skip CI with `[skip ci]` in the commit message and the pull request titles, if the maintainer agrees.

## 3. Add the upgrade guide to the docs

In `quantum-php/docs`, add the section for this release to the upgrade guide, on a `docs/<topic>` branch from `staging`, pull request into `staging`. Describe only what the changelog says, with names that really exist.

## 4. The maintainer tags the framework

The maintainer tags `X.Y.Z` on `<X.Y>.x`, publishes the release on GitHub and closes the milestone. Agents may draft the release notes from the changelog section. Check that Packagist lists the new version.

## 5. Prepare the starter project

Pull request into `quantum-php/project` `master`:

- `CHANGELOG.md`: the release date.
- `.env.example`: `APP_VERSION=<X.Y.Z>`.
- `composer.json`: the `quantum/framework` constraint moves from the release line (`"<X.Y>.*@dev"`) to the released version (`"^<X.Y.Z>"`).

Stage only these lines; the clone may hold other local changes. The maintainer tags the project.

## 6. Release the docs

Pull request in `quantum-php/docs` from `staging` into `master`, closing the docs issues that waited for this release, one `Closes #<n>` per line. After the merge, check that the website's Deploy run succeeded, not only the docs workflow.

## 7. Draft the announcement

Draft a short post about what users get; the maintainer edits and posts it.

## 8. Clean up

Each part needs its own yes:

1. In each clone, switch to `master` and fast-forward it from `upstream` (docs: `origin`). Leave uncommitted files as they are.
2. List the local branches with their state: merged, or commits not in `master`. Delete the merged ones whose issue's milestone is this release or an earlier one; keep the branches of a later milestone. Show branches with unmerged work, and every stash, to the maintainer, who decides.
3. List the merged branches on the forks and in `quantum-php/docs`; the maintainer deletes them, or asks an agent to.
4. Docs `staging` is now behind `master` by the release merge: the maintainer syncs it with a pull request from `master` into `staging`.

Never delete a long-lived branch: `master`, any `X.Y.x`, or docs `staging`.
