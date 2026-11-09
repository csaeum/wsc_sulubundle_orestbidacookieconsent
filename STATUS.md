# STATUS – WSC Sulu Orestbida Cookie Consent Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-09

**Aktives Issue:** #10 — Entities Cookie, CookieItem und Webspace-Zuordnung mit Migration
**Erledigt diese Sitzung:** Phase 1 vollständig (Skeleton, Doku, Code-Qualität, Forgejo-CI,
DDEV, Admin-JS, GitHub-Mirror mit Release-Prüfung). Die fünf Consent-Kategorien liegen per
Migration in der Sulu-Kategorieverwaltung (#9), im DDEV ausgeführt.
**Nächster Schritt:** Branch `feature/cookie-entities` von `main`; `Cookie`, `CookieItem`,
`CookieWebspace` (+ Translations) aus `wsc_sulubundle_consentanalytics/src/Entity/`
übernehmen, ohne `EventConfig`/`EventField`. Dazu **eine** neue Migration für alle
`wsc_consent_`-Tabellen und die Test-Fixtures `TestCategory`/`TestCategoryTranslation`.
**Blocker / Offene Fragen:** keine.
**Stolperfallen:**
- Der Code im Quell-Bundle trägt noch den **GPL-Header** und den alten Namespace
  `WSC\SuluConsentAnalyticsBundle` — beim Übernehmen beides umstellen (`composer cs-fix`
  setzt den Header).
- Die Migrationen im Quell-Bundle **nicht** kopieren: Sie bauen auf eigenen
  Kategorie-Tabellen auf. Der Fremdschlüssel der Cookies zeigt direkt auf `ca_categories`.
- Bundle-Migrationen werden per `prepend()` der Extension bei `doctrine_migrations`
  angemeldet — ohne das meldet `migrations:status` „New: 0".
- `doctrine:migrations:execute --up` auf eine bereits ausgeführte Version scheitert am
  Versionseintrag und rollt alles zurück. Idempotenz daher nur prüfen, indem man den
  Eintrag in `doctrine_migration_versions` löscht und `migrate` erneut startet.
- PHPUnit-eigene Hinweise (z. B. Mock ohne Erwartung) sind über `failOnPhpunitNotice`
  Fehler — für Doubles ohne Erwartung `createStub()` nehmen.
- PHPStan kennt Konstanten-Arrays statisch: Tests, die nur Konstanten gegeneinander
  prüfen, scheitern an `alreadyNarrowedType` und sind überflüssig.
- `ddev exec` wertet `$`-Variablen in Inline-Code vorzeitig aus (`unbound variable`) —
  mehrzeilige Befehle als Skriptdatei im DDEV-Projekt ausführen.
- Im DDEV hat die Rolle „User" den Kontext `wsc.cookie_consent.cookies` per SQL bekommen;
  bei einem Neuaufbau (`sulu:build dev`) über die Rollenverwaltung erneut setzen.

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
