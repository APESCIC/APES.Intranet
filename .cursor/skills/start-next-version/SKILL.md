---
name: start-next-version
description: Start or resume the next version of APES Intranet - live preview gate, find the next milestone, create or update its milestone branch, open one draft PR into main, then work leaves on that branch. Use when the user says "complete the next version", "next version", "start the milestone", "resume the milestone" or /next-version.
---

# Start the next version

Cursor owns delivery (`github-milestone-completion`). This skill starts the version using the named slots from `composer milestone:next`.

## Steps

1. **Live preview gate.** Follow `.cursor/skills/live-preview-gate/SKILL.md`. Stop if it fails twice.
2. **Find the version.** Run `composer milestone:next` and show its output.
   - **Stop and ask** if it fails, prints a warning about the milestone, or names a different milestone than the user asked for.
3. **Milestone branch.** Use the printed "Milestone branch".
   - Missing: `git switch -c <branch> origin/main`, then `git push -u origin HEAD`.
   - Exists: `git switch <branch>`, then merge `origin/main` (merge commit, never rebase).
   - Then `git merge --no-edit origin/dependencies` and push.
   - **Stop and ask** on any merge conflict. Call `SetActiveBranch`, then run the preview gate again.
4. **Plan and draft PR.** One CreatePlan for the whole version. Open one draft PR into `main` early (`Closes` leaves, `Refs` Epic).
5. **Work each leaf** with `work-on-issue` (commits on the milestone branch only), in planned order. Don't ask between issues. Stop only for a failure or blocker the plan doesn't settle.
6. **Hand over** to `finish-version` when every leaf is committed and ready for the release note / ship gate.

## Never

- Use GitHub's milestone number in a name.
- Rename the Project coordinator chat (title stays `Next version plan – APES.Intranet` unless Bambie asks).
- Open per-issue PRs into the milestone branch or `main`.
- Bump the version for one issue.
