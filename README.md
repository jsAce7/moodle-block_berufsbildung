# Block Berufsbildung (`block_berufsbildung`)

Dashboard-Block für die betriebliche Berufsbildung. Lernende sehen beim Login ihren nächsten Schritt, Berufsbildner/innen ihre offenen Aufgaben bei allen zugeordneten Lernenden.

> **Status:** Version 0.1.0, `MATURITY_BETA`, für Moodle 5.3 LTS. Siehe [CHANGELOG.md](CHANGELOG.md).

## Was der Block zeigt

**Lernende** (Titel «Meine Lehre»), solange ihre Lehre läuft:

- Beruf, Semester und die Semesterleiste aus `local_berufsbildung`,
- **Dein nächster Schritt**: die früheste eigene Fälligkeit mit Schaltfläche, rot, wenn sie überfällig ist,
- **Jetzt im Einsatz**: der laufende Einsatz aus dem Versetzungsplan mit Restdauer,
- **Demnächst**: die nächsten eigenen Aufgaben, Ende des laufenden und Beginn des nächsten Einsatzes, höchstens drei, überfällige gekennzeichnet,
- Link auf «Meine Lehre».

**Berufsbildner/innen** (Titel «Meine Lernenden»), solange sie mindestens eine laufende Zuordnung haben:

- Badges mit der Zahl überfälliger Aufgaben, der Aufgaben dieser Woche und der Lernenden,
- **Überfällig** und **Diese Woche**: je Aufgabe Profilbild, Aufgabe, Name, Frist und *Öffnen*, höchstens acht je Gruppe,
- spätere Aufgaben als Zahl, Link auf «Meine Lernenden».

Die Anleitungen für Lernende, Berufsbildner/innen und Administration stehen auf der gemeinsamen Hilfeseite von `local_berufsbildung` (Callback `block_berufsbildung_berufsbildung_hilfe()` in [lib.php](lib.php), Texte unter `templates/hilfe/`, nur Deutsch).

Wer beides ist, sieht beide Teile unter dem Titel «Berufsbildung». Wer weder Lehre noch Zuordnung hat, sieht nichts: Der Block bleibt leer und wird ausserhalb des Bearbeitungsmodus ausgeblendet.

Gezeigt werden nur die **eigenen Aufgaben** wie im Kalender (`local_berufsbildung\nachweis\faelligkeit::im_kalender_von()`): Lernende sehen nicht, was die Berufsbildnerin noch visieren muss, und umgekehrt. Die Übersichtsseiten «Meine Lehre» und «Meine Lernenden» bleiben für alles Weitere zuständig.

## Installation

**Voraussetzungen:** Moodle 5.3 LTS, `local_berufsbildung` 2.1.0 oder neuer.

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

## Datenschutz

Der Block speichert nichts (`null_provider`). Er zeigt nur an, was `local_berufsbildung`, `local_lerndokumentation`, `local_bildungsbericht` und `local_uekkn` liefern. Deren Datenschutz-Provider decken diese Daten ab.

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
