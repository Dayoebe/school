# Production deployment

Do not deploy while either dependency audit reports a production vulnerability:

```bash
/usr/bin/php8.4 /usr/local/bin/composer audit --no-dev
npm audit --omit=dev
```

## Required environment

Copy `.env.example` to the server and set real values for `APP_KEY`, `APP_URL`, the database, mail, and any enabled integrations. Keep `APP_DEBUG=false`. Use `QUEUE_CONNECTION=database`, set `SESSION_SECURE_COOKIE=true`, and enable `FORCE_HTTPS` only after TLS and trusted proxy forwarding are correct.

Generate a separate backup encryption key and keep it outside Git:

```bash
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Set that value as `BACKUP_ENCRYPTION_KEY`, set `BACKUPS_ENABLED=true`, then store the backup directory off-host or copy it to protected off-host storage.

## Release commands

Run these with the release's PHP 8.4 binary:

```bash
/usr/bin/php8.4 /usr/local/bin/composer install --no-dev --classmap-authoritative --no-interaction
npm ci
npm run build
/usr/bin/php8.4 artisan migrate --force
/usr/bin/php8.4 artisan storage:link
/usr/bin/php8.4 artisan optimize
```

The web server document root must be the repository's `public/` directory. Only the web-server user should have write access to `storage/` and `bootstrap/cache/`.

## Required workers

Run a supervised queue worker and restart it on every release:

```bash
/usr/bin/php8.4 artisan queue:work --sleep=3 --tries=3 --max-time=3600
/usr/bin/php8.4 artisan queue:restart
```

Run the scheduler every minute:

```cron
* * * * * cd /path/to/elite && /usr/bin/php8.4 artisan schedule:run >> /dev/null 2>&1
```

## Release verification

Before directing traffic to the release:

```bash
/usr/bin/php8.4 artisan ops:health
/usr/bin/php8.4 artisan ops:backup --prune
/usr/bin/php8.4 artisan ops:backup-verify
curl --fail https://your-domain.example/health/ready
```

Verify login, role-specific dashboards, logo/PWA assets, results, uploads, mail, queue processing, and the payment callback flow on the production host. Keep the previous release and a verified encrypted database backup available for rollback.
