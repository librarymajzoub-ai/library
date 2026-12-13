# Render free-plan deployment

This project includes a Docker-based Render Blueprint in [`render.yaml`](../render.yaml).

## Deploy

1. Push the repository to GitHub or GitLab.
2. In Render, choose **New → Blueprint** and select the repository.
3. Render reads `render.yaml` and creates one free web service and one free Postgres database.
4. Fill in the secret values when Render asks for them:
   - `APP_KEY`: generate with `php artisan key:generate --show` locally, or create a base64 Laravel key.
   - `APP_URL`: the final `https://...onrender.com` URL.
   - `ADMIN_EMAIL` and `ADMIN_PASSWORD`: the first administrator login.
5. Deploy. The container runs migrations and creates/updates the administrator on startup.

## Important free-plan limits

- The web service sleeps after inactivity and can take about a minute to wake up.
- The free web service has no persistent disk. Uploaded images and generated local files can disappear after a restart or redeploy.
- The free Render Postgres database is limited to 1 GB and expires after 30 days. It has no backups. This is suitable for testing, not permanent business data.
- SMTP ports are unavailable on the free web service. Keep `MAIL_MAILER=log` unless an external mail provider is configured over an allowed connection.

For permanent library data, upgrade the database before the 30-day expiry and use durable object storage for uploaded book images/files.

## Copy the local XAMPP database

The Render database starts empty. Use the external database URL from Render's
Postgres **Connect** panel; never commit it or paste it into source control.

From PowerShell on the local XAMPP computer:

```powershell
$env:TARGET_DATABASE_URL = 'postgresql://USER:PASSWORD@EXTERNAL_HOST:5432/DATABASE?sslmode=require'
npm.cmd install --no-save --package-lock=false mysql2 pg
node scripts/migrate-mysql-to-postgres.mjs
node scripts/migrate-mysql-to-postgres.mjs --apply
Remove-Item Env:TARGET_DATABASE_URL
```

The first command is preview-only. The `--apply` command replaces destination
application data with the local MySQL data, leaves migrations and transient
session/cache/job tables alone, and resets PostgreSQL ID sequences. Take a
backup/export before applying it. The PHP version at
`scripts/migrate-mysql-to-postgres.php` is also available when the local
PostgreSQL client supports Render's TLS/SNI requirement.
