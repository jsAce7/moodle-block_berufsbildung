# Changelog

Alle nennenswerten Änderungen an diesem Plugin werden hier festgehalten. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

## [0.1.0] — 2026-12-11

Erste Version (Beta). Verlangt Moodle 5.3 LTS und `local_berufsbildung` 2.1.0.

### Neu

- **Block «Berufsbildung» für das Dashboard**, gedacht für den Hauptbereich. Er zeigt je nach Rolle:
  - **Lernenden** («Meine Lehre»): Beruf und Semester mit Semesterleiste, den nächsten Schritt mit Schaltfläche (rot, wenn überfällig), den laufenden Einsatz mit Restdauer und unter «Demnächst» die nächsten eigenen Aufgaben, Einsatzende und Folgeeinsatz, überfällige gekennzeichnet.
  - **Berufsbildner/innen** («Meine Lernenden»): die eigenen Aufgaben bei allen zugeordneten Lernenden, getrennt nach «Überfällig» und «Diese Woche», mit Profilbild, Name, Frist und *Öffnen*; Zahlen als Badges, spätere Aufgaben als Hinweis.
  - Wer beides ist, sieht beides. Ohne laufende Lehre oder Zuordnung bleibt der Block leer und ist ausgeblendet.
- Hilfeabschnitte auf der gemeinsamen Hilfeseite von `local_berufsbildung`: «Dashboard: Meine Lehre», «Dashboard: Meine Lernenden» und «Dashboard-Block einrichten».
- Die Daten kommen ausschliesslich über die öffentlichen Schnittstellen von `local_berufsbildung` (`api`, Nachweis-Collector, Sichtbarkeit der Menüpunkte). Gezeigt wird wie im Kalender nur die eigene Aufgabe (`faelligkeit::im_kalender_von()`).
