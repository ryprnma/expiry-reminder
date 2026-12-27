# Expiry Reminder

[![Tests](https://github.com/ryprnma/expiry-reminder/actions/workflows/tests.yml/badge.svg)](https://github.com/ryprnma/expiry-reminder/actions/workflows/tests.yml)

A small self-hosted web app that tracks when SSL certificates, domains and subscriptions expire, and reminds you on Telegram before they do.

Made for small IT teams, freelancers and agencies. It needs only PHP and SQLite: no Docker, no Node.js and no database server.

## Features

- Track SSL certificates, domains and subscriptions, with vendor, renewal cost and notes
- Read SSL expiry dates directly from the server, including expired and self-signed certificates
- Telegram reminders 30, 7 and 1 days before expiry, and once after expiry
- Dashboard with status counts, the next expiries and renewal costs per currency
- Search and filters
- Works on phones

Domain and subscription dates are entered by hand in this version.

## Screenshots

![Dashboard with status counts, a 90-day timeline and the next expiries](docs/screenshots/dashboard.png)

![Asset list with filters](docs/screenshots/assets.png)

<img src="docs/screenshots/phone.png" alt="Dashboard on a phone" width="320">

The screenshots use the fictional sample data.

## Requirements

- PHP 8.3 or newer with these extensions: `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_sqlite`, `xml`, `zip`
- [Composer](https://getcomposer.org/) 2

## Install on Windows (development)

1. Install PHP and Composer. In `php.ini` (find it with `php --ini`), remove the `;` in front of these lines:

   ```ini
   extension_dir = "ext"
   extension=curl
   extension=fileinfo
   extension=mbstring
   extension=openssl
   extension=pdo_sqlite
   extension=zip
   ```

2. Open PowerShell in the project folder and run:

   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   php -r "touch('database/database.sqlite');"
   php artisan migrate --seed
   php artisan admin:create
   php artisan serve
   ```

3. Open <http://localhost:8000> and log in.

`--seed` adds fictional sample assets. Leave it out to start empty. To remove the samples later, delete them on the Assets page.

These steps also work on Linux and macOS, with `cp` instead of `copy`.

## Install on Ubuntu (server)

For Ubuntu 24.04 or newer, with Nginx. Replace `reminder.example.com` with your own hostname.

1. Install the packages:

   ```bash
   sudo apt update
   sudo apt install nginx unzip composer php-fpm php-cli php-curl php-mbstring php-sqlite3 php-xml php-zip
   ```

2. Copy the project to `/var/www/expiry-reminder`, owned by your own user, then run:

   ```bash
   cd /var/www/expiry-reminder
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```

3. Edit `.env`:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://reminder.example.com
   SESSION_SECURE_COOKIE=true
   ```

4. Create the database, give the web server access, and create your account:

   ```bash
   touch database/database.sqlite
   sudo chown -R www-data:www-data storage bootstrap/cache database
   sudo chgrp www-data .env
   sudo chmod 640 .env
   sudo -u www-data php artisan migrate --force
   sudo -u www-data php artisan admin:create
   sudo -u www-data php artisan config:cache
   ```

   Always run `artisan` as `www-data` on the server, so that file permissions stay correct. Run `config:cache` again after every change to `.env`.

5. Create `/etc/nginx/sites-available/expiry-reminder`. Adjust the PHP version in the socket path to match `php -v`.

   ```nginx
   server {
       listen 80;
       server_name reminder.example.com;
       root /var/www/expiry-reminder/public;
       index index.php;

       add_header X-Frame-Options "DENY" always;
       add_header X-Content-Type-Options "nosniff" always;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ ^/index\.php(/|$) {
           include fastcgi_params;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;
       }

       location ~ /\.(?!well-known) {
           deny all;
       }
   }
   ```

   ```bash
   sudo ln -s /etc/nginx/sites-available/expiry-reminder /etc/nginx/sites-enabled/
   sudo nginx -t && sudo systemctl reload nginx
   ```

6. Turn on HTTPS, for example with [Certbot](https://certbot.eff.org/):

   ```bash
   sudo apt install certbot python3-certbot-nginx
   sudo certbot --nginx -d reminder.example.com
   ```

   With `SESSION_SECURE_COOKIE=true`, login works only over HTTPS.

7. Set up the [schedule](#schedule).

## Updating

Release files never contain `.env` or the database, so copying them over an existing install keeps your settings and data.

1. Stop `php artisan serve` if it is running, and back up `.env` and `database/database.sqlite`.
2. Copy the new files over the old ones and replace existing files.
3. In the project folder, run:

   ```bash
   composer install
   php artisan migrate
   php artisan optimize:clear
   ```

On the server, use `composer install --no-dev --optimize-autoloader`, run `artisan` as `www-data`, add `--force` to `migrate`, and finish with `config:cache`.

## Telegram bot setup

1. In Telegram, open a chat with [@BotFather](https://t.me/BotFather), send `/newbot` and follow the steps. You get a bot token.
2. Send any message to your new bot. For a group, add the bot to the group and send `/start@your_bot_name` there.
3. Open `https://api.telegram.org/bot<TOKEN>/getUpdates` in a browser and find `"chat":{"id":...}`. That number is the chat ID. Group IDs start with a minus sign.
4. Put both values in `.env`:

   ```ini
   TELEGRAM_BOT_TOKEN=
   TELEGRAM_CHAT_ID=
   ```

5. Send a test message:

   ```bash
   php artisan telegram:test
   ```

Treat the token like a password. If it leaks, revoke it with `/revoke` in BotFather.

## Schedule

One daily job checks all active SSL assets and then sends the reminders that are due. Set its time in `.env`:

```ini
APP_TIMEZONE=Asia/Jakarta
REMINDER_DAILY_AT=08:00
```

**Development:** keep this running in a second terminal:

```bash
php artisan schedule:work
```

**Ubuntu:** open the crontab of `www-data` with `sudo crontab -u www-data -e` and add:

```cron
* * * * * cd /var/www/expiry-reminder && php artisan schedule:run >> /dev/null 2>&1
```

Cron calls Laravel every minute, and Laravel starts the job at the configured time. If the server was off at that time, the next daily run sends only the nearest reminder that still applies.

## Commands

| Command | What it does |
| --- | --- |
| `php artisan admin:create` | Create the admin account, or replace its email and password |
| `php artisan ssl:check` | Check all active SSL assets now |
| `php artisan reminders:send` | Send the reminders that are due now |
| `php artisan reminders:daily` | Run both, like the daily job |
| `php artisan telegram:test` | Send a test message |

## Tests

Run the tests on a development machine, after installing with the development packages:

```bash
composer test
```

The tests use an in-memory database and a fake Telegram. Certificate reading is tested against a temporary server on `127.0.0.1`, so no internet connection is needed.

## Security

- Use HTTPS and `APP_DEBUG=false` on every server that others can reach.
- Point the web server at the `public` folder, never at the project folder.
- Never commit `.env`, the database or logs. They are already in `.gitignore`.
- Back up `database/database.sqlite` and `.env`.

## Troubleshooting

- **`cURL error 60` on Windows:** PHP has no list of trusted certificates. Download [cacert.pem](https://curl.se/docs/caextract.html) and set `curl.cainfo = "C:\path\to\cacert.pem"` in `php.ini`.
- **Changes in `.env` have no effect:** run `php artisan config:clear` in development, or `config:cache` again on the server.
- **"Check failed":** the reason is shown next to the asset. The last known date is kept.
- **Other errors:** see the newest file in `storage/logs`.

## License

[MIT](LICENSE)
