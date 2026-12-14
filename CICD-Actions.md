# CI/CD – WSC Sulu Orestbida Cookie Consent Bundle

Zwei Stufen, wie in den globalen Git-Regeln festgelegt:

| Stufe | Wo | Datei | Wann |
|---|---|---|---|
| 1 | Forgejo (self-hosted Runner) | `.forgejo/workflows/ci.yml` | jeder Push (alle Branches) und Tags `vJJJJ-MM-X` |
| 2 | GitHub (Push-Mirror) | `.github/workflows/release.yml` | nur Tags `vJJJJ-MM-X` (oder von Hand mit Eingabe `tag`) |

Der Mirror nach GitHub ist **kein CI-Job**, sondern ein Push-Mirror in den
Forgejo-Repo-Einstellungen (Einrichtung siehe globale `git.md`). Codeberg wird nicht genutzt.

---

## Stufe 1: Forgejo-Jobs

| Job | Wann | Zweck |
|---|---|---|
| `php` | jeder Push | `composer audit`, php-cs-fixer Dry-Run (`@PSR12` **und AGPL-Header**), PHPStan **Level 8**, PHPUnit |
| `sicherheit` | jeder Push | Gitleaks (komplette Historie), Trivy, Semgrep |
| `build-release` | nur Release-Tags, nur wenn beide Gates grün | Paket per `git archive` bauen, Inhalt prüfen, Forgejo-Release anlegen und das ZIP als Asset anhängen |

`php` läuft im Container `php:8.4-cli` und löst die Abhängigkeiten **einmal** auf; jeder
Prüfschritt hat `if: ${{ !cancelled() }}`, damit alle Befunde in einem Lauf sichtbar sind.
Composer wird in fester Version geladen und gegen eine **fest eingetragene
SHA256-Prüfsumme** geprüft. `sicherheit` läuft parallel im Container `python:3.13`.

Die Werkzeug-Versionen (Composer 2.10.3, Gitleaks 8.30.1, Trivy 0.74.0, Semgrep 1.178.0)
sind dieselben wie in den übrigen eigenen Sulu-Projekten — Updates dort und hier
gemeinsam nachziehen.

### Regeln für `sicherheit`

- **Feste Versionen**, mindestens zwei Wochen alt, als `env` am Job-Anfang.
- **Gitleaks und Trivy** als Binärdatei vom Release laden und gegen eine **fest im Workflow
  eingetragene SHA256-Prüfsumme** prüfen (`sha256sum -c`).
- **Semgrep** per `pip install semgrep==<version>`.
- **Download-Cache (#69):** Der Runner bindet das Volume `forgejo-tools-cache` als
  `/root/.cache/werkzeuge` ein (`WERKZEUG_CACHE`). Release-Tarballs liegen dort unter ihrem
  Originalnamen, dazu `pip/` (pip-Cache für Semgrep) und `trivy/` (Schwachstellen-DB und
  Prüfregeln, `--cache-dir`). Dasselbe Schema nutzen andere Repos auf dem Runner mit.
  Eine Datei aus dem Cache wird nur genommen, wenn ihre Prüfsumme stimmt, sonst wird sie neu
  geladen und erneut geprüft. Eine falsche Prüfsumme im Workflow macht den Job rot. Ohne
  beschreibbares Volume lädt der Job alles in ein temporäres Verzeichnis.
- **Gitleaks prüft die komplette Historie** (`gitleaks git`) — der Checkout in diesem Job
  läuft deshalb **ohne** `--depth 1`.
- Jeder Scan-Schritt bekommt `if: ${{ !cancelled() }}`, damit alle Befunde in einem Lauf
  sichtbar sind.
- **Fehlalarme nur gezielt ausnehmen, immer mit Begründung:** `.trivyignore` bzw.
  `# nosemgrep: <regel-id>` mit Kommentar. Nie ganze Werkzeuge oder Verzeichnisse
  abschalten.
- **Gegenprobe:** Nach dem Einbau einmal absichtlich rot testen (Wegwerf-Branch), danach
  den Branch löschen.

### Design-Entscheidungen (warum so)

- **Keine externen Actions** (`actions/checkout`, `actions/upload-artifact`): Der Runner
  kann sie nicht zuverlässig in seinen Action-Cache klonen, Artefakt-Storage ist nicht
  garantiert. Stattdessen **manueller Checkout** per `git` und Auslieferung über die
  Release-API.
- **Manueller Checkout** (in jedem Job, bei `sicherheit` ohne `--depth 1`), Token in der
  URL, Zertifikatsprüfung bleibt aktiv:
  ```bash
  URL="${GITHUB_SERVER_URL/:\/\//://token:${GITHUB_TOKEN}@}"
  git init -q .
  git remote add origin "${URL}/${GITHUB_REPOSITORY}.git"
  git fetch -q --depth 1 origin "${GITHUB_REF}"
  git checkout -q FETCH_HEAD
  ```
  Die Zertifikatsprüfung bleibt aktiv (kein `http.sslVerify=false`).
- **phpstan braucht das Framework:** Ohne Sulu- und Symfony-Klassen meldet phpstan
  hunderte `class.notFound`. `sulu/sulu` steht in der `composer.json` des Bundles, ein
  normales Install reicht:
  ```bash
  composer update --no-interaction --no-progress --prefer-dist
  vendor/bin/phpstan analyse --configuration=phpstan.neon --no-progress --memory-limit=1G
  ```
- **`composer update` statt `install`:** Das Bundle ist eine Bibliothek und committet keine
  `composer.lock`. Die CI prüft damit laufend gegen aktuelle Fassungen von Sulu ^3.0 und
  Symfony ^7.0.
- **Debian-Spiegel `ftp.de.debian.org` statt `deb.debian.org`:** Der Standard-Spiegel (CDN
  Fastly) liefert vom Runner (LXC 400) aus kaum Daten, `apt-get` lief deshalb in das
  300-s-Timeout (Exit 124). Der deutsche Spiegel braucht für Update und Install etwa 25 s
  (gemessen 2026-11-12). Die Jobs schreiben deshalb vor `apt-get update` die URIs in
  `/etc/apt/sources.list.d/debian.sources` um. Später ersetzbar durch einen apt-Cache
  oder ein fertiges CI-Image.
- **PHP-Erweiterungen:** Nur `zip` wird nachinstalliert, alles andere ist in
  `php:8.4-cli` enthalten — insbesondere wird **kein** `intl` gebraucht.
- **PHPStan Level 8:** zwingt dazu, `null` aus Konfiguration und Datenbank explizit zu
  behandeln — genau die Fehlerklasse, die in der Consent-Konfiguration sonst spät auffällt.
- **Tests ohne Gegenstelle:** Ein Job, der von einer erreichbaren Gegenstelle abhängt, wäre
  kein Gate, sondern ein Zufallsgenerator. Sulu-Kategorien werden in Tests über
  Fixture-Entities (`Tests\Fixtures\TestCategory`) und einen
  `ResolveTargetEntityListener` im Test-ORM nachgebildet.
- **Auslieferung als Composer-Paket, nicht als ZIP zum Entpacken:** Das Release-Asset ist
  ein `git archive` des Tags. Was ins Paket gehört, steuert `.gitattributes`
  (`export-ignore`), keine Kopierliste im Workflow:
  ```bash
  BUNDLE_DIR="${GITHUB_REPOSITORY##*/}"
  git archive --format=zip --prefix="${BUNDLE_DIR}/" \
      -o "${BUNDLE_DIR}-${GITHUB_REF_NAME}.zip" HEAD
  ```
- **Lokal 1:1 nachstellen:** Die Jobs lassen sich mit `docker run` in denselben Images
  (`php:8.4-cli`, `python:3.13`) gegen einen frischen `git clone` des Repos nachspielen.

---

## Stufe 2: GitHub-Release-Prüfung

- **GitHub-Release:** Der Push-Mirror überträgt Code und Tags, aber keine Releases. Der Job `release`
  prüft das Tag-Format, baut das Paket per `git archive` und legt das GitHub-Release an oder
  aktualisiert es (idempotent, `contents: write` nur in diesem Job). Für einen schon vorhandenen Tag
  lässt sich der Lauf in GitHub unter Actions mit der Eingabe `tag` von Hand starten.
- `.github/workflows/release.yml` läuft **nur bei Tags `vJJJJ-MM-X`**, nicht bei jedem Push — das
  schont die Actions-Minuten.
- **CodeQL für JavaScript** (Admin-React-Modul, `wsc-cookie-consent.js`,
  `wsc-consent-mode.js`). PHP wird von CodeQL nicht unterstützt und ist durch Stufe 1
  abgedeckt.
- CodeQL ist nur bei öffentlichen Repos kostenlos. Solange das Repo privat ist, wird der
  Job **übersprungen**, nicht rot.
- Externe Actions nur per Commit-SHA (Version als Kommentar), nie `@main`/`@latest` —
  dieselben Stände wie in `analytics-walkeros`.
- **Dependabot** per `.github/dependabot.yml` für `composer` und `github-actions`. Kein
  `npm`-Eintrag: Das Admin-JS deklariert nur Peer-Abhängigkeiten, die das Sulu-Projekt
  mitbringt. Die PR-Branches löscht der Push-Mirror wieder — die PRs sind nur
  Hinweise, Updates werden auf Forgejo umgesetzt. Verlässlicher Kanal sind die
  **Dependabot alerts** (einmalig von Christian in den GitHub-Repo-Settings aktivieren).

---

## Versionierung und Tags

- Format **`vYYYY-MM-X`**, `X` zählt pro Monat ab `1` (z. B. `v2026-11-1`).
- Der Trigger ist auf dieses Format begrenzt (`v[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9]*`).
- Composer akzeptiert das Format als Tag-Version (geprüft mit `composer validate` im DDEV).
- **Kein `version`-Feld in der `composer.json`** — die Version kommt ausschliesslich aus dem
  Git-Tag.

---

## Konfigurationsdateien

- `.php-cs-fixer.dist.php`: Regelset `@PSR12`, Finder auf `src/` und `tests/`, dazu
  `declare_strict_types`, `ordered_imports`, `no_unused_imports`,
  `trailing_comma_in_multiline`, `single_quote` und `array_syntax`.
  `setRiskyAllowed(true)` ist nötig, weil `declare_strict_types` als risky gilt — ohne die
  Zeile bricht der Lauf mit Exit-Code 16 ab.
  **`header_comment` prüft den AGPL-v3-Header** in jeder PHP-Datei:
  ```
  This file is part of WSC Sulu Orestbida Cookie Consent Bundle.

  (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu

  This source file is subject to the GNU Affero General Public License v3
  that is bundled with this source code in the file LICENSE.
  ```
  Eine neue Datei ohne Header lässt `cs-check` rot werden. (Folge:
  `declare(strict_types=1);` steht auf eigener Zeile, nicht hinter `<?php`.)
  `composer cs-fix` setzt den Header automatisch.
- `phpstan.neon`: `level: 8`, `paths: [src, tests]`, mit der phpstan-phpunit-Erweiterung.
  Einzige Ausnahme: `property.unusedType` unter `src/Entity/*` — Doctrine setzt die IDs per
  Reflection, PHPStan sieht die Zuweisung nicht.
- `phpunit.xml`: Test-Suite auf `tests/`, Bootstrap `vendor/autoload.php`,
  `failOnWarning`, `failOnDeprecation` und `failOnNotice` aktiv.
- `.gitattributes`: `export-ignore` für `tests/`, `docs/`, `.forgejo/`, `.github/`,
  `.idea/`, die Arbeits-Doku (`AGENTS.md`, `CLAUDE.md`, `Projekt.md`, `STATUS.md`,
  `CICD-Actions.md`) und die Werkzeug-Konfigurationen. Ziel-Inhalt des Pakets:
  `composer.json`, `src/`, `LICENSE` und `README.md`, sonst nichts.
- `.gitignore`: enthält `/vendor/`, `/.phpunit.cache/`, `/.php-cs-fixer.cache` und
  `.phpunit.result.cache`. PHPUnit 12 legt ein **Verzeichnis** an, nicht die alte Datei —
  ohne den Eintrag wandert der Test-Cache ins Repository und ins Release-Paket.
- `.trivyignore`: nur bei Bedarf, jede Regel-ID mit Begründung.

---

## Runner-Voraussetzungen (einmalig, am Runner einzurichten)

- **Label** muss zu `runs-on: ubuntu-latest` passen. In der act_runner-`config.yaml`:
  ```yaml
  runner:
    labels: ["ubuntu-latest:docker://node:20-bookworm", "docker:docker://node:20-bookworm"]
  ```
  Danach Container **neu erzeugen** (`docker compose up -d --force-recreate`, nicht nur
  restart).
- **Docker-Socket-Rechte:** GID ermitteln (`stat -c '%g' /var/run/docker.sock`) und im
  Compose-Service ergänzen: `group_add: ["<GID>"]`.
- **apt-Cache (#67):** `apt-cacher-ng` läuft im Runner-LXC als eigenes Compose-Projekt
  (`/opt/apt-cacher-ng`, Port nur auf der Docker-Bridge `172.17.0.1:3142`). Debian-Anfragen an
  `deb.debian.org` leitet er auf `ftp.de.debian.org` um (`conf/backends_debian`). Der Runner
  bindet `/opt/forgejo/data/runner/apt-proxy.conf` schreibgeschützt als
  `/etc/apt/apt.conf.d/01-wsc-proxy` in jeden Job-Container ein (`container.options` und
  `valid_volumes` in der Runner-`config.yml`). Damit nutzen alle Repos den Cache ohne
  Änderung am Workflow; https-Quellen gehen direkt. Aufräumen nachts per
  `/etc/cron.d/apt-cacher-ng-maint` (`acngtool maint`). Fällt der Cache aus, scheitert
  `apt-get` in allen Jobs: dann `docker compose up -d` in `/opt/apt-cacher-ng`.
- Zugangsdaten (z. B. Mirror-Token) nie im Repository — der Mirror-Token wird von
  Christian direkt in den Forgejo-Mirror-Einstellungen hinterlegt.

---

## Lokal vorab testen (Pflicht vor Push – Definition of Done)

CI-Befehle 1:1 im DDEV nachstellen. Gearbeitet wird im Sulu-DDEV-Projekt
(`~/Entwicklungsumgebung/ddev/sulu-bundles/`), dort ist das Bundle per
Composer-Path-Repository eingebunden (Pfad siehe `docs/setup.md`):

```bash
cd ~/Entwicklungsumgebung/ddev/sulu-bundles
BUNDLE=/var/www/html/packages/wsc_sulubundle_orestbidacookieconsent

ddev exec sh -c "cd $BUNDLE && composer install --no-interaction --prefer-dist"
ddev exec sh -c "cd $BUNDLE && composer cs-check"   # bzw. cs-fix
ddev exec sh -c "cd $BUNDLE && composer phpstan"
ddev exec sh -c "cd $BUNDLE && composer test"
ddev exec sh -c "cd $BUNDLE && composer audit"
```

Der Quellcode wird vorher per `rsync` ins DDEV-Projekt gespiegelt (siehe `docs/setup.md`)
— dort liegt eine Kopie, kein Symlink. Eine Umgebungsvariable `$BUNDLE_DIR` gibt es im
Container **nicht**.

**Stolperfalle `ddev exec`:** `ddev exec` reicht den Befehl an eine eigene Shell im
Container weiter. Die wertet `$`-Variablen aus Inline-Code (z. B. `php -r '$x = …'` oder
eine `for`-Schleife in `bash -c '…'`) vorzeitig aus, der Aufruf bricht dann mit
`unbound variable` ab. Mehrzeilige
Befehle mit Variablen als Skriptdatei im DDEV-Projekt ablegen und mit
`ddev exec bash <datei>` ausführen.

Zusätzlich vor der Fertigmeldung: `php -l` für geänderte Dateien und die betroffene
Funktion real im Sulu-Frontend durchspielen (Banner, Script-Blockierung,
Consent-Mode-Reihenfolge, Analytics-Ausspielung).

---

## Release bauen

```bash
git tag -a v2026-11-1 -m "Release v2026-11-1"
git push origin v2026-11-1
```

`build-release` baut das Paket, bricht ab, wenn es etwas anderes enthält als `composer.json`,
`LICENSE`, `README.md` und `src/`, legt über die Forgejo-API das Release zum Tag an und hängt das
ZIP als Asset an (`curl` mit `GITHUB_TOKEN`). Bei einem erneuten Lauf für denselben Tag wird das
vorhandene Release verwendet und das gleichnamige Asset ersetzt. Der Push-Mirror überträgt Code
und Tag nach GitHub, dort startet die Release-Prüfung (Stufe 2).
