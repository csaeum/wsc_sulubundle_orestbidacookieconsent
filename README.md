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

---

## Projektstand

**Phase 1 (Grundgerüst) — in Arbeit.** Fahrplan: Issue #1 (Roadmap) im Forgejo-Repository.
Der Funktionsumfang wird schrittweise aus dem Vorgänger-Bundle
`wsc_sulubundle_consentanalytics` übernommen.

| Bereich | Umfang |
|---|---|
| Datenmodell und Admin | Sulu-Kategorien, Cookies mit Sub-Cookies, Einstellungen pro Webspace, Standard-Datensatz, JSON-Import/-Export |
| Frontend | Banner (Position, Layout, Theme, Farben), mehrsprachiger Konfigurations-Endpunkt, Einstellungen-Button, Rechtstext-Links, Script- und Iframe-Blockierung |
| Analytics | Consent-aware Sulu-Analytics-Templates, Google Consent Mode v2, konfigurierbares Kategorie-Mapping |

---

## Anforderungen

- PHP >= 8.4
- Sulu ^3.0 (Symfony 7, Doctrine, Twig)
- MariaDB oder MySQL, wie vom Sulu-Projekt vorgegeben

## Installation

```bash
composer require wsc/sulu-orestbida-cookie-consent-bundle
```

Symfony Flex registriert das Bundle in `config/bundles.php`. Ohne Flex von Hand eintragen:

```php
// config/bundles.php
return [
    // ...
    WSC\SuluOrestbidaCookieConsentBundle\WSCSuluOrestbidaCookieConsentBundle::class => ['all' => true],
];
```

Weitere Schritte (Migrationen, Admin-Build, Twig-Einbindung) folgen mit den jeweiligen
Issues und werden hier ergänzt.

## Konfiguration

```yaml
# config/packages/wsc_sulu_orestbida_cookie_consent.yaml
wsc_sulu_orestbida_cookie_consent:
    enabled: true   # Banner-Ausgabe auf der Website
```

Aktuelle Optionen mit Standardwerten:

```bash
bin/console config:dump-reference wsc_sulu_orestbida_cookie_consent
```

## Versionen

Releases folgen dem Format **`vYYYY-MM-X`** (Jahr, Monat, laufende Nummer im Monat,
z. B. `v2026-11-1`). Die empfohlene Composer-Versionsangabe wird mit dem ersten Release
dokumentiert.

## Dokumentation

- [docs/setup.md](docs/setup.md) — DDEV-Testprojekt und Arbeitsablauf
- [docs/architecture.md](docs/architecture.md) — Aufbau und Entscheidungen
- [CICD-Actions.md](CICD-Actions.md) — Pipeline und lokale Prüfung

## Lizenz

GNU Affero General Public License v3 (AGPL-3.0-or-later), siehe [LICENSE](LICENSE).

(c) Christian Säum — Web-SEO-Consulting.eu
