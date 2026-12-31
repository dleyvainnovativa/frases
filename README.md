# Reflexiones

Temporary product name. Change it under Administración, Configuración, or with `APP_NAME` in `.env` before that page is first saved.

AI-assisted philosophical writing and publishing studio. Laravel 13, PHP 8.5, MariaDB, Blade, Bootstrap 5 and Vite.
The interface is in Mexican Spanish. Code and technical documentation are in English.

## Local setup

Requirements: PHP 8.5 (`pdo_mysql`, `mbstring`, `bcmath`, `curl`, `dom`, `fileinfo`, `gd`, `openssl`, `zip`), Composer 2, Node 22.12 or newer, and MariaDB 10.11 or newer. MySQL 8.4 also works with `DB_CONNECTION=mysql`.

1. Create two empty databases: `notario_frases` and `notario_frases_test`.
2. Copy `.env.example` to `.env` and fill in the `DB_` values.
3. Run:

```sh
composer install
npm install
php artisan key:generate
php artisan migrate --seed
php artisan app:create-admin
npm run build
```

4. Start the application in two terminals:

```sh
php artisan serve
php artisan queue:work
```

`php artisan schedule:work` in a third terminal resumes AI work whose job was lost. It is optional locally.

Emails go to `storage/logs/laravel.log` until `MAIL_` values are set. Invitations are queued, so they need the worker.

## Updating from the previous ZIP

1. Copy the new files over the old ones. Keep your `.env` and the `storage` folder: uploaded images are in `storage/app/private/documents`.
2. Turn on PHP's `zip` extension. Backups need it.
3. Run `composer install`, then `php artisan migrate`. It adds settings, the error list and access control, and changes no existing text.
4. Run `php artisan optimize` if the configuration is cached, then `php artisan queue:restart`.
5. Under Administración, Configuración, write the email address that should receive error alerts.

Values saved on the settings page win over `.env` and `config/ai.php`, including the application's name.

Coming from an older version, also follow what is new in `.env.example`, such as `OPENAI_API_KEY`.

The compiled assets are included, so `npm install && npm run build` is only needed after changing files in `resources/js` or `resources/scss`.

## Tests

`php artisan test` uses the `notario_frases_test` database and erases its contents. The tests never call OpenAI.

## Where things are

| Path | Contents |
| --- | --- |
| `app/Actions` | One class per business operation |
| `app/Policies` | Who may do what |
| `app/Services/Documents` | Documents, sections, versions and images |
| `app/Services/Editor` | Cleans editor content and turns it into HTML |
| `app/Services/AI` | OpenAI client, prompts, answer checks, conversion to editor content and the generation workflow |
| `app/Services/Imports` | Studies from ChatGPT or Claude: instructions to copy and reading of the pasted answer |
| `app/Services/System` | Settings, backups, error alerts and health checks |
| `app/Http/Middleware` | Security headers and disabled accounts |
| `config/ai.php` | Model, its prices and limits |
| `resources/js/editor` | The editor: one Tiptap instance per section, one shared toolbar |
| `app/Services/Documents/PublicationService.php` | Review, approval and publication |
| `app/Services/Exports` | PDF generation with Dompdf |
| `resources/views/exports/document.blade.php` | Print layout |
| `resources/views/library` | Public pages |
| `resources/fonts` | Free fonts for PDFs (SIL Open Font License) |
| `lang/es_MX`, `lang/es_MX.json` | Framework messages in Spanish. Screen texts live in the Blade views |
| `resources/scss/themes/_tokens.scss` | Colors and fonts |
| `docs/decisions.md` | Architectural decisions |
| `docs/deployment.md` | Setup on Hostinger shared hosting |

With `APP_ENV=local`, `/identidad` shows a sample of the visual identity.
