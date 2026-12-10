# Statusmodell

Statusänderungen erfolgen ausschließlich in den Services (`LoanService`, `DefectService`,
`InspectionService`). Unzulässige Übergänge lösen eine Exception mit deutscher Fehlermeldung aus.

## Ausleihe (`loans.status`)

Variante A: Der Monteur fragt an, das Lager bestätigt.

```mermaid
stateDiagram-v2
    [*] --> angefragt : request()<br/>Monteur, Gerät verfügbar
    angefragt --> ausgegeben : approve()<br/>Lager, setzt issued_by/issued_at
    angefragt --> abgelehnt : reject()<br/>Lager
    ausgegeben --> ausgegeben : requestReturn()<br/>Entleiher, setzt return_requested_at
    ausgegeben --> zurueckgegeben : confirmReturn()<br/>Lager, setzt received_by/returned_at
    abgelehnt --> [*]
    zurueckgegeben --> [*]
```

- `angefragt` und `ausgegeben` gelten als **aktiv**; pro Gerät ist nur eine aktive Ausleihe möglich
  (partieller Unique-Index).
- Die Rückgabemeldung ist kein eigener Status, sondern der Zeitstempel `return_requested_at`.
  Das Lager kann auch ohne vorherige Meldung zurücknehmen.

## Gerät (`devices.status`)

```mermaid
stateDiagram-v2
    [*] --> verfuegbar : Gerät angelegt
    verfuegbar --> ausgeliehen : Loan approve()
    ausgeliehen --> verfuegbar : Loan confirmReturn()<br/>ohne offene Defekte
    ausgeliehen --> defekt : Loan confirmReturn()<br/>„defekt“ angehakt oder offener Defekt
    verfuegbar --> defekt : Defekt gemeldet<br/>oder Prüfung nicht bestanden
    defekt --> verfuegbar : letzter Defekt erledigt<br/>und keine aktive Ausleihe
    verfuegbar --> [*] : Soft Delete
    defekt --> [*] : Soft Delete
```

- Eine **Anfrage** ändert den Gerätestatus nicht; das Gerät bleibt `verfuegbar`, ist aber durch die aktive
  Anfrage für weitere Anfragen gesperrt.
- Ein Defekt an einem **ausgeliehenen** Gerät ändert den Status zunächst nicht; erst bei der Rücknahme wird
  das Gerät `defekt`.
- Eine Prüfung ist nur möglich, wenn das Gerät nicht ausgegeben ist. „Bestanden“ setzt
  `next_inspection_due = Prüfdatum + Intervall`.
- `in_pruefung` und `ausgemustert` sind im Enum vorhanden, werden im MVP aber von keinem Service gesetzt
  (siehe [bekannte Einschränkungen](bekannte-einschraenkungen.md)).

## Defektmeldung (`defect_reports.status`)

```mermaid
stateDiagram-v2
    [*] --> offen : report()<br/>jede Rolle, Rücknahme „defekt“<br/>oder Prüfung nicht bestanden
    offen --> in_bearbeitung : Prüfer
    in_bearbeitung --> offen : Prüfer
    offen --> erledigt : Prüfer
    in_bearbeitung --> erledigt : Prüfer
    erledigt --> offen : Prüfer („Wieder öffnen“)
    erledigt --> in_bearbeitung : Prüfer
```

- `offen` und `in_bearbeitung` gelten als **ungelöst** (`DefectStatus::unresolved()`).
- Beim Wechsel nach `erledigt` werden `resolved_by` und `resolved_at` gesetzt, beim Wiederöffnen gelöscht.
- Nach jeder Änderung wird der Gerätestatus abgeglichen – aber nur zwischen `verfuegbar` und `defekt`;
  ausgeliehene Geräte bleiben unverändert.
