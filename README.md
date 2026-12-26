# iLink Backend

iLink is the Laravel backend for a social platform. This release covers the API foundation and Authentication V1. It supports account registration, cookie-based sessions and password recovery. It contains no client-side password reset page.

[Arabic walkthrough and screenshots](docs/auth-v1/README.md) · [Team guide](https://ilink-dev-guide-26.rollinggrape32.chatgpt.site/#features) (access depends on the guide's permissions) · [API routes](routes/api.php)

## Technology and requirements

Versions verified for the first release on Windows. Use the committed Composer lock file to reproduce PHP package versions.

| Component | Verified version | Use |
| --- | --- | --- |
| PHP | 8.4.29 | CLI with Argon2id, PDO MySQL and PDO SQLite for tests |
| Composer | 2.11.4 | Dependency management |
| Laravel | 13.49.0 | HTTP, sessions, mail and persistence |
| MySQL | 8.4.13 LTS | InnoDB, strict mode, UTF8MB4 |
| Laravel Passport | 13.14.0 | Installed with OAuth routes disabled |
| Mailpit | 1.35.1 | Local SMTP and inbox |
| PHPUnit / Laravel Pint | 12.5.50 / 1.33.0 | Tests and style checks |
| Laravel Boost | 2.11.2 | Development dependency |

Use PHP 8.4 with the extensions required by Composer, Composer 2, Git and a dedicated MySQL 8.4 instance or schema. The Windows service helpers require PowerShell. Live registration and password changes require outbound HTTPS to the Pwned Passwords range API. The automated suite simulates this check.

## Installation

For a new checkout with PHP and Composer on the command line, run these commands in PowerShell.

```powershell
git clone https://github.com/omarhaitham666/ilink-back.git
Set-Location ilink-back
if (!(Test-Path .env)) { Copy-Item .env.example .env }
composer install
composer check-platform-reqs
```

Generate the application key with `php artisan key:generate` **only for a new environment with a blank key**. Keep existing keys private and stable. Avoid the generic Composer setup script here because it also runs migrations.

### Environment configuration

Edit the private `.env` using [.env.example](.env.example) as the reference.

| Settings | Local configuration |
| --- | --- |
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | `local`, `false`, `http://127.0.0.1:8000`. The application uses UTC. |
| `TERMS_VERSION`, `PRIVACY_VERSION` | Set both explicitly, e.g. `test-v1` for disposable tests. Each must be nonblank and at most 20 characters. Missing configuration blocks registration with 503. A client version mismatch returns 409. |
| `FRONTEND_URL` | Trusted frontend base without credentials, query or fragment. Use `http://127.0.0.1:8000` for local link inspection. Use HTTPS outside local testing. |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | The sample targets `127.0.0.1:3384`, schema `ilink` and user `ilink_app`. Match your own isolated instance and set its private password locally. |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `file`, `file`, `sync`. Local sessions have a 120-minute lifetime. |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT` | `smtp`, `127.0.0.1`, `1025` with no SMTP credentials. Use a test sender. |

Keep `storage` and `bootstrap/cache` writable. Run `php artisan config:clear` after configuration changes and restart the local server.

### Database setup

On a fresh local instance, create an empty schema as a database administrator.

```sql
CREATE DATABASE ilink CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
```

Provision a dedicated local user with a generated password. Scope read and write privileges to this schema. Give the migration identity schema creation and alteration privileges within it, including index and foreign key privileges. Confirm the connection targets the intended empty database before running `php artisan migrate`. Never refresh a shared database for manual testing.

The [four migrations](database/migrations) create `users`, `user_agreements` and `password_reset_tokens` and add the remember token. Internal account keys use unsigned auto-incrementing BIGINTs. API resources expose a unique ULID. Email and username remain reserved after soft deletion. Agreement records reference users and enforce uniqueness per user and document version combination. Reset records use the email as key and store a token hash.

## Local development

The optional Windows launcher [ilink.cmd](ilink.cmd) looks for `.local/php/php.exe` and can run `.local/composer.phar`. This directory is private and absent from a clone. Supply those tools yourself or use the ordinary PHP and Composer commands above. The database helpers assume an initialized local distribution under `.local/mysql/bin` with `.local/my.ini` and `.local/admin.ini`. Skip those helpers for a separately managed MySQL service.

### Mailpit

Download the Windows AMD64 archive from the [official Mailpit release](https://github.com/axllent/mailpit/releases/tag/v1.35.1). Compare `Get-FileHash -Algorithm SHA256` for the downloaded archive with the official checksum before extracting `.local/mailpit/mailpit.exe`. The [PowerShell helper](scripts/mailpit.ps1) binds SMTP to `127.0.0.1:1025` and the inbox to `http://127.0.0.1:8025`. Treat `.local/mailpit/inbox.db` as sensitive. Keep mail forwarding disabled.

### Daily commands

```powershell
.\ilink.cmd db-start
.\ilink.cmd mail-start
.\ilink.cmd mail-status
.\ilink.cmd artisan serve --host=127.0.0.1 --port=8000
```

Check `GET /up` for application health and `GET /api/v1/health` for `{"status":"ok"}`. Stop the server with Ctrl+C, then run `.\ilink.cmd mail-stop` and `.\ilink.cmd db-stop` for the services you started.

## Authentication V1

Use one origin and send `Accept: application/json`. Keep the session cookie in a cookie jar. Before a POST, call `GET /api/v1/auth/csrf`, URL-decode the latest `XSRF-TOKEN` cookie and send its value as `X-XSRF-TOKEN` with the same cookies. Send JSON request bodies. Missing or mismatched CSRF credentials can return 419.

All paths in the table are relative to `/api/v1/auth`.

| Method | Path | Input and result |
| --- | --- | --- |
| GET | `/csrf` | 204, initializes CSRF cookies |
| GET | `/username-availability` | Query `username`, 200 with `data.available` |
| POST | `/register` | 201 with `data.user` and automatic sign-in |
| POST | `/login` | `identifier` (username or email), `password`, optional boolean `remember`. 200 with `data.user` |
| GET | `/me` | Active session required. 200 with `data.user` |
| POST | `/logout` | Active session required. 204 after session invalidation and CSRF rotation |
| POST | `/forgot-password` | `email`, generic 202 for a valid request regardless of eligibility |
| POST | `/reset-password` | `email`, `token`, `password`, `password_confirmation`. 204 on success, 422 for an invalid, expired or consumed token |

Register while signed out. Supply `first_name`, `last_name`, `username`, `email`, `birth_date` (YYYY-MM-DD, minimum age 16), `gender` (`male` or `female`), `password`, `password_confirmation`, `accept_terms: true`, `terms_version` and `privacy_version`. Account and agreement writes share a transaction.

JSON successes use `success` and `data`. Centralized API errors return `success: false`, `message` and an `errors` object. Validation failures use 422. Responses with 204 have no body. Use `X-Request-ID` to correlate requests without sharing credentials.

### Security and recovery

- Registration and reset require confirmed passwords of 15–128 characters. Breach screening sends only the first five hexadecimal characters of a SHA-1 digest. Unavailable or malformed screening responses block the operation with 503. Password storage uses Argon2id.
- The web guard uses HttpOnly session cookies, SameSite Lax and secure cookies in production. Remember Me adds a persistent login cookie with server-side expiry checks. Protected requests check account status and session validity.
- Rate limits cover username checks and registration by session and IP, login by IP and failed credentials, recovery by IP and email, and resets by IP and token. Respect `Retry-After` on 429. Email suppression retains the generic 202 response.
- Recovery is deferred for eligible active accounts. Email verification is not required. The broker uses a 30-minute lifetime and a 60-second issuance throttle. The Arabic RTL Violet V2 message includes an inline logo, animated GIF and plain-text alternative.
- Reset verifies the broker token, then locks the account and token rows and rechecks the snapshot and expiry. Password update, remember-token rotation and token consumption commit together. A failed transaction rolls back these changes. The password change notice is scheduled after commit. Prior sessions are checked against the changed password on protected requests.
- API errors and logging restrict exposed details. Keep mail, recovery URLs, cookies, credentials and local environment exports out of Git and issue reports.

## Postman testing

1. Use a disposable migrated schema and local Mailpit. Import the [collection](postman/iLink-Auth-V1.postman_collection.json) and [example environment](postman/iLink-Example.postman_environment.json). Select **iLink Local**, enable the cookie jar and start signed out.
2. Choose unique test identifiers, match both agreement versions and fill `password` and `new_password` privately. Run the folders in order. The collection fetches CSRF cookies for POST requests except the deliberate mismatch case. Negative tests expect rejection.
3. After requesting recovery, inspect the latest Mailpit message in HTML, Text and HTML Check. Copy only the URL-decoded token from the link fragment into `reset_token` locally. A blank token skips the reset request. Confirm the actual POST in the Postman Console without sharing its contents.
4. After 204, update the local password variable for subsequent logins. The success script clears the token. Use the automated replay test to check refusal of a consumed token.

## Automated testing

With development dependencies installed, clear any cached configuration and check [phpunit.xml](phpunit.xml) for SQLite `:memory:` isolation before running the suite.

```powershell
.\ilink.cmd .local/composer.phar validate
.\ilink.cmd .local/composer.phar check-platform-reqs
.\ilink.cmd .local/composer.phar audit
.\ilink.cmd vendor/bin/pint --test
.\ilink.cmd artisan test
```

First release verification recorded **34 tests, 382 assertions, zero failures and zero errors**. Coverage includes API errors, account flows, negative cases, session invalidation, email rendering, consumed-token replay and transaction rollback. SQLite tests do not establish MySQL lock behavior under concurrent traffic.

## Architecture and project structure

The modular monolith groups account behavior under a single domain. Form Requests validate input, a thin controller delegates work to actions, and resources select public response fields. The domain uses strict PHP types, enums and a registration DTO.

| Path | Responsibility |
| --- | --- |
| [app/Domains](app/Domains/README.md) | Domain conventions |
| [Accounts](app/Domains/Accounts) | Models, policies, actions, requests, middleware and API resources |
| [app/Http](app/Http) and [app/Logging](app/Logging) | API responses, request identification and log handling |
| [bootstrap/app.php](bootstrap/app.php) and [config](config) | Routing, exception handling and runtime settings |
| [resources/views/emails/auth](resources/views/emails/auth) and [resources/images](resources/images) | Recovery templates and inline assets |
| [tests](tests) | Feature and unit tests |
| [docs/auth-v1](docs/auth-v1/README.md) | Arabic feature walkthrough, rejection cases and local screenshots |
