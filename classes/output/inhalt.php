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
use local_berufsbildung\dashboard\aufgabe;
use local_berufsbildung\nachweis\faelligkeit;
use local_berufsbildung\output\semester_stepper;
use moodle_url;

/**
 * Teile je nach Rolle, in dieser Reihenfolge: "Meine Lernenden" fuer
 * Berufsbildner/innen, die Teile aufsetzender Plugins (etwa "Meine
 * Abteilung" fuer Fachvorgesetzte), "Meine Lehre" fuer Lernende. Zuerst,
 * was man fuer andere erledigen muss.
 *
 * Mit einem Teil traegt der Block dessen Titel, mit mehreren "Berufsbildung"
 * und jeder Teil eine eigene Ueberschrift.
 */
class inhalt {
    /** Hoechstens so viele Zeilen je Gruppe bei Berufsbildner/innen. */
    const MAX_ZEILEN = 8;

    /** So viele spaetere Aufgaben (Buendel) stehen unter "Als Nächstes". */
    const MAX_NAECHSTE = 2;

    /**
     * Titel und HTML des Blocks. Das HTML ist leer, wenn es fuer diese
     * Person nichts gibt - dann blendet Moodle den Block ausserhalb des
     * Bearbeitungsmodus aus; der Titel ist dann null.
     *
     * @param int $userid
     * @param dashboard_daten|null $daten
     * @param int|null $jetzt
     * @return array ['titel' => string|null, 'html' => string]
     */
    public static function erstellen(int $userid, ?dashboard_daten $daten = null, ?int $jetzt = null): array {
        global $OUTPUT;

        $daten ??= new dashboard_daten();
        $jetzt ??= time();

        // Je Teil: Titel, Template und Kontext.
        $teile = [];
        $berufsbildner = $daten->fuer_berufsbildner($userid, $jetzt);
        if ($berufsbildner !== null) {
            $teile[] = [
                get_string('titel_berufsbildner', 'block_berufsbildung'),
                'block_berufsbildung/aufgaben',
                self::aufgaben_kontext(
                    $berufsbildner,
                    $jetzt,
                    $berufsbildner['anzahllernende'] === 1
                        ? get_string('lernende_eine', 'block_berufsbildung')
                        : get_string('lernende_anzahl', 'block_berufsbildung', $berufsbildner['anzahllernende']),
                    [],
                    (new moodle_url('/local/berufsbildung/meine_lernenden.php'))->out(false),
                    get_string('zu_meine_lernenden', 'block_berufsbildung')
                ),
            ];
        }
        foreach ($daten->fuer_teile($userid, $jetzt) as $eingeteilt) {
            $teil = $eingeteilt['teil'];
            $teile[] = [
                $teil->titel,
                'block_berufsbildung/aufgaben',
                self::aufgaben_kontext(
                    $eingeteilt,
                    $jetzt,
                    '',
                    $teil->listen,
                    $teil->link !== null ? $teil->link->out(false) : '',
                    $teil->linktext
                ),
            ];
        }
        $lernende = $daten->fuer_lernende($userid, $jetzt);
        if ($lernende !== null) {
            $teile[] = [
                get_string('titel_lernende', 'block_berufsbildung'),
                'block_berufsbildung/lernende',
                self::lernende_kontext($lernende, $jetzt),
            ];
        }

        if (empty($teile)) {
            return ['titel' => null, 'html' => ''];
        }
        $mehrere = count($teile) > 1;
        $html = '';
        foreach ($teile as $nr => [$titel, $template, $kontext]) {
            $html .= $OUTPUT->render_from_template($template, $kontext + [
                'ueberschrift' => $mehrere ? $titel : '',
                'abstand' => $nr > 0,
            ]);
        }

        return [
            'titel' => $mehrere ? get_string('pluginname', 'block_berufsbildung') : $teile[0][0],
            'html' => $html,
        ];
    }

    /**
     * Nur das HTML, siehe erstellen().
     *
     * @param int $userid
     * @param dashboard_daten|null $daten
     * @param int|null $jetzt
     * @return string
     */
    public static function render(int $userid, ?dashboard_daten $daten = null, ?int $jetzt = null): string {
        return self::erstellen($userid, $daten, $jetzt)['html'];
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
            'hasueberfaellig' => !empty($daten['ueberfaellig']),
            'anzahlueberfaellig' => count($daten['ueberfaellig']),
            'ueberfaellig' => [],
            'hasnaechster' => $naechster !== null,
            'naechster' => null,
            'nichtsfaellig' => empty($daten['ueberfaellig']) && $naechster === null,
            'haseinsatz' => $daten['einsatz'] !== null,
            'einsatz' => null,
            'hasdemnaechst' => !empty($daten['demnaechst']),
            'demnaechst' => [],
            'meinelehreurl' => (new moodle_url('/local/berufsbildung/meine_lehre.php'))->out(false),
        ];

        foreach ($daten['ueberfaellig'] as $nr => $faelligkeit) {
            $kontext['ueberfaellig'][] = [
                'erster' => $nr === 0,
                'text' => $faelligkeit->eigene_bezeichnung,
                'wann' => self::wann($faelligkeit->datum, $jetzt),
                'url' => $faelligkeit->url,
                'aktion' => self::aktion($faelligkeit),
            ];
        }
        if ($naechster !== null) {
            $kontext['naechster'] = [
                'text' => $naechster->eigene_bezeichnung,
                'wann' => self::wann($naechster->datum, $jetzt),
                'url' => $naechster->url,
                'aktion' => self::aktion($naechster),
            ];
        }

        if ($daten['einsatz'] !== null) {
            $einsatz = $daten['einsatz'];
            $dauer = max(1, $einsatz['bis'] - $einsatz['von']);
            $vorbei = min(100, max(0, (int) round(100 * ($jetzt - $einsatz['von']) / $dauer)));
            $wochen = (int) ceil(max(0, $einsatz['bis'] - $jetzt) / WEEKSECS);
            $bis = get_string('einsatz_bis', 'block_berufsbildung', self::datum($einsatz['bis']));
            if ($einsatz['folge'] !== null) {
                // Schliesst der naechste direkt an, genuegt sein Name; sonst mit Datum.
                $anschliessend = usergetmidnight($einsatz['folge']['von']) <= usergetmidnight($einsatz['bis']) + DAYSECS;
                $bis .= ' · ' . ($anschliessend
                    ? get_string('einsatz_danach', 'block_berufsbildung', $einsatz['folge']['name'])
                    : get_string('einsatz_danach_ab', 'block_berufsbildung', (object) [
                        'name' => $einsatz['folge']['name'],
                        'datum' => self::datum($einsatz['folge']['von']),
                    ]));
            }
            $kontext['einsatz'] = [
                'name' => $einsatz['name'],
                'bis' => $bis,
                'rest' => $wochen === 1
                    ? get_string('einsatz_rest_woche', 'block_berufsbildung')
                    : get_string('einsatz_rest_wochen', 'block_berufsbildung', $wochen),
                'prozent' => $vorbei,
            ];
        }

        foreach ($daten['demnaechst'] as $eintrag) {
            $kontext['demnaechst'][] = [
                'datum' => self::datum($eintrag['datum']),
                'text' => $eintrag['text'],
                'hasurl' => $eintrag['url'] !== null,
                'url' => $eintrag['url'] ?? '',
            ];
        }

        return $kontext;
    }

    /**
     * Template-Daten fuer eine Aufgabenliste: Berufsbildner/innen oder der
     * Teil eines Plugins.
     *
     * @param array $daten Einteilung aus dashboard_daten::einteilen()
     * @param int $jetzt
     * @param string $zusatz Angabe in der Fusszeile, z.B. "12 Lernende", leer ohne
     * @param array $listen Aus teil::$listen
     * @param string $link
     * @param string $linktext
     * @return array
     */
    public static function aufgaben_kontext(
        array $daten,
        int $jetzt,
        string $zusatz = '',
        array $listen = [],
        string $link = '',
        string $linktext = ''
    ): array {
        $gruppen = [];
        $weitere = 0;
        $grenzen = [
            'ueberfaellig' => self::MAX_ZEILEN,
            'woche' => self::MAX_ZEILEN,
            'offen' => self::MAX_ZEILEN,
            'spaeter' => self::MAX_NAECHSTE,
        ];
        foreach ($grenzen as $gruppe => $hoechstens) {
            $gruppen[$gruppe] = array_slice($daten[$gruppe], 0, $hoechstens);
            $weitere += self::anzahl_aufgaben(array_slice($daten[$gruppe], $hoechstens));
        }

        return [
            'anzahlueberfaellig' => $daten['anzahlueberfaellig'],
            'hasueberfaellig' => !empty($gruppen['ueberfaellig']),
            'ueberfaellig' => self::zeilen($gruppen['ueberfaellig'], $jetzt, true),
            'anzahlwoche' => $daten['anzahlwoche'],
            'haswoche' => !empty($gruppen['woche']),
            'woche' => self::zeilen($gruppen['woche'], $jetzt, false),
            'anzahloffen' => $daten['anzahloffen'],
            'hasoffen' => !empty($gruppen['offen']),
            'offen' => self::zeilen($gruppen['offen'], $jetzt, false),
            'hasnaechste' => !empty($gruppen['spaeter']),
            'naechste' => self::zeilen($gruppen['spaeter'], $jetzt, false),
            'haszusatz' => $zusatz !== '',
            'zusatz' => $zusatz,
            'allesruhig' => empty($gruppen['ueberfaellig']) && empty($gruppen['woche']) && empty($gruppen['offen']),
            'haslisten' => !empty($listen),
            'listen' => self::listen($listen),
            'hasweitere' => $weitere > 0,
            'weitere' => $weitere === 1
                ? get_string('weitere_eine', 'block_berufsbildung')
                : get_string('weitere_anzahl', 'block_berufsbildung', $weitere),
            'haslink' => $link !== '',
            'link' => $link,
            'linktext' => $linktext,
        ];
    }

    /**
     * Die Listen eines Teils mit Profilbild und Name.
     *
     * @param array $listen Aus teil::$listen
     * @return array
     */
    private static function listen(array $listen): array {
        $ergebnis = [];
        foreach ($listen as $liste) {
            $eintraege = [];
            foreach ($liste['eintraege'] as $eintrag) {
                $eintraege[] = self::person((int) $eintrag['lernendeid']) + ['text' => (string) $eintrag['text']];
            }
            $ergebnis[] = ['titel' => (string) $liste['titel'], 'eintraege' => $eintraege];
        }

        return $ergebnis;
    }

    /**
     * Wie viele Aufgaben in diesen Buendeln stecken.
     *
     * @param array $buendel
     * @return int
     */
    private static function anzahl_aufgaben(array $buendel): int {
        return array_sum(array_map(static fn (array $b): int => count($b['aufgaben']), $buendel));
    }

    /**
     * Die Zeilen einer Gruppe: ein Buendel mit einer Aufgabe als einfache
     * Zeile, sonst als Sammelzeile, die die einzelnen Aufgaben aufklappt.
     *
     * @param array $buendel Aus dashboard_daten::einteilen()
     * @param int $jetzt
     * @param bool $primaer Schaltflaeche gefuellt (ueberfaellig) statt umrandet
     * @return array
     */
    private static function zeilen(array $buendel, int $jetzt, bool $primaer): array {
        $zeilen = [];
        foreach ($buendel as $einzelbuendel) {
            $einzelne = array_map(
                static fn (aufgabe $a): array => self::zeile($a, $jetzt, $primaer),
                $einzelbuendel['aufgaben']
            );
            if (count($einzelne) === 1) {
                $zeilen[] = ['gebuendelt' => false, 'zeile' => $einzelne[0]];
                continue;
            }
            $anzahlpersonen = count(array_unique(array_map(
                static fn (aufgabe $a): int => $a->lernendeid,
                $einzelbuendel['aufgaben']
            )));
            $zeilen[] = [
                'gebuendelt' => true,
                'buendel' => [
                    'id' => \html_writer::random_id('block-berufsbildung-buendel'),
                    'text' => $einzelbuendel['bezeichnung'],
                    'personen' => get_string('buendel_personen', 'block_berufsbildung', $anzahlpersonen),
                    'wann' => $einzelbuendel['frist'] !== null
                        ? self::wann($einzelbuendel['frist'], $jetzt)
                        : ($einzelbuendel['aufgaben'][0]->hinweis ?? ''),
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
     * @param aufgabe $aufgabe
     * @param int $jetzt
     * @param bool $primaer
     * @return array
     */
    private static function zeile(aufgabe $aufgabe, int $jetzt, bool $primaer): array {
        return self::person($aufgabe->lernendeid) + [
            'text' => $aufgabe->bezeichnung,
            'wann' => $aufgabe->frist !== null ? self::wann($aufgabe->frist, $jetzt) : ($aufgabe->hinweis ?? ''),
            'url' => $aufgabe->url,
            'aktion' => $aufgabe->aktion,
            'primaer' => $primaer,
        ];
    }

    /**
     * Profilbild und Name einer Person.
     *
     * @param int $userid
     * @return array bild, name
     */
    private static function person(int $userid): array {
        global $OUTPUT;

        $person = \core_user::get_user($userid);

        return [
            'bild' => $person !== false ? $OUTPUT->user_picture($person, ['size' => 35, 'link' => false, 'alttext' => false]) : '',
            'name' => $person !== false ? fullname($person) : '',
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
        // Ohne fixday: Moodle striche sonst die Null nur beim Tag ("3.01.").
        return userdate($zeitpunkt, get_string('strftimedatum', 'block_berufsbildung'), 99, false);
    }
}
