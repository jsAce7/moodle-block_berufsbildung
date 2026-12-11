# CLAUDE.md — `block_berufsbildung`

Dashboard-Block der Berufsbildung. Ein dünnes Plugin: Er zeigt an, was `local_berufsbildung` und die aufsetzenden Plugins liefern, und speichert nichts.

## Architekturregeln

1. **Nur über die öffentlichen Schnittstellen von `local_berufsbildung`**: `api`, `nachweis\collector`, `hook_callbacks::sieht_meine_lehre()/sieht_meine_lernenden()`, `output\semester_stepper`. Nie dessen Tabellen, nie die Tabellen oder Klassen der Fach-Plugins (Lerndoku, Bildungsbericht, üK).
2. **Kein `$DB`** in diesem Plugin. Braucht der Block neue Daten, kommt eine Methode in die API von `local_berufsbildung` oder ein Feld in `nachweis\faelligkeit`.
3. **Nur die eigene Aufgabe** (`faelligkeit::im_kalender_von()`), wie im Kalender. Die Übersichtsseiten zeigen auch fremde Fristen, der Block nicht.
4. **Kein `new collector()` im Standardwert** eines Parameters (lädt die `lib.php` aller Plugins), sondern `?collector $collector = null` und bei Bedarf bauen.
5. **Boost-Stil**: nur Bootstrap-5-Klassen (inkl. `bg-*-subtle`), eigenes CSS nur in `styles.css` unter `.block_berufsbildung`.
6. **Leer heisst ausgeblendet**: Ohne laufende Lehre oder Zuordnung liefert `output\inhalt::render()` einen leeren String.

## Befehle

```bash
./scripts/cli.sh php admin/cli/upgrade.php --non-interactive
docker exec moodle-docker-webserver-1 vendor/bin/phpunit public/blocks/berufsbildung/tests/dashboard_daten_test.php
```

Neue Sprachstrings in `de` und `en`, alphabetisch, ohne Kommentare dazwischen.
