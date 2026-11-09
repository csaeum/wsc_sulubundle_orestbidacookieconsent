# Google Consent Mode v2

Das Bundle setzt den Google Consent Mode v2 **in der richtigen Reihenfolge**: erst `default`
(alles verweigert), dann `update` mit der Entscheidung des Besuchers, erst danach läuft ein
Container oder das erste Event.

## Einschalten

Standardmäßig ist der Consent Mode aus. Zwei Schritte:

```yaml
# config/packages/wsc_sulu_orestbida_cookie_consent.yaml
wsc_sulu_orestbida_cookie_consent:
    consent_mode:
        enabled: true
```

```twig
{# templates/base.html.twig: als erstes Element im <head> #}
<head>
    {{ wsc_consent_head() }}
    …
```

`wsc_consent_head()` gibt ein **synchrones, externes** Script aus (ohne `defer`/`async`, ohne
Inline-Code, CSP ohne `unsafe-inline` bleibt möglich). Ist der Consent Mode aus, bleibt die
Ausgabe leer.

Sulu fügt die Datenblöcke der Analytics-Einträge (siehe [frontend.md](frontend.md)) am Anfang
des `<head>` ein, noch vor dem Script. Das ist unkritisch: Datenblöcke sind nicht ausführbar,
geladen wird ein Dienst ohnehin erst nach der Zustimmung.

## Ablauf

| Zeitpunkt | Was passiert | `dataLayer` |
|---|---|---|
| Seitenaufruf | `wsc-consent-mode.js` legt `gtag` an und sendet `default` | `consent default` |
| Wiederkehrender Besucher | gespeicherte Auswahl wird synchron aus dem Consent-Cookie gelesen und als `update` gesendet, **vor** dem ersten Event | `consent update` |
| Erstentscheidung | der Banner ruft `wscApplyGoogleConsent()` auf, **bevor** Analytics-Dienste geladen werden | `consent update`, dann Container |
| Änderung / Widerruf | neues `update` mit den geänderten Signalen | `consent update` |

Ohne Entscheidung (Erstbesucher) steht im `dataLayer` nur das `default`. Identische Zustände
werden nie doppelt gesendet (`window.wscLastConsentState`): Early Replay und Banner-Callback
wiederholen sich nicht.

## Kategorie-Mapping

Welche Consent-Kategorie welche Google-Signale freigibt, steht in der Bundle-Konfiguration.
Die Defaults:

| Kategorie | Signale |
|---|---|
| `necessary` | `security_storage` |
| `comfort` | `functionality_storage`, `personalization_storage` |
| `analytics` | `analytics_storage` |
| `marketing` | `ad_storage`, `ad_user_data`, `ad_personalization` |
| `socialmedia` | `personalization_storage` |

```yaml
wsc_sulu_orestbida_cookie_consent:
    consent_mode:
        enabled: true
        mapping:
            analytics: [analytics_storage, ad_user_data]
```

- Ein Eintrag ersetzt nur **seine** Kategorie, alle anderen behalten den Default.
- Gültige Signale: `ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage`,
  `functionality_storage`, `personalization_storage`, `security_storage`. Ungültige Signale und
  unbekannte Kategorien lehnt der Container-Build ab.
- `security_storage` ist immer `granted`.
- Das Mapping reist als JSON im Attribut `data-mapping` am Script-Tag (serverseitig
  gerendert). Fehlt oder fehlerhaft, gilt der eingebaute Default, der mit
  `Configuration::DEFAULT_CONSENT_MODE_MAPPING` übereinstimmen muss.

## Zusammenspiel mit dem Laden von Diensten

Der Google Tag Manager läuft über die consent-aware Analytics-Templates und lädt erst nach der
Zustimmung zu seiner Kategorie (Default: `marketing`, siehe `analytics.consent_mapping`). Im
Banner-Callback steht das Consent-Mode-`update` **vor** dem Laden, der Container sieht also
beim Start den richtigen Zustand.

## Geprüft (DDEV, strenge CSP)

- Erstbesucher: `dataLayer` = `[default]`, kein Container-Request
- „Alle akzeptieren“: `default` → `update` (analytics, functionality, personalization, security) →
  `gtm.js`
- Wiederkehrender Besucher: `default` → `update` → `gtm.js`, das Banner-`update` wird nicht
  wiederholt
- Widerruf von `analytics`: `update` mit `analytics_storage: denied`
