# Operations

The Operations module (`modules/operations`, v0.1.0) runs day-to-day work in
the intranet: clock in/out, timesheets, tasks, forms and daily checklists.
Rotas, shift templates and the calendar live in the separate
[Rota module](../rota/README.md) (`/rota`). Chat stays in Teams and team
projects stay in Microsoft Planner.

## Who can do what

Access uses the core permission matrix (`app/Core/Access/AccessMatrix.php`)
and the module's own permissions (`modules/operations/src/OperationsPermissions.php`).
"Own team" means the team on the person's profile; management and admin see
every team.

| Area | Members | Supervisors | Management | HR | Admin |
| --- | --- | --- | --- | --- | --- |
| Approve timesheets, record missed clock-outs | | Own team | All | | All |
| Clock in and out, build and submit own timesheets | Yes | Yes | Yes | Yes | Yes |
| Volunteer hours totals and CSV | | | Yes | Yes | Yes |
| Assign tasks | | Yes | Yes | | Yes |
| Checklist templates | | Own team | All | | All |
| Form builder (Staff Manage) | | | | | Yes |

A supervisor's team comes from their profile, and a member's line manager
(`manager_id`) also counts as their supervisor for timesheets, tasks and
clock records. Nobody can approve their own claim, swap or timesheet.

## Sites

Organisation **Site** units are managed in **Admin → Organisation** (see
[People](../people/README.md)). Rotas and checklists still use the operations
site records behind the scenes. Geofence areas for clock-in
(latitude, longitude, radius) remain on those operations site records; a
later release may unify them with Organisation sites.

## Rota

Rotas moved to the Rota module in v0.14.0. See [docs/rota/README.md](../rota/README.md)
for permissions, the calendar, rosters, archive and restore. Checklists below
still attach when a rota week is published.

## Clock in and out

Members tap **Clock in** on the intranet or the installed app (the app has a
"Clock in and out" shortcut), then **Start break**, **End break** and
**Clock out**. The page needs a connection: there is no offline mode or
service worker.

`operations:flag-missed-clock-outs` runs every 15 minutes. A record still
open 60 minutes after its shift ended (or 12 hours after clock-in with no
shift) is flagged once and the managers are emailed. They record the
clock-out time on **Team clock**. Both limits can be changed with
`OPERATIONS_MISSED_CLOCK_OUT_GRACE_MINUTES` and
`OPERATIONS_MISSED_CLOCK_OUT_UNSCHEDULED_HOURS`.

### Geofence

The optional clock-in location check is **off**. It needs the DPIA in
[`docs/dpia/clock-in-geofence.md`](../dpia/clock-in-geofence.md) to be
approved first, and then both `OPERATIONS_GEOFENCE_DPIA_APPROVED_AT` (the
approval date) and `OPERATIONS_GEOFENCE_ENABLED=true`. Without the date the
switch does nothing. When on, the browser shares its position once, at
clock-in only, for sites with an area. The server keeps only "pass" or
"fail" and never the coordinates, and clock-in goes ahead either way.

## Timesheets

Members build a weekly timesheet from their finished clock records and
submit it. A manager approves it, which locks it, or returns it with a note
so the member can rebuild and resubmit. Management and HR see approved
volunteer hours per person for a date range, and the CSV export uses the same
totals as the screen.

## Tasks

Tasks are for a person, a team or a shift, with an optional due date and
repeat (daily, weekly or monthly). Completing a repeating task creates the
next one; if it was late, the next due date is the next one still in the
future. Overdue tasks show on the dashboard. Only the people a task is for,
and their managers, can change its status. Comments use the TipTap editor
and are sanitised.

## Forms

Admins build forms in **Staff → Manage → Form builder** (or **Options and
settings** on Rota): short and
long text, number, date, choice, tick box, photo and signature. Each form is
sent to a person, to everyone with a role, or both, and they are emailed on
each submission. Photos and signatures are kept on the private disk
(`storage/app/private/operations/`, persisted and backed up on Cloudron) and
are only shown to the person who sent them, the people it was sent to and
form admins. A typed name is the keyboard-friendly alternative to drawing a
signature. Submissions export to CSV.

Forms go to people or roles. Requests for IT or Management go through the
help desk instead ([docs/helpdesk/README.md](../helpdesk/README.md)).

## Checklists

Supervisors and management set up checklists by site and, optionally, by
shift template, with a "complete by" time and one check per line. Publishing
a rota attaches a copy to each matching shift, and a new checklist joins
shifts that are already published. The checklist shows next to the shift on
**My rota**.

The member ticks each check, adds notes and photos, and completes it. Every
check must be ticked or have a note saying why not. A completed checklist is
read-only. `operations:alert-missed-checklists` runs every 5 minutes and
emails the managers once when a checklist is not completed by its time.

## Deploys

`deploy/cloudron/activate-release.sh` runs `OperationsBootstrapSeeder` after
the core seeder on every deploy, so the Operations permissions survive the
core seeder's `syncPermissions` (the lesson from #192). The scheduled
commands run under `schedule:work` on Cloudron (`deploy/cloudron/run.sh`).
