# CI/CD – WSC Sulu Orestbida Cookie Consent Bundle

Zwei Stufen, wie in den globalen Git-Regeln festgelegt:

| Stufe | Wo | Datei | Wann |
|---|---|---|---|
| 1 | Forgejo (self-hosted Runner) | `.forgejo/workflows/ci.yml` | jeder Push (alle Branches) und Tags `v*` |
| 2 | GitHub (Push-Mirror) | `.github/workflows/release.yml` | nur Tags `v*` |

Der Mirror nach GitHub ist **kein CI-Job**, sondern ein Push-Mirror in den
Forgejo-Repo-Einstellungen (Einrichtung siehe globale `git.md`). Codeberg wird nicht genutzt.

> **Stand:** Noch nicht umgesetzt — die Pipeline wird in Phase 1 aufgesetzt. Als Vorlage
> dient die funktionierende `ci.yml` aus `wsc_sulubundle_consentanalytics`, ergänzt um die
> Sicherheits-Jobs. Der Release-Job baut das Paket zunächst nur zur Kontrolle; scharf
> geschaltet wird er in Phase 6.

---

## Stufe 1: Forgejo-Jobs

| Job | Wann | Zweck |
|---|---|---|
| `cs-check` | jeder Push | php-cs-fixer Dry-Run (`@PSR12`) **und AGPL-Header-Prüfung** |
| `phpstan` | jeder Push | statische Analyse **Level 8** gegen aufgelöstes Sulu-/Symfony-Framework |
| `phpunit` | jeder Push | Unit-Tests ohne laufendes Sulu-Projekt, ohne Datenbank, ohne externen Dienst |
| `composer-audit` | jeder Push | bekannte Sicherheitslücken in den Abhängigkeiten |
| `security-scan` | jeder Push | Gitleaks (komplette Historie), Trivy, Semgrep |
| `build-release` | nur Tags `v*`, nur wenn alle Gates grün | Paket per `git archive` bauen; Veröffentlichung ab Phase 6 |

`cs-check` installiert php-cs-fixer isoliert nach `/tmp/cs-tools` und löst **kein** Sulu
auf. `phpstan`, `phpunit` und `composer-audit` brauchen das echte `vendor/` und laufen
parallel. Alle PHP-Jobs laufen im Container `php:8.4-cli`.

### Regeln für `security-scan`

- **Feste Versionen**, mindestens zwei Wochen alt, als `env` am Job-Anfang.
- **Gitleaks und Trivy** als Binärdatei vom Release laden und gegen eine **fest im Workflow
  eingetragene SHA256-Prüfsumme** prüfen (`sha256sum -c`).
- **Semgrep** per `pip install semgrep==<version>`.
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
- **Manueller Checkout** (in jedem Job, bei `security-scan` ohne `--depth 1`):
  ```bash
  git config --global --add safe.directory "$(pwd)"
  git init -q .
  git remote add origin "${GITHUB_SERVER_URL}/${GITHUB_REPOSITORY}.git"
  AUTH=$(printf 'x-access-token:%s' "${GITHUB_TOKEN}" | base64 | tr -d '\n')
  git -c http.sslVerify=false -c http.extraheader="Authorization: Basic ${AUTH}" \
      fetch --depth 1 origin "${GITHUB_SHA}"
  git checkout -q FETCH_HEAD
  ```
  (`sslVerify=false` für die interne Instanz mit eigenem Zertifikat.)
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
      -o "${BUNDLE_DIR}-${GITHUB_REF_NAME}.zip" "${GITHUB_SHA}"
  ```

---

## Stufe 2: GitHub-Release-Prüfung

- `.github/workflows/release.yml` läuft **nur bei Tags `v*`**, nicht bei jedem Push — das
  schont die Actions-Minuten.
- **CodeQL für JavaScript** (Admin-React-Modul, `wsc-cookie-consent.js`,
  `wsc-consent-mode.js`). PHP wird von CodeQL nicht unterstützt und ist durch Stufe 1
  abgedeckt.
- CodeQL ist nur bei öffentlichen Repos kostenlos. Solange das Repo privat ist, wird der
  Job **übersprungen**, nicht rot.
- Externe Actions nur mit fester Version oder Commit-SHA, nie `@main`/`@latest`.
- **Dependabot** per `.github/dependabot.yml` für `composer`, `npm` (Admin-JS) und
  `github-actions`. Die PR-Branches löscht der Push-Mirror wieder — die PRs sind nur
  Hinweise, Updates werden auf Forgejo umgesetzt. Verlässlicher Kanal sind die
  **Dependabot alerts** (einmalig von Christian in den GitHub-Repo-Settings aktivieren).

---

## Versionierung und Tags

- Format **`vYYYY-MM-X`**, `X` zählt pro Monat ab `1` (z. B. `v2026-11-1`).
- Der Trigger `v*` greift für dieses Format ohne Anpassung.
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
  **Achtung beim Übernehmen aus dem Quell-Bundle:** Dort steht noch der alte
  GPL-Header — `composer cs-fix` ersetzt ihn automatisch.
- `phpstan.neon`: `level: 8`, `paths: [src]` — keine Symbol-Ignores nötig.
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

`build-release` baut das Paket und zeigt den Inhalt; ab Phase 6 wird es zusätzlich als
Asset an das Forgejo-Release gehängt. Der Push-Mirror überträgt Code und Tag nach GitHub,
dort startet die Release-Prüfung (Stufe 2).
