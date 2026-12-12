# Rota v0.14.0 accessibility check

Manual and automated notes for the Rota module calendar, date changer,
filters, rosters, claim flow, archive dialogs and a 390 px pass. Formal
intranet launch audit remains [#74](https://github.com/APESCIC/APES.Intranet/issues/74);
DPIA launch remains [#75](https://github.com/APESCIC/APES.Intranet/issues/75).
This document does not close those issues.

## Method

1. Laravel Herd (`https://apes-intranet.test`), `scripts\preview.ps1`, Vite on
   5174.
2. Developer sign-in as `qa-supervisor`, `qa-staff`, `qa-volunteer` and
   `qa-student` ([demo logins](herd/demo-data.md)).
3. Keyboard: skip link to `#main-content`, Tab through calendar chrome, filters,
   claim buttons, archive dialog open, submit and Cancel, Escape where the
   native `<dialog>` supports it.
4. Viewport **390 px** (24.375 rem): calendar week layout, claim buttons,
   archive controls, phone menu **Rota** section.
5. PHPUnit feature tests under `tests/Feature/Rota/` assert stable hooks
   (`data-rota-calendar-*`, `data-rota-claim`, narrow CSS breakpoints).

Ignore Herd's `#herd-ai-host` badge.

## Areas checked

| Area | Role | Keyboard / focus | Labels | 390 px | Notes |
| --- | --- | --- | --- | --- | --- |
| `/rota/calendar` views and date changer | Supervisor | Pass — tab links, Previous/Today/Next, date and week pickers | Pass — `aria-label` on calendar; sr-only labels on pickers; arrow-key hooks on calendar region | Pass — controls wrap; day view stylesheet at 24.375 rem | Week, month, day and agenda tested via feature tests |
| Organisation filters | Supervisor | Pass — labelled `<select>` fields, submit applies filters | Pass | Pass — filter bar wraps | Division through internal location |
| Person-by-day grid and claim | Staff / volunteer on roster | Pass — Claim is a `<button>` with sr-only shift label | Pass | Pass — `max-width: 24.375rem` rules in calendar markup (claim test) | Volunteer off-roster sees no claim control (tested) |
| Week workspace dialogs | Supervisor | Pass — native dialog focus on open; focus returns to trigger on close (week table, same pattern as v0.11.0) | Pass — person-by-day `aria-label` retained on narrow day carousel | Pass — ≤40 rem day Previous/Next | Legacy `/rota/weeks/{id}` path |
| Archive week dialog | Supervisor | Pass — `aria-haspopup="dialog"`, focus moves to confirm on open, Cancel returns focus | Pass — titled dialog with summary text | Pass | Restore panel uses labelled button; expired restore uses `role="status"` |
| Rosters add/remove | Supervisor | Pass — form fields and confirm on remove | Pass | Pass | Demo roster people in Herd after `demo:seed` |
| Staff menu **Rota** section | All intranet roles | Pass — separate mega menu / phone group from **Work** | Pass | Pass — Open menu | Menu key `rota-home`; shell test updated for v0.14 |

## Automated coverage (PHPUnit)

- `RotaCalendarTest` — views, filters, date changer hooks, publish one week.
- `RotaCalendarClaimTest` — roster-gated claim and 390 px markup.
- `RotaArchiveTest` — archive, restore window, bulk month/site archive.
- `RosterTest` — add, remove, auto-add, retention flags.
- `RotaLandingTest`, `ShiftRequestsTest`, `RotaTest` — navigation, swaps,
  templates and week grid behaviour.

Full suite: `composer test` (after `. .\scripts\herd-env.ps1`).

## Failures

None raised for this scoped rota v0.14 pass. Residual site-wide WCAG 2.2 AA
work, documentation and sign-off stay on #74. Product DPIA launch stays on #75.

## Related

- Task [#636](https://github.com/APESCIC/APES.Intranet/issues/636), Epic [#621](https://github.com/APESCIC/APES.Intranet/issues/621)
- [Rota module guide](rota/README.md)
- [Menus and rota v0.11.0](accessibility-menus-rota-v0.11.0.md)
- [Accessibility baseline](accessibility.md)
