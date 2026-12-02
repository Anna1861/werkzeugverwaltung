<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

## Project Context
FIAE-Schulprojekt "Werkzeug- und Messgeräteverwaltung" (Elektro Taunus GmbH). Rollen: Monteur (Smartphone), Lager (Tablet), Prüftechnik/Büro (PC). MVP, ~30 h – keine Extra-Features.
Stack: Laravel, Blade + Tailwind (Breeze), PostgreSQL, PHPUnit. Server später Debian 13 (PHP 8.4, PostgreSQL 17).

## Conventions
- Rollen: Enum App\Enums\UserRole (monteur, lager, pruefer, admin), Spalte users.role, nie mass-assignable.
- Status als Backed Enums in app/Enums, DB-Spalte string.
- Business-Logik in app/Services mit DB::transaction(); Validierung in FormRequests; Rechte in Policies.
- Blade-Komponenten in resources/views/components. Kein Repository-Pattern.
- Ausgeführte Migrations nie ändern.

## Workflow
- Direkt umsetzen, keine langen Erklärungen, keine Rückfragen außer bei echten Unklarheiten.
- Am Ende nur: Liste geänderter Dateien + Ergebnis der ausgeführten Befehle, kurz, auf Russisch.
- Keine git commits.
