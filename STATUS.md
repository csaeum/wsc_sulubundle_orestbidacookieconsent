# STATUS – WSC Sulu Orestbida Cookie Consent Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-09

**Aktives Issue:** noch keins — Issues und Milestones werden als Nächstes angelegt.
**Erledigt diese Sitzung:** Bundle aus `wsc_sulubundle_consentanalytics` ausgegliedert:
`Projekt.md` und `CICD-Actions.md` auf „nur Consent", AGPL v3 und Versionsformat
`vYYYY-MM-X` umgestellt.
**Nächster Schritt:** Milestones „Phase 1"–„Phase 6" und je Aufgabe ein Issue in Forgejo
anlegen (Repo `Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent`), danach Phase 1 mit
dem Bundle-Skeleton beginnen.
**Blocker / Offene Fragen:**
- Das Repo hat noch keinen Commit. Initial-Commit auf `main` und Arbeits-Branch erst nach
  Freigabe durch Christian.
- Umgang mit dem Quell-Repo `wsc_sulubundle_consentanalytics` (offene Issues ab #28,
  archivieren oder als DataLayer-Basis weiterführen) ist noch nicht entschieden.
**Stolperfallen:**
- Der Code im Quell-Bundle trägt noch den **GPL-Header** und den alten Namespace
  `WSC\SuluConsentAnalyticsBundle` — beim Übernehmen beides umstellen.
- Die Migrationen im Quell-Bundle bauen aufeinander auf (eigene Kategorie-Tabellen →
  Umstellung auf Sulu-Kategorien → DataLayer-Tabellen). Nicht 1:1 kopieren, sondern für das
  neue Bundle eine saubere Migrationskette ohne Kategorie-Tabellen und ohne
  `EventConfig`/`EventField` erstellen.
- `ddev exec` wertet `$`-Variablen in Inline-Code vorzeitig aus (`unbound variable`) —
  mehrzeilige Befehle als Skriptdatei im DDEV-Projekt ausführen.

## Streng beachten (prüft kein Test)

- **Nur Consent:** Keine DataLayer-, Event- oder Dispatcher-Teile übernehmen
  (`EventConfig`, `EventField`, `EventConfigController`, `DatalayerEventDetail`).
- **Abhängigkeit nur in eine Richtung:** Das Bundle kennt kein DataLayer- oder
  WalkerOS-Bundle; Folge-Bundles nutzen nur die JS-Consent-Schnittstelle.
- **Platzhalter statt echter Daten:** Domains und Kundendaten in Code, Doku, Tests und
  Standarddaten nur als `domain.xx`, `kunde.xx`, `max@domain.xx`. Ausnahme: Autor-Angabe
  im Lizenz-Header.
- **Versionsformat `vYYYY-MM-X`:** `X` zählt pro Monat ab `1`, kein `version`-Feld in der
  `composer.json`.
- **Sulu-Kategorien nur über den Key** ansprechen, nie über die ID.
- **Kein Inline-JavaScript** in Templates (CSP ohne `unsafe-inline`).
