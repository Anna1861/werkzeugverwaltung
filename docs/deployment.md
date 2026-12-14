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
- [ ] Falls TLS an einem Reverse-Proxy endet (offener Punkt S5): Proxy-IP in der `.env` als
      `TRUSTED_PROXIES=10.0.0.5` (kommagetrennt oder `*`) setzen, danach `php artisan config:cache`.
      Sonst erzeugt Laravel `http://`-URLs (betrifft QR-Codes und sichere Cookies).

### Dateirechte

- [ ] Der PHP-FPM-Benutzer (z. B. `www-data`) braucht Schreibrechte auf `storage/` und `bootstrap/cache/`,
      sonst nur Leserechte.

```sh
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

### Datenbank

- [ ] Datenbank `geraeteverwaltung` (UTF-8) und eigener Benutzer `app_user` mit Rechten nur auf diese Datenbank
- [ ] Zugangsdaten für die `.env`
- [ ] Backup-Konzept (z. B. tägliches `pg_dump` **auf dem Server** mit PostgreSQL-17-Werkzeugen)

### Mail

- [ ] SMTP-Server mit STARTTLS (Port 587) für „Passwort vergessen“ und die tägliche
      Prüffristen-Erinnerung: `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_PORT=587`, `MAIL_HOST`,
      `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS=noreply@…`.
      Lokal: `MAIL_MAILER=log` (Mails landen im Log).

### Cron (Scheduler)

Der Scheduler startet täglich um 06:00 Uhr (Europe/Berlin) `app:send-inspection-reminders`
(Mail an Prüftechnik und Admins zu überfälligen und in 14 Tagen fälligen Prüfungen).
Crontab des Benutzers `www-data` (`crontab -u www-data -e`):

```cron
* * * * * cd /var/www/geraeteverwaltung && php artisan schedule:run >> /dev/null 2>&1
```

Prüfen: `php artisan schedule:list`.

### Queue-Worker (systemd)

Mails werden über die Queue (`QUEUE_CONNECTION=database`) verschickt. Unit
`/etc/systemd/system/geraeteverwaltung-queue.service`:

```ini
[Unit]
Description=Geräteverwaltung Queue-Worker
After=network.target postgresql.service

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/geraeteverwaltung
ExecStart=/usr/bin/php artisan queue:work --tries=3
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```sh
systemctl daemon-reload
systemctl enable --now geraeteverwaltung-queue
systemctl status geraeteverwaltung-queue
```

### Logs

`LOG_STACK=daily`, `LOG_DAILY_DAYS=30`: je Tag eine Datei `storage/logs/laravel-YYYY-MM-DD.log`,
ältere als 30 Tage werden automatisch gelöscht.

## 2. Ersteinrichtung

Projektverzeichnis: `/var/www/geraeteverwaltung`.

```sh
# 1. Code auf den Server, dann im Projektverzeichnis:
composer install --no-dev --optimize-autoloader

# 2. Konfiguration: alle mit [PROD] markierten Werte setzen
cp .env.example .env
#    APP_ENV=production, APP_DEBUG=false, APP_URL=https://…, DB_PASSWORD,
#    MAIL_*, SESSION_SECURE_COOKIE=true, LOG_LEVEL=warning, ggf. TRUSTED_PROXIES
php artisan key:generate

# 3. Frontend-Assets bauen (Node ≥ 22)
npm ci && npm run build

# 4. Datenbank: Tabellen, Kategorien und Kundenbenutzer (KundenBenutzerSeeder)
php artisan migrate --force
php artisan db:seed --force

# 5. Caches für Produktion
php artisan optimize

# 6. Rechte, Cron und Queue-Worker einrichten (siehe Abschnitt 1)
chown -R www-data:www-data storage bootstrap/cache
```

Weitere Benutzer: `php artisan app:create-user` (fragt Name, Anmeldename, E-Mail, Rolle, Passwort).
Die Kundenbenutzer starten mit dem Standardpasswort und müssen es nach der Abnahme im Profil ändern
(siehe `docs/bekannte-einschraenkungen.md`).

> **Keine Demo-Daten in Produktion.** `DemoSeeder` bricht bei `APP_ENV=production` mit einem Fehler ab.

## 3. Deployment (Update)

> **Nur außerhalb der Arbeitszeit (Mo–Fr 6–18 Uhr) deployen**, damit Monteure und Lager nicht
> mitten in einer Ausgabe oder Rückgabe unterbrochen werden.

```sh
cd /var/www/geraeteverwaltung
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart     # Worker lädt den neuen Code
php artisan up
```

Nach Änderungen an der `.env` immer `php artisan optimize` (bzw. `config:cache`) erneut ausführen.

## 4. Abnahme nach dem Deployment

- [ ] `https://<server>/up` liefert 200 (Health-Check, ohne Anmeldung)
- [ ] `php artisan schedule:list` zeigt `app:send-inspection-reminders` um 06:00
- [ ] `systemctl status geraeteverwaltung-queue` ist aktiv; Test: `php artisan app:send-inspection-reminders`
- [ ] Login mit Anmeldename (z. B. `max.mustermann`) und mit E-Mail funktioniert, Seiten sind auf Deutsch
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
per `php artisan migrate --force` aufgebaut, Stammdaten und Kundenbenutzer kommen aus `db:seed`, weitere Benutzer aus `app:create-user`.
Lokale Demo-Daten gehören nicht in die Produktion.

### Sicherheit

- `APP_DEBUG=false` ist Pflicht – sonst zeigt Laravel bei Fehlern Konfiguration und Stacktraces an.
- `.env` darf nicht im Repository oder im Webroot liegen (liegt außerhalb von `public/`).
- `APP_KEY` nach dem ersten Start nicht mehr ändern (Sessions und Passwort-Reset-Tokens werden ungültig).

## 6. Offene Punkte (Abstimmung mit dem FISI)

| Nr. | Thema | Stand |
|---|---|---|
| S4 | Adresse/TLS: Adresse (URL) der App auf dem FISI-Server, gültiges Zertifikat, Umleitung HTTP → HTTPS. Danach `APP_URL` in der `.env` anpassen. | offen, mit FISI zu klären |
| S5 | Reverse Proxy / TLS-Terminierung | offen; danach `TRUSTED_PROXIES` in der `.env` setzen |
| S6 | E-Mail: SMTP-Server für die Prüffristen-Erinnerung (Port 587, STARTTLS, Absender `noreply@…`). Zugangsdaten nur in der `.env`. Ohne SMTP: `MAIL_MAILER=log`, Erinnerungen landen im Log. | offen, mit FISI zu klären |
| – | Node.js ≥ 22 auf APP01 für `npm run build` | offen; Alternative: `public/build/` mitliefern |
