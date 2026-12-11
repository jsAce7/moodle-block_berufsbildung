# Block Berufsbildung (`block_berufsbildung`)

Dashboard-Block für die betriebliche Berufsbildung. Lernende sehen beim Login ihren nächsten Schritt, Berufsbildner/innen ihre offenen Aufgaben bei allen zugeordneten Lernenden.

> **Status:** Version 0.4.0, `MATURITY_BETA`, für Moodle 5.3 LTS. Siehe [CHANGELOG.md](CHANGELOG.md).

## Was der Block zeigt

**Lernende** (Titel «Meine Lehre»), solange ihre Lehre läuft:

- Beruf, Semester und die Semesterleiste aus `local_berufsbildung`,
- **Dein nächster Schritt**: die früheste eigene Fälligkeit mit Schaltfläche; ist etwas überfällig, stattdessen ein Kasten **Überfällig** mit allen überfälligen (Fristen rot), je mit Schaltfläche,
- **Jetzt im Einsatz**: der laufende Einsatz aus dem Versetzungsplan mit Restdauer und dem nächsten («bis So, 20.12. · danach Betriebsferien»),
- **Demnächst**: die nächsten eigenen Aufgaben, höchstens drei; ohne laufenden Einsatz auch die nächste Station,
- Link auf «Meine Lehre».

**Berufsbildner/innen** (Titel «Meine Lernenden»), solange sie mindestens eine laufende Zuordnung haben:

- **Überfällig** und **Diese Woche**: je Aufgabe Profilbild, Aufgabe, Name, Frist und eine Schaltfläche mit der Handlung (`faelligkeit::$aktion` der Quelle, etwa *Erfassen* oder *Visieren*, sonst *Öffnen*), höchstens acht Zeilen je Gruppe,
- gleiche Aufgaben mit demselben Fristtag bei drei oder mehr Lernenden als eine Zeile (gleiche Quelle und Handlung, z. B. «Bildungsbericht · 12 Lernende»), die die einzelnen Aufgaben aufklappt,
- **Als Nächstes**: die zwei nächsten späteren Aufgaben, damit auch eine ruhige Woche zeigt, was kommt; ist nichts überfällig oder diese Woche fällig, steht davor nur «Diese Woche steht nichts an.»,
- Fusszeile mit Link auf «Meine Lernenden», Zahl der Lernenden und Zahl weiterer Aufgaben.

**Fachvorgesetzte** (Titel «Meine Abteilung», bei mehreren Abteilungen «Meine Abteilungen»), wenn `local_bildungsbericht` installiert ist und die Arbeitsplatzberichte eingeschaltet sind:

- ihre Arbeitsplatzberichte wie oben eingeteilt: überfällig, diese Woche, und unter **Offen** ohne Frist (Gespräch bestätigen, freiwillige Berichte), mit *Ausfüllen* oder *Gespräch bestätigen*,
- wer jetzt in der Abteilung ist und wer demnächst kommt, Link auf «Meine Arbeitsplatzberichte».

Diesen Teil liefert der Bildungsbericht über die Anschlussstelle `local_berufsbildung\dashboard\teil` (Funktion `<komponente>_berufsbildung_dashboard()` in der `lib.php` eines Plugins). Der Block kennt dessen Klassen nicht; er teilt nur die gelieferten Aufgaben (`dashboard\aufgabe`) ein, bündelt und zeigt sie an.

**Mehrere Rollen:** Die Teile stehen untereinander, jeder mit eigener Überschrift: «Meine Lernenden», die Teile der Plugins (etwa «Meine Abteilung»), «Meine Lehre». Zuerst, was man für andere erledigen muss. Der Block heisst dann «Berufsbildung», mit nur einem Teil wie dieser.

Die Anleitungen für Lernende, Berufsbildner/innen und Administration stehen auf der gemeinsamen Hilfeseite von `local_berufsbildung` (Callback `block_berufsbildung_berufsbildung_hilfe()` in [lib.php](lib.php), Texte unter `templates/hilfe/`, nur Deutsch).

Wer keine dieser Rollen hat, sieht nichts: Der Block bleibt leer und wird ausserhalb des Bearbeitungsmodus ausgeblendet.

Gezeigt werden nur die **eigenen Aufgaben** wie im Kalender (`local_berufsbildung\nachweis\faelligkeit::im_kalender_von()`): Lernende sehen nicht, was die Berufsbildnerin noch visieren muss, und umgekehrt. Die Übersichtsseiten «Meine Lehre» und «Meine Lernenden» bleiben für alles Weitere zuständig.

## Installation

**Voraussetzungen:** Moodle 5.3 LTS, `local_berufsbildung` 2.2.0 oder neuer.

1. Das Plugin nach `blocks/berufsbildung` kopieren (im Moodle-5.3-Baum `public/blocks/berufsbildung`) oder die ZIP-Datei unter *Website-Administration ▸ Plugins ▸ Plugin installieren* hochladen.
2. Upgrade ausführen: `php admin/cli/upgrade.php --non-interactive`.
3. Für alle aufs Dashboard legen: *Website-Administration ▸ Darstellung ▸ Standard-Dashboard*, Bearbeiten einschalten, *Block hinzufügen ▸ Berufsbildung* im **Hauptbereich** und ganz nach oben schieben. Danach *Dashboard für alle Nutzer/innen zurücksetzen*. Das setzt auch persönliche Anpassungen des Dashboards zurück.

Der Block ist nur für das Dashboard zugelassen und einmal je Dashboard. In der Seitenleiste funktioniert er, wird dort aber leicht übersehen: Boost legt Seitenleisten-Blöcke in die ausklappbare Blockleiste.

## Rechte

| Capability | Standardmässig | Wirkung |
|---|---|---|
| `block/berufsbildung:myaddinstance` | alle angemeldeten Personen | den Block selbst aufs eigene Dashboard legen |
| `block/berufsbildung:addinstance` | Manager/in | den Block auf anderen Seiten hinzufügen (nur das Dashboard ist zugelassen) |

Was der Block zeigt, hängt nicht an diesen Rechten, sondern an Ausbildungsstand und Zuordnung in `local_berufsbildung`. Der Nachweis-Collector prüft die Zuständigkeit, bevor er eine Quelle fragt.

## Zwischenspeicher

Das Dashboard ist die Startseite. Ohne Zwischenspeicher fragte jeder Aufruf alle Quellen für alle betreuten Lernenden ab (rund 50 Datenbankabfragen je Person). Der Block hält deshalb die Fälligkeiten je lernende Person und Sprache im Anwendungscache `faelligkeiten` (`db/caches.php`):

- Geleert wird der Eintrag einer Person, sobald eine Quelle `local_berufsbildung\api::termine_nachfuehren()` aufruft. Das tun alle Quellen nach jeder Handlung, die Fälligkeiten ändert. Der Block hört dazu auf den Hook `local_berufsbildung\hook\faelligkeiten_geaendert` (`db/hooks.php`).
- Was sich nur mit der Zeit ändert (eine neue Frist zu Semesterbeginn), holt die Lebensdauer von zehn Minuten nach.
- Ob jemand die Person betreut, wird bei jedem Aufruf neu geprüft (`api::get_lernende_for()`). Der Zwischenspeicher enthält nur die Fälligkeiten, nicht die Zuordnung.

## Datenschutz

Der Block speichert nichts dauerhaft (`null_provider`); der Zwischenspeicher hält Fälligkeiten höchstens zehn Minuten. Er zeigt nur an, was `local_berufsbildung`, `local_lerndokumentation`, `local_bildungsbericht` und `local_uekkn` liefern. Deren Datenschutz-Provider decken diese Daten ab.

## Entwicklung

Aus der Entwicklungsumgebung `~/moodle-dev/` (eingehängt nach `public/blocks/berufsbildung`):

```bash
./scripts/cli.sh php admin/cli/upgrade.php --non-interactive
docker exec moodle-docker-webserver-1 vendor/bin/phpunit public/blocks/berufsbildung/tests/dashboard_daten_test.php
```

Die CI ([.github/workflows/ci.yml](.github/workflows/ci.yml)) prüft Moodle 5.3 mit PHP 8.4 und MariaDB. Wie bei den übrigen Plugins checkt sie `local_berufsbildung` mit dem Repository-Secret `BERUFSBILDUNG_DEPLOY_KEY` aus, einem Lese-Schlüssel, der dort als Deploy-Key «block_berufsbildung CI (read-only)» eingetragen ist. Ändert ein Push auf `main` `$plugin->release`, legt der Job `release` den Tag `v<release>` und ein GitHub-Release mit dem ZIP `block_berufsbildung-v<release>.zip` an; die Notizen sind der CHANGELOG-Abschnitt.

## Lizenz

© 2026 jsAce7

Dieses Plugin ist freie Software: Es darf unter den Bedingungen der GNU General Public License, wie von der Free Software Foundation veröffentlicht, weitergegeben und/oder verändert werden, entweder gemäss Version 3 der Lizenz oder (nach Wahl) jeder späteren Version (GNU GPL v3 or later). Es wird ohne jede Gewährleistung verbreitet, siehe <https://www.gnu.org/licenses/>.

Der vollständige Lizenztext steht in [COPYING.txt](COPYING.txt).
