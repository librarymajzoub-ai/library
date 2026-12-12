# Render deployment

This repository is ready to deploy as a Render Blueprint using Docker, Laravel, Render Postgres, and a persistent disk for uploaded files.

## What Render creates

- A Docker web service in Frankfurt.
- A managed PostgreSQL database in the same region.
- A 1 GB persistent disk mounted at `/var/www/html/storage/app` for profile images and import-session files.
- Automatic database migrations before every deployment.
- An initial administrator after the first successful deployment.
- A `/up` health check.

The Blueprint uses paid `starter` web service and `basic-256mb` database plans because persistent disks are unavailable on free web services and production data should not depend on an ephemeral filesystem.

## Before deploying

1. Commit the repository to GitHub, GitLab, or Bitbucket. Never commit `.env`.
2. Generate a Laravel application key locally:

   ```powershell
   C:\xampp\php\php.exe artisan key:generate --show
   ```

3. Choose the initial administrator email and a strong password.
4. If the existing XAMPP/MySQL data must be kept, read **Moving existing data** below before users start entering production data.

## Create the Blueprint

1. Sign in to Render and select **New → Blueprint**.
2. Connect this repository. Render detects `render.yaml`.
3. Enter the requested secret values:

   - `APP_KEY`: the complete generated value, including the `base64:` prefix.
   - `APP_URL`: the final HTTPS URL, for example `https://al-maaref-library.onrender.com`. If Render changes the service name because it is already taken, use the actual URL it assigns.
   - `ADMIN_EMAIL`: the initial administrator login email.
   - `ADMIN_PASSWORD`: a unique strong password.

4. Apply the Blueprint. The first build can take several minutes because it installs PHP, Node assets, PDF/OCR tooling, and Arabic Tesseract data.
5. Open the assigned URL and sign in with `ADMIN_EMAIL` and `ADMIN_PASSWORD`.

Do not run `php artisan db:seed` in production. The current development seeder creates a test account and is not used by the Blueprint.

## Moving existing data

Render provides managed PostgreSQL, while the local XAMPP installation currently uses MySQL. Migrations create a clean schema but do not copy local records.

The safe sequence is:

1. Deploy the Blueprint and let all Laravel migrations finish.
2. Temporarily prevent production data entry.
3. Export the local MySQL database and transform/import it into Render Postgres with a database migration tool such as `pgloader`, using Render's **external** PostgreSQL URL from the database Connect menu.
4. Do not import MySQL's `migrations` table over the Render table unless the migration history has been reviewed.
5. Reset PostgreSQL sequences after importing explicit IDs.
6. Run these commands from the Render service shell:

   ```sh
   php artisan migrate --force
   php artisan app:ensure-admin
   php artisan optimize:clear
   php artisan config:cache
   php artisan view:cache
   ```

7. Verify books, stationery, invoices, invoice items, customers, suppliers, cashbox totals, and negative stock before opening the deployment to users.

Always keep the original MySQL backup until the production totals have been verified.

## Custom domain

After the first deployment, add the domain in the Render service settings and update `APP_URL` to the final `https://` URL. Redeploy after changing it. HTTPS certificates are managed by Render.

## Files and printing

- Profile images and private import-session files persist on the attached disk.
- Browser print views and generated PDFs work on Render.
- Direct printing to a printer connected to the XAMPP computer cannot run from Render's remote server. Use the browser print page on the local workstation for physical printing.
- The desktop/Tk book importer remains a workstation feature. Server-side PDF extraction is included in the Docker image.

## Operations

- Deployments run `php artisan migrate --force` before the new version starts.
- Application logs go to Render's log stream through stderr.
- The database and web service must remain in the same region so the private database connection works.
- The persistent disk restricts the web service to one instance and disables zero-downtime deploys.
- Change `ADMIN_PASSWORD` in Render and run `php artisan app:ensure-admin` from the service shell to rotate the initial administrator password.

## Manual recovery checks

From the Render service shell:

```sh
php artisan about
php artisan migrate:status
php artisan storage:link --force
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
```

If a deployment is unhealthy, inspect the Render logs first. Most startup failures are caused by an invalid `APP_KEY`, an incorrect `APP_URL`, or an unavailable database connection.
