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

The file manager (FileGator) is a separate download, about 4 MB:

```bash
php dev/local-panel/install-file-manager.php
```

## Run

```bash
node dev/local-panel/serve.js
```

Open <http://127.0.0.1:8083> and log in as `admin` (administrator) or `studio` (regular user) with
any password. Set `PORT` or `PHP_BIN` to change the port or the PHP binary.

CSS and JS under `web/css/src` and `web/js/src` are rebuilt when saved; reload the browser to see
the change. PHP templates only need a reload.

The file manager at `/fm/` works on demo folders in `.tmp/home/<user>`. Its look lives in
`install/deb/filemanager/filegator/dist` (`css/hst-custom.css`, `js/hst-custom.js`); those files are
read on every request, so a reload is enough.

## Limits

- Forms submit and report success, but only theme, language, sort order and system config values are
  remembered (in `.tmp/state`, delete it to reset).
- Customers and sites you create, suspend or delete are remembered in the same file. A domain that starts with
  `fail-dns` or `fail-mail` shows how a failed step looks.
- Emails are not sent; they are written to `.tmp/mail.log`. An address that starts with `fail` shows how a refused
  email looks.
- Web terminal, phpMyAdmin and webmail are separate services and do not run here.
- Demo data lives in `fixtures.php`. Commands without data are logged to `.tmp/php-errors.log`.
