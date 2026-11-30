# LMS completion CSV sync

`hr:sync-lms-completions` imports Moodle Upskilling completions into
`hr_training_completions` so HR training reports stay current without manual
entry.

## CSV format

UTF-8 with a header row:

| Column | Required | Notes |
| --- | --- | --- |
| `email` | Yes | Must match an intranet member email |
| `course_code` | Yes | Must match `hr_training_courses.code` (for example `safeguarding`) |
| `completed_on` | Yes | `Y-m-d` or any date PHP can parse |
| `expires_on` | No | Renewal date when known |
| `notes` | No | Defaults to `Imported from LMS CSV` |

## Running locally

```powershell
. .\scripts\herd-env.ps1
herd php artisan hr:sync-lms-completions path\to\export.csv
```

With no path, the command reads `storage/app/hr/lms-completions.csv`.

## Optional webservice

When `HR_LMS_WEBSERVICE_URL` and `HR_LMS_WEBSERVICE_TOKEN` are set (names only
in `.env.example`; values in APES Vault), the command requests a CSV export
from Moodle before falling back to the default file.

## Schedule

When the `hr` module is enabled, Cloudron runs the command daily at 03:00.
