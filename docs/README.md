# Docs

Every guide in this folder, by what you want to do. Start with
[AGENTS.md](../AGENTS.md) if you are new. Terms are in the
[glossary](glossary.md).

## Set up and work

| Doc | What it covers |
| --- | --- |
| [local-development.md](local-development.md) | Laravel Herd set-up, everyday commands, checks before a PR and common problems |
| [herd/profile.md](herd/profile.md) | The Herd profile, where Herd keeps things, PHP extensions and FastCGI, and [profile.json](herd/profile.json) |
| [herd/demo-data.md](herd/demo-data.md) | What the fake demo data contains and the test logins |
| [workflows.md](workflows.md) | Every automatic check on GitHub, and what to do when one fails |
| [templates/report.md](templates/report.md) | The report shape for tasks, PRs and GitHub releases |
| [release-notes.md](release-notes.md) | How to write and publish a release note for the change log |
| [glossary.md](glossary.md) | Plain-English meanings of the terms in these docs |

How work ships is in [CONTRIBUTING.md](../CONTRIBUTING.md).

Docs live here, never in SharePoint. Internal-only detail that this public
repository leaves out is in
[APESCIC/.github-private `docs/apes-intranet/`](https://github.com/APESCIC/.github-private/blob/main/docs/apes-intranet/README.md),
for organisation members ([where documents live](decisions.md#where-documents-live)).

## Decisions and design

| Doc | What it covers |
| --- | --- |
| [decisions.md](decisions.md) | Bambie's decisions: stack, sign-in, features, hosting, shipping, roadmap |
| [architecture.md](architecture.md) | Core, Modules and Plugins, roles and permissions, fresh sign-in and the audit log |
| [shell.md](shell.md) | Top horizontal menu, account menu, bell, Staff/Admin switch and mobile drawer |
| [legal-pages.md](legal-pages.md) | Edit and publish legal pages, footer links, Terms acceptance, cookie register |
| [agreements-acl.md](agreements-acl.md) | Official policy file ACL, audit events and retention |
| [adr/0001-modules-and-integrations.md](adr/0001-modules-and-integrations.md) | Modules, Integrations and the module registry |
| [accessibility.md](accessibility.md) | The WCAG 2.2 AA baseline, the automated check and rules for new pages |
| [accessibility-themes-v0.6.14.md](accessibility-themes-v0.6.14.md) | Theme contrast and keyboard check for Glass/Jungle × light/dark (v0.6.14) |
| [accessibility-menus-rota-v0.11.0.md](accessibility-menus-rota-v0.11.0.md) | Menus, rota and Manage keyboard / skip / contrast / 390 px (v0.11.0) |
| [accessibility-rota-v0.14.0.md](accessibility-rota-v0.14.0.md) | Rota calendar, claim, archive and 390 px (v0.14.0) |
| [security/launch-repo-checks.md](security/launch-repo-checks.md) | v1.0.0 launch evidence: licence file and full-history secret scan |
| [dpia/clock-in-geofence.md](dpia/clock-in-geofence.md) | The approved data protection impact assessment for the clock-in geofence |
| [dpia/hr-records.md](dpia/hr-records.md) | The approved DPIA for HR records (DBS, right-to-work, leave, appraisals) |
| [dpia/learning-records.md](dpia/learning-records.md) | The approved DPIA for Learning Module learner records (enrolment, progress, future grades) |
| [dpia/web-push-notifications.md](dpia/web-push-notifications.md) | Draft DPIA for Web Push and the in-app bell (not complete) |
| [discovery/lms-inventory.md](discovery/lms-inventory.md) | What the two LMS apps hold, for the Learning versions (full copy in `.github-private`) |
| [learning/standards.md](learning/standards.md) | Decision: SCORM, H5P, xAPI and LTI are not used; adding one needs Bambie's approval |
| [learning/dpia.md](learning/dpia.md) | Pointer to the Learning records DPIA |

## Modules

| Doc | What it covers |
| --- | --- |
| [people/README.md](people/README.md) | Directory, organisation chart, profiles, student placements and 2FA status |
| [people/directory-sync.md](people/directory-sync.md) | The nightly read-only sync from the Cloudron API |
| [communications/README.md](communications/README.md) | Dashboard, updates, events, handbook, policies and Microsoft 365 links |
| [communications/admin-menu-mode.md](communications/admin-menu-mode.md) | The Staff and Admin panel switch |
| [communications/microsoft-links-a11y.md](communications/microsoft-links-a11y.md) | Accessibility and mobile notes for the Microsoft 365 links |
| [communications/sharepoint-split.md](communications/sharepoint-split.md) | What lives on the intranet and what stays in SharePoint |
| [operations/README.md](operations/README.md) | Clock in and out, timesheets, tasks, forms and checklists |
| [rota/README.md](rota/README.md) | Calendar, rotas, rosters, claims, swaps, archive and restore |
| [helpdesk/README.md](helpdesk/README.md) | Tickets, queues, SLAs, 2FA resets, email and reports |

## Cloudron

| Doc | What it covers |
| --- | --- |
| [deploy/cloudron.md](deploy/cloudron.md) | First-time set-up, each deploy, rollback, what Apache serves and troubleshooting |
| [cloudron-sign-in.md](cloudron-sign-in.md) | OIDC sign-in, the 8 approved groups and how roles are set |

## Screenshots

[`screenshots/`](screenshots/) holds the app shell on desktop, tablet and
mobile.
