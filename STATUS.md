# STATUS – WSC Sulu Orestbida Cookie Consent Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-10 (Abend)

**Aktives Issue:** keins. Alle Issues (#2–#29, #41, #44, #46) sind geschlossen und mit Beleg abgehakt; offen ist nur die
Roadmap #1 (Checkliste ist abgehakt, schließen nach der GitHub-Prüfung unten).
**Erledigt:** Erstes Release `v2026-11-1` (Tag auf `767817b`, Forgejo-Release mit ZIP, Tag auf GitHub gespiegelt). Danach auf
`main` (noch **ohne Tag**): #41 (en/fr-Übersetzung des Standard-Datensatzes, PR #60) und #44 (Cache-Busting der Asset-URLs, PR #61).
**Nächster Schritt:** Christian entscheidet, ob `v2026-11-2` mit #41 und #44 getaggt wird
(`git tag -a v2026-11-2 -m "Release v2026-11-2"`, `git push origin v2026-11-2`; der Tag-Lauf braucht rund 15 Minuten).
Außerdem prüft Christian in GitHub → Actions, ob `Release-Checks` für `v2026-11-1` gestartet ist (per MCP nicht lesbar).
Die en/fr-Übersetzungen im Standard-Datensatz sind von Claude erstellt und noch nicht fachlich gegengelesen.
**Blocker / Offene Fragen:** keine. Beim ersten Prod-Deployment einmal prüfen: Admin-Speichern entwertet den
HTTP-Cache wirklich (Listener `ConsentCacheInvalidator`, im DDEV nur per `PURGETAGS` belegt).
Nicht per Klick getestet: die React-Formulare (Webspace-Tab, Kategorie-Modul), geprüft nur über die Admin-API.
Bekannt, nicht im Bundle behebbar: `/admin/api/wsc/webspace-consent?webspace=<unbekannt>` liefert 500
("getLocalization() on null"), der Fehler entsteht in Sulus Webspace-Behandlung vor dem Controller.
Möglicher Folge-Issue: Option `respectGpc` der Library wird noch nicht angeboten.
**Stolperfallen:**
- Der Code im Quell-Bundle trägt noch den **GPL-Header** und den alten Namespace
  `WSC\SuluConsentAnalyticsBundle` — beim Übernehmen beides umstellen (`composer cs-fix`
  setzt den Header).
- Die Migrationen im Quell-Bundle **nicht** kopieren: Sie bauen auf eigenen
  Kategorie-Tabellen auf. Der Fremdschlüssel der Cookies zeigt direkt auf `ca_categories`.
- Neue Cookies erscheinen in **keinem** Webspace, bis sie im Webspace-Tab angehakt werden
  (Default-Deny). Das gilt auch für die Standard-Cookies (#13).
- `sulu:build` führt keine Migrationen aus (nur `schema:update`) — Daten, die von den
  Migrations-Kategorien abhängen, dürfen den Build nicht abbrechen.
- `composer update` im DDEV-Projekt bricht am Ende mit "Could not authenticate against github.com"
  ab (Flex-Rezepte ohne GitHub-Token). Pakete sind dann trotzdem installiert; danach
  `composer run-script auto-scripts` ausführen.
- Beim Testen von Template-Änderungen im Browser: Sulu sendet öffentliche Cache-Header, `navigate`
  zeigt die alte HTML-Seite, erst `location.reload()` lädt neu (Debugging #21 hat dafür viel
  Zeit gekostet).
- Sulu-Analytics im DDEV testen: Der Admin-API-POST speichert `content` für Matomo/Custom als
  `null`, GTM/Google scheitern mit Constraint-Fehler (`content` ist eine JSON-Spalte). Testdaten
  per SQL mit gültigem JSON einfügen (`'"GTM-TEST123"'`) und danach wieder löschen.
- HTTP-Cache im DDEV prüfen: Der HttpCache läuft nur mit `APP_ENV` ungleich `dev`, und `.env.local`
  darf nicht geändert werden. Stattdessen ein CLI-Skript im DDEV-Projekt, das
  `new App\Kernel('prod', true, SuluKernel::CONTEXT_WEBSITE)` baut und `getHttpCache()->handle()`
  aufruft (Prod-Cache vorher mit `APP_ENV=prod APP_DEBUG=1 bin/websiteconsole cache:clear`).
  Treffer erst im **zweiten Prozess** sichtbar. Entwertung per Request-Methode `PURGETAGS` mit
  Header `X-Cache-Tags` von `REMOTE_ADDR` 127.0.0.1. Danach Skripte und `var/cache/*/prod` löschen.
- Die CI braucht mit Tag-Lauf rund 15 Minuten: Der Trivy-Download vom Release dauert zeitweise knapp 10 Minuten,
  Läufe stehen nacheinander in der Warteschlange des einen Runners (Branch-Lauf, `main`-Lauf, Tag-Lauf).
- Frisches Sulu-Projekt: `sulu:build dev` legt die Bundle-Tabellen schon an. Die Tabellen-Migrationen überspringen sich
  deshalb (`skipIf`) und bleiben in `migrations:status` als „New“ stehen — das ist gewollt.
- Composer liest `vYYYY-MM-X` als Datumsversion (`2026.11.1`); empfohlene Angabe `^2026.11`.
- Nach Änderungen am Frontend-JS lädt der Browser im DDEV oft die alte Fassung (keine
  Asset-Version, #44) — mit `fetch(url, {cache: 'reload'})` oder harter Aktualisierung prüfen.
- `/de` liefert im DDEV 404 (keine deutsche Startseite angelegt) — Banner-Tests auf `/`.
- Website-Routen des Bundles nur als `type: portal` einbinden, sonst fehlen Webspace und
  Sprache im RequestAnalyzer (Endpunkt liefert dann `enabled: false`).
- Die Admin-Konfiguration (Endpunkte für das JS) liefert nur `WSCSuluOrestbidaCookieConsentAdmin`
  (Config-Key `wsc_sulu_orestbida_cookie_consent`) — eine zweite Admin-Klasse mit demselben
  Key würde sie überschreiben.
- Sulu-Views mit `withToolbar(...)` exportieren einen Wrapper: Statische Eigenschaften, die
  `index.js` setzt, landen nicht auf der inneren Klasse — gemeinsame Werte über ein eigenes
  Modul (`Resources/js/adminConfig.js`) teilen.
- Im Test-ORM muss der `ResolveTargetEntityListener` auch auf `onClassMetadataNotFound`
  hören, sonst scheitert `getRepository(CategoryInterface::class)`.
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
- Im DDEV hat die Rolle „User" die Kontexte `wsc.cookie_consent.cookies` und
  `wsc.cookie_consent.webspaces.website` per SQL bekommen;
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
