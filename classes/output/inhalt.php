<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Baut die Template-Daten des Blocks.
 *
 * @package    block_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace block_berufsbildung\output;

use block_berufsbildung\local\dashboard_daten;
use local_berufsbildung\nachweis\faelligkeit;
use local_berufsbildung\output\semester_stepper;
use moodle_url;

/**
 * Zwei Teile, je nach Rolle: "Meine Lehre" fuer Lernende, "Meine Lernenden"
 * fuer Berufsbildner/innen. Wer beides ist, sieht beide.
 */
class inhalt {
    /** Hoechstens so viele Zeilen je Gruppe bei Berufsbildner/innen. */
    const MAX_ZEILEN = 8;

    /**
     * Das HTML des Blocks, leer, wenn es fuer diese Person nichts gibt -
     * dann blendet Moodle den Block ausserhalb des Bearbeitungsmodus aus.
     *
     * @param int $userid
     * @param dashboard_daten|null $daten
     * @param int|null $jetzt
     * @return string
     */
    public static function render(int $userid, ?dashboard_daten $daten = null, ?int $jetzt = null): string {
        global $OUTPUT;

        $daten ??= new dashboard_daten();
        $jetzt ??= time();
        $html = '';

        $berufsbildner = $daten->fuer_berufsbildner($userid, $jetzt);
        if ($berufsbildner !== null) {
            $html .= $OUTPUT->render_from_template(
                'block_berufsbildung/berufsbildner',
                self::berufsbildner_kontext($berufsbildner, $jetzt)
            );
        }
        $lernende = $daten->fuer_lernende($userid, $jetzt);
        if ($lernende !== null) {
            $html .= $OUTPUT->render_from_template('block_berufsbildung/lernende', self::lernende_kontext($lernende, $jetzt));
        }

        return $html;
    }

    /**
     * Template-Daten fuer Lernende.
     *
     * @param array $daten Aus dashboard_daten::fuer_lernende()
     * @param int $jetzt
     * @return array
     */
    public static function lernende_kontext(array $daten, int $jetzt): array {
        $stand = $daten['stand'];
        $naechster = $daten['naechster'];

        $kontext = [
            'stand' => get_string('stand', 'block_berufsbildung', (object) [
                'beruf' => $stand->beruf,
                'semester' => $stand->semester,
                'gesamt' => $stand->gesamtsemester,
            ]),
            'stepper' => semester_stepper::render($stand->semester, $stand->gesamtsemester, kompakt: true),
            'hasnaechster' => $naechster !== null,
            'naechster' => null,
            'haseinsatz' => $daten['einsatz'] !== null,
            'einsatz' => null,
            'hasdemnaechst' => !empty($daten['demnaechst']),
            'demnaechst' => [],
            'meinelehreurl' => (new moodle_url('/local/berufsbildung/meine_lehre.php'))->out(false),
        ];

        if ($naechster !== null) {
            $kontext['naechster'] = [
                'text' => $naechster->eigene_bezeichnung,
                'wann' => self::wann($naechster->datum, $jetzt),
                'ueberfaellig' => $naechster->ist_ueberfaellig($jetzt),
                'url' => $naechster->url,
                'aktion' => self::aktion($naechster),
            ];
        }

        if ($daten['einsatz'] !== null) {
            $einsatz = $daten['einsatz'];
            $dauer = max(1, $einsatz['bis'] - $einsatz['von']);
            $vorbei = min(100, max(0, (int) round(100 * ($jetzt - $einsatz['von']) / $dauer)));
            $wochen = (int) ceil(max(0, $einsatz['bis'] - $jetzt) / WEEKSECS);
            $kontext['einsatz'] = [
                'name' => $einsatz['name'],
                'bis' => get_string('einsatz_bis', 'block_berufsbildung', self::datum($einsatz['bis'])),
                'rest' => $wochen === 1
                    ? get_string('einsatz_rest_woche', 'block_berufsbildung')
                    : get_string('einsatz_rest_wochen', 'block_berufsbildung', $wochen),
                'prozent' => $vorbei,
            ];
        }

        foreach ($daten['demnaechst'] as $eintrag) {
            $kontext['demnaechst'][] = [
                'datum' => self::datum($eintrag['datum']),
                'ueberfaellig' => faelligkeit::ueberfaellig_ab($eintrag['datum']) <= $jetzt,
                'text' => $eintrag['text'],
                'hasurl' => $eintrag['url'] !== null,
                'url' => $eintrag['url'] ?? '',
            ];
        }

        return $kontext;
    }

    /**
     * Template-Daten fuer Berufsbildner/innen.
     *
     * @param array $daten Aus dashboard_daten::fuer_berufsbildner()
     * @param int $jetzt
     * @return array
     */
    public static function berufsbildner_kontext(array $daten, int $jetzt): array {
        $ueberfaellig = array_slice($daten['ueberfaellig'], 0, self::MAX_ZEILEN);
        $woche = array_slice($daten['woche'], 0, self::MAX_ZEILEN);
        $weitere = self::anzahl_aufgaben(array_slice($daten['ueberfaellig'], self::MAX_ZEILEN))
            + self::anzahl_aufgaben(array_slice($daten['woche'], self::MAX_ZEILEN))
            + $daten['spaeter'];

        return [
            'anzahlueberfaellig' => $daten['anzahlueberfaellig'],
            'hasueberfaellig' => !empty($ueberfaellig),
            'ueberfaellig' => self::zeilen($ueberfaellig, $jetzt, true),
            'anzahlwoche' => $daten['anzahlwoche'],
            'haswoche' => !empty($woche),
            'woche' => self::zeilen($woche, $jetzt, false),
            'lernende' => $daten['anzahllernende'] === 1
                ? get_string('lernende_eine', 'block_berufsbildung')
                : get_string('lernende_anzahl', 'block_berufsbildung', $daten['anzahllernende']),
            'allesruhig' => empty($ueberfaellig) && empty($woche),
            'hasweitere' => $weitere > 0,
            'weitere' => $weitere === 1
                ? get_string('weitere_eine', 'block_berufsbildung')
                : get_string('weitere_anzahl', 'block_berufsbildung', $weitere),
            'meinelernendeurl' => (new moodle_url('/local/berufsbildung/meine_lernenden.php'))->out(false),
        ];
    }

    /**
     * Wie viele Aufgaben in diesen Buendeln stecken.
     *
     * @param array $buendel
     * @return int
     */
    private static function anzahl_aufgaben(array $buendel): int {
        return array_sum(array_map(static fn (array $b): int => count($b['eintraege']), $buendel));
    }

    /**
     * Die Zeilen einer Gruppe: ein Buendel mit einer Aufgabe als einfache
     * Zeile, sonst als Sammelzeile, die die einzelnen Aufgaben aufklappt.
     *
     * @param array $buendel Aus dashboard_daten::fuer_berufsbildner()
     * @param int $jetzt
     * @param bool $primaer Schaltflaeche gefuellt (ueberfaellig) statt umrandet
     * @return array
     */
    private static function zeilen(array $buendel, int $jetzt, bool $primaer): array {
        $zeilen = [];
        foreach ($buendel as $einzelbuendel) {
            $einzelne = array_map(
                static fn (array $e): array => self::zeile($e['lernendeid'], $e['faelligkeit'], $jetzt, $primaer),
                $einzelbuendel['eintraege']
            );
            if (count($einzelne) === 1) {
                $zeilen[] = ['gebuendelt' => false, 'zeile' => $einzelne[0]];
                continue;
            }
            $anzahlpersonen = count(array_unique(array_column($einzelbuendel['eintraege'], 'lernendeid')));
            $zeilen[] = [
                'gebuendelt' => true,
                'buendel' => [
                    'id' => \html_writer::random_id('block-berufsbildung-buendel'),
                    'text' => $einzelbuendel['bezeichnung'],
                    'personen' => get_string('buendel_personen', 'block_berufsbildung', $anzahlpersonen),
                    'wann' => self::wann($einzelbuendel['datum'], $jetzt),
                    'bilder' => implode('', array_column(array_slice($einzelne, 0, 3), 'bild')),
                    'anzeigen' => get_string('buendel_anzeigen', 'block_berufsbildung', count($einzelne)),
                    'primaer' => $primaer,
                    'zeilen' => $einzelne,
                ],
            ];
        }

        return $zeilen;
    }

    /**
     * Eine Zeile der Aufgabenliste.
     *
     * @param int $lernendeid
     * @param faelligkeit $faelligkeit
     * @param int $jetzt
     * @param bool $primaer
     * @return array
     */
    private static function zeile(int $lernendeid, faelligkeit $faelligkeit, int $jetzt, bool $primaer): array {
        global $OUTPUT;

        $person = \core_user::get_user($lernendeid);

        return [
            'bild' => $person !== false ? $OUTPUT->user_picture($person, ['size' => 35, 'link' => false, 'alttext' => false]) : '',
            'name' => $person !== false ? fullname($person) : '',
            'text' => $faelligkeit->bezeichnung,
            'wann' => self::wann($faelligkeit->datum, $jetzt),
            'url' => $faelligkeit->url,
            'aktion' => self::aktion($faelligkeit),
            'primaer' => $primaer,
        ];
    }

    /**
     * Beschriftung der Schaltflaeche: was die Quelle vorgibt, sonst "Öffnen".
     *
     * @param faelligkeit $faelligkeit
     * @return string
     */
    private static function aktion(faelligkeit $faelligkeit): string {
        return $faelligkeit->aktion ?? get_string('oeffnen', 'block_berufsbildung');
    }

    /**
     * Frist als kurzer Text: "heute", "morgen", "in 5 Tagen", "seit 3 Tagen
     * überfällig", mit Datum.
     *
     * @param int $datum
     * @param int $jetzt
     * @return string
     */
    public static function wann(int $datum, int $jetzt): string {
        $tage = (int) round((usergetmidnight($datum) - usergetmidnight($jetzt)) / DAYSECS);
        $a = (object) ['tage' => abs($tage), 'datum' => self::datum($datum)];
        if ($tage < 0) {
            return get_string($tage === -1 ? 'wann_seit_gestern' : 'wann_seit_tagen', 'block_berufsbildung', $a);
        }

        return get_string(match ($tage) {
            0 => 'wann_heute',
            1 => 'wann_morgen',
            default => 'wann_in_tagen',
        }, 'block_berufsbildung', $a);
    }

    /**
     * Datum kurz mit Wochentag, z.B. "Sa, 19.12.".
     *
     * @param int $zeitpunkt
     * @return string
     */
    private static function datum(int $zeitpunkt): string {
        return userdate($zeitpunkt, get_string('strftimedatum', 'block_berufsbildung'));
    }
}
