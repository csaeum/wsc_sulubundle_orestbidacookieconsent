# Setup: DDEV-Testprojekt und Arbeitsablauf

Zwei Verzeichnisse spielen zusammen — Verwechslung ist die häufigste Fehlerquelle:

| Verzeichnis | Rolle |
|---|---|
| `~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent/` | **Bundle-Quellcode** — nur hier wird editiert und committet |
| `~/Entwicklungsumgebung/ddev/sulu-bundles/` | **DDEV-Testprojekt** (Sulu 3, PHP 8.4) — nur zum Testen |

Im DDEV-Projekt liegt unter `packages/wsc_sulubundle_orestbidacookieconsent/` eine
**Kopie** des Quellcodes (per `rsync`), kein Symlink auf das Quellverzeichnis.

---

## Einbindung des Bundles (einmalig, #7)

Path-Repository in der `composer.json` des DDEV-Projekts:

```json
"repositories": [
    {
        "type": "path",
        "url": "./packages/wsc_sulubundle_orestbidacookieconsent",
        "options": { "symlink": true }
    }
],
"require": {
    "wsc/sulu-orestbida-cookie-consent-bundle": "@dev"
}
```

```bash
cd ~/Entwicklungsumgebung/ddev/sulu-bundles
ddev composer require wsc/sulu-orestbida-cookie-consent-bundle:@dev
```

- `symlink: true`: `vendor/wsc/sulu-orestbida-cookie-consent-bundle` zeigt auf die Kopie
  unter `packages/` — nach jedem `rsync` ist der neue Stand ohne `composer update` aktiv.
- Symfony Flex trägt das Bundle in `config/bundles.php` ein.
- Prüfen: `ddev exec bin/console debug:config wsc_sulu_orestbida_cookie_consent`

---

## Arbeits-Schleife: Quelle → DDEV

```bash
# 1. Spiegeln
rsync -a --delete \
    --exclude .git --exclude .idea --exclude vendor --exclude composer.lock \
    --exclude .phpunit.cache --exclude .php-cs-fixer.cache \
    ~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent/ \
    ~/Entwicklungsumgebung/ddev/sulu-bundles/packages/wsc_sulubundle_orestbidacookieconsent/

# 2. Qualitäts-Gates im DDEV (eigener vendor/ im Paket, wie in der CI)
cd ~/Entwicklungsumgebung/ddev/sulu-bundles
BUNDLE=/var/www/html/packages/wsc_sulubundle_orestbidacookieconsent
ddev exec sh -c "cd $BUNDLE && composer update --no-interaction --prefer-dist"   # nur beim ersten Mal / nach composer.json-Änderung
ddev exec sh -c "cd $BUNDLE && composer cs-check"
ddev exec sh -c "cd $BUNDLE && composer phpstan"
ddev exec sh -c "cd $BUNDLE && composer test"

# 3. Projekt-Cache leeren und Funktion im Browser prüfen
ddev exec bin/console cache:clear
```

- `--exclude vendor`: Der `vendor/` des Pakets wird nur im DDEV aufgelöst und darf beim
  Spiegeln nicht gelöscht werden.
- **Stolperfalle `ddev exec`:** Inline-Code mit `$`-Variablen (`php -r '$x…'`,
  `for`-Schleifen in `bash -c '…'`) bricht mit `unbound variable` ab. Mehrzeiliges als
  Skriptdatei im DDEV-Projekt ablegen und mit `ddev exec bash <datei>` starten.

## Sulu-Befehle im DDEV

```bash
ddev exec bin/console cache:clear
ddev exec bin/adminconsole sulu:build dev
ddev exec bin/console doctrine:migrations:migrate   # nur nach Bestätigung
```

## Admin-Einbindung (einmalig, #8)

```js
// assets/admin/app.js
import 'sulu-wsc-orestbida-cookie-consent-bundle';
```

```json
// assets/admin/package.json → "dependencies"
"sulu-wsc-orestbida-cookie-consent-bundle": "file:../../vendor/wsc/sulu-orestbida-cookie-consent-bundle/src/Resources/js"
```

Danach `npm install && npm run build` in `assets/admin/`. Der Paketname muss mit `sulu-`
beginnen und mit `-bundle` enden, sonst übersetzt die Sulu-Webpack-Konfiguration das
Paket nicht.

**Berechtigung:** Der Navigationspunkt „Cookie Consent" erscheint erst, wenn die Rolle
des Benutzers den Security-Kontext `wsc.cookie_consent.cookies` hat
(Sulu-Admin → Einstellungen → Benutzerrollen → Rolle → „Cookie Consent").

**Admin-API-Routen (#11):** Liste und Formular sprechen die REST-API unter
`/admin/api/wsc/cookies` an. Das Bundle registriert Listen, Formulare und die
Admin-Ressource `wsc_cookies` selbst, die Routen bindet das Projekt ein:

```yaml
# config/routes/wsc_orestbida_cookie_consent.yaml
wsc_orestbida_cookie_consent_admin_api:
    resource: "@WSCSuluOrestbidaCookieConsentBundle/Resources/config/routing_admin_api.yaml"
    prefix: /admin/api/wsc
```

Kontrolle: `bin/console debug:router | grep orestbida` zeigt neun Routen.

**Webspace-Tab „Cookie Consent" (#12):** Unter Webspaces → Webspace → „Cookie Consent"
werden Darstellung, Button-Texte, Rechtstext-Links und die Cookie-Auswahl des Webspace
gepflegt. Ohne Häkchen in der Cookie-Auswahl erscheint ein Cookie auf diesem Webspace
nicht im Banner (Default-Deny). Das Recht wird **pro Webspace** vergeben
(Benutzerrollen → Rolle → Webspaces → „Cookie Consent", Kontext
`wsc.cookie_consent.webspaces.<webspace-key>`).

Die Defaults der Darstellung kommen aus der Bundle-Konfiguration und gelten, solange im
Tab nichts gespeichert ist:

```yaml
# config/packages/wsc_sulu_orestbida_cookie_consent.yaml
wsc_sulu_orestbida_cookie_consent:
    banner:
        position: bottom_center   # bottom_left, bottom_right, top, middle
        layout: box               # cloud, bar
        theme: light              # dark_turquoise, light_funky, elegant_black, custom
    settings_button:
        position: bottom_left     # bottom_right, top_left, top_right
        icon: cookie              # gear, shield
```

## Standard-Cookies (#13)

Das Bundle bringt einen Grundstock von 13 Cookies mit (`Resources/data/default-cookies.json`,
de/en/fr: Cookie-Consent, Google Analytics 4, Google Tag Manager, Matomo, walkerOS, Google Ads
Remarketing/Conversion, Meta Pixel, Pinterest, YouTube, Vimeo, OpenStreetMap, CARTO).

```bash
ddev exec bin/console doctrine:migrations:migrate   # legt zuerst die Consent-Kategorien an
ddev exec bin/console wsc:cookie-consent:import-defaults
```

- Der Import läuft **nur bei leerer Cookie-Tabelle**, ein zweiter Aufruf ändert nichts.
- Korrekturen am Standard-Datensatz (zuletzt die en/fr-Übersetzung von Laufzeiten, Zwecken und
  erhobenen Daten) erreichen **bestehende Installationen nicht**, weil der Import nur auf leere
  Tabellen läuft. Dort die Texte im Admin anpassen oder die Cookies löschen und neu importieren
  (Webspace-Zuordnung danach erneut setzen).
- **walkerOS (`walkeros`, #71):** Dienst für `wsc_sulubundle_walkeros`, Kategorie „Analyse“.
  Folge-Bundles fragen ihn über `state.services.walkeros` ab (siehe
  [js-api.md](js-api.md)). `scriptUrl` bleibt leer: `walker.js` lädt das walkerOS-Bundle
  selbst, weil es bei `analytics` **oder** `marketing` lädt und auch den Widerruf an walkerOS
  weitergibt. Die Einträge `elbDeviceId` und `elbSessionId` folgen dem Web-Flow des Stacks
  (`web/flow.web.json`, Stack #11): `elbDeviceId` ist ein **Cookie** (30 Tage über `deviceAge`,
  `path=/`, `SameSite=Lax`, `secure`, ohne `domain`), damit der Server die Kennung beim Wechsel in den
  Shop lesen kann (`wsc_sulubundle_walkeros` #24). `elbSessionId` (60 Minuten nach der letzten
  Aktivität, `length`) bleibt im lokalen Speicher. Ändert der Web-Flow Speicherart oder Laufzeit
  (`deviceStorage`, `deviceAge`, `sessionStorage`, `length`), die Angaben im Admin nachziehen. Bestehende
  Installationen pflegen `elbDeviceId` im Admin nach (Beschreibung „Cookie“), der Standard-Import läuft nur auf
  leere Tabellen.
  **Käufe aus dem Shop-Backend (`wsc_syliusbundle_walkeros` #19):** Der Shop-Server sendet einen Kauf mit
  IP-Adresse und User-Agent der Bestellung an den Stack (Matomo mit Analyse-Einwilligung, Meta und Pinterest mit
  Marketing-Einwilligung und Serverweg). Die Einträge `walkeros`, `matomoselfhosted`, `metapixel` und `pinterest`
  nennen das in Beschreibung und „Erhobene Daten“. Bestehende Installationen übernehmen die Texte im Admin von
  Hand (keine Rechtsberatung, Datenschutzerklärung des Betreibers ebenfalls anpassen).
  **Bei reiner Marketing-Zustimmung (#73):** Das walkerOS-Bundle lädt `walker.js` bei „Analyse“
  **oder** „Marketing“ (Entscheidung in `wsc_sulubundle_walkeros` #27). Wer nur „Marketing“
  erteilt, wird von walkerOS erfasst, die Ereignisse gehen dann nur an Marketing-Ziele. Wer
  „Marketing“ erteilt und `walkeros` unter „Analyse“ abwählt, ebenfalls. Der Dienst steht bewusst
  nur unter „Analyse“, die Beschreibung des Dienstes sagt das offen. Zusätzlich gehört ein Hinweis
  in die **Beschreibung der Kategorie „Marketing“** (Sulu-Kategorieverwaltung, das Bundle ändert
  bestehende Kategorien nicht):
  - de: „Umfasst auch walkerOS (siehe „Analyse“): Mit Ihrer Zustimmung zu Marketing gehen erfasste
    Ereignisse an Marketing-Dienste.“
  - en: “Also covers walkerOS (see “Analytics”): with your consent to marketing, recorded events are
    sent to marketing services.”
  - fr : « Couvre aussi walkerOS (voir « Analyse ») : avec votre consentement au marketing, les
    événements enregistrés sont transmis aux services marketing. »
  Bestehende Installationen bekommen den Dienst nicht automatisch, und auch der JSON-Import
  (#14) läuft nur in eine leere Installation: den Dienst im Admin mit dem technischen Namen
  `walkeros` anlegen (Texte aus `default-cookies.json`) und dem Webspace zuordnen.
- Importierte Cookies sind **keinem Webspace zugeordnet**. Erst die Auswahl im Webspace-Tab
  „Cookie Consent" bringt sie in den Banner — so erscheinen nur Dienste, die die Seite
  wirklich nutzt.
- `sulu:build` enthält den Schritt `wsc_cookie_consent_defaults`. Weil `sulu:build` das Schema
  ohne Migrationen anlegt, fehlen dort die Kategorien; der Schritt wird dann mit Hinweis
  übersprungen. In dem Fall nach den Migrationen den Befehl oben ausführen.

## Import und Export der Konfiguration (#14)

Cookies (mit Webspace-Zuordnung) und die Einstellungen pro Webspace lassen sich zwischen
Installationen übertragen — im Admin unter „Cookie Consent → Import/Export" oder per Konsole:

```bash
ddev exec bin/console wsc:cookie-consent:export var/cookie-consent.json
ddev exec bin/console wsc:cookie-consent:import var/cookie-consent.json
```

- Der Import läuft **nur in eine leere Installation** (keine Cookies, keine
  Webspace-Einstellungen), sonst wird er abgelehnt (HTTP 409). Gepflegte Daten werden nie
  überschrieben.
- Die Datei wird vollständig geprüft, bevor geschrieben wird; ungültige Dateien werden mit
  Hinweis auf die fehlerhafte Stelle abgelehnt (HTTP 400).
- Kategorien stehen nur als Key in der Datei, sie müssen in der Zielinstallation per
  Migration vorhanden sein.
- Rechte: Export braucht „Ansehen", Import „Hinzufügen" im Kontext „Cookie Consent".

## Website-Endpunkt der Banner-Konfiguration (#17)

Das Frontend lädt die Banner-Konfiguration als JSON. Die Route wird als **Portal-Route**
eingebunden, damit Webspace und Sprache aus der URL kommen (`/wsc/consent-config.json`,
`/de/wsc/consent-config.json`, …):

```yaml
# config/routes/wsc_orestbida_cookie_consent_website.yaml
wsc_orestbida_cookie_consent_website:
    resource: "@WSCSuluOrestbidaCookieConsentBundle/Resources/config/routing_website.yaml"
    type: portal
```

- Inhalt: Darstellung (Webspace-Tab), Kategorien und Cookies des Webspace (nur aktive und
  zugeordnete) samt Übersetzungen, Banner-Texte (`wsc.consent.*`), manuelle Rechtstext-Links.
- Sprach-Fallback für Kategorien und Cookies: angefragte Sprache → Webspace-Standardsprache →
  erste vorhandene Übersetzung.
- Cache: `public, max-age=60, s-maxage=60` plus ETag (304 bei unverändertem Inhalt). Kein
  `Vary` auf Cookie oder Sprache — der Inhalt hängt nur an der URL. Änderungen im Admin sind
  nach spätestens 60 Sekunden sichtbar.
- Kontrolle: `bin/websiteconsole debug:router | grep -E 'website_(config|theme)'` (zwei Routen,
  `/wsc/consent-theme.css` liefert das Theme-CSS aus #16)

## Admin-Build nach Änderungen am Admin-JS

npm **kopiert** `file:`-Abhängigkeiten (kein Symlink). Nach Änderungen unter
`src/Resources/js/` die Kopie erneuern und neu bauen:

```bash
ddev exec sh -c "rm -rf /var/www/html/assets/admin/node_modules/sulu-wsc-orestbida-cookie-consent-bundle"
ddev exec sh -c "cd /var/www/html/assets/admin && npm install --no-audit --no-fund && npm run build"
```

---

## Deinstallation

`composer remove` entfernt **nicht** die Einträge in `doctrine_migration_versions` und
lässt Tabellen und Projekt-Konfiguration stehen. Vollständig entfernen in dieser Reihenfolge:

1. Twig-Aufrufe des Bundles aus den Projekt-Templates entfernen (sonst Twig-Fehler)
2. Projekt-Konfiguration: `config/packages/wsc_sulu_orestbida_cookie_consent.yaml`,
   Routen-Einträge, Bundle-Eintrag in `config/bundles.php`
3. Admin-JS: Import in `assets/admin/app.js` und Eintrag in `assets/admin/package.json`
   entfernen, `npm install && npm run build`
4. `composer remove wsc/sulu-orestbida-cookie-consent-bundle`, Path-Repository austragen,
   `composer update --lock`
5. Datenbank (nur nach Bestätigung): Tabellen `wsc_consent_*` löschen, Einträge des
   Bundles aus `doctrine_migration_versions` löschen, bei Bedarf die fünf
   Consent-Kategorien in der Sulu-Kategorieverwaltung
6. `cache:clear`, danach `lint:container`, `doctrine:migrations:status` und
   `doctrine:schema:validate` prüfen
