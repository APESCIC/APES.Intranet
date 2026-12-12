# Contributing

APES Intranet is maintained by APES CIC. Set up Laravel Herd first
([docs/local-development.md](docs/local-development.md)), and check every
change at <https://apes-intranet.test> with the demo data loaded. Terms are
explained in the [glossary](docs/glossary.md).

Cursor owns how work is delivered (one milestone branch, one PR into `main`,
ship gate, release, deploy, close-out). This file describes the repo and fills
named slots. See [AGENTS.md](AGENTS.md) and [`.cursor/rules/shipping.mdc`](.cursor/rules/shipping.mdc).

## How work ships

Each milestone is one version, such as `v0.14.0`. It ships once: every leaf is
committed on one milestone branch, that branch merges into `main` once, is
tagged and released once, and is deployed to Cloudron once.

```mermaid
flowchart TD
    nextVersion["composer milestone:next"] --> milestoneBranch["Milestone branch milestone/vX-Y-Z-slug"]
    milestoneBranch --> draftPr["One draft PR into main"]
    draftPr --> leaves["Commit each leaf on the milestone branch"]
    leaves --> bump["Release note bump"]
    bump --> ready["PR ready, checks green"]
    ready --> shipGate["Bambie's ship gate"]
    shipGate --> mergeMain["One merge commit into main"]
    mergeMain --> tagRelease["Tag and GitHub release vX.Y.Z"]
    tagRelease --> deployIt["Cloudron deploy of the tag"]
    deployIt --> closeOut["Close leaves, Epic and milestone"]
```

### The names

| Item | Format | Example |
| --- | --- | --- |
| Milestone branch | `milestone/vX-Y-Z-<slug>` | `milestone/v0-14-0-rota-module-v2` |
| Commit | Conventional Commit with `Refs #<issue>` | `feat: register rota as its own module (Refs #631)` |
| Milestone PR title | `vX.Y.Z: <milestone name>` | `v0.14.0: Rota module v2` |
| Tag | `vX.Y.Z` | `v0.14.0` |
| Release title | `vX.Y.Z <milestone name>` | `v0.14.0 Rota module v2` |

`composer milestone:next` prints these for the next version. CI checks PR titles
and branch names (`milestone-version-check`). To check your branch name before
each push, run `git config core.hooksPath .githooks` once.

Never use GitHub's milestone number (such as "Milestone 7", "#7" or "M7") in a
branch, title, commit, tag or release.

Issue titles start with the type: `[Epic]`, `[Story]`, `[Task]`, `[Bug]`,
`[Chore]` or `[Spike]`.

## A worked example: one leaf on the milestone branch

Say the next version is `v0.14.0 Rota module v2`, and issue #631 is
`[Story] Register Rota as its own module`.

1. **Start.** Run `scripts\preview.ps1`, switch to the milestone branch, post a
   Started comment, then implement on that branch (no per-issue PR).

   ```powershell
   git switch milestone/v0-14-0-rota-module-v2
   ```

2. **Work.** Commit as you go, for example
   `feat: register rota as its own module (Refs #631)`. Push so the draft
   milestone PR's CI runs.

3. **Committed.** When Done when items pass, post a Committed comment with the
   SHAs. The issue stays open until the milestone PR merges into `main`.

## Finishing a version

When every leaf is committed on the milestone branch:

1. `composer milestone:bump -- vX.Y.Z` creates the release note. Write it by
   [docs/release-notes.md](docs/release-notes.md). The last commit is
   `chore: release vX.Y.Z`, setting `"published": true`.
2. Mark the draft PR ready (`vX.Y.Z: <name>` into `main`) with `Closes #<leaf>`
   for each leaf and `Refs #<epic>`, and wait for `ci` to go green.
3. Bambie answers the ship gate: a. Merge, b. Release, c. Deploy, d. Merge,
   release and deploy, e. Stop here.
4. Merge with `gh pr merge --merge` (one merge commit), tag `vX.Y.Z` on the
   merge commit, and publish the GitHub release.
5. Deploy with `gh workflow run deploy-cloudron.yml -f tag=vX.Y.Z` and
   `gh run watch`. `/healthz` must show the tag as `version` and its commit
   as `revision`.
6. Close-out posts deploy evidence, closes the Epic and the milestone, then
   sync local `main`.

In Cursor: `/finish-version`, `/release` and `/deploy`.

## Hotfixes

Only with Bambie's written approval on the issue: a `fix/<issue>-<slug>`
branch from `origin/main`, released as the next patch version through the
same merge, release and deploy steps, then `main` merged back into the open
milestone branch.
