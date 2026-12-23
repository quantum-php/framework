---
name: quantum-merge-up
description: >
  For maintainers of the Quantum framework: brings the changes of each
  release line into the next one, from the oldest line up to master
  (for example 3.1.x into 3.2.x, then 3.2.x into master), with one merge-up
  pull request per step and the Closes lines for release-line issues.
  Use when the user asks to merge up, to bring a release line into the
  next one or into master, or how many commits a line is behind.
---

# Merge-up

The rules in `AGENTS.md` apply; when this skill and `AGENTS.md` disagree, `AGENTS.md` wins.

A fix is written once, on the oldest line that has the bug. A merge-up carries it to every newer line. It is a normal pull request from the release line itself, so nothing is merged locally and nothing is pushed by hand.

## Checklist

- [ ] 1. Count what each line is missing
- [ ] 2. Collect the pull requests and their issues
- [ ] 3. Open one merge-up pull request
- [ ] 4. After the merge, go to the next step up

Opening a merge-up pull request needs a clear yes. Anything else is a no. Merging it is the maintainer's: they merge it with a merge commit.

## 1. Count what each line is missing

```sh
git fetch upstream
git rev-list --count upstream/3.2.x..upstream/3.1.x
git rev-list --count upstream/master..upstream/3.2.x
```

Use the maintained lines that exist (`git branch -r --list 'upstream/*.x'`). Work from the oldest step with a non-zero count. One step at a time: a line goes into the next line only, never straight into `master` past a newer line.

## 2. Collect the pull requests and their issues

List the pull requests the step brings in:

```sh
git log --merges --format='%s' upstream/<next>..upstream/<line> | grep '^Merge pull request #'
```

Without `--first-parent`, the log also shows the pull requests that earlier merge-ups brought in from older lines. Keep only the `Merge pull request #<n>` lines, then skip the ones that are merge-ups themselves.

For each pull request, note its number, its title and the issue from the `Closes #<n>` line of its body (`gh pr view <n> --json title,body`). GitHub links closing issues only for pull requests into `master`, so do not rely on its `closingIssuesReferences` for a release line.

## 3. Open one merge-up pull request

**Title:** `Merge branch '<line>' into <next>`, for example `Merge branch '3.2.x' into master`.

**Body**, exactly this shape:

```markdown
Closes #<issue>
Closes #<issue>

Merge-up of `<line>` into `<next>`.

Brings in:
- #<pr> <title> (#<issue>)
- #<pr> <title>
```

- One `Closes` line per issue, each on its own line: `Closes #a, #b` closes only `#a`.
- An issue closes only when the change reaches `master`, the default branch. So the `Closes` lines go into the merge-up that reaches `master`, and only for issues still open. A merge-up into another release line has no `Closes` lines.
- A pull request without an issue gets no `(#<issue>)`. Leave out the `Closes` block when no issue is left to close.

```sh
gh pr create --repo quantum-php/framework --base <next> \
  --head quantum-php:<line> \
  --title "Merge branch '<line>' into <next>" --body-file <file>
```

Write the body to a temporary file outside the repository.

If GitHub reports a conflict, stop and tell the maintainer which files conflict. Do not resolve it on the release line.

Never delete a release-line branch after the merge, and never use the "Delete branch" button on a merge-up pull request: its head is the release line itself.

## 4. After the merge

Count again (step 1). If the next line is now ahead of the one after it, the next step up starts here, again with its own yes. Release-line issues close, and their board status moves to Done, when the merge into `master` lands; do not close them by hand.
