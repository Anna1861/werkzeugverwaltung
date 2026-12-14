# Rollen und Rechte

Rollen (`App\Enums\UserRole`, Spalte `users.role`):

| Rolle | Wert | Typisches Gerät |
|---|---|---|
| Monteur | `monteur` | Smartphone |
| Lager | `lager` | Tablet |
| Prüftechnik/Büro | `pruefer` | PC |
| Administrator | `admin` | PC |

## Matrix Rolle × Aktion

✔ = erlaubt, – = nicht erlaubt

| Aktion | Monteur | Lager | Prüfer | Admin | Durchgesetzt in |
|---|:-:|:-:|:-:|:-:|---|
| Anmelden, eigenes Profil/Passwort ändern | ✔ | ✔ | ✔ | ✔ | `auth` |
| Dashboard (rollenabhängiger Inhalt) | ✔ | ✔ | ✔ | ✔ | `DashboardController` |
| Geräteliste, Suche, Gerätedetails, QR-Link öffnen | ✔ | ✔ | ✔ | ✔ | `DevicePolicy::viewAny/view` |
| Gerät anlegen / bearbeiten | – | – | ✔ | ✔ | `DevicePolicy::create/update` |
| Gerät löschen (Soft Delete) ¹ | – | – | ✔ | ✔ | `DevicePolicy::delete` |
| QR-Etiketten drucken | – | – | ✔ | ✔ | `role:pruefer,admin` |
| Gerät anfragen (Ausleihe) | ✔ | – | – | ✔ | `LoanPolicy::create` |
| „Meine Geräte“ | ✔ | – | – | ✔ | Navigation (`LoanPolicy::create`) |
| Rückgabe melden ² | ✔ | ✔ | ✔ | ✔ | `LoanPolicy::requestReturn` |
| Lager-Seite: Ausgeben / Ablehnen / Rücknahme | – | ✔ | – | ✔ | `role:lager,admin` + `LoanPolicy` |
| Defekt melden | ✔ | ✔ | ✔ | ✔ | `DefectReportPolicy::create` |
| Seite „Defekte“, Defekt-Status ändern | – | – | ✔ | ✔ | `role:pruefer,admin` + `DefectReportPolicy` |
| Seite „Prüffristen“, Prüfung erfassen | – | – | ✔ | ✔ | `role:pruefer,admin` + `InspectionPolicy` |
| Benutzer anlegen | – | – | – | – | nur Server-Konsole: `php artisan app:create-user` |

¹ Nur wenn keine aktive Anfrage/Ausleihe besteht; sonst 403 mit Begründung.
² Nur für die **eigene** Ausleihe (`loan.user_id = user.id`). Praktisch betrifft das Monteure und Admins,
da nur sie Geräte anfragen können.

## Kundenbenutzer

Angelegt durch `KundenBenutzerSeeder` (Teil von `php artisan db:seed --force`, auch in Produktion).
Anmeldung mit Anmeldename oder E-Mail. Startpasswort für alle: `Standard Passwort`.

| Name | Anmeldename | E-Mail | Rolle |
|---|---|---|---|
| Max Mustermann | `max.mustermann` | max.mustermann@elektro-taunus.de | Monteur |
| Sabine Schmidt | `sabine.schmidt` | sabine.schmidt@elektro-taunus.de | Administrator |
| Rainer Winkler | `rainer.winkler` | rainer.winkler@elektro-taunus.de | Administrator |
| Tim Gioh | `tim.gioh` | tim.gioh@elektro-taunus.de | Prüftechnik/Büro |

Der Seeder gleicht über den Anmeldenamen ab: erneutes Ausführen aktualisiert Name, E-Mail und Rolle,
**setzt aber bereits geänderte Passwörter nicht zurück**. Weitere Benutzer: `php artisan app:create-user`.

## Umsetzung

- **Alle** Anwendungsrouten liegen hinter `auth` (geprüft durch `SecurityTest`); öffentlich sind nur Login,
  Passwort-Reset und `/up` (Health-Check).
- Bereiche, die eine Rolle komplett ausschließen, sind zusätzlich per Middleware `role:…` geschützt
  (`EnsureUserHasRole`, 403 bei falscher Rolle).
- Jede Controller-Aktion ruft `Gate::authorize()` mit der passenden Policy-Methode auf;
  FormRequests prüfen dieselbe Policy in `authorize()` (403 vor der Validierung).
- Buttons und Links werden in Blade nur mit `@can` angezeigt – das ist Komfort, keine Sicherheitsmaßnahme.
- Admin hat alle fachlichen Rechte, aber keine Benutzerverwaltung in der Oberfläche.
