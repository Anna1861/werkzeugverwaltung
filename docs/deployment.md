# Deployment auf APP01

Checkliste zur Abstimmung mit dem FISI. Die Anwendung ist **noch nicht** an den Server angebunden;
dieses Dokument beschreibt die Anforderungen und die geplanten Schritte.

## 1. Anforderungen an den Server

### Betriebssystem und Software

- [ ] Debian 13
- [ ] **PHP 8.4** als PHP-FPM (lokal entwickelt mit PHP 8.3; `composer.json` verlangt `^8.3`)
- [ ] **PostgreSQL 17**
- [ ] Composer 2
- [ ] Node.js **≥ 22** + npm, nur für den Asset-Build (Vite 8).
      Alternative: Assets auf einem anderen Rechner bauen und `public/build/` mit ausliefern.
- [ ] Webserver: nginx oder Apache

### PHP-Extensions

| Extension | Debian-Paket | Benötigt für |
|---|---|---|
| `pdo_pgsql` | `php8.4-pgsql` | Datenbankverbindung |
| `mbstring` | `php8.4-mbstring` | Laravel, Prompts |
| `dom`, `libxml`, `xml` | `php8.4-xml` | Laravel (Mail-Formatierung) |
| `curl` | `php8.4-curl` | HTTP-Client (empfohlen) |
| `zip` | `php8.4-zip` | Composer (Pakete entpacken) |
| `ctype`, `fileinfo`, `iconv`, `tokenizer`, `openssl`, `filter`, `hash`, `session`, `pcre` | `php8.4-common` / im Kern | Laravel, `bacon/bacon-qr-code` (iconv) |

Nicht benötigt: Imagick/GD (QR-Codes werden als SVG erzeugt), Redis, Memcached.

```sh
apt install php8.4-fpm php8.4-pgsql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip
php -m | grep -Ei 'pdo_pgsql|mbstring|dom|iconv|fileinfo|tokenizer|ctype|openssl'
```

### Webserver

- [ ] **DocumentRoot = `<projekt>/public`** – niemals das Projektverzeichnis selbst
      (sonst wären `.env`, `storage/` usw. abrufbar).
- [ ] Alle Anfragen, die keine Datei treffen, an `public/index.php` weiterleiten
      (nginx: `try_files $uri $uri/ /index.php?$query_string;`).
- [ ] **HTTPS** mit gültigem Zertifikat; HTTP → HTTPS umleiten.
- [ ] Falls TLS an einem Reverse-Proxy endet: Proxy-IP klären; dann muss in `bootstrap/app.php`
      `$middleware->trustProxies(at: '…')` gesetzt werden, sonst erzeugt Laravel `http://`-URLs
      (betrifft QR-Codes und sichere Cookies).

### Dateirechte

- [ ] Der PHP-FPM-Benutzer (z. B. `www-data`) braucht Schreibrechte auf `storage/` und `bootstrap/cache/`,
      sonst nur Leserechte.

```sh
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

### Datenbank

- [ ] Datenbank `werkzeugverwaltung` (UTF-8) und eigener Benutzer mit Rechten nur auf diese Datenbank
- [ ] Zugangsdaten für die `.env`
- [ ] Backup-Konzept (z. B. tägliches `pg_dump` **auf dem Server** mit PostgreSQL-17-Werkzeugen)

### Mail (optional)

- [ ] SMTP-Server für „Passwort vergessen“. Ohne SMTP werden Mails nur ins Log geschrieben
      (`MAIL_MAILER=log`), Passwörter müssen dann per Konsole zurückgesetzt werden.

### Nicht benötigt

- Queue-Worker (es werden keine Jobs eingereiht) und Cron/Scheduler (keine geplanten Aufgaben).

## 2. Erstinstallation

```sh
# 1. Code auf den Server (git clone oder Archiv), dann im Projektverzeichnis:
composer install --no-dev --optimize-autoloader

# 2. Konfiguration
cp .env.example .env
#    Alle mit [PROD] markierten Werte setzen:
#    APP_ENV=production, APP_DEBUG=false, APP_URL=https://…,
#    DB_*, SESSION_SECURE_COOKIE=true, LOG_LEVEL=warning, ggf. MAIL_*
php artisan key:generate

# 3. Frontend-Assets bauen
npm ci && npm run build

# 4. Datenbank: Tabellen + Stammdaten (Kategorien)
php artisan migrate --force
php artisan db:seed --force

# 5. Erste Benutzer anlegen (interaktiv, Passwort verdeckt)
php artisan app:create-user

# 6. Caches für Produktion
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7. Rechte
chown -R www-data:www-data storage bootstrap/cache
```

> **Keine Demo-Daten in Produktion.** `DemoSeeder` bricht bei `APP_ENV=production` mit einem Fehler ab.

## 3. Update

```sh
php artisan down
git pull                      # bzw. neue Version einspielen
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

Nach Änderungen an der `.env` immer `php artisan config:cache` erneut ausführen.

## 4. Abnahme nach dem Deployment

- [ ] `https://<server>/up` liefert 200
- [ ] Login mit angelegtem Benutzer funktioniert, Seiten sind auf Deutsch
- [ ] Fehlerseite (z. B. `/gibt-es-nicht`) zeigt die deutsche 404-Seite **ohne** Stacktrace
- [ ] Gerät anlegen → QR-Code auf der Detailseite zeigt auf `https://<server>/g/…`
- [ ] Ausleihe-Ablauf einmal komplett durchspielen (Monteur → Lager → Rückgabe)

## 5. Wichtige Hinweise

### QR-Etiketten erst vom Server drucken

Der QR-Code enthält die **absolute URL**, unter der die Seite gerade aufgerufen wird.
Etiketten, die lokal (`http://localhost:8000/...`) gedruckt wurden, funktionieren auf dem Server nicht.
Etiketten daher erst drucken, wenn die endgültige HTTPS-Adresse feststeht, und dabei die Anwendung
über genau diese Adresse aufrufen. Bei einem späteren Domainwechsel müssen die Etiketten neu gedruckt werden.

### Keine Datenbank-Übertragung von lokal (PG 19) nach APP01 (PG 17)

Lokal läuft PostgreSQL 19 (Postgres.app), der Server nutzt PostgreSQL 17. Ein mit `pg_dump` 19 erzeugter Dump
ist nicht zuverlässig in PostgreSQL 17 einspielbar. Das ist auch nicht nötig: Die Datenbank wird auf dem Server
per `php artisan migrate --force` aufgebaut, Stammdaten kommen aus `db:seed`, Benutzer aus `app:create-user`.
Lokale Demo-Daten gehören nicht in die Produktion.

### Sicherheit

- `APP_DEBUG=false` ist Pflicht – sonst zeigt Laravel bei Fehlern Konfiguration und Stacktraces an.
- `.env` darf nicht im Repository oder im Webroot liegen (liegt außerhalb von `public/`).
- `APP_KEY` nach dem ersten Start nicht mehr ändern (Sessions und Passwort-Reset-Tokens werden ungültig).
