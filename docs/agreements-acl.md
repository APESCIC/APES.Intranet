# Agreements and official files — access control

Official signed PDFs, audit evidence and policy files live on the Laravel private disk (Cloudron `/app/data`), never in SharePoint and never under the public web root.

## Official policy files

| Action | Legal | Admin | HR | Other signed-in roles |
| --- | --- | --- | --- | --- |
| Upload | Yes | Yes | No | No |
| Replace | Yes | Yes | No | No |
| Withdraw / delete | Yes | Yes | No | No |
| Index | Yes | Yes | Yes | No |
| Download / view | Yes | Yes | Yes | No |

Legal and Admin hold `legal.access`. HR holds `hr.access`. Every upload, virus scan, download, replace, withdraw and retention deletion is written to the intranet audit log.

## Retention

Configured in `config/agreements.php` (env names only in `.env.example`):

- `AGREEMENTS_RETENTION_POLICY_DAYS` — official policy files
- `AGREEMENTS_RETENTION_SIGNED_DAYS` — signed PDF / signature / audit artefacts

The daily `agreements:prune-retained-files` command removes past-retention files and records `agreements.policy_retention_deleted` or `agreements.signed_retention_deleted`.
