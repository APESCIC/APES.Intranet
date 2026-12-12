---
name: finish-version
description: Finish a version of APES Intranet once every issue is closed - write and publish the release note, merge main into the version branch, open the version PR into main, get CI green, ask the ship gate and merge once with a merge commit. Use when composer milestone:status passes, or when the user says "finish the version", "merge the milestone" or /finish-version.
---

# Finish a version (merge)

Follows `.cursor/rules/shipping.mdc`. Then `release-version` and `deploy-version`.

## Steps

1. **Check every leaf is committed.** Open leaves must be covered by `Closes` on the milestone PR (they close on merge). **Stop** if work remains: list open leaves and continue with `work-on-issue`, or ask Bambie about moving them.
2. **Sync.** `git switch <milestone branch>`, `repo-sync`, run the live preview gate.
3. **Release note.** `composer milestone:bump -- vX.Y.Z` creates `changelog/releases/vX.Y.Z.json` from its template. Write it by `docs/release-notes.md`, for the people who use the intranet. Developer-only releases are for `staff`, summary "No changes you will notice", detail in `internal_notes`.
4. **Last commit.** `chore: release vX.Y.Z (Refs #<epic>)`, setting `"published": true`. Run `php artisan changelog:validate`. Push.
5. **PR ready.** Mark the existing draft PR ready (or create it if missing): title from `composer milestone:next`, body with `Closes #<leaf>` for each leaf and `Refs #<epic>`.
6. **Checks.** `gh pr checks <pr> --watch`. Fix failures on the milestone branch. **Stop and ask** if still red after one fix attempt.
7. **Check the names.** `composer milestone:check-release -- vX.Y.Z "<Release title from composer milestone:next>"`.
8. **Ship gate.** Follow Cursor's `ship-gate` skill (summary then AskQuestion a–e). Post the answer on the Epic. Run only what was chosen, in order. After each single step, ask again with only the remaining steps.
9. **Merge.** `gh pr merge <pr> --merge --delete-branch`. Confirm with `gh pr view <pr> --json state,mergeCommit`.

## Never

- Squash or rebase into `main`. Always use Cursor's `ship-gate` before merge, release or deploy.
- Merge while a planned leaf is still missing from the PR's `Closes` list (the Epic stays open via `Refs` until close-out).
