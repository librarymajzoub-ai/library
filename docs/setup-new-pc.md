# Move Project To Another PC

This project now includes a Windows setup flow so you can move the folder to another PC and bootstrap it with one click.

## Files

- `scripts\export-project-snapshot.cmd`
- `scripts\export-project-snapshot.ps1`
- `scripts\setup-project.cmd`
- `scripts\setup-project.ps1`
- `scripts\auto-config-xampp.ps1`
- `scripts\create-startup-reconnect-shortcut.cmd`

## On the current PC

If you want the new PC to receive the real MySQL data too, run:

```text
scripts\export-project-snapshot.cmd
```

That creates:

```text
storage\backups\library-full.sql
```

Then copy the whole project folder to the new PC.

## On the new PC

Put the project folder where you want it, then run:

```text
scripts\setup-project.cmd
```

The setup script will:

- install XAMPP automatically with `winget` if `C:\xampp` does not exist
- create `.env` from `.env.example` if needed
- keep the Laravel MySQL settings in `.env`
- install Composer dependencies only if `vendor` is missing
- generate `APP_KEY` if it is missing
- create the Laravel storage symlink
- start XAMPP MySQL
- create the MySQL database if it does not exist
- import `storage\backups\library-full.sql` if that file exists
- otherwise run Laravel migrations
- clear Laravel caches
- run the existing XAMPP/IP auto-configuration script
- optionally open the browser

After setup finishes, if you want the desktop PC to reconnect automatically on every Windows login, run:

```text
scripts\create-startup-reconnect-shortcut.cmd
```

That will create a Startup shortcut that launches the reconnect script, refreshes the detected IP, restarts Apache if needed, and reopens the app.

## Important notes

- The default XAMPP package id in the setup script is currently `ApacheFriends.Xampp.8.2`.
- If the target PC does not have `winget`, install XAMPP manually first, then run `scripts\setup-project.cmd`.
- If you copy the full folder including `vendor` and `public\build`, the setup is faster because it can skip Composer and frontend build work.
- If you want fresh empty data instead of importing the old database, delete `storage\backups\library-full.sql` before running setup.

## PowerShell examples

Fresh setup with browser open:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-project.ps1 -RestartApache -OpenBrowser
```

Skip backup import and force fresh migrations:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-project.ps1 -ImportBackupIfPresent:$false -RunMigrationsIfNoBackup
```

Start `php artisan serve` too:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-project.ps1 -RestartApache -StartArtisanServe -OpenBrowser
```
