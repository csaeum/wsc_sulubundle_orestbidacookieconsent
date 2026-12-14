# STATUS – WSC Sulu Orestbida Cookie Consent Bundle

> Beschreibt immer nur den **aktuellen Moment**. Geschichte steht in Git und in den Issues.
> Hintergrund: `Projekt.md`, Pipeline: `CICD-Actions.md`.

## Aktueller Stand — 2026-12-14

**Umzug (2026-12-14):** Das Repo liegt jetzt auf der neuen Forgejo-Instanz (`Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent`) mit frischer
Historie (kein Tag, keine alten PRs). Es gab keine offenen Issues; die 38 geschlossenen der alten Instanz stehen in `docs/changelog.md`.
Push-Mirror nach GitHub und Dependabot alerts richtet Christian ein. **Nummern ohne Vermerk weiter unten in dieser Datei sind alte Nummern.**
**Aktives Issue:** keines. Stand des Codes auf `main`: Consent Manager mit Kategorien, Consent Mode v2, Sulu-Analytics, Adapter für das Tailwind-Theme
(`window.iwConsent`), Standard-Datensatz mit Dienst `walkeros` samt `elbDeviceId` (alt #71, #73, #74), Offenlegung des Shop-Kaufs in den Diensttexten (alt #77),
Library `orestbida/cookieconsent` auf 3.3.1. Einzelheiten: `docs/`.
**Nächster Schritt:** Erst Christians Tests, dann der erste Release-Tag nur auf ausdrückliche Anforderung (Format `vJJJJ-MM-X`; der neue Stand hat noch
keinen Tag, vorher `git fetch --tags`). Die Sulu-Projekte danach an die neue Vorlage anschließen (siehe Memory „Sulu-Projekte neu anschließen“).
Die en/fr-Übersetzungen im Standard-Datensatz sind von Claude erstellt; die Texte von `openstreetmap`, `carto` (alt #65) und `walkeros` (alt #71, alle drei
Sprachen) hat noch niemand gegengelesen.
**Blocker / Offene Fragen:** keine. Beim ersten Prod-Deployment einmal prüfen: Admin-Speichern entwertet den
HTTP-Cache wirklich (Listener `ConsentCacheInvalidator`, im DDEV nur per `PURGETAGS` belegt).
Nicht per Klick getestet: die React-Formulare (Webspace-Tab, Kategorie-Modul), geprüft nur über die Admin-API.
Bekannt, nicht im Bundle behebbar: `/admin/api/wsc/webspace-consent?webspace=<unbekannt>` liefert 500
("getLocalization() on null"), der Fehler entsteht in Sulus Webspace-Behandlung vor dem Controller.
Möglicher Folge-Issue (noch nicht angelegt): Option `respectGpc` der Library wird noch nicht angeboten.
**Stolperfallen:**
- Fehlen in der DDEV-Kopie `packages/wsc_sulubundle_orestbidacookieconsent` plötzlich `vendor/` und `composer.lock` (am 2026-11-13
  zwischen zwei Läufen passiert, `rsync` nimmt beide aus), dort `composer install` ausführen. Nichts am DDEV-Projekt selbst ändern.
- Ende-zu-Ende-Test mit dem Tailwind-Theme im DDEV `sulu-bundles`: keine Admin-Sitzung nötig. Temporäre Route mit
  `TemplateController` auf ein Template, das `@ItechWorldSuluTailwindTheme/blocks/common/widgets/_video.html.twig` und
  `footer/_footer_copyright.html.twig` (`config: {displayConsentLink: true}`) einbindet, dazu `consent.mode: delegated` und
  `integrations.tailwind_theme: true` als temporäre Konfiguration. Danach alles wieder löschen.
- Orestbida meldet eine Änderung im Einstellungsdialog erst nach dem Schließen (ca. 1 s). Direkt nach „Speichern" geprüft
  sieht man noch den alten Stand.
- Das DDEV `sulu-bundles` hat das Tailwind-Theme-Bundle unter `packages/SuluTailwindThemeBundle`, dort ersetzt der
  `consent_controller` `window.iwConsentQueue` durch ein Objekt mit `push` (kein Array). Adapter-Tests: `iwConsent.isGranted()` abfragen.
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
- `deb.debian.org` (Fastly) ist vom Runner aus kaum erreichbar: Die Workflows nutzen `ftp.de.debian.org`, der Runner
  zusätzlich den apt-Cache (#67, `CICD-Actions.md`). Hängt `apt-get` wieder mit Exit 124, zuerst `apt-cacher-ng` im LXC prüfen.
- Die CI braucht mit Tag-Lauf rund 15 Minuten: Der Trivy-Download vom Release dauert zeitweise knapp 10 Minuten,
  Läufe stehen nacheinander in der Warteschlange des einen Runners (Branch-Lauf, `main`-Lauf, Tag-Lauf).
- `/de` liefert im DDEV 404 (keine deutsche Startseite angelegt) — Banner-Tests auf `/`.
- Die Admin-Konfiguration (Endpunkte für das JS) liefert nur `WSCSuluOrestbidaCookieConsentAdmin`
  (Config-Key `wsc_sulu_orestbida_cookie_consent`) — eine zweite Admin-Klasse mit demselben
  Key würde sie überschreiben.
- Sulu-Views mit `withToolbar(...)` exportieren einen Wrapper: Statische Eigenschaften, die
  `index.js` setzt, landen nicht auf der inneren Klasse — gemeinsame Werte über ein eigenes
  Modul (`Resources/js/adminConfig.js`) teilen.
- Im Test-ORM muss der `ResolveTargetEntityListener` auch auf `onClassMetadataNotFound`
  hören, sonst scheitert `getRepository(CategoryInterface::class)`.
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

- **Nur Consent:** Keine DataLayer-, Event- oder Dispatcher-Teile ins Bundle aufnehmen.
- **Abhängigkeit nur in eine Richtung:** Das Bundle kennt kein DataLayer- oder
  WalkerOS-Bundle; Folge-Bundles nutzen nur die JS-Consent-Schnittstelle.
- **Platzhalter statt echter Daten:** Domains und Kundendaten in Code, Doku, Tests und
  Standarddaten nur als `domain.xx`, `kunde.xx`, `max@domain.xx`. Ausnahme: Autor-Angabe
  im Lizenz-Header.
- **Versionsformat `vYYYY-MM-X`:** `X` zählt pro Monat ab `1`, kein `version`-Feld in der
  `composer.json`.
- **Sulu-Kategorien nur über den Key** ansprechen, nie über die ID.
- **Kein Inline-JavaScript** in Templates (CSP ohne `unsafe-inline`).
