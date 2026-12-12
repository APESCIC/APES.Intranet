---
name: work-on-issue
description: Work one GitHub issue on the APES Intranet milestone branch - Started comment, commits with Refs #n, Committed comment, status block. Leaves stay open until the milestone PR merges into main. Use for each leaf in a version, or when the user says "work on issue", "next issue" or /work-on-issue.
---

# Work on one issue

Cursor owns delivery (`github-milestone-completion`, `github-closeout`). This skill is the leaf loop on the **milestone branch** (slot from `composer milestone:next`). Do not open a per-issue PR into the version branch.

```powershell
$co = "C:\Users\BambieMurphy\.grok\agent-host-daemon\cursor_agent_stores\u378459303\files\skills\github-closeout\scripts"
```

## 1. Start (before writing any code)

1. Run the live preview gate (`.cursor/skills/live-preview-gate/SKILL.md`) if you haven't on this branch.
2. Read the issue: `gh issue view <n>`. Check it's in the version's milestone. **Stop and ask** if it isn't, or if it's too big (offer to split it).
3. Assign it if nobody is assigned: `gh issue edit <n> --add-assignee apescic-director`.
4. Stay on the milestone branch (`git switch <milestone branch>`, `repo-sync`).
5. Post **Started** with `Add-IssueUpdate.ps1 -Kind Started` (branch, PR, steps).

## 2. Work and progress

1. Make Conventional Commits ending `(Refs #<n>)`. Run Pint, tests and Larastan as needed. Check the change in the Herd preview.
2. Push to the milestone branch so the draft milestone PR's CI runs. No per-issue PR.
3. Post **Note** / **Decision** / **Blocked** when those events happen. Keep the milestone status block current.

## 3. Committed (do not close)

1. When Done when items are verified, post **Committed** with SHAs and what was checked.
2. Update the status block (`Update-MilestoneStatus.ps1`). The issue stays open until the milestone PR merges (`Closes #<n>`).
3. Only then start the next leaf.

## Never

- Open a per-issue PR into the milestone branch or into `main`.
- Close the issue on commit; it closes when the milestone PR merges.
- Write code before the Started comment.
- Start the next leaf before Progress sync for this one is done.
