# Werkzeug- und Messgeräteverwaltung

Webanwendung zur Verwaltung von Werkzeugen und Messgeräten der Elektro Taunus GmbH
(FIAE-Schulprojekt, MVP).

- **Monteure** (Smartphone) suchen Geräte, fragen sie an, melden Rückgaben und Defekte – auch per QR-Code am Gerät.
- **Lager** (Tablet) gibt angefragte Geräte aus und nimmt sie zurück.
- **Prüftechnik/Büro** (PC) pflegt den Gerätebestand, erfasst Prüfungen (DGUV V3), bearbeitet Defekte und druckt QR-Etiketten.

**Stack:** Laravel 13, Blade + Tailwind CSS (Breeze), Alpine.js, PostgreSQL, PHPUnit.

Weitere Dokumentation:

| Dokument | Inhalt |
|---|---|
| [docs/architektur.md](docs/architektur.md) | Schichten, Ordnerstruktur, Designentscheidungen |
| [docs/datenmodell.md](docs/datenmodell.md) | ER-Diagramm, Tabellen |
| [docs/rollen-rechte.md](docs/rollen-rechte.md) | Rollen × Aktionen |
| [docs/statusmodell.md](docs/statusmodell.md) | Zustandsübergänge Ausleihe / Gerät / Defekt |
| [docs/deployment.md](docs/deployment.md) | Serveranforderungen und Deploy-Checkliste |
| [docs/bekannte-einschraenkungen.md](docs/bekannte-einschraenkungen.md) | Bewusste Lücken des MVP |

## Lokale Installation (macOS mit Postgres.app)

### Voraussetzungen

- PHP ≥ 8.3 mit `pdo_pgsql` und `pdo_sqlite` (z. B. über [php.new](https://php.new) oder Homebrew)
- Composer 2
- Node.js ≥ 22 (für Vite 8)
- [Postgres.app](https://postgresapp.com) (läuft, `psql` im `PATH`)

### Einrichtung

```sh
# Datenbank anlegen (Postgres.app: Benutzer = macOS-Benutzername, ohne Passwort)
createdb werkzeugverwaltung

# Abhängigkeiten
composer install
npm install

# Konfiguration
cp .env.example .env
#   in .env: DB_USERNAME=<macOS-Benutzername>
php artisan key:generate

# Tabellen + Stammdaten (Kategorien)
php artisan migrate --seed

# Demo-Daten: Testbenutzer, 30 Geräte, Prüf- und Ausleihhistorie (nur lokal!)
php artisan db:seed --class=DemoSeeder
```

Neu aufsetzen (löscht alle Daten):

```sh
php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder
```

### Starten

```sh
composer run dev      # Laravel-Server + Vite (Hot Reload) + Log-Ausgabe
# oder
npm run build && php artisan serve
```

Anwendung: <http://localhost:8000>

### Demo-Login

Alle Demo-Benutzer haben das Passwort `password`.

| Rolle | E-Mail |
|---|---|
| Administrator | `admin@elektro-taunus.test` |
| Prüftechnik/Büro | `pruefer@elektro-taunus.test` |
| Lager | `lager@elektro-taunus.test` |
| Monteur | `monteur@elektro-taunus.test` |

Weitere Benutzer anlegen (interaktiv, Passwort wird verdeckt abgefragt):

```sh
php artisan app:create-user
```

Eine Registrierung über die Weboberfläche gibt es bewusst nicht.

## Tests

```sh
php artisan test
```

Die Tests laufen gegen SQLite im Arbeitsspeicher (`phpunit.xml`) und benötigen keine laufende
PostgreSQL-Instanz. Der partielle Unique-Index für Ausleihen funktioniert auf beiden Datenbanken.

Code-Stil prüfen/korrigieren:

```sh
vendor/bin/pint
```
