# Frontend: Banner auf der Website

## Einbindung im Theme (#15)

Einmal am Ende des `body` im Basis-Template:

```twig
{{ wsc_cookie_consent() }}
</body>
```

Voraussetzungen:

- Website-Route als Portal-Route eingebunden (siehe [setup.md](setup.md), #17)
- Assets installiert: `bin/websiteconsole assets:install public`
- Mindestens ein Cookie im Webspace-Tab „Cookie Consent" angehakt — ohne Zuordnung bleibt
  der Banner leer (Default-Deny)

Alle Asset-URLs tragen einen Inhalts-Hash (`…/wsc-cookie-consent.js?v=fb218bc2c7`, die ersten 10 Zeichen
des SHA256). Nach einem Bundle-Update laden Besucher so sofort die neue Fassung, eine unveränderte Datei
behält ihre URL und bleibt im Browser-Cache. Die Hashes entstehen einmal beim Container-Build (nach einem
Update `cache:clear`, im Debug-Modus erneuert eine geänderte Datei den Cache selbst) und funktionieren
unabhängig von `framework.assets.version` des Projekts.

Ausgegeben werden nur zwei Stylesheets, ein leeres Wurzel-Element mit der
Konfigurations-URL und zwei Scripts mit `defer`. Der Banner wird erst im Browser aus der
Antwort von `/wsc/consent-config.json` aufgebaut.

## Darstellung pro Webspace (#16)

Position, Layout, Theme, Eckenradius und eigene Farben stellt der Webspace-Tab „Cookie
Consent" ein.

- **Position und Layout** wertet das Frontend-Script aus der Konfiguration aus.
- **Theme, Radius und Farben** kommen als eigene Datei `/wsc/consent-theme.css`
  (Portal-Route, gleiche Cache-Regeln wie die Konfiguration: 60 Sekunden, danach ETag/304).
  Kein `<style>`-Block, CSP-konform.
- Die Variablen stehen auf `:root, #cc-main`: `#cc-main` setzt sich gegen den Dark-Mode der
  Library (`.cc--darkmode`) durch, `:root` reicht die Farben an Elemente außerhalb des Banners
  weiter.
- Dunkle Themes (`dark_turquoise`, `elegant_black`) bauen auf den Dark-Mode-Werten der Library
  auf, damit auch Kategorie-Blöcke, Trennlinien und Footer dunkel sind.
- Es werden nur Farbwerte (Hex, `rgb()`/`rgba()`, `var(--…)`, `transparent`) und Pixelwerte
  ausgegeben, alles andere wird zu `initial` — keine CSS-Injection über die Einstellungen.

## Einstellungen-Button und Consent-Link (#19)

Besucher können ihre Entscheidung jederzeit ändern:

- **Schwebender Button** (Webspace-Tab: ein/aus, Position, Icon `cookie`/`gear`/`shield`).
  Das Script legt ihn vor dem Start der Library an; Farben kommen aus den CSS-Variablen von
  Library und Theme, die Position aus einer Klasse (kein Inline-Style). Der Button trägt das
  übersetzte `aria-label`.
- **Twig-Funktion** für beliebige Stellen im Theme, typisch den Footer:

```twig
{{ wsc_cookie_consent_link() }}
{{ wsc_cookie_consent_link('Cookies verwalten', 'footer__link') }}
```

  Ohne Label erscheint der übersetzte Standardtext (`wsc.consent.preferencesButton.label`),
  Label und CSS-Klasse werden escaped. Die Library bindet beim Start alle Elemente mit
  `data-cc="show-preferencesModal"`, der Link braucht also keinen eigenen Code. Ist der Banner
  abgeschaltet oder blockiert, tut der Link nichts.
- Änderungen im Webspace-Tab erscheinen wegen des Konfigurations-Caches (60 s) mit
  Verzögerung — beim Testen den Cache mit `fetch(url, {cache: 'reload'})` umgehen.

## Rechtstext-Links (#20)

Datenschutz und Impressum erscheinen im Fußbereich des Einstellungsdialogs. Pro Webspace
(Tab „Cookie Consent", Bereich Rechtstext-Seiten) gibt es zwei Wege:

1. **Sulu-Seite** (`privacyPageUuid`, `imprintPageUuid`): Die URL wird je Sprache aus der
   Routentabelle von Sulu 3 erzeugt, so folgt der Link der Seite, wenn sie umgezogen oder
   umbenannt wird. Fehlt die Route in der angefragten Sprache, gilt die Kette angefragte
   Sprache → Webspace-Standardsprache.
2. **Manuelle URL** (`privacyUrl`, `imprintUrl`): Fallback, wenn keine Seite gewählt ist, die
   Seite gelöscht wurde oder in keiner Sprache der Kette eine aktuelle Route hat. Historien-
   Routen (alte Slugs) zählen nicht als gültiges Ziel.

Ist weder das eine noch das andere gepflegt, erscheint kein Link. Der Resolver
(`Service/LegalUrlResolver`) wirft nie: ein Fehler beim Auflösen führt zum Fallback, nicht zu
einem kaputten Banner.

## Scripts und Iframes blockieren (#21)

Nichts von einem Drittanbieter darf vor der Einwilligung laden. Drei Wege:

1. **Script-URL am Cookie** (Feld `scriptUrl` im Cookie-Formular): Das Script wird erst geladen,
   wenn der Dienst akzeptiert ist, einmalig je Seitenaufruf. Wiederkehrende Besucher bekommen es
   direkt beim Start. Erlaubt sind absolute `http(s)`-URLs und absolute Pfade, alles andere
   wird nicht geladen. Das gilt nur für nicht notwendige Kategorien.
2. **`wsc_consent_script(category, src, content, service)`** für eigene Scripts im Theme: rendert
   `type="text/plain"` mit `data-category`. Die Library führt es erst nach Zustimmung aus; vorher
   ist es inaktiv, auch unter strenger CSP.

```twig
{{ wsc_consent_script('analytics', '/theme/tracking.js') }}
{{ wsc_consent_script('analytics', null, 'window.x = 1;', 'matomoselfhosted') }}
```

   `content` (Inline-Code) wird bewusst nicht escaped, es ist Theme-Code; unter einer CSP ohne
   `unsafe-inline` immer `src` nehmen. Kategorie und Dienst müssen im Banner existieren.
3. **`wsc_consent_iframe(src, category, title, height)`** für Einbettungen (Video, Karte):
   rendert einen Platzhalter mit Text und Button. Der Button erteilt die Zustimmung zur
   Kategorie und schließt den Banner; danach (und bei bereits erteilter Zustimmung) ersetzt das
   Script den Platzhalter durch den echten Iframe. Ohne JavaScript oder ohne Zustimmung wird nie
   etwas von der Fremdseite geladen. Texte: `wsc.consent.iframePlaceholder.*` (de/en/fr).

```twig
{{ wsc_consent_iframe('https://domain.xx/embed/1', 'comfort', 'Video', 360) }}
```

**Stolperfalle:** Eine Kategorie, die im Webspace keinen zugeordneten Cookie hat, gibt es im
Banner nicht — dann kann sie auch nicht akzeptiert werden, der Iframe bleibt Platzhalter. Beim
Testen außerdem daran denken, dass Sulu öffentliche Cache-Header sendet: der Browser zeigt nach
Template-Änderungen per Link-Klick oder `navigate` noch die alte Seite, ein Reload lädt neu.

## Tailwind-Theme: Einbettungen des Themes steuern (#65)

`itech-world/sulu-tailwind-theme-bundle` (ab `feat/3.0.0@b06d581`) bringt eigene Platzhalter für
YouTube, Vimeo, Karten sowie iframe- und Code-Blöcke mit und steuert sie über `window.iwConsent`
(Vertrag: `vendor/itech-world/sulu-tailwind-theme-bundle/doc/consent.md`). Der optionale Adapter
`wsc-consent-iw-adapter.js` verbindet diese Platzhalter mit dem Banner. Eingeschaltet wird er im
Projekt, zusammen mit dem Modus `delegated` des Themes:

```yaml
# config/packages/wsc_sulu_orestbida_cookie_consent.yaml
wsc_sulu_orestbida_cookie_consent:
    integrations:
        tailwind_theme: true

# config/packages/itech_world_sulu_tailwind_theme.yaml
itech_world_sulu_tailwind_theme:
    consent:
        mode: delegated
```

Beides gehört in denselben Commit: Im Modus `delegated` lädt das Theme nichts, bis jemand
`grant()` aufruft. Ohne Adapter bleiben die Einbettungen dauerhaft Platzhalter. Umgekehrt hat der
Adapter im Modus `placeholder` keine Wirkung auf die Platzhalter. Der `consent`-Controller des
Themes muss in `assets/controllers.json` auf `"fetch": "eager"` stehen.

**Was der Adapter macht:**

- **Zustand weiterreichen:** Bei jedem Seitenaufruf und jeder Änderung bekommt jeder Dienst des
  Banners `grant` oder `revoke`, über die Warteschlange `window.iwConsentQueue`. Die
  Ladereihenfolge von Theme und Banner spielt dadurch keine Rolle. Maßgeblich ist der einzelne
  Dienst, nicht nur die Kategorie: Schaltet der Besucher in den Einstellungen nur YouTube ab,
  bekommt nur YouTube ein `revoke` und das Theme zeigt dort wieder den Platzhalter.
- **Ohne Flackern für wiederkehrende Besucher:** Der Adapter liest die gespeicherten Dienste beim
  Start direkt aus dem Consent-Cookie (`cc_cookie`) und gibt sie sofort frei, ohne auf den
  Konfigurations-Endpunkt zu warten. Der Banner bestätigt oder korrigiert danach. Ist die
  Entscheidung nicht mehr gültig (z. B. neue Revision), nimmt der Adapter die vorläufigen
  Freigaben zurück, sobald der Banner läuft.
- **Platzhalter-Klick und „Cookies verwalten":** Die Events `iw:consent-request` und
  `iw:consent-preferences` öffnen die Orestbida-Einstellungen und werden abgebrochen. Das gilt
  **nur, wenn der Banner tatsächlich läuft**. Ist er blockiert (Adblocker) oder liefert der
  Endpunkt keine Konfiguration, bleibt das Event unberührt und der Fallback des Themes greift.
- **Einrichtungshilfe:** Wartet ein Platzhalter auf einen Dienst, den der Banner im Webspace nicht
  kennt, steht eine Warnung in der Konsole (`WSC Cookie Consent: the theme waits on the service …`).
  Solcher Inhalt bleibt blockiert, egal was der Besucher wählt.

**Zuordnung Theme-Dienst → Cookie:** Der Dienst-Key des Themes wird mit dem technischen Namen
eines Cookies verglichen. Abweichende Namen ordnet die Konfiguration zu. Eigene Einträge ergänzen
die Standardwerte bzw. ersetzen einzelne davon, Keys bleiben Zeichen für Zeichen erhalten:

```yaml
wsc_sulu_orestbida_cookie_consent:
    integrations:
        tailwind_theme:
            services:
                # Standard, muss nicht angegeben werden
                youtube: youtube-video
                vimeo: vimeo-video
                # Beispiel: eigener Kacheldienst des Projekts
                maps: mapbox
```

| Theme-Key | Cookie (technischer Name) | Im Standard-Datensatz |
|---|---|---|
| `youtube` | `youtube-video` | ja |
| `vimeo` | `vimeo-video` | ja |
| `openstreetmap` | `openstreetmap` | ja |
| `carto` | `carto` | ja |
| `maps` | `maps` (oder per Zuordnung) | nein, siehe unten |
| `embed`, eigene Keys | gleicher Name | nein |

- **`maps`** ist im Theme die eigene Kachel-URL (Mapbox, MapTiler, eigener Server), nicht
  Google Maps. Welcher Anbieter dahintersteht, weiß nur das Projekt. Deshalb gibt es dafür
  keinen Standard-Cookie. Den Cookie mit den Angaben des tatsächlichen Anbieters anlegen und ggf.
  per `services` zuordnen.
- **`embed`** ist der Sammel-Key für iframe- und Code-Blöcke ohne Dienstnamen. Besser im Block
  einen konkreten Dienst wählen. Wird `embed` doch gebraucht, einen Cookie `embed` anlegen. Der
  Banner kann dem Besucher dann aber keinen Anbieter nennen.
- **Bestehende Installationen:** Der Standard-Datensatz wird nur in leere Tabellen importiert.
  `openstreetmap` und `carto` dort im Admin selbst anlegen (Angaben siehe
  `src/Resources/data/default-cookies.json`) und dem Webspace zuordnen.

**Geprüft (DDEV `sulu-bundles`, Theme `feat/3.0.0@b06d581`, `consent.mode: delegated`):** Testseite mit
den echten Video-Widgets des Themes (YouTube, Vimeo) und dem Footer-Button „Cookies verwalten":

- Erstbesuch: beide iframes ohne `src`, Klick auf den Platzhalter öffnet die Einstellungen
- „Alle akzeptieren" im Dialog: beide Videos laden ohne Neuladen der Seite
- Neuladen: Das YouTube-iframe wird vor `DOMContentLoaded` und vor der Antwort des
  Konfigurations-Endpunkts angefragt, kein Aufblitzen des Platzhalters (`reason: init`)
- Footer-Button öffnet die Einstellungen, kein Hinweis „Manager blockiert"
- Nur YouTube abwählen: nur YouTube zeigt wieder den Platzhalter, danach Vimeo ebenso
- Banner nicht bereit: Klick auf den Platzhalter wird nicht abgebrochen, das Theme lädt selbst
- Konsolenwarnung für Theme-Keys ohne Cookie im Webspace, keine Fehler in der Konsole

Hinweis zum Testen: Die Library meldet eine Änderung im Dialog erst nach dem Schließen (rund eine
Sekunde später). Wer direkt nach dem Klick auf „Speichern" prüft, sieht noch den alten Stand.

## Sulu-Analytics consent-aware (#22)

Einträge der Sulu-Analytics-Verwaltung (Webspace → Analytics) werden nur mit passender
Einwilligung ausgespielt. Das Bundle überschreibt dafür die Templates des SuluWebsiteBundle
(`@SuluWebsite/Analytics/…`) für die Typen `google`, `google_tag_manager`, `matomo` und
`custom`. Ein Compiler-Pass reiht den Pfad **hinter** einem Projekt-Override
(`templates/bundles/SuluWebsiteBundle`) und **vor** das Sulu-Original ein, ein eigenes
Template im Projekt gewinnt also weiterhin.

**Funktionsweise (CSP-konform):** Die Templates geben keine Scripts aus, sondern einen
JSON-Datenblock mit den Zugangsdaten:

```html
<script type="application/json" data-wsc-analytics="matomo" data-wsc-category="analytics">{"url":"…","siteId":"5"}</script>
```

Ein Datenblock ist nicht ausführbar und braucht keine CSP-Ausnahme. `wsc-consent-analytics.js`
liest ihn und lädt den Dienst, sobald die Kategorie akzeptiert ist — bei der Erstentscheidung,
bei einer späteren Änderung ohne Seiten-Reload und bei wiederkehrenden Besuchern direkt beim
Start, je Dienst genau einmal. Die Werte werden vor dem Einsetzen in eine Script-URL geprüft
(GTM-ID, numerische Matomo-Site-ID, `http(s)`-URL). Das Script macht sonst nichts: ohne
Einwilligung gibt es weder einen Request noch ein Objekt (`_paq`, `ga`) auf der Seite.

**Zuordnung Typ → Kategorie** (Bundle-Konfiguration, Defaults unten; ungültige Kategorien
lehnt der Container-Build ab):

```yaml
# config/packages/wsc_sulu_orestbida_cookie_consent.yaml
wsc_sulu_orestbida_cookie_consent:
    analytics:
        consent_mapping:
            google: analytics
            matomo: analytics
            google_tag_manager: marketing
            custom: marketing
```

Ein Typ, den du hier nicht aufführst, fällt auf den Default seines Typs zurück, unbekannte
Typen laufen unter `marketing`. **Wichtig:** Die Kategorie muss im Webspace im Banner
existieren (mindestens ein zugeordneter Cookie), sonst kann sie nie akzeptiert werden und der
Dienst bleibt dauerhaft blockiert (Default-Deny).

**Eigene Inhalte (`custom`):** `<script>`-Tags werden an die Kategorie gebunden
(`type="text/plain"`, `data-category`), ein vorhandenes `type` oder `data-category` wird ersetzt.
Datenblöcke (JSON-LD, Import-Maps) bleiben unverändert. Anderes HTML, etwa ein Zählpixel,
erscheint 1:1 — dafür ist der Typ nicht gedacht. Inline-Code im Inhalt braucht unter einer
strengen CSP eine eigene Freigabe, externe Scripts (`src`) nicht (Quelle in `script-src`).

**Bewusst entfernt:** Die `noscript`-Varianten von Google Tag Manager und Matomo. Ohne
JavaScript gibt es keine Möglichkeit zuzustimmen, ein Tracking ohne Zustimmung wäre rechtswidrig.

**CSP:** `script-src` braucht die Hosts der Dienste (`www.googletagmanager.com`,
`www.google-analytics.com`, die Matomo-Domain), das Bundle selbst nur `'self'`.

## HTTP-Cache (#26)

Die Seiten bleiben cachebar: Die Consent-Entscheidung liegt nur im Browser (Cookie `cc_cookie`),
der Server liefert für alle Besucher dasselbe HTML. Konfigurations-Endpunkt
(`/wsc/consent-config.json`) und Theme-CSS (`/wsc/consent-theme.css`) tragen diese Header:

| Header | Wert | Zweck |
|---|---|---|
| `Cache-Control` | `public, max-age=60, s-maxage=60` | Browser und Shared Caches halten 60 Sekunden |
| `ETag` | Hash des Inhalts | danach `304` bei unverändertem Inhalt |
| `X-Reverse-Proxy-TTL` | `3600` | Der Sulu-HttpCache hält die Antwort bis zu einer Stunde |
| `X-Cache-Tags` | `wsc-consent` | Schlüssel, um die Antwort gezielt zu entwerten |

**Warum `X-Reverse-Proxy-TTL`:** Sulus `CustomTtlListener` setzt die Lebensdauer im Proxy auf 0,
wenn der Header fehlt. Die Antwort wurde dann bei jeder Anfrage neu gebaut ("miss, store"),
obwohl `s-maxage` gesetzt war. Das fiel nur im Prod-Betrieb mit aktivem HttpCache auf.

**Entwertung nach Änderungen im Admin:** `ConsentCacheInvalidator` merkt sich Änderungen an
Cookies (samt Übersetzungen und Unter-Cookies), Webspace-Zuordnungen, Webspace-Einstellungen und
Sulu-Kategorien und entwertet nach dem Flush **einmal** das Tag `wsc-consent`. Im Proxy ist die
Änderung danach sofort sichtbar; Browser, die die Datei schon haben, übernehmen sie spätestens nach
60 Sekunden. Ohne Sulu-HttpCache (Dev-Umgebung) macht der Listener nichts. Schlägt die Entwertung
fehl, bleibt das Speichern gültig und die Antwort verfällt nach einer Stunde.

**Nicht automatisch entwertet:** Änderungen an Übersetzungsdateien (`wsc.consent.*`) und an den
Seiten, auf die die Rechtstext-Links zeigen. Nach einem Deployment den HttpCache leeren (Sulu
macht das bei `cache:clear`), Seitenänderungen wirken nach spätestens einer Stunde.

## Banner-Texte (#18)

Alle Texte sind Symfony-Übersetzungen unter `wsc.consent.*` (Domain `messages`, de/en/fr) in
`src/Resources/translations/messages.<locale>.yaml`. Der Endpunkt liefert sie in der Sprache
der URL aus; die Liste der Schlüssel steht in `ConsentConfigBuilder::TRANSLATION_KEYS`.

**Überschreiben im Projekt** — nur die geänderten Schlüssel, der Rest kommt weiter aus dem
Bundle (Projekt-Übersetzungen haben Vorrang, updatesicher):

```yaml
# translations/messages.de.yaml
wsc:
    consent:
        consentModal:
            title: "Cookies auf kunde.xx"
```

Danach `bin/console cache:clear`. Wegen des HTTP-Cache des Endpunkts ist die Änderung nach
spätestens 60 Sekunden sichtbar.

- Weitere Sprachen: eigene `messages.<locale>.yaml` im Projekt mit allen Schlüsseln anlegen.
- Kontrolle: `bin/websiteconsole debug:translation de --domain=messages | grep wsc.consent`
  (Status „missing" darf nicht vorkommen).
- Eigene Button-Texte aus dem Webspace-Tab haben Vorrang vor den Übersetzungen.

## CSP ohne `unsafe-inline`

Der Banner funktioniert mit einer strengen Content Security Policy, z. B.

```
default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:
```

- Kein Inline-Script, kein `<style>`-Block, keine `style`-Attribute, keine Event-Handler-Attribute.
  `FrontendAssetsTest` prüft Template und Script darauf.
- Alle Darstellungsregeln der Dienst-Details liegen in `wsc-cookie-consent.css`.
- Werte aus der Konfiguration (Titel, Anbieter, Texte) werden vor der HTML-Ausgabe escaped,
  Links nur mit `http(s)://` oder `/` übernommen.

Geprüft im DDEV mit obiger CSP als Meta-Tag: Banner, Einstellungsdialog und aufgeklappte
Dienste lösen kein `securitypolicyviolation`-Ereignis aus.

## Verhalten

- Modus **opt-in**: Im Einstellungsdialog ist nur „Notwendig" aktiv (und nicht abwählbar),
  alle anderen Kategorien sind aus, bis der Besucher zustimmt.
- `autoClearCookies`: Nach einem Widerruf löscht die Library die im Admin gepflegten
  Cookie-Namen (Items) der Dienste.
- Darstellung, Revision und Schalter kommen aus dem Webspace-Tab.

## CookieConsent-Library

| | |
|---|---|
| Paket | `vanilla-cookieconsent` (Orest Bida, MIT-Lizenz) |
| Version | **3.3.0** |
| Dateien | `src/Resources/public/cookieconsent/cookieconsent.umd.js`, `cookieconsent.css` (unverändert aus `dist/`) |
| SHA256 `cookieconsent.umd.js` | `713454aea8cf898e9e7ef10d980f75c58bab3086bd372ac811c0c1318d292f1c` |
| SHA256 `cookieconsent.css` | `1a9c7616ef583089ba3ea79a645a26aff9fd6050a9ec1c6028b91662979bb73d` |

`FrontendAssetsTest` vergleicht die Prüfsummen. Für ein Update:

```bash
V=3.3.0   # neue Version
for f in cookieconsent.umd.js cookieconsent.css; do
    curl -sfL "https://cdn.jsdelivr.net/npm/vanilla-cookieconsent@$V/dist/$f" \
        -o "src/Resources/public/cookieconsent/$f"
done
sha256sum src/Resources/public/cookieconsent/cookieconsent.*
```

Danach Prüfsummen im Test und in dieser Tabelle nachziehen und den Banner im DDEV prüfen
(Dialog, Dienste, Theme, Einstellungen-Button, CSP). Das Bundle nutzt immer die aktuelle Version;
auf neue Releases achten (`npm view vanilla-cookieconsent version`).

Seit 3.2.0 gibt es die Option `respectGpc` (Global Privacy Control), die das Bundle noch nicht
anbietet.
