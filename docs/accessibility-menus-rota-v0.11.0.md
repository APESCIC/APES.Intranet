# Menus, rota and Manage accessibility check — v0.11.0

Manual check on Laravel Herd (`https://apes-intranet.test`) in Cursor's
built-in browser, 1 December 2026. Covers the Staff/Admin menus, rota landing
and week grid (including the narrow-screen day view), Staff Manage mega menu,
Sites manage page, and Who can see what. Full launch audit remains #74.

## Method

1. Preview gate (`scripts\preview.ps1`), Vite on 5174.
2. Developer sign-in as Staff, then Staff + Admin.
3. Keyboard: skip link, Tab into top bar / mega menus / phone menu, Escape to
   close Manage, Previous/Next day on the narrow week grid.
4. Contrast: sample body and table text against opaque panel backgrounds
   (WCAG relative luminance).
5. Phone: viewport **390 px** — Open menu, rota tabs, week day view.

Ignore Herd's `#herd-ai-host` badge.

## Pages checked

| Page | Role | Keyboard | Skip link | Contrast | 390 px | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| Dashboard / Staff menus | Staff | Pass | Pass → `#main-content` | Pass (~15:1 ink on `#0c1c21`) | Pass (Open menu / Close menu) | Section mega menus collapsed by default |
| Dashboard / Manage mega menu | Staff + Admin | Pass (expand; Escape collapses) | Pass | Pass | Pass (Manage under phone menu) | Links: M365 links, Sites, Form builder, Topics |
| `/operations/rota` landing | Staff | Pass (rota tab links) | Pass | Pass | Pass (tabs wrap) | Empty “My shifts” state readable |
| `/operations/rota/weeks/{id}` | Staff + Admin | Pass (day Previous/Next) | Pass | Pass | Pass (day view at ≤40 rem) | `aria-label` “Person by day rota for this week”; Copy day controls labelled |
| `/access` (Who can see what) | Staff | Pass | Pass | Pass (~15:1 on matrix tables) | Pass (tables scroll in content column) | Captions on account-type and matrix tables |
| `/admin/operations/sites` | Staff + Admin | Pass (labelled fields) | Pass | Pass | Pass | Admin panel chrome on `admin/*`; Staff Manage still used from Staff panel |

## Failures

None raised for this scoped pass. Residual WCAG 2.2 AA device and full-site
work stays on #74. Expose-preview-only glitches were not treated as confirmed
bugs; this pass used Herd only.

## Related

- Story #595, Epic #594
- [Accessibility](accessibility.md) baseline
- Shell notes: [shell.md](shell.md)
- Theme check: [accessibility-themes-v0.6.14.md](accessibility-themes-v0.6.14.md)
