# STATUS – WSC Sulu Orestbida Cookie Consent Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-11-10

**Aktives Issue:** #27 — Gesamt-Verifikation im DDEV (Phase 5), bis auf #6 belegt. `main` enthält jetzt auch den
scharfen Release-Job (#28, PR #56). Dieser Branch `docs/status-2026-11-10` enthält nur diese Datei.
**Erledigt diese Sitzung:** Akzeptanzkriterien fast aller Issues im DDEV belegt, Clean-Install bestanden, Test-Webspace
um `fr` und Datenschutz-Seiten erweitert, #28 umgesetzt und mit Wegwerf-Tag getestet (Release mit Asset entstand,
danach Release und Tag gelöscht, auch auf GitHub).
**Nächster Schritt:** Christian prüft in GitHub → Actions: (a) für normale Pushes läuft kein Release-Workflow (#6),
(b) der Wegwerf-Tag `v2026-11-test` hat `Release-Checks` gestartet (#28, zweites Kriterium). Danach #27 schließen,
dann #29 (Doku und erstes Release), #41, #44. Stand der Haken:
- vollständig abgehakt: #3, #4, #5, #7, #8, #9, #10, #11, #12, #13, #14, #15, #16, #17, #18, #19, #20, #21, #22, #23, #24, #25, #26, #46
- offen nur noch #6 "Release-Workflow startet nicht bei Pushes" (Christian: GitHub → Actions ansehen, per MCP
  nicht lesbar). #17 und #20 sind seit dem Nachtrag belegt: Test-Webspace hat jetzt `fr` und eine Datenschutz-Seite
  je Sprache (en `/privacy`, de `/datenschutzerklaerung`, fr `/confidentialite`).
- Clean-Install im DDEV am 2026-11-10 bestanden (Details im Kommentar zu #27). Snapshot `vor-clean-install-2026-11-10`
  liegt im DDEV-Projekt; im Test-Webspace sind jetzt alle 10 Standard-Cookies zugeordnet.
- Geprüft wurde über die Admin-API aus der angemeldeten Browser-Sitzung; die React-Formulare selbst
  (Webspace-Tab, Kategorie-Modul) wurden nicht per Klick getestet.
**Blocker / Offene Fragen:** keine. Beim ersten Prod-Deployment einmal prüfen: Admin-Speichern entwertet den
HTTP-Cache wirklich (Listener `ConsentCacheInvalidator`, im DDEV nur per `PURGETAGS` belegt).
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
