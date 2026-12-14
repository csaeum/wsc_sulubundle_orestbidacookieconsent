# JS-Consent-Schnittstelle (Version 1)

Folge-Bundles (DataLayer, WalkerOS, eigene Theme-Scripts) lesen den Consent-Stand **nur** über
diese Schnittstelle. Das Consent-Bundle kennt keines davon, die Abhängigkeit geht nur in eine
Richtung. Die Datei `wsc-consent-api.js` wird von `wsc_cookie_consent()` vor dem Banner-Script
eingebunden (`defer`, in der Reihenfolge des Dokuments).

## Zustand

```js
{
    version: 1,
    reason: 'first',          // 'first' | 'change' | 'init'
    categories: {
        necessary: true,
        comfort: false,
        analytics: true,
        marketing: false,
        socialmedia: false
    },
    services: {               // seit #65
        cookieconsent: true,
        'youtube-video': false,
        googleanalytics4: true,
        walkeros: false        // Analyse akzeptiert, walkerOS abgewählt
    }
}
```

- Immer alle fünf Kategorie-Keys, jeweils `true` oder `false`.
- `services`: jeder Dienst (technischer Cookie-Name), der im Banner des Webspaces steht, mit
  seiner Einwilligung. Der Besucher kann einzelne Dienste einer akzeptierten Kategorie abwählen.
  Wer einen bestimmten Dienst steuert, fragt deshalb `services` ab und nicht die Kategorie. Ein
  Dienst, der im Banner nicht steht, fehlt im Objekt. Der Standard-Datensatz bringt dafür u. a.
  `walkeros` mit (#71), den `wsc_sulubundle_walkeros` abfragt.
- `reason`: `first` = erste Entscheidung des Besuchers, `change` = spätere Änderung,
  `init` = gespeicherte Entscheidung eines wiederkehrenden Besuchers beim Seitenaufruf.
- Eine Kategorie, die im Banner nicht existiert (kein zugeordneter Cookie), ist immer `false`.

## Zugriff

| Aufruf | Ergebnis |
|---|---|
| `window.wscConsent.get()` | aktueller Zustand, `null` solange keine Entscheidung vorliegt (Kopie) |
| `window.wscConsent.has('analytics')` | `true` nur bei akzeptierter Kategorie |
| `window.wscConsent.subscribe(fn)` | ruft `fn` sofort mit dem aktuellen Zustand auf (falls vorhanden) und bei jeder weiteren Entscheidung oder Änderung |
| Event `wsc:consent` auf `document` | `event.detail` ist der Zustand |

**Empfehlung: `subscribe`.** Es funktioniert unabhängig davon, ob das eigene Script vor oder nach
dem Banner startet, und liefert die gespeicherte Entscheidung wiederkehrender Besucher nach. Das
Event allein verpasst einen Zustand, der schon gesendet wurde.

```js
window.wscConsent.subscribe(function (state) {
    if (state.categories.analytics) {
        // load your tracking
    }
});
```

## Garantien

- Ein identischer Zustand (Kategorien und Dienste) wird nie zweimal gesendet. Ändert der
  Besucher nur einzelne Dienste, kommt ein neuer Zustand mit `reason: 'change'`.
- Vor dem Event ist das Google-Consent-Mode-`update` (falls aktiv) bereits gesendet, siehe
  [consent-mode.md](consent-mode.md).
- Ein Fehler in einem Listener stoppt die anderen nicht.
- Ohne Entscheidung (Erstbesucher) passiert nichts: kein Event, `get()` ist `null`.
- Ist das Script `wsc-consent-api.js` nicht geladen, fehlt `window.wscConsent`. Folge-Bundles
  prüfen das vor dem Zugriff.

## Versionierung

`window.wscConsent.version` und `detail.version` nennen die Version der Schnittstelle. Neue
Felder kommen additiv dazu, bestehende ändern sich nur mit einer neuen Hauptversion.
`publish()` ist intern (Banner-Script) und nicht Teil der Schnittstelle.

## Geprüft (DDEV)

Test-Listener auf `wsc:consent` und `subscribe`: Erstentscheidung (`first`), Änderung (`change`),
gleiche Auswahl erneut (kein Event), Neuladen (`subscribe` liefert `init`), vor der Entscheidung
`get()` = `null`.
