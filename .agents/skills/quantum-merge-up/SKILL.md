---
name: quantum-merge-up
description: >
  For maintainers of the Quantum framework: brings the changes of the
  newest release line into master (for example 3.2.x into master), with
  one merge-up pull request and the Closes lines for release-line issues.
  Older release lines take security fixes only and are never merged up.
  Use when the user asks to merge up, to bring a release line into
  master, or how many commits a line is behind.
---

# Merge-up

The rules in `AGENTS.md` apply; when this skill and `AGENTS.md` disagree, `AGENTS.md` wins.

A fix for the newest release line is written once, on that line. A merge-up carries it to `master`. It is a normal pull request from the release line itself, so nothing is merged locally and nothing is pushed by hand.

## Checklist

- [ ] 1. Count what `master` is missing
- [ ] 2. Collect the pull requests and their issues
- [ ] 3. Open the merge-up pull request
- [ ] 4. After the merge, count again

Opening a merge-up pull request needs a clear yes. Anything else is a no. Merging it is the maintainer's: they merge it with a merge commit.

## 1. Count what `master` is missing

```sh
git fetch upstream
git branch -r --list 'upstream/*.x'
git rev-list --count upstream/master..upstream/<line>
```

`<line>` is the newest release line (`3.2.x`). Only it is merged up, into `master`. Older lines take security fixes only and are never merged up.

## 2. Collect the pull requests and their issues

List the pull requests the merge-up brings in:

```sh
git log --merges --format='%s' upstream/master..upstream/<line> | grep '^Merge pull request #'
```

Without `--first-parent`, the log also shows the pull requests that older merge-ups brought in. Keep only the `Merge pull request #<n>` lines, then skip the ones that are merge-ups themselves.

For each pull request, note its number, its title and the issue from the `Closes #<n>` line of its body (`gh pr view <n> --json title,body`). GitHub links closing issues only for pull requests into `master`, so do not rely on its `closingIssuesReferences` for a release line.

## 3. Open the merge-up pull request

**Title:** `Merge branch '<line>' into master`, for example `Merge branch '3.2.x' into master`.

**Body**, exactly this shape:

```markdown
Closes #<issue>
Closes #<issue>

Merge-up of `<line>` into `master`.

Brings in:
- #<pr> <title> (#<issue>)
- #<pr> <title>
```

- One `Closes` line per issue, each on its own line: `Closes #a, #b` closes only `#a`.
- An issue closes only when the change reaches `master`, the default branch. So the `Closes` lines go into the merge-up, and only for issues still open.
- A pull request without an issue gets no `(#<issue>)`. Leave out the `Closes` block when no issue is left to close.

```sh
gh pr create --repo quantum-php/framework --base master \
  --head quantum-php:<line> \
  --title "Merge branch '<line>' into master" --body-file <file>
```

Write the body to a temporary file outside the repository.

If GitHub reports a conflict, stop and tell the maintainer which files conflict. Do not resolve it on the release line.

Never delete a release-line branch after the merge, and never use the "Delete branch" button on a merge-up pull request: its head is the release line itself.

## 4. After the merge

Count again (step 1): it is 0. Release-line issues close, and their board status moves to Done, when the merge into `master` lands; do not close them by hand.
