# Launch repository checks (v1.0.0)

Evidence for [#78](https://github.com/APESCIC/APES.Intranet/issues/78): secret
scan of the full git history, and the licence file, before go-live.

## Licence

The repository root [`LICENSE`](../../LICENSE) is present. It states that the
source is published for transparency only and that no licence is granted to
use, copy, modify, distribute or deploy the software without prior written
permission from Association of Protecting Exotic Species CIC.

Contact for permission or security questions is in [`SECURITY.md`](../../SECURITY.md)
and [`README.md`](../../README.md).

## Secret scan (2026-12-12)

GitHub secret scanning is **disabled** on this private repository (API returns
404). The launch check used free, local tooling only (no paid scanners, no
Aikido).

### Method

1. History of sensitive path names: `git log --all --diff-filter=A --summary`
   for `.env`, `.env.*`, `*.pem`, and `id_rsa`.
2. Pickaxe searches across all commits for high-signal strings:
   `APP_KEY=base64:`, `ghp_`, `BEGIN PRIVATE KEY`, `AKIA`.
3. Current-tree scan (excluding `vendor/` and `node_modules/`) for the same
   patterns.

### Results

| Check | Result |
| --- | --- |
| Committed `.env` / private key files | Only `.env.example` and `.env.laragon.example` were ever added. No real `.env`, `.pem`, or `id_rsa`. |
| `APP_KEY=base64:` in history | Hits only in deploy scripts and docs that **generate or detect** an `APP_KEY` line (no real key values). |
| `ghp_` / `AKIA` / `BEGIN PRIVATE KEY` | Hits only in unit/feature **test fixtures** and changelog validator patterns that reject secrets (fake strings such as `ghp_abcdefghijklmnopqrstuvwxyz0123`). |
| Current tree | Same test fixtures only; no live secrets. |

**Verdict:** secret scan clean for launch. False positives are documented above
so a later scan does not re-open them without checking context.

## Follow-up (optional, after launch)

Enabling GitHub secret scanning on the private repo (org setting) would give
ongoing alerts without changing this launch evidence. Out of scope for #78
unless Bambie asks for it.
