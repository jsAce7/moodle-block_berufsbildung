# Changelog

Alle nennenswerten Änderungen an diesem Plugin werden hier festgehalten. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

## [0.4.0] — 2026-12-11

### Geändert

- **Einsatzwechsel nur noch im Einsatzkasten** (Lernende): «bis So, 20.12. · danach Betriebsferien», mit Datum, wenn der nächste nicht direkt anschliesst. «Demnächst» wiederholte Ende und Beginn bisher als zwei eigene Zeilen («Einsatz … endet», «Einsatz Betriebsferien beginnt») und zeigt jetzt nur Aufgaben; ohne laufenden Einsatz steht dort die nächste Station.
- **Semesterleiste direkt unter dem Stand**, etwas breiter, statt klein am rechten Rand.
- **«Dein nächster Schritt» ohne blaue Fläche**: weisser Kasten mit blauer Überschrift, wie «Überfällig» mit roter.
- «Demnächst» ist nur so hoch wie sein Inhalt, ohne Trennlinie unter dem letzten Eintrag.
- **Links unter den Teil gesetzt, mit Pfeil**: «Alles in Meine Lehre» steht nicht mehr klein im Kasten «Demnächst», sondern wie «Zu Meine Lernenden» unter dem ganzen Teil.

## [0.3.0] — 2026-12-11

### Geändert

- **Ruhige Woche**: Ist nichts überfällig, diese Woche fällig oder offen, steht statt des grossen grünen Kastens nur eine Zeile mit Häkchen: «Diese Woche steht nichts an.» Bisher widersprach er sich mit «4 weitere Aufgaben später» darunter.
- **Als Nächstes**: Die zwei nächsten späteren Aufgaben stehen mit Person, Frist und Schaltfläche unter einer eigenen Überschrift, auch in einer vollen Woche; gleiche bündeln sich wie oben. Erst alle weiteren zählt die Fusszeile. Gilt für Berufsbildner/innen und Fachvorgesetzte.
- Die Zahl der Lernenden ist kein Badge mehr, sie steht in der Fusszeile: «Zu Meine Lernenden · 5 Lernende · 2 weitere später».
- **Keine doppelten Badges mehr**: Die Zahl steht im Kopf der Gruppe («Überfällig · 1», «Diese Woche · 5», «Offen · 2»), die Badge-Zeile darüber ist weg.
- **Lernende: Überfälliges oben, nicht unter «Demnächst»**. Ist etwas überfällig, zeigt ein weisser Kasten mit roter Überschrift alles Überfällige, das erste gross, die weiteren kompakt, je mit Schaltfläche; «Demnächst» zeigt nur noch Kommendes. Ohne Überfälliges bleibt es beim blauen «Dein nächster Schritt», ohne jede Aufgabe eine Zeile mit Häkchen.
- Weniger Rot: keine roten Flächen mehr, nur Überschrift «Überfällig» und Fristen sind rot; der Kopf «Überfällig» hat den grauen Balken wie die anderen Gruppen.
- Aufgabenzeilen ohne grauen Hintergrund.
- Daten mit führender Null («So, 03.01.» statt «So, 3.01.»).

## [0.2.0] — 2026-12-11

Verlangt `local_berufsbildung` 2.2.0.

### Neu

- **Fachvorgesetzte** sehen «Meine Abteilung»: ihre Arbeitsplatzberichte (überfällig, diese Woche, *Offen* ohne Frist) und wer jetzt in der Abteilung ist oder demnächst kommt. Den Teil liefert `local_bildungsbericht` 1.2.0 über die neue Anschlussstelle `local_berufsbildung\dashboard\teil`; der Block teilt Aufgaben jeder Herkunft gleich ein.
- **Mehrere Rollen**: Die Teile stehen untereinander, jeder mit eigener Überschrift, in der Reihenfolge «Meine Lernenden», Teile der Plugins, «Meine Lehre». Der Block heisst dann «Berufsbildung», mit einem Teil wie dieser. Titel und Inhalt werden einmal je Aufruf berechnet.
- **Gleiche Aufgaben gebündelt.** Haben drei oder mehr Lernende dieselbe Aufgabe mit demselben Fristtag (gleiche Quelle und Handlung), etwa die Bildungsberichte am Semesterende, erscheint sie bei Berufsbildner/innen als eine Zeile mit den ersten Profilbildern, der Zahl der Lernenden und der Frist. *Alle N zeigen* klappt die einzelnen Aufgaben mit ihrer Schaltfläche auf. Bisher füllten sie die acht Zeilen der Gruppe.
- **Schaltflächen nennen die Handlung**, etwa *Erfassen*, *Weiter erfassen*, *Visieren*, *Abschliessen*, *Eintrag erfassen* oder *Rückmeldung geben*, aus dem neuen Feld `faelligkeit::$aktion` der Quellen (`local_bildungsbericht` 1.2.0, `local_lerndokumentation` 2.2.0). Ohne Angabe bleibt es bei *Öffnen*.
- Behat-Test: Block für Lernende, für Berufsbildner/innen und ausgeblendet für alle anderen.
- Template `berufsbildner` heisst jetzt `aufgaben` und dient allen Aufgabenlisten.

### Geändert

- **Zwischenspeicher für die Fälligkeiten** (Anwendungscache `faelligkeiten`, je lernende Person und Sprache). Bei 16 Lernenden fragte jeder Aufruf des Dashboards sonst alle Quellen ab, rund 800 Datenbankabfragen. Geleert wird über den Hook `local_berufsbildung\hook\faelligkeiten_geaendert`, sobald eine Quelle etwas ändert, sonst nach zehn Minuten.

## [0.1.0] — 2026-12-11

Erste Version (Beta). Verlangt Moodle 5.3 LTS und `local_berufsbildung` 2.1.0.

### Neu

- **Block «Berufsbildung» für das Dashboard**, gedacht für den Hauptbereich. Er zeigt je nach Rolle:
  - **Lernenden** («Meine Lehre»): Beruf und Semester mit Semesterleiste, den nächsten Schritt mit Schaltfläche (rot, wenn überfällig), den laufenden Einsatz mit Restdauer und unter «Demnächst» die nächsten eigenen Aufgaben, Einsatzende und Folgeeinsatz, überfällige gekennzeichnet.
  - **Berufsbildner/innen** («Meine Lernenden»): die eigenen Aufgaben bei allen zugeordneten Lernenden, getrennt nach «Überfällig» und «Diese Woche», mit Profilbild, Name, Frist und *Öffnen*; Zahlen als Badges, spätere Aufgaben als Hinweis.
  - Wer beides ist, sieht beides. Ohne laufende Lehre oder Zuordnung bleibt der Block leer und ist ausgeblendet.
- Hilfeabschnitte auf der gemeinsamen Hilfeseite von `local_berufsbildung`: «Dashboard: Meine Lehre», «Dashboard: Meine Lernenden» und «Dashboard-Block einrichten».
- Die Daten kommen ausschliesslich über die öffentlichen Schnittstellen von `local_berufsbildung` (`api`, Nachweis-Collector, Sichtbarkeit der Menüpunkte). Gezeigt wird wie im Kalender nur die eigene Aufgabe (`faelligkeit::im_kalender_von()`).
