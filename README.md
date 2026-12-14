# WSC Sulu Orestbida Cookie Consent Bundle

DSGVO-konformer Cookie-Consent für **Sulu 3** auf Basis der
**Orestbida CookieConsent-Library v3** — CSP-konform, ohne Inline-JavaScript.

- Consent-Kategorien kommen aus der **Sulu-Kategorieverwaltung**
  (`necessary`, `comfort`, `analytics`, `marketing`, `socialmedia`)
- Cookies mit DSGVO-Detailangaben werden im **Sulu-Admin** gepflegt (de/en/fr)
- Einträge der **Sulu-Analytics-Verwaltung** werden nur mit passender Einwilligung
  ausgespielt, inklusive **Google Consent Mode v2**
- Eine stabile **JS-Schnittstelle** stellt den Consent-Stand für andere Bundles bereit

Das Bundle macht **nur Consent**. Tracking, DataLayer und Tool-Anbindungen (z. B. Matomo,
OpenPanel, WalkerOS) gehören in eigene Bundles, die sich an die JS-Schnittstelle hängen.

| Bereich | Umfang |
|---|---|
| Datenmodell und Admin | Sulu-Kategorien, Cookies mit Sub-Cookies, Einstellungen pro Webspace, Standard-Datensatz (13 Cookies), JSON-Import/-Export |
| Frontend | Banner (Position, Layout, Theme, Farben), mehrsprachiger und HTTP-cachefähiger Konfigurations-Endpunkt, Einstellungen-Button, Rechtstext-Links aus der Sulu-Navigation, Script- und Iframe-Blockierung, optionaler Adapter für die Einbettungen des Tailwind-Themes (`window.iwConsent`) |
| Analytics | Consent-aware Sulu-Analytics-Templates (`google`, `google_tag_manager`, `matomo`, `custom`), Google Consent Mode v2, konfigurierbares Kategorie-Mapping |

---

## Anforderungen

- PHP >= 8.4
- Sulu ^3.0 (Symfony 7, Doctrine, Twig, `SuluCategoryBundle`)
- MariaDB oder MySQL, wie vom Sulu-Projekt vorgegeben
- Node.js/npm für den Sulu-Admin-Build des Projekts

## Installation

Die Schritte gelten für ein bestehendes Sulu-3-Projekt. Details zu jedem Schritt stehen in
[docs/setup.md](docs/setup.md) und [docs/frontend.md](docs/frontend.md).

### 1. Paket einbinden

Das Paket liegt im Forgejo-Repository und wird als VCS-Repository eingetragen
(`git.domain.xx` durch die eigene Forgejo-Adresse ersetzen):

```bash
composer config repositories.wsc-orestbida-cookie-consent vcs \
    https://git.domain.xx/Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent.git
composer require wsc/sulu-orestbida-cookie-consent-bundle:^2026.11
```

Welche Versionsangabe passt, steht unter [Versionen](#versionen).
Symfony Flex trägt das Bundle in `config/bundles.php` ein. Ohne Flex von Hand ergänzen:

```php
// config/bundles.php
return [
    // ...
    WSC\SuluOrestbidaCookieConsentBundle\WSCSuluOrestbidaCookieConsentBundle::class => ['all' => true],
];
```

### 2. Routen einbinden

```yaml
# config/routes/wsc_orestbida_cookie_consent.yaml
wsc_orestbida_cookie_consent_admin_api:
    resource: "@WSCSuluOrestbidaCookieConsentBundle/Resources/config/routing_admin_api.yaml"
    prefix: /admin/api/wsc
```

```yaml
# config/routes/wsc_orestbida_cookie_consent_website.yaml
wsc_orestbida_cookie_consent_website:
    resource: "@WSCSuluOrestbidaCookieConsentBundle/Resources/config/routing_website.yaml"
    type: portal
```

Die Website-Route muss vom Typ `portal` sein, sonst fehlen Webspace und Sprache.

### 3. Datenbank und Standard-Cookies

```bash
bin/console doctrine:migrations:migrate
bin/console wsc:cookie-consent:import-defaults
bin/console assets:install public
```

Die Migrationen legen die Tabellen `wsc_consent_*` und die fünf Consent-Kategorien an.
Der Import der Standard-Cookies läuft nur bei leerer Cookie-Tabelle.

Bei einem **frischen Projekt** zuerst `bin/adminconsole sulu:build dev` ausführen. Das
legt das Schema inklusive der Bundle-Tabellen an; die Migrationen überspringen dann die
Tabellen mit einem Hinweis und legen nur die Kategorien an. Die beiden übersprungenen
Migrationen bleiben in `migrations:status` als „New“ stehen, ein erneuter Lauf überspringt
sie wieder.

### 4. Admin-Build

```js
// assets/admin/app.js
import 'sulu-wsc-orestbida-cookie-consent-bundle';
```

```json
// assets/admin/package.json → "dependencies"
"sulu-wsc-orestbida-cookie-consent-bundle": "file:../../vendor/wsc/sulu-orestbida-cookie-consent-bundle/src/Resources/js"
```

```bash
cd assets/admin && npm install && npm run build
```

### 5. Berechtigungen

Im Sulu-Admin unter Einstellungen → Benutzerrollen der Rolle die Kontexte
„Cookie Consent" (Cookies) und je Webspace „Cookie Consent" geben. Danach erscheinen der
Navigationspunkt und der Webspace-Tab.

### 6. Banner im Theme ausgeben

```twig
{# templates/base.html.twig #}
<head>
    {{ wsc_consent_head() }}   {# nur nötig, wenn der Consent Mode v2 an ist #}
    …
</head>
<body>
    …
    {{ wsc_cookie_consent() }}
</body>
```

### 7. Cookies dem Webspace zuordnen

Unter Webspaces → Webspace → „Cookie Consent" die Cookies anhaken, die auf der Website
wirklich genutzt werden. **Ohne Häkchen erscheint ein Cookie nicht im Banner** (Default-Deny).

## Konfiguration

```yaml
# config/packages/wsc_sulu_orestbida_cookie_consent.yaml
wsc_sulu_orestbida_cookie_consent:
    enabled: true   # Banner-Ausgabe auf der Website
```

Darstellung, Button-Texte und Rechtstext-Links pflegt der Webspace-Tab, den Google Consent
Mode v2 schaltet die Bundle-Konfiguration ein ([docs/consent-mode.md](docs/consent-mode.md)).
Die Einbettungen des Tailwind-Themes (YouTube, Vimeo, Karten, iframe- und Code-Blöcke) steuert
`integrations.tailwind_theme: true` ([docs/frontend.md](docs/frontend.md#tailwind-theme-einbettungen-des-themes-steuern-65)).
Alle Optionen mit Standardwerten:

```bash
bin/console config:dump-reference wsc_sulu_orestbida_cookie_consent
```

Banner-Texte kommen aus den Symfony-Translations (`wsc.consent.*`) und lassen sich im
Projekt überschreiben ([docs/frontend.md](docs/frontend.md)).

## Versionen

Releases folgen dem Format **`vYYYY-MM-X`** (Jahr, Monat, laufende Nummer im Monat,
z. B. `v2026-11-1`). Composer liest das Format als Datumsversion (`v2026-11-1` wird zu
`2026.11.1`). Die Versionsnummer sagt nichts über die Art der Änderung, Hinweise auf
Änderungen stehen in den Release-Notizen des jeweiligen Releases.

| Angabe | Wirkung |
|---|---|
| `^2026.11` (empfohlen) | alle Releases ab November 2026 bis Ende 2026; ins nächste Jahr wechselt man bewusst |
| `2026.11.*` | nur Releases des Monats November 2026 |
| `>=2026.11` | jedes spätere Release, auch über Jahresgrenzen |

## Dokumentation

- [docs/setup.md](docs/setup.md) — Einbindung, Admin-Build, Import/Export, Deinstallation
- [docs/frontend.md](docs/frontend.md) — Banner im Theme, CSP, Script-Blockierung, Analytics, Cache
- [docs/consent-mode.md](docs/consent-mode.md) — Google Consent Mode v2
- [docs/js-api.md](docs/js-api.md) — JS-Schnittstelle für Folge-Bundles
- [docs/architecture.md](docs/architecture.md) — Aufbau und Entscheidungen

## Lizenz

GNU Affero General Public License v3 (AGPL-3.0-or-later), siehe [LICENSE](LICENSE).
Die gebündelte CookieConsent-Library steht unter MIT-Lizenz (siehe
[docs/frontend.md](docs/frontend.md)).

(c) Christian Säum — Web-SEO-Consulting.eu
