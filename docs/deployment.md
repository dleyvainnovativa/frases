# Deployment on Hostinger shared hosting

Not yet tried on the real account. `/home/USER/domains/DOMAIN` stands for the path that hPanel shows.

1. In hPanel, select PHP 8.5 for the site, turn on the `gd` and `zip` extensions and create a MariaDB database.
2. Upload the project to `/home/USER/domains/DOMAIN/app`, outside `public_html`. The ZIP already contains the compiled assets, so the server does not need Node.
3. Over SSH, make `public_html` point to the project's public folder. Empty it first and keep a copy of anything you need from it.

```sh
cd /home/USER/domains/DOMAIN
rmdir public_html
ln -s app/public public_html
```

4. Copy `.env.example` to `.env`. Set `APP_ENV=production`, `APP_DEBUG=false`, the real `APP_URL`, the `DB_` values, the `MAIL_` values and `OPENAI_API_KEY`.
5. Install:

```sh
cd app
composer install --no-dev --optimize-autoloader
php artisan key:generate   # first time only
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
php artisan app:create-admin
```

   If Composer reports that `proc_open` is disabled, remove it from `disableFunctions` in hPanel, under PHP Configuration, PHP options.

6. Add two custom cron jobs that run every minute:

```
/usr/bin/php /home/USER/domains/DOMAIN/app/artisan queue:work --max-time=55 --sleep=2 --tries=3
/usr/bin/php /home/USER/domains/DOMAIN/app/artisan schedule:run
```

   If the plan only allows a longer interval, raise `--max-time` to match it, for example 290 for every five minutes. While a document is open in the editor, the AI works without cron. With the page closed, it waits for the next run.

   `/usr/bin/php` must be PHP 8.5. Check it with `/usr/bin/php -v`.

7. Check the server. Every line must say OK:

```sh
php artisan app:server-check
```

8. Check the connection with OpenAI. This makes one small paid call:

```sh
php artisan app:ai-check
```


9. Finish the launch:

   - Under Administración, Configuración, write the email address for error alerts and confirm OpenAI's current prices.
   - Under Administración, Sistema, everything must have a check mark a few minutes after the cron jobs start, except the daily backup until it runs or you press "Crear un respaldo ahora".
   - Download one backup and keep it off the server.
   - Send one invitation to an address of yours, to test real email.
   - Turn on SSL and "Force HTTPS" in hPanel.

## Backups

A backup of the database and the images is made every day at 03:30, Mexico City time, in `storage/app/private/backups`. The last seven stay (`BACKUP_KEEP`). They are on the same server, so download one regularly. They hold every account and text: keep them private.

To go back to one, upload it if needed and run:

```sh
php artisan app:restore storage/app/private/backups/respaldo-YYYYMMDD-HHMMSS.zip
```

It makes a safety copy of the current state first, closes the site while it works and then opens it again. On a new server, install the application up to step 5, then restore. Use the same `APP_KEY`. Practice this once before launch, on a separate empty database.

Never overwrite `.env` or the `storage` folder: images are in `storage/app/private/documents`. PHP's `upload_max_filesize` must be at least 8M and `post_max_size` larger.

Run `php artisan optimize` and `php artisan queue:restart` after any change to `.env`.

After each later upload, run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan optimize` and `php artisan queue:restart`.

Shared plans may send 100 emails a day, which is enough for invitations and password resets.
