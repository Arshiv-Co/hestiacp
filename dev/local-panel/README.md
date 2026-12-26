# Local panel

Runs the real web UI from `web/` on your own machine, without installing Hestia. Shell commands
(`bin/v-*`) are replaced with demo data, so nothing here can touch a server.

## Setup (once)

Needs Node.js and PHP 8.3 or newer with Composer.

```bash
npm ci --ignore-scripts
composer install --no-dev --ignore-platform-req=php -d web/inc
composer install --no-dev --ignore-platform-req=php -d web/src
```

## Run

```bash
node dev/local-panel/serve.js
```

Open <http://127.0.0.1:8083> and log in as `admin` (administrator) or `studio` (regular user) with
any password. Set `PORT` or `PHP_BIN` to change the port or the PHP binary.

CSS and JS under `web/css/src` and `web/js/src` are rebuilt when saved; reload the browser to see
the change. PHP templates only need a reload.

## Limits

- Forms submit and report success, but only theme, language, sort order and system config values are
  remembered (in `.tmp/state`, delete it to reset).
- File manager, web terminal, phpMyAdmin and webmail are separate services and do not run here.
- Demo data lives in `fixtures.php`. Commands without data are logged to `.tmp/php-errors.log`.
