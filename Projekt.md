# Projekt: WSC Sulu Orestbida Cookie Consent Bundle

**Repository:** `Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent` (Forgejo: git.domain.xx)
**Autor:** Christian Säum – Christian.Saeum@Web-SEO-Consulting.eu
**Lizenz:** AGPL-3.0-or-later (GNU Affero General Public License v3)
**Herkunft:** Ausgegliedert aus `Sulu-Bundles/wsc_sulubundle_consentanalytics`

---

## Zweck des Projekts

Ein Sulu-3-Bundle, das **DSGVO-konformen Cookie-Consent** auf Basis der
**Orestbida-CookieConsent-Library v3** bereitstellt. Cookies werden im Sulu-Admin gepflegt,
die Consent-Kategorien über die **Sulu-eigene Kategorieverwaltung**.

Das Bundle macht **nur Consent**. Es entscheidet, *ob* ein Script oder Analytics-Eintrag
geladen werden darf, erzeugt aber selbst keine Tracking-Events. Tracking, DataLayer und
Tool-Anbindungen sind Aufgabe eines separaten Bundles (siehe „Abgrenzung").

| Herkunft | Funktion |
|---|---|
| `SW-Plugins/wsc_swplugin_cookieorestbida` (Shopware 6) | Fachliche Vorlage: Cookie-Consent mit Orestbida v3, Standard-Datensatz |
| `Sulu-Bundles/wsc_sulubundle_consentanalytics` | Bereits umgesetzter Sulu-Code der Consent-Säule, wird übernommen |

---

## Eckdaten

| Merkmal | Wert |
|---|---|
| Bundle-Klasse | `WSCSuluOrestbidaCookieConsentBundle` |
| Namespace | `WSC\SuluOrestbidaCookieConsentBundle` |
| Composer-Name | `wsc/sulu-orestbida-cookie-consent-bundle` |
| Typ | `symfony-bundle` |
| Sulu | ^3.0 (benötigt `SuluCategoryBundle`) |
| PHP | 8.4 (`strict_types=1`, durchgängige Type-Hints) |
| Framework | Symfony (7.x), Doctrine, Twig |
| Datenbank | MariaDB 11.8 |
| Admin-Oberfläche | Eigenes React-Modul im Sulu-Admin |
| Sprachen | de, en, fr (Übersetzungsschlüssel mit Präfix `wsc.consent.*`) |
| Tabellen-Präfix | `wsc_consent_` |
| Lokale Umgebung | DDEV (Testprojekt: `~/Entwicklungsumgebung/ddev/sulu-bundles/`) |
| Code-Qualität | PHP-CS-Fixer (@PSR-12 + AGPL-Header), PHPStan Level 8, PHPUnit |
| CI | Forgejo Actions, Self-hosted Docker-Runner (siehe `CICD-Actions.md`) |
| Versionsformat | `vYYYY-MM-X` (siehe „Versionierung") |
| Release | Composer-Paket via `git archive` (Details: `CICD-Actions.md`) |

---

## Funktionsumfang

### 1. Consent-Kategorien (Sulu-Kategorieverwaltung)

- **Fünf feste Consent-Kategorien** mit technischen Keys: `necessary`, `comfort`,
  `analytics`, `marketing`, `socialmedia`
- Gepflegt im **Sulu-Kategorie-Modul** (Übersetzungen, Sortierung), keine eigenen
  Kategorie-Tabellen im Bundle
- Eine Migration legt die fünf Kategorien idempotent an (de/en/fr), bestehende Kategorien
  mit gleichem Key werden nicht verändert
- Zuordnung im Code ausschliesslich über den **Key**, nie über die ID

### 2. Cookie-Verwaltung

- **Datenmodell:** Doctrine-Entities `Cookie` (DSGVO-Detailfelder: Provider, Zweck,
  Rechtsgrundlage, `scriptUrl` für Auto-Blockierung, Verweis auf eine Sulu-Kategorie),
  `CookieItem` (Sub-Cookies für die Banner-Detailtabelle), Webspace-Zuordnung – jeweils
  mit Übersetzungen
- **Sulu-Admin-Modul (React):** Navigation, Liste, Formular mit Sprachumschalter
  (de/en/fr), Kategorie-Auswahl über Sulus `single_category_selection`
- **Webspace-Einstellungen:** Darstellung und Rechtstext-Links pro Webspace
- **Standard-Datensatz** aus dem Shopware-Plugin (`default-cookies.json`), Import nur auf
  leeren Tabellen
- **JSON-Import/-Export** der Consent-Konfiguration (Admin und Konsolenbefehle)

### 3. Consent-Frontend (Orestbida CookieConsent v3)

- **CSP-konform:** keine Inline-Scripts, kein `unsafe-inline`
- Konfigurations-Endpunkt mehrsprachig und HTTP-cachefähig
- Konfigurierbare Darstellung (Position, Layout, Theme, Farben)
- Schwebender Einstellungen-Button, Twig-Funktion für Consent-Links
- **Rechtstext-Links** (Datenschutz/Impressum) pro Webspace und Sprache automatisch aus der
  Sulu-Navigation, Fallback auf manuelle URLs
- **Automatische Script-Blockierung:** Scripts mit hinterlegter Cookie-URL werden blockiert
  und nach Zustimmung nachgeladen; Twig-Helper für eigene Theme-Scripts und Iframes
  (`type="text/plain"`)

### 4. Sulu-Analytics und Google Consent Mode v2

- **Consent-aware Überschreibung** der SuluWebsiteBundle-Analytics-Templates (`google`,
  `google_tag_manager`, `matomo`, `custom`): Einträge werden nur mit passender
  Einwilligung ausgespielt, nach Zustimmung ohne Seiten-Reload
- **Google Consent Mode v2** mit korrekter Reihenfolge: `default` steht vor dem Container,
  wiederkehrende Besucher bekommen ihr `update` vor dem ersten Event
- **Konfigurierbares Kategorie-Mapping:** welche Consent-Kategorie welchen
  Google-Consent-Parameter setzt

Das Bundle bringt **keine** eigenen GTM- oder Matomo-ID-Felder mit, sondern spielt die
vorhandenen Einträge der Sulu-Analytics-Verwaltung consent-aware aus.

### 5. Consent-Schnittstelle für andere Bundles

- Der Consent-Stand wird im Frontend über eine **dokumentierte, stabile JS-Schnittstelle**
  bereitgestellt (Event bei Erstentscheidung und bei Änderung, Abfrage des aktuellen
  Stands je Kategorie)
- Folge-Bundles (DataLayer, WalkerOS) hängen sich **nur** an diese Schnittstelle — das
  Consent-Bundle kennt keines davon

---

## Abgrenzung (bewusst nicht im Bundle)

| Thema | Wohin |
|---|---|
| GA4-DataLayer, Event-Konfiguration (`EventConfig`/`EventField`), Platzhalter, Hashing, CMS-Events | Späteres eigenes Bundle (DataLayer oder WalkerOS) |
| Dispatcher (Matomo, OpenPanel, OpenReplay) | Späteres eigenes Bundle (DataLayer oder WalkerOS) |
| E-Commerce-/Sylius-Adapter | Nicht Teil dieses Bundles |
| Eigene GTM-/Matomo-ID-Felder | Nicht nötig, Sulu-Analytics-Verwaltung wird genutzt |
| Eigene Kategorie-Tabellen | Nicht nötig, Sulu-Kategorieverwaltung wird genutzt |

Die DataLayer-Teile im Quell-Bundle (`EventConfig`, `EventField`, `EventConfigController`,
`DatalayerEventDetail`, zugehörige Migration und Tests) werden **nicht** übernommen.

---

## Phasen

Jede Phase wird ein Forgejo-Milestone, jede Aufgabe ein Issue. Die Phasen tragen **keine**
festen Versionsnummern — die Version ergibt sich aus dem Release-Datum (siehe
„Versionierung").

| Phase | Inhalt |
|---|---|
| 1 – Grundgerüst | Bundle-Skeleton, Doku-Grundgerüst, Code-Qualität, CI, DDEV-Testprojekt, Admin-JS-Build-Kette |
| 2 – Datenmodell und Admin | Sulu-Kategorien per Migration, Cookie-Entities, Admin-Modul, Webspace-Einstellungen, Standarddaten, Import/Export |
| 3 – Consent-Frontend | CookieConsent v3, Darstellung, Endpunkt, Übersetzungen, Rechtstext-Links, Script-Blockierung |
| 4 – Sulu-Analytics und Consent Mode v2 | Analytics-Templates, Consent Mode v2, Kategorie-Mapping |
| 5 – Schnittstelle und QA | JS-Consent-Schnittstelle, HTTP-Cache, Gesamt-Verifikation im DDEV |
| 6 – Release | Release-Job scharf schalten, GitHub-Release-Workflow, Doku-Finalisierung |

Da der Grossteil des Codes aus dem Quell-Bundle stammt, besteht die Arbeit in den Phasen
2–4 überwiegend aus **Übernehmen, Umbenennen (Namespace, Lizenz-Header) und Verifizieren**,
nicht aus Neuentwicklung.

---

## Versionierung

- Format: **`vYYYY-MM-X`** — Jahr, Monat, laufende Nummer **innerhalb des Monats**,
  beginnend bei `1` (Beispiel: `v2026-11-1`, `v2026-11-2`, `v2026-12-1`)
- Nach jedem abgeschlossenen Bugfix oder Feature wird `X` um eins erhöht; im neuen Monat
  beginnt `X` wieder bei `1`
- Ersetzt für dieses Projekt das globale Schema `x.x.PATCH`
- Composer akzeptiert das Format als Tag-Version (geprüft mit `composer validate`); welche
  Versions-Constraints Projekte zum Einbinden nutzen, wird beim ersten Release festgelegt
  und in der `README.md` dokumentiert

---

## Architektur-Grundsätze (getroffene Entscheidungen)

- **Nur Consent, kein Tracking** — Trennung, damit das Consent-Bundle unabhängig vom
  späteren Tracking-Ansatz (DataLayer oder WalkerOS) eingesetzt werden kann.
- **Sulu-Kategorieverwaltung statt eigener Tabellen** — Kategorien werden dort gepflegt, wo
  Redakteure sie erwarten; Zuordnung im Code nur über den Key.
- **Sulu-Analytics-Verwaltung nutzen statt eigener Felder** — das Bundle macht vorhandene
  Einträge nur consent-aware.
- **Abhängigkeit nur in eine Richtung** — Folge-Bundles nutzen die JS-Schnittstelle dieses
  Bundles, nie umgekehrt.
- **Kein Inline-JavaScript** — strenge CSP ohne `unsafe-inline` muss möglich sein.
- **Symfony-Translations statt Snippets** — Banner-Texte über das Präfix `wsc.consent.*`,
  im Projekt überschreibbar, updatesicher.
- **Import nie überschreiben** — Standarddaten und JSON-Import greifen nur auf leere
  Tabellen, gepflegte Daten werden nie überschrieben.
- **Qualitäts-Gates in der CI:** php-cs-fixer (PSR-12 + AGPL-Lizenz-Header), PHPStan
  Level 8, PHPUnit — ein Push ist erst fertig, wenn alle drei grün sind. Tests laufen gegen
  Mocks, nie gegen eine laufende Sulu-Instanz.
- **Auslieferung als Composer-Paket** (kein ZIP), Entwicklungsdateien per
  `.gitattributes export-ignore` ausgeschlossen.
- **Neutrale Beispieldaten** — Domains, Kundennamen und sonstige Kundendaten erscheinen in
  Code, Doku, Tests und Standarddaten nur als Platzhalter (`domain.xx`, `kunde.xx`,
  `max@domain.xx`).

---

## Projektstruktur (Soll-Zustand nach Phase 1)

```
~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/wsc_sulubundle_orestbidacookieconsent/  ← Bundle-Quellcode
~/Entwicklungsumgebung/ddev/sulu-bundles/                                           ← DDEV-Testumgebung
```

```
composer.json                  # wsc/sulu-orestbida-cookie-consent-bundle, AGPL-3.0-or-later
src/
  WSCSuluOrestbidaCookieConsentBundle.php
  DependencyInjection/
  Entity/                      # Cookie, CookieItem, Webspace-Zuordnung und -Einstellungen
  Admin/                       # React-Modul-Anbindung
  Controller/
  Migrations/
  Resources/config/            # services, routing, doctrine, lists, forms
  Resources/data/              # default-cookies.json
  Resources/public/            # CookieConsent-Library + wsc-cookie-consent.js
  Resources/translations/      # wsc.consent.* (de, en, fr)
  Resources/views/             # Twig-Templates (Analytics-Overrides, Banner)
tests/
docs/                          # setup.md, architecture.md, consent-mode.md, js-api.md
.forgejo/workflows/            # CI-Pipeline (Stufe 1)
.github/workflows/             # Release-Prüfung (Stufe 2, nur Tags)
```

---

## Dokumentation im Repository

| Datei | Inhalt | Status |
|---|---|---|
| `README.md` | Zweck, Voraussetzungen, Installation, Konfiguration | geplant (Phase 1) |
| `Projekt.md` | diese Datei — Zweck, Eckdaten, Funktionsumfang, Phasen, Regeln | **vorhanden** |
| `AGENTS.md` / `CLAUDE.md` | Verweis auf die globalen Regeln und die Projektdateien | **vorhanden** |
| `STATUS.md` | Übergabe-Mechanismus: aktueller Stand, nächster Schritt, Stolperfallen | **vorhanden** |
| `CICD-Actions.md` | CI/CD-Pipeline (Forgejo Stufe 1, GitHub Stufe 2) | **vorhanden** (Pipeline selbst folgt in Phase 1) |
| `docs/setup.md` | DDEV-Testprojekt und Einbindung des Bundles | geplant (Phase 1) |
| `docs/architecture.md` | Aufbau, Sulu-Kategorien, Sulu-Analytics-Integration | geplant (Phase 1) |
| `docs/js-api.md` | JS-Consent-Schnittstelle für Folge-Bundles | geplant (Phase 5) |

Entscheidungen werden **mit Begründung** festgehalten, offene Schritte im jeweiligen
Issue — nicht in dieser Datei. Den lebenden Projektstand liefert immer `STATUS.md`.
