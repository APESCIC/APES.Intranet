# Rota

The Rota module (`modules/rota`, v0.1.0) lives at `/rota` and depends on
Operations. It owns rotas, shift templates, availability, open-shift claims,
swaps, organisation rosters and the calendar workspace introduced in v0.14.0.
Clock-in, timesheets, tasks, forms and checklists stay in
[Operations](../operations/README.md).

## Who can do what

Permissions use `rota.view`, `rota.manage` and `rota.manage_all`
(`modules/rota/src/RotaPermissions.php`). Grants are seeded from
`RotaPermissionsSeeder`, which maps legacy `operations.rota.*` names for
deploys that still reference the old prefix.

| Ability | Members | Supervisors | Management / HR | Admin |
| --- | --- | --- | --- | --- |
| My shifts, claim open shifts, ask to swap | Yes | Yes | Yes | Yes |
| Open the calendar and person-by-day week table (read only) | Staff | Own team | All | All |
| Shift templates, build weeks, publish, archive | | Own team | All | All |
| Rosters (add and remove members) | | Own team | All | All |
| Approve claims and swaps | | Own team | All | All |

Supervisors manage sites linked to their profile team. Management, HR and admin
pair `rota.manage` with `rota.manage_all` for every team. Staff may read the
week table but cannot publish, copy or edit cells. Volunteers, students and
legal see **My shifts** only; they do not open the manager week workspace.

Nobody approves their own claim or swap. Volunteers and students cannot claim a
shift unless they are on the site roster (see Rosters below).

## Sites and navigation

Operations **site** records (Reptile house, Main Shelter and so on) still back
each rota week. Organisation **Site** units in People define usual sites for
teams and roster labels. The Staff menu shows **Work** (clock, timesheets,
tasks, checklists, forms) and a separate **Rota** section linking to `/rota`.

Managers with `rota.manage` land on **This week's calendar** when a draft or
published week exists for the current week; add `?skip_week_redirect=1` or
choose **My shifts** to stay on the member landing page.

## Calendar workspace (`/rota/calendar`)

The calendar is the main manager view (v0.14.0+).

1. **Views** — Week (default), month, day and agenda. View tabs use real links
   with `aria-current="page"` on the active tab.
2. **Date changer** — Previous, Today and Next, plus optional date and ISO week
   inputs with visible labels (screen-reader-only labels on the pickers).
   Arrow keys move the range when focus is on the calendar region
   (`data-rota-calendar-keyboard`).
3. **Layouts** — By person (sticky person column, horizontal scroll on wide
   screens) or by shift. Dual-team members appear once in the person grid.
4. **Filters** — Division, department, team, organisation site and internal
   location narrow the grid; filters apply on submit and keep the current view,
   date and layout.
5. **Publish per week** — Publishing from the month view or week workspace
   emails members for that week only; other draft weeks are unchanged.
6. **Narrow screens** — At ≤40 rem the legacy week table switches to a day
   carousel with Previous and Next day. Claim controls stay usable at 390 px
   (24.375 rem) in the calendar markup.

Create a draft week from the calendar when no week exists for the chosen site
and Monday start date.

## Person-by-day week table (`/rota/weeks/{id}`)

The week workspace matches pre-v0.14 behaviour: templates and one-off shifts,
copy day and copy week, hours totals, Working Time planning warnings
(guidance only), print, CSV export, publish and clash warnings with approved
leave blocking assignment. Add and edit shift dialogs use the native `<dialog>`
focus trap and restore focus when they close.

Staff with `rota.view` may open the table read-only (export and print only).

## Shift templates, availability and requests

- **Shift templates** (`/rota/templates`) — site, name, role, weekday, times,
  optional colour and unpaid break. Shifts ending before they start run past
  midnight. Retiring a template leaves existing week shifts in place.
- **Unavailability** (`/rota/availability`) — members block dates; overlaps
  show as clash warnings when managers assign shifts.
- **Open shifts and swaps** — members claim open shifts or request swaps;
  managers approve on **Requests**. Members and managers receive email; audit
  events use the `operations.rota_*` names for continuity.

Publishing attaches checklists from Operations to matching shifts.

## Rosters and auto-add

Each organisation **Site** unit can have a **roster**: the list of people who
may be scheduled or claim open shifts at that site. Managers open **Rosters**
from the rota sub-navigation, add members manually and remove them with
confirmation.

When someone signs in for the first time, `AssignDefaultRosterMembership` adds
them to their primary team's usual-site roster when one is known. A manager
removal sets `never_auto_add_again` so auto-add never overrides that decision.
Removed members are retained for the configured period, then pruned by
`rota:prune-retained`.

## Archive and restore

Managers can archive a single week, a date range or every week on a site.
Archiving a published week emails affected members that the rota was
withdrawn. Archived rows leave the active calendar; you may create a new draft
for the same Monday start.

**Restore** is available for 14 days by default
(`intranet.retention.rota.restore_days`). Restoring a week blocks creating a
conflicting draft for the same dates until the archive is cleared or the
restore window expires. Archive and restore use confirmation copy in a native
dialog (single week) or explicit forms (month bulk actions).

## Module disable

When the Rota module is off (`module:rota` middleware), routes return 404 and
menu entries disappear. Operations clock and checklists continue to use shift
records that already exist.

## Tests

Feature tests live under `tests/Feature/Rota/` (calendar, claim, roster,
archive, permissions, leave blocking and module disable).

## Related

- [Operations](../operations/README.md) — clock, timesheets, checklists
- [People](../people/README.md) — organisation units and usual sites
- [Accessibility notes for rota v0.14.0](../accessibility-rota-v0.14.0.md)
