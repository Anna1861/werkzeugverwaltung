# Datenmodell

## ER-Diagramm

```mermaid
erDiagram
    users ||--o{ loans : "leiht aus (user_id)"
    users ||--o{ loans : "gibt aus (issued_by)"
    users ||--o{ loans : "nimmt zurück (received_by)"
    users ||--o{ defect_reports : "meldet (reported_by)"
    users ||--o{ defect_reports : "erledigt (resolved_by)"
    users ||--o{ inspections : "prüft (inspected_by)"
    categories ||--o{ devices : enthält
    devices ||--o{ loans : hat
    devices ||--o{ defect_reports : hat
    devices ||--o{ inspections : hat

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role "monteur|lager|pruefer|admin"
        timestamp email_verified_at
    }
    categories {
        bigint id PK
        string name UK
    }
    devices {
        bigint id PK
        string inventory_number UK "ET-0001"
        string name
        bigint category_id FK
        string manufacturer
        string model
        string serial_number
        string storage_location
        string status "DeviceStatus"
        boolean requires_inspection
        int inspection_interval_months
        date next_inspection_due
        uuid qr_token UK
        text notes
        timestamp deleted_at "SoftDelete"
    }
    loans {
        bigint id PK
        bigint device_id FK
        bigint user_id FK "Entleiher"
        bigint issued_by FK
        bigint received_by FK
        string status "LoanStatus"
        string purpose "Baustelle"
        timestamp requested_at
        timestamp issued_at
        timestamp return_requested_at
        timestamp returned_at
        text return_notes
    }
    defect_reports {
        bigint id PK
        bigint device_id FK
        bigint reported_by FK
        text description
        string status "DefectStatus"
        bigint resolved_by FK
        timestamp resolved_at
    }
    inspections {
        bigint id PK
        bigint device_id FK
        bigint inspected_by FK
        date inspected_at
        string result "InspectionResult"
        text notes
    }
```

Alle Tabellen besitzen zusätzlich `created_at` / `updated_at`. Alle Fremdschlüssel sind mit
`ON DELETE RESTRICT` angelegt: Datensätze mit Historie können nicht physisch gelöscht werden.

## Tabellen

### `users`

Breeze-Standardtabelle, ergänzt um `role` (String, Standard `monteur`, Enum `UserRole`).
`role` ist nicht mass-assignable und wird nur per `app:create-user` oder Seeder gesetzt.

### `categories`

Gerätekategorien (Messgeräte, Akkuwerkzeuge, Elektrowerkzeuge, Leitern & Gerüste, Prüfgeräte,
Kabel & Zubehör). Stammdaten aus dem `CategorySeeder`; `name` ist eindeutig.

### `devices`

Ein physisches Gerät.

| Spalte | Bedeutung |
|---|---|
| `inventory_number` | Eindeutige Inventarnummer (Format `ET-0001`), bleibt auch nach Soft Delete belegt |
| `status` | `verfuegbar`, `ausgeliehen`, `defekt`, `in_pruefung`, `ausgemustert` (Index); nur über Services änderbar |
| `requires_inspection` | Prüfpflichtig (z. B. DGUV V3) |
| `inspection_interval_months` | Prüfintervall; Pflicht, wenn prüfpflichtig |
| `next_inspection_due` | Nächste Fälligkeit (Index); wird bei bestandener Prüfung neu berechnet |
| `qr_token` | Zufällige UUID für die QR-URL `/g/{qr_token}`; wird beim Anlegen automatisch gesetzt |
| `deleted_at` | Soft Delete |

### `loans`

Eine Ausleihe von der Anfrage bis zur Rückgabe.

| Spalte | Bedeutung |
|---|---|
| `user_id` | Entleiher (Monteur) |
| `issued_by` / `received_by` | Lager-Mitarbeiter bei Ausgabe / Rücknahme |
| `status` | `angefragt`, `ausgegeben`, `zurueckgegeben`, `abgelehnt` (Index) |
| `purpose` | Baustelle / Zweck (optional) |
| `requested_at`, `issued_at`, `return_requested_at`, `returned_at` | Zeitpunkte der einzelnen Schritte |
| `return_notes` | Notiz bei Rücknahme (Pflicht, wenn als defekt markiert) |

**Partieller Unique-Index** `loans_device_active_unique` auf `device_id` für
`status IN ('angefragt', 'ausgegeben')`: pro Gerät höchstens eine aktive Ausleihe.

### `defect_reports`

Defektmeldungen; können von jeder Rolle angelegt werden, entstehen außerdem automatisch bei einer Rücknahme
mit „defekt“ oder einer nicht bestandenen Prüfung.
`status`: `offen`, `in_bearbeitung`, `erledigt`. Bei „erledigt“ werden `resolved_by` und `resolved_at` gesetzt.

### `inspections`

Durchgeführte Prüfungen eines Geräts. `result`: `bestanden` oder `nicht_bestanden`.
Index auf (`device_id`, `inspected_at`) für die Prüfhistorie und `Device::latestInspection()`.

### Framework-Tabellen

`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`
stammen aus den Laravel-Standardmigrationen (Sessions und Cache liegen in der Datenbank).
