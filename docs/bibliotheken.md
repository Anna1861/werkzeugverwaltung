# Liste der verwendeten Bibliotheken

Stand: 10.12.2026. Versionen exakt aus `composer.lock` bzw. `package-lock.json`, Lizenzen aus
`composer licenses` bzw. `node_modules/<paket>/package.json`.

## 1. PHP (Composer)

### require (Laufzeit)

| Name | Version | Lizenz | Zweck im Projekt |
|---|---|---|---|
| php | ^8.3 (lokal 8.3.12, Server 8.4) | PHP-3.01 | Laufzeitumgebung der Anwendung. |
| laravel/framework | v13.45.0 | MIT | Web-Framework: Routing, Eloquent, Blade, Auth, Validierung, Policies. |
| bacon/bacon-qr-code | v3.1.1 | BSD-2-Clause | Erzeugt die QR-Codes (SVG) für Gerätedetails und Etiketten. |
| laravel/tinker | v3.2.0 | MIT | Interaktive Konsole für Wartung und Prüfungen auf dem Server. |

### require-dev (nur Entwicklung und Tests)

| Name | Version | Lizenz | Zweck im Projekt |
|---|---|---|---|
| fakerphp/faker | v1.24.1 | MIT | Testdaten in Factories und im DemoSeeder. |
| laravel/breeze | v2.4.2 | MIT | Ausgangsbasis für Login, Passwort-Reset und Profil (Blade + Tailwind). |
| laravel/pail | v1.3.0 | MIT | Log-Ausgabe live im Terminal während der Entwicklung. |
| laravel/pao | v1.1.6 | MIT | Kompakte, maschinenlesbare Ausgabe von Test- und Lint-Tools. |
| laravel/pint | v1.32.3 | MIT | Code-Formatierung nach Laravel-Stil. |
| mockery/mockery | 1.6.15 | BSD-3-Clause | Mock-Objekte für Tests. |
| nunomaduro/collision | v8.9.6 | MIT | Lesbare Fehlerausgabe in Konsole und Tests. |
| phpunit/phpunit | 12.5.45 | BSD-3-Clause | Testframework für Unit- und Feature-Tests. |

## 2. JavaScript/CSS (npm)

### dependencies

| Name | Version | Lizenz | Zweck im Projekt |
|---|---|---|---|
| @fontsource/geist-sans | 5.3.1 | OFL-1.1 | Schriftart Geist lokal einbinden (keine externen Font-Requests). |

### devDependencies (nur Build, nicht im Auslieferungscode außer dem gebauten CSS/JS)

| Name | Version | Lizenz | Zweck im Projekt |
|---|---|---|---|
| alpinejs | 3.17.6 | MIT | Kleine Interaktionen: Modals, Drawer, Dropdowns, Toasts, Lade-Zustand der Buttons. |
| tailwindcss | 3.4.19 | MIT | Utility-CSS mit den Design-Tokens aus `tailwind.config.js`. |
| @tailwindcss/forms | 0.5.11 | MIT | Einheitliche Basis-Styles für Formularelemente. |
| @tailwindcss/vite | 4.3.5 | MIT | Tailwind-4-Plugin für Vite; derzeit **nicht genutzt** (Build läuft über PostCSS mit Tailwind 3). |
| postcss | 8.5.34 | MIT | CSS-Verarbeitung (Tailwind, Autoprefixer). |
| autoprefixer | 10.7.1 | MIT | Ergänzt Browser-Präfixe im CSS. |
| vite | 8.4.1 | MIT | Build-Tool und Dev-Server für CSS/JS. |
| laravel-vite-plugin | 3.2.1 | MIT | Verbindet Vite mit Laravel (`@vite`, Manifest). |
| concurrently | 10.1.0 | MIT | Startet mehrere Entwicklungsprozesse parallel. |

### optionalDependencies

| Name | Version | Lizenz | Zweck im Projekt |
|---|---|---|---|
| @laravel/multiplex | 0.4.5 | MIT | Terminal-Oberfläche für `php artisan dev` (mehrere Prozesse in Tabs). |

## 3. Weitere Bestandteile

| Bestandteil | Version / Quelle | Lizenz | Hinweis |
|---|---|---|---|
| Lucide Icons | SVG-Pfade von lucide.dev, inline in `resources/views/components/icon.blade.php` übernommen (nur genutzte Icons, ca. 40); kein npm-Paket, daher keine fixierte Version | ISC | Copyright-Vermerk von Lucide muss bei Weitergabe erhalten bleiben (siehe Abschnitt 5). |
| Schriftart Geist Sans | 5.3.1 über `@fontsource/geist-sans`; © 2023 Vercel / basement.studio | SIL Open Font License 1.1 | Lizenztext liegt in `node_modules/@fontsource/geist-sans/LICENSE`. Nutzung, Einbettung und kommerzieller Einsatz erlaubt; nur der Verkauf der Schrift allein ist untersagt. |
| PHP | 8.3.12 lokal, 8.4 auf dem Server (Debian 13) | PHP License 3.01 | – |
| PostgreSQL | 17 auf dem Server (lokal 19.0 über Postgres.app) | PostgreSQL License | Freie, BSD-ähnliche Lizenz. |
| Laravel Framework | 13.45.0 | MIT | siehe Tabelle Composer. |

## 4. Indirekte Abhängigkeiten

- **Composer:** 114 Pakete insgesamt, davon 103 indirekt (ohne Dev-Pakete: 80 insgesamt, 77 indirekt).
- **npm:** 178 installierte Pakete, davon 167 indirekt. `package-lock.json` führt 214 Einträge, weil
  plattformspezifische optionale Pakete (z. B. Binärdateien für Linux/Windows) nur auf dem passenden System installiert werden.

Vollständige Liste erzeugen:

```sh
composer licenses                 # alle PHP-Pakete mit Lizenz
composer licenses --no-dev        # nur Laufzeit-Pakete
composer show --direct            # nur direkte Abhängigkeiten
composer show --tree              # Abhängigkeitsbaum
npm ls --all                      # alle npm-Pakete als Baum
npx license-checker --summary     # npm-Lizenzübersicht (lädt license-checker temporär)
```

## 5. Lizenzprüfung für kommerzielle Nutzung

Ergebnis: **keine Lizenz verhindert die kommerzielle Nutzung.** Fast alles steht unter MIT-, BSD-, ISC- oder Apache-2.0-Lizenzen
(permissiv, Nutzung und Weitergabe auch kommerziell erlaubt, Copyright-Vermerk erhalten).

Auffälligkeiten:

| Paket | Lizenz | Bewertung |
|---|---|---|
| nette/schema 1.4.0, nette/utils 4.1.6 (indirekt über laravel/framework → league/commonmark → league/config) | BSD-3-Clause **oder** GPL-2.0 **oder** GPL-3.0 | Mehrfachlizenz: Wir nutzen die Pakete unter **BSD-3-Clause**, die GPL greift dadurch nicht. Unproblematisch. |
| lightningcss 1.x (nur Build) | MPL-2.0 | Schwaches Copyleft auf Dateiebene, gilt nur bei Änderungen an lightningcss selbst. Nur Build-Werkzeug, nicht ausgeliefert. Unproblematisch. |
| caniuse-lite (nur Build) | CC-BY-4.0 | Browserdaten für Autoprefixer, Namensnennung; nicht ausgeliefert. Unproblematisch. |
| graceful-fs (nur Build) | BlueOak-1.0.0 | Permissiv. Unproblematisch. |
| Geist Sans | OFL-1.1 | Erlaubt Einbettung in Webanwendungen; Schrift darf nicht einzeln verkauft werden. Unproblematisch. |
| Lucide Icons | ISC | Permissiv, Copyright-Vermerk erforderlich. Empfehlung: Vermerk „Lucide Icons, ISC License, Copyright (c) Lucide Contributors 2022; Teile Copyright (c) Cole Bemis 2013–2022 (Feather, MIT)“ in den Kommentar von `icon.blade.php` bzw. in die Lizenzhinweise aufnehmen. |

Keine Pakete unter GPL/AGPL ohne alternative permissive Lizenz gefunden.
