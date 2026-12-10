# Architektur

## Schichten

Eine Anfrage durchläuft immer dieselben Schichten. Jede Schicht hat genau eine Aufgabe:

```mermaid
flowchart LR
    R[Route<br/>auth + role-Middleware] --> FR[FormRequest<br/>Validierung + authorize]
    FR --> C[Controller<br/>Gate::authorize, Ablauf]
    C --> S[Service<br/>Geschäftslogik in DB::transaction]
    S --> M[Model<br/>Relationen, Casts, Scopes]
    M --> DB[(PostgreSQL)]
    C --> V[Blade-View<br/>Komponenten, @can]
```

| Schicht | Verantwortung | Beispiele |
|---|---|---|
| **Route / Middleware** | Nur angemeldete Benutzer (`auth`); grobe Rollenprüfung für ganze Bereiche (`role:lager,admin`) | `routes/web.php`, `EnsureUserHasRole` |
| **FormRequest** | Eingaben validieren, Feldnamen auf Deutsch, Berechtigung vor der Validierung prüfen | `StoreDeviceRequest`, `ConfirmReturnRequest` |
| **Policy** | Feingranulare Rechte pro Aktion und Objekt (z. B. „nur eigener Loan“, „nicht löschen bei aktiver Ausleihe“) | `DevicePolicy`, `LoanPolicy` |
| **Controller** | Dünn: autorisieren, Service aufrufen, Flash-Meldung, Redirect/View. Fängt fachliche Exceptions ab | `LoanController` |
| **Service** | Gesamte Geschäftslogik, jede Methode in `DB::transaction()` mit `lockForUpdate()`. **Nur hier werden Status geändert.** | `LoanService`, `DefectService`, `InspectionService` |
| **Model** | Relationen, Enum-/Datums-Casts, Query-Scopes, keine Geschäftslogik | `Device::scopeFilter()`, `Device::inspectionState()` |
| **View** | Blade mit wiederverwendbaren Komponenten; Buttons nur mit `@can` | `x-status-pill`, `x-button`, `x-modal` (siehe `docs/design-system.md`) |

Rechte werden doppelt geprüft (Middleware bzw. FormRequest **und** `Gate::authorize()` im Controller),
damit eine vergessene Stelle nicht sofort zur Lücke wird.

## Ordnerstruktur

```text
app/
├── Console/Commands/      app:create-user
├── Enums/                 UserRole, DeviceStatus, LoanStatus, DefectStatus, InspectionResult
├── Exceptions/            LoanException, InspectionException (Meldungen für Benutzer)
├── Http/
│   ├── Controllers/       Device, Loan, DefectReport, Inspection, Dashboard, Warehouse,
│   │                      MyDevices, Qr, Label (+ Breeze-Auth)
│   ├── Middleware/        EnsureUserHasRole (Alias "role")
│   └── Requests/          FormRequests je Formular
├── Models/                User, Category, Device, Loan, DefectReport, Inspection
├── Policies/              Device-, Loan-, DefectReport-, InspectionPolicy (Auto-Discovery)
└── Services/              LoanService, DefectService, InspectionService, QrCodeService
database/
├── migrations/
├── factories/
└── seeders/               DatabaseSeeder (Stammdaten), DemoSeeder (nur lokal)
lang/de/, lang/de.json     Deutsche Übersetzungen (Validierung, Auth, Breeze-Texte)
resources/views/
├── components/            button, panel, status-pill, due-date, modal, toast, stat-card, … (docs/design-system.md)
├── devices/ loans/ defects/ inspections/
└── errors/                403, 404, 419, 500
tests/Feature/             Feature-Tests je Bereich
```

## Designentscheidungen

### Backed Enums statt DB-Enum-Typen

Rollen und Status sind PHP-`enum`s mit String-Werten (`app/Enums`), in der Datenbank als `string`-Spalte.

- Lesbare Werte in der DB (`ausgegeben` statt `2`).
- Keine PostgreSQL-`ENUM`-Typen → neue Werte ohne Schema-Migration, Tests laufen auch auf SQLite.
- Über Casts sind die Attribute immer typisiert (`$device->status === DeviceStatus::Defekt`).
- Jedes Status-Enum liefert `label()` (deutscher Text) und `color()` – einen Farbton aus dem
  Design-System (`success`, `primary`, `warning`, `danger`, `violet`, `neutral`), den
  `x-status-pill` auf soft-Hintergrund, Text und Punkt abbildet.

### Services mit Transaktionen und Sperren

Statusänderungen betreffen immer mehrere Datensätze (Loan **und** Device, ggf. DefectReport).
Jede Service-Methode läuft daher in `DB::transaction()` und sperrt zuerst das Gerät
(`lockForUpdate()`), danach den Loan – immer in dieser Reihenfolge, um Deadlocks zu vermeiden.
Klicken zwei Lager-Mitarbeiter gleichzeitig auf „Ausgeben“, wartet der zweite auf die Sperre
und erhält danach eine verständliche Fehlermeldung statt einer Doppelbuchung.

Ungültige Übergänge (z. B. Rücknahme eines nur angefragten Geräts) werfen eine
`LoanException`/`InspectionException` mit deutscher Meldung, die der Controller als Flash-Meldung anzeigt.

`status`, `role`, `qr_token` und alle Fremdschlüssel sind **nicht** mass-assignable; sie werden ausschließlich
in Services bzw. per `associate()` gesetzt.

### Partieller Unique-Index: eine aktive Ausleihe pro Gerät

```sql
CREATE UNIQUE INDEX loans_device_active_unique
    ON loans (device_id) WHERE status IN ('angefragt', 'ausgegeben');
```

Die Regel „ein Gerät hat höchstens eine offene Anfrage oder Ausleihe“ wird im Service geprüft
**und** von der Datenbank erzwungen. Selbst bei einem Fehler in der Anwendungslogik kann kein zweiter aktiver
Datensatz entstehen. Der Index wird per `DB::statement` angelegt, da der Schema-Builder keine partiellen
Indizes kennt; die Syntax funktioniert auf PostgreSQL und SQLite.

### SoftDeletes für Geräte

Gelöschte Geräte erhalten nur `deleted_at`. Ausleihen, Defekte und Prüfungen verweisen weiterhin auf sie
(Fremdschlüssel mit `restrictOnDelete`), die Historie bleibt also vollständig. Relationen von Loan/DefectReport/
Inspection zum Gerät verwenden `withTrashed()`. Die Inventarnummer bleibt auch nach dem Löschen belegt.
Ein Gerät mit aktiver Anfrage/Ausleihe kann nicht gelöscht werden (Policy).

### QR-Code = URL

Der QR-Code enthält eine URL `https://<server>/g/{qr_token}`:

- `qr_token` ist eine zufällige UUID, nicht die ID oder Inventarnummer → Adressen sind nicht erratbar.
- Jede Kamera-App kann den Code öffnen, keine eigene Scanner-App nötig.
- Die Route verlangt eine Anmeldung; nach dem Login leitet Laravel automatisch zum Gerät weiter.
- Erzeugt wird ein SVG mit `bacon/bacon-qr-code` (keine Imagick/GD-Abhängigkeit). Das SVG ist der einzige
  unescaped ausgegebene Inhalt (`{!! !!}`) und enthält keine Benutzerdaten.

### Weitere Entscheidungen

- **Kein Repository-Pattern**: Eloquent + Query-Scopes (`scopeFilter`, `scopeInspectionWindow`) genügen.
- **Rollen-Middleware + Policies**: Die Middleware schützt ganze Bereiche (z. B. `/lager`), Policies die einzelnen Aktionen.
- **Eigene Error-Bags** (`defect`, `inspection`) für mehrere Formulare auf einer Seite.
- **Lokalisierung**: `APP_LOCALE=de`, Zeitzone `Europe/Berlin`, Datumsformat `d.m.Y`.
- **Seeder getrennt**: `DatabaseSeeder` enthält nur Stammdaten und ist produktionstauglich;
  `DemoSeeder` bricht in `production` ab.
- **Keine Registrierung, kein Account-Löschen**: Benutzer werden per `php artisan app:create-user` angelegt;
  Löschen wäre wegen der Historie (Fremdschlüssel) ohnehin nicht möglich.
