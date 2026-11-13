# Architektur

Aufbau, Abgrenzung und getroffene Entscheidungen des WSC Sulu Orestbida Cookie Consent
Bundle (jeweils mit Begründung).

---

## Abgrenzung: nur Consent

```
┌────────────────────────── Sulu 3 Projekt ──────────────────────────┐
│                                                                    │
│  Sulu-Kategorien ──┐                                               │
│                    ▼                                               │
│  ┌───────────────────────────────┐      JS-Consent-Schnittstelle   │
│  │ Orestbida Cookie Consent      │ ───────────────┐                │
│  │ Bundle (dieses Repo)          │                ▼                │
│  │ - Cookies, Banner, Blockierung│   ┌─────────────────────────┐   │
│  │ - Sulu-Analytics consent-aware│   │ Folge-Bundle (optional) │   │
│  │ - Google Consent Mode v2      │   │ DataLayer oder WalkerOS │   │
│  └───────────────────────────────┘   └─────────────────────────┘   │
│                    ▲                                               │
│  Sulu-Analytics-Verwaltung (google, GTM, matomo, custom)           │
└────────────────────────────────────────────────────────────────────┘
```

Abhängigkeit nur in **eine** Richtung: Folge-Bundles kennen die JS-Schnittstelle dieses
Bundles, dieses Bundle kennt kein Folge-Bundle.

## Bausteine

### Consent-Kategorien (Sulu-Kategorieverwaltung)

- Fünf feste Keys: `necessary`, `comfort`, `analytics`, `marketing`, `socialmedia`
  (`Configuration::CONSENT_CATEGORIES`)
- Eine idempotente Migration legt sie mit Übersetzungen an; vorhandene Kategorien mit
  gleichem Key bleiben unverändert
- Zuordnung im Code nur über den **Key**, nie über die ID (IDs unterscheiden sich je
  Installation)

### Cookies

- `Cookie` (Provider, Zweck, Rechtsgrundlage, `scriptUrl`, Verweis auf Sulu-Kategorie),
  `CookieItem` (Sub-Cookies), Webspace-Zuordnung — jeweils mit Übersetzungen
- Tabellen-Präfix `wsc_consent_`

### Frontend

- CookieConsent v3 als externe Assets, Konfiguration über einen mehrsprachigen,
  cachefähigen Endpunkt, Theme-CSS als eigene Datei — kein Inline-JavaScript, kein
  Inline-Style
- Scripts mit hinterlegter `scriptUrl` werden blockiert und nach Zustimmung nachgeladen;
  Twig-Helper binden eigene Scripts und Iframes an eine Kategorie

### Sulu-Analytics und Consent Mode v2

- Die Templates `head-open`, `head-close`, `body-open`, `body-close` des
  SuluWebsiteBundle werden überschrieben; Einträge erscheinen nur mit Einwilligung
- Google Consent Mode v2: `default` vor dem Container, `update` für wiederkehrende
  Besucher vor dem ersten Event

## Datenfluss

```
Besucher wählt Kategorien im Banner
        │
        ▼
Consent-Stand (Cookie der Library) ──▶ Consent Mode v2 default/update
        │
        ├──▶ Sulu-Analytics-Einträge werden aktiviert (ohne Reload)
        ├──▶ blockierte Scripts/Iframes werden nachgeladen
        └──▶ JS-Schnittstelle meldet den Stand an Folge-Bundles
```

## Getroffene Entscheidungen

| Entscheidung | Begründung |
|---|---|
| Ausgliederung aus `wsc_sulubundle_consentanalytics`, nur Consent | Consent ist unabhängig vom Tracking-Ansatz nutzbar. Folge-Bundle für das Tracking ist `wsc_sulubundle_walkeros`; `wsc_sulubundle_consentanalytics` wird nicht weiterentwickelt (Archivierung geplant) |
| Sulu-Kategorieverwaltung statt eigener Kategorie-Tabellen | Pflege am gewohnten Ort, keine doppelte Verwaltung |
| Sulu-Analytics-Verwaltung statt eigener ID-Felder | Pflege bleibt im Sulu-Admin, das Bundle macht sie nur consent-aware |
| Kein Inline-JavaScript | Strenge CSP ohne `unsafe-inline` muss möglich sein |
| Symfony-Translations (`wsc.consent.*`) statt Snippets | Updatesicher und im Projekt überschreibbar |
| Import nur auf leere Tabellen | Gepflegte Daten werden nie überschrieben |
| AGPL-3.0-or-later, Header per CI erzwungen | Lizenzvorgabe automatisch statt per Handarbeit durchgesetzt |
| Versionen `vYYYY-MM-X` | Release-Zeitpunkt direkt ablesbar; Composer akzeptiert das Format als Tag |
| Kein `composer.lock`, `composer update` in der CI | Bibliothek: Die CI prüft laufend gegen aktuelle Sulu-/Symfony-Fassungen |
| Tests ohne Gegenstelle | Ein Gate darf nicht von einer erreichbaren Instanz abhängen |
| Admin-JS als Quelle im Bundle, Build im Projekt | Sulu baut den Admin zentral; vorgebaute Artefakte würden doppelt gebaut und könnten von der Sulu-Version abweichen |
