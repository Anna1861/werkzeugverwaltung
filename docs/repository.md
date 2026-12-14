# Repository: Sprints, Commits und Tags

Zuordnung der Sprint-Ergebnisse zu Commits bzw. Tags im Git-Repository.

| Sprint | Tag | Commit(s) | Inhalt | Tests |
|---|---|---|---|---|
| Sprint 1 | `v0.1.0` | `3c3039e` | Grundgerüst, Rollen, Datenmodell, Geräte-CRUD | 35 |
| Sprint 2 | `v0.2.0` | `e5e5bf1` | Ausleihe/Rückgabe, Defekte, QR-Codes | 61 |
| Sprint 3 | `v1.0.0` (dieser Stand) | `2626349` | Prüfungen, Prüffristen-Übersicht, rollenabhängiges Dashboard | |
| | | `4e69d41` | Redesign v2; enthält auch die Produktionsvorbereitung: DemoSeeder, `app:create-user`, Fehlerseiten, Security-Fixes | |
| | | `81d83b9` | Formular-Styles, `x-cloak`, Kategorienamen | |
| | | `0888f2b` | Gerätedetails: Lager-Aktionen und Hinweise | |
| | | `2b51f26` | Liste der verwendeten Bibliotheken | |
| | | | | dieser Stand | Health-Check-Test, Prüffristen-Erinnerung (Mail, Scheduler), Login per Anmeldename, Kundenbenutzer, Trusted Proxies, Deployment-Doku | 112 |

Hinweis: Die Commit-Nachricht „Add loan workflow: request, approve, return“ kommt zweimal vor.
`353159e` ist der erste der beiden und enthält zusätzlich die Lokalisierung (deutsche Übersetzungen);
`e5e5bf1` ist der für Sprint 2 getaggte Stand.

Tags anzeigen: `git tag -n`, Änderungen eines Sprints: `git log --oneline v0.1.0..v0.2.0`.
