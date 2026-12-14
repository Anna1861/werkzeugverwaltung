# Bekannte Einschränkungen

Bewusste Lücken des MVP (Zeitrahmen ca. 30 h). Sie sind dokumentiert, damit sie nicht als Fehler gelten
und bei einer Weiterentwicklung gezielt angegangen werden können.

## Benutzer und Rechte

- **Standardpasswort ohne erzwungenen Wechsel.** Die Kundenbenutzer (`KundenBenutzerSeeder`) erhalten alle
  das Passwort `Standard Passwort`. Beim ersten Login wird kein Passwortwechsel erzwungen. Alle Benutzer müssen
  ihr Passwort **nach der Abnahme selbst im Profil ändern** (Profil → Passwort ändern).
- **Keine Benutzerverwaltung in der Oberfläche.** Benutzer werden per Seeder oder `php artisan app:create-user`
  auf dem Server angelegt; der Anmeldename ist danach nicht über die Oberfläche änderbar. Rolle ändern, sperren oder Passwort zurücksetzen ist nur per Konsole/Datenbank möglich.
- **Kein Löschen von Benutzerkonten.** Die Breeze-Funktion wurde entfernt; wegen der Historie
  (Fremdschlüssel mit `RESTRICT`) wäre das Löschen ohnehin nicht möglich. Ausgeschiedene Mitarbeiter
  können derzeit nicht deaktiviert werden.
- **Eine Rolle pro Benutzer.** Ein Lager-Mitarbeiter kann nicht gleichzeitig Geräte ausleihen
  (Ausnahme: Admin).
- **E-Mail-Verifizierung ist nicht aktiv**; Benutzer aus `app:create-user` gelten als verifiziert.
- **„Passwort vergessen“ benötigt einen SMTP-Server**, sonst landet die Mail nur im Log.

## Ausleihe

- **Wer eine Anfrage abgelehnt hat, wird nicht gespeichert** (es gibt keine Spalte dafür; `issued_by`
  wird bewusst nicht zweckentfremdet). Auch ein Ablehnungsgrund wird nicht erfasst.
- **Keine Reservierungen oder Zeiträume.** Ein Gerät kann nur sofort angefragt werden; pro Gerät gibt es
  höchstens eine aktive Anfrage/Ausleihe.
- **Keine Benachrichtigungen** (E-Mail/Push) bei neuen Anfragen, Ausgaben oder Rückgabemeldungen –
  das Lager muss die Seite aktiv aufrufen.
- **Keine Rückgabefrist / Mahnung** für lange ausgeliehene Geräte.
- Das Lager kann ein Gerät auch ohne vorherige Rückgabemeldung zurücknehmen (gewollt, z. B. bei Abgabe am Tresen).

## Geräte, Defekte, Prüfungen

- **Status `in_pruefung` und `ausgemustert`** existieren im Enum, werden aber von keiner Funktion gesetzt.
  Ausmustern ist derzeit nur über Soft Delete möglich.
- **Keine Kategorienverwaltung** in der Oberfläche (Stammdaten aus dem Seeder).
- **Gelöschte Geräte** können in der Oberfläche nicht wiederhergestellt werden; ihre Inventarnummer bleibt belegt.
- Ein Defekt an einem **ausgeliehenen** Gerät ändert dessen Status erst bei der Rücknahme.
- Eine **nicht bestandene Prüfung** lässt die Prüffrist unverändert (das Gerät bleibt überfällig/fällig, bis
  eine bestandene Prüfung erfasst wird).
- Prüfungen können nur für nicht ausgegebene Geräte erfasst werden.
- Keine Anhänge (Fotos von Defekten, Prüfprotokolle als PDF).

## Technik und Betrieb

- **Kein Offline-Modus.** Smartphone und Tablet benötigen eine Netzwerkverbindung; keine PWA.
- **Kein eingebauter QR-Scanner.** Codes werden mit der Kamera-App des Geräts geöffnet.
- **QR-Codes enthalten die absolute Server-URL.** Bei einem Domainwechsel müssen Etiketten neu gedruckt werden.
- **Keine Änderungsprotokollierung** (Audit-Log), wer Stammdaten eines Geräts geändert hat.
- **Statistiken** im Dashboard beziehen sich auf den gesamten Zeitraum (kein Zeitfilter).
- **Zeitstempel** werden in lokaler Zeit (`Europe/Berlin`) ohne Zeitzonenangabe gespeichert.
- **Tests laufen auf SQLite**, nicht auf PostgreSQL. Datenbankspezifisches Verhalten (z. B. Sperren mit
  `lockForUpdate()`) ist dadurch nicht vollständig abgedeckt; die Kernabläufe wurden zusätzlich manuell gegen
  PostgreSQL geprüft.
- **Keine Barrierefreiheitsprüfung** über grundlegende Maßnahmen (Labels, Kontraste, große Touch-Flächen) hinaus.
