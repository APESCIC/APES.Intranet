# Decisions

The decisions behind APES Intranet, made by Bambie Murphy, Director, APES CIC.
Do not change any of them without her approval. Terms are explained in the
[glossary](glossary.md).

## Stack

- PHP 8.3 or newer, Laravel 13, `spatie/laravel-permission`.
- Tailwind 4, Vite, Lucide, Fraunces and Nunito Sans. The same look and
  sidebar menu as MyAPES Account.
- Sidebar menus: the Staff (member) panel, and the Admin panel for the Admin
  role only, decided by the route (`admin.*` is Admin). See
  [admin-menu-mode.md](communications/admin-menu-mode.md). Do not mix
  system-admin items into the Staff or Microsoft 365 menu groups.
- Core, then Modules, then Plugins, as in MyAPES Account ADR 0001. Core never
  depends on a Module or a Plugin. See [architecture.md](architecture.md).
- TipTap, free core extensions only, for every rich-text box. Sanitise the
  output.
- Responsive on desktop, tablet and mobile, and installable as a PWA.
- PHP versions: Cloudron runs PHP 8.4, chosen by `/app/data/PHP_VERSION`.
  Local development and the release build use Herd's PHP 8.4 too, and CI
  tests on 8.3 and 8.4. All meet the PHP 8.3 floor. Do not pin Cloudron back to 8.3.

## Sign-in

- Cloudron OIDC, with groups from the OIDC `groups` claim and directory sync
  from the Cloudron read-only API (decided by Bambie, 28 November 2026). See
  [cloudron-sign-in.md](cloudron-sign-in.md).
- Volunteers and students are Cloudron directory users. Access comes only
  from the 9 approved groups in `config/intranet.php`: `intranet.staff`,
  `intranet.volunteer`, `intranet.student`, `intranet.supervisor`,
  `intranet.management`, `intranet.hr`, `intranet.legal`, `intranet.it` and
  `intranet.admin`.
- Account types: staff, volunteer, student. Permission roles: supervisor,
  management, HR, legal, IT, admin.

## Features

- Legal pages and footer (22 November 2026, #445 / v0.6.18): Admin and Legal
  roles publish editable legal pages (`legal.pages.manage`); no second
  approver. Hosting and security is signed-in only with approved hosting
  wording. Terms acceptance prompts at first sign-in and after a material
  Terms change; Privacy and Cookies get a one-time “updated” note only. No
  cookie banner while only strictly necessary cookies are used. Safeguarding
  is not a footer link in this version. How-to: [legal-pages.md](legal-pages.md).
- App shell navigation (22 November 2026, #422): from **64rem** upward, section
  links stay in the horizontal top bar with mega-menu disclosures. Below
  **64rem**, a **Menu** control in the top bar opens a full-height phone menu
  panel (section icons, expandable groups, shared appearance controls). This
  replaces the v0.6.11 rule that forbade any hamburger or drawer on small
  screens; the old left-rail drawer clone is still not used.
- Rota, built in: person-by-day week table, editable templates (optional
  colour and unpaid break), copy week and copy day, hours totals, print/CSV,
  Working Time planning warnings (guidance only), open shifts, swaps and
  approvals. Supervisors manage their own team's rotas; management, HR and admin
  manage all teams (`operations.rota.manage_all`). Staff get read-only week
  table access (`operations.rota.view`); volunteers, students and legal keep
  My shifts only. Supersedes #524 (1 December 2026).
- Clock in/out by a tap on the web app or PWA. An optional geofence check
  runs at clock-in only. No continuous tracking. A DPIA is required before
  the geofence check is switched on ([DPIA](dpia/clock-in-geofence.md)).
- Help desk, built in Laravel, with IT and Management queues.
- Browser Web Push (opt-in per category) plus an in-app notification bell.
  Lock-screen wording stays generic. Push is off until the person opts in.
  VAPID keys live only in the APES Vault and Cloudron shared env; treat them
  like `APP_KEY` and do not rotate them casually. iPhone and iPad need the
  intranet on the Home Screen before Safari can subscribe. Draft DPIA:
  [web-push-notifications.md](dpia/web-push-notifications.md) (not complete).
- Chat stays in Teams. The intranet only links to it.
- HR at full scope, including appraisals and recognition.
- Agreements: register, templates, versions, renewals, and built-in
  e-signing inside the intranet (authenticated members; signature pad;
  Dompdf PDF). Send notification and email links into the app, and store
  the signed PDF and audit evidence privately on the Cloudron server under
  `/app/data`.
- Official policy files and signed agreements are stored on the Cloudron
  server, not as a SharePoint record copy.

## Hosting

| Item | Value |
| --- | --- |
| App | Cloudron empty LAMP stack (PHP 8.x) |
| App ID | `8bd0acdc-ca6d-467e-aa1e-5c9eb52e3264` |
| Package id | `lamp.cloudronapp.php74` (old name only) |
| Package version | 5.3.1 |
| PHP on Cloudron | 8.4, set by `/app/data/PHP_VERSION` |
| Domain | `https://intranet.apes.org.uk` |

- The domain points straight at the Cloudron app. The A and AAAA records are
  unproxied, and the certificate is a valid Let's Encrypt certificate. The
  SharePoint redirect has been removed.
- The Laravel app has been live since v0.0.1 (5 November 2026). The old
  "coming soon" holding page was kept in `/app/data/public` as a fallback
  until it was removed on 12 November 2026, after a backup
  ([serving the app, or the holding page](deploy/cloudron.md#serving-the-app-or-the-holding-page)).
  Never empty `/app/data/public`: the LAMP image then overwrites
  `/app/data/run.sh` on restart (#276). Leave the image's default `index.php`
  (or other non-empty content) there.
- Agents do not change DNS or Cloudflare. Any DNS change is made by the APES
  IT Administrator with Bambie's approval.
- Agents may change Cloudron: deploys, first-time set-up, rollbacks and app
  settings. Read-only commands (status, logs, preflight) run freely. A deploy
  needs the ship-gate answer in the current chat. Any other change needs an
  answer to `Back up, then <change> (Recommended)` first. Every change starts
  with a Cloudron backup. Never print `.env` values, `APP_KEY` or addon
  credentials. How to deploy: [deploy/cloudron.md](deploy/cloudron.md).
- Decided 22 November 2026 (#403): Cloudron deploys ship only via GitHub
  Actions (`deploy-cloudron.yml`). Local `deploy.ps1` is retired. The release
  stamps `VERSION` with the full tag `vX.Y.Z` at build time; that file is not
  committed.
- Decided 1 December 2026 (#617): merge, release and deploy approval is only the
  ship-gate answer in chat. GitHub Environment required reviewers stay off,
  and this repository does not use rulesets as a merge or deploy approval
  gate. Agents must not re-add those GitHub gates unless Bambie asks again.

## Local development

Decided by Bambie on 14 November 2026 (#282): Laravel Herd Pro is the only
supported local set-up, replacing Laragon (decided 9 November 2026, #213). The
repository is its own Herd site at <https://apes-intranet.test>: Herd's nginx
running PHP 8.4 through FastCGI (the site is pinned to 8.4), Herd's MySQL 8.4
service on port 3306, Node 22 through Herd's nvm, and Herd's mail catcher on
port 2525. Never suggest containers, virtual machines or another local server
stack, and never use `php artisan serve` locally. The full guide is
[local-development.md](local-development.md).

## Shipping

- Every milestone is named and worked by its version (`vMAJOR.MINOR.PATCH`),
  never by GitHub's milestone number, and ships once: one merge commit into
  `main`, one tag and GitHub Release, and one Cloudron deploy of that tag.
- Inside a version (decided 11 November 2026, #227): each issue gets its own
  branch from the version branch and a pull request into it. The issue closes
  when that pull request has merged and its checks pass. The Epic and the
  milestone stay open until the deploy is verified.
- The version branch keeps the name `milestone/vX-Y-Z-<slug>`.
- A hotfix ships early only with Bambie's written approval on the issue.
- The steps are in [CONTRIBUTING.md](../CONTRIBUTING.md) and the rule
  [`.cursor/rules/shipping.mdc`](../.cursor/rules/shipping.mdc).

## Dependency updates

Decided on 5 November 2026 (#123). Dependabot opens one grouped pull request a
week per ecosystem (Composer, npm and GitHub Actions) into the long-lived
`dependencies` branch, never into `main`.

1. Merge Dependabot pull requests into `dependencies` once `ci` is green. They
   are not ship-gated, because nothing reaches `main` from them directly.
2. When work on a version starts, merge `origin/dependencies` into the
   version branch with a merge commit, then push.
3. After each version ships, merge `origin/main` into `dependencies`.

Dependabot security updates are switched on (checked 11 November 2026, #245).
GitHub always opens them against `main`, because `target-branch` only applies
to the weekly updates. When one arrives:

- Retarget it to `dependencies` with `gh pr edit <pr> --base dependencies`,
  then treat it like any other Dependabot PR. It ships inside the next version.
- If it cannot wait for the next version, it follows the hotfix route instead,
  with Bambie's written approval on an issue.
- Never merge a Dependabot PR straight into `main`.

## Security tools

Only free GitHub features: Dependabot, dependency review and CodeQL default
set-up (JavaScript, TypeScript and GitHub Actions; CodeQL has no PHP support,
so PHP is covered by Pint, Larastan and the tests). No paid or third-party
scanner. Security reviews use PHPUnit (Pest) tests and the `review-security`
skill. Do not use Aikido.

## Issues and milestones

- Assignee: `apescic-director`.
- Every issue has a milestone. Ask before creating a milestone or an Epic.
  For a large batch of new issues, write a report for Bambie to approve first.
- Titles start with the type: `[Epic]`, `[Story]`, `[Task]`, `[Bug]`,
  `[Chore]` or `[Spike]`.
- Each milestone has one Epic, titled `[Epic] <milestone title>`, with a
  checklist of its sub-issues. Stories sit under the Epic. Tasks, bugs and
  chores sit under a Story or straight under the Epic. The ship-gate answer
  and the deploy evidence are posted on the Epic.
- Area labels (do not invent new ones or rename them): `area:cloudron`,
  `area:local-dev`, `area:auth`, `area:people`, `area:comms`,
  `area:operations`, `area:helpdesk`, `area:hr`, `area:agreements`,
  `area:integrations`, `area:accessibility`, `area:tests`.
- Work only in `APESCIC/APES.Intranet`.

## Roadmap

Released, closed milestones keep their historical titles (v0.0.1 to v0.0.3,
v0.1.x Foundations, v0.2.x People, v0.3.x Communications and the v0.3.5 to
v0.3.12 platform releases). Open, in this order:

1. **v0.6.0 HR and training.** Handbook, training, appraisals and recognition.
2. **v0.6.5 to v0.6.13 Learning.** Modules registry foundation; learning core
   (courses, enrolment and progress); assessment and gradebook; learning
   records, certificates and reporting (v0.6.12); new-course pilot and
   replacement readiness (v0.6.13). Each builds on the
   [LMS inventory](discovery/lms-inventory.md) and
   [ADR 0001](adr/0001-modules-and-integrations.md). Content standards
   (SCORM, H5P, xAPI, LTI) are **not used**; see
   [learning/standards.md](learning/standards.md). Moodle stays live and
   untouched until a later, separately approved decision.
3. **v0.7.0 Agreements and legal.** Agreements register, templates, versions,
   renewals, and built-in e-signing.
4. **v0.8.0 Hiring and integrations.** Hiring, and links to the LMS, MyAPES
   and the other APES systems.
5. **v1.0.0 Launch.** Go-live checks (below) and owner sign-off.

## Go-live checks

The repository is already public. Check these again before v1.0.0:

- Secret scan of the git history is clean.
- No `.env` file is committed, other than `.env.example` and
  `.env.herd.example`.
- No real HR, student, volunteer or agreement data is in the repository.
- Done: a licence has been chosen (proprietary, see [LICENSE](../LICENSE)).

## Where documents live

Decided on 12 November 2026 (#271).

- Repository and development docs (guides, decisions, ADRs, DPIAs,
  discovery notes, release notes) live in this repository, beside the code.
- This repository is public. Internal-only detail that should not be public,
  such as Cloudron app IDs, software and plugin versions and inventories,
  lives in the private organisation repository
  [APESCIC/.github-private](https://github.com/APESCIC/.github-private) under
  `docs/apes-intranet/`, with a trimmed copy here where useful.
- Agents never hand a document off to SharePoint, and never ask anyone to
  file one there.
- Neither repository ever holds secrets or personal data.
- Official policy files and signed agreements live on the Cloudron server,
  under `/app/data`, as in [Features](#features). They are not a SharePoint
  record copy. Disk encryption of this Linode was confirmed by Bambie on
  12 November 2026, Europe/London.

## Data

Seeders create fake data only. Never put real HR, student, volunteer or
agreement data in a local database, a fixture or this repository. Never
commit passwords, secrets, tokens or keys.
