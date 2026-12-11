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
 * Tests fuer die Daten und die Ausgabe des Blocks.
 *
 * @package    block_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace block_berufsbildung;

use advanced_testcase;
use block_berufsbildung\local\dashboard_daten;
use block_berufsbildung\output\inhalt;
use local_berufsbildung\dashboard\aufgabe;
use local_berufsbildung\dashboard\teil;
use local_berufsbildung\nachweis\collector;
use local_berufsbildung\nachweis\faelligkeit;
use local_berufsbildung\nachweis\provider;
use local_berufsbildung\nachweis\quelle_mit_faelligkeiten;

#[\PHPUnit\Framework\Attributes\CoversClass(\block_berufsbildung\local\dashboard_daten::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_berufsbildung\output\inhalt::class)]
/**
 * Lernende sehen ihren naechsten Schritt, Berufsbildner/innen ihre Aufgaben.
 *
 * @covers \block_berufsbildung\local\dashboard_daten
 * @covers \block_berufsbildung\output\inhalt
 */
final class dashboard_daten_test extends advanced_testcase {
    /**
     * Ein Collector mit einer einzigen Quelle, die fuer jede Person die
     * uebergebenen Faelligkeiten liefert.
     *
     * @param array $jeperson Faelligkeiten (faelligkeit[]) je Personen-ID
     * @return collector
     */
    private function collector(array $jeperson): collector {
        $quelle = new class ($jeperson) implements provider, quelle_mit_faelligkeiten {
            /** @var array Faelligkeiten je Person. */
            private array $jeperson;

            /**
             * Merkt sich die Faelligkeiten.
             *
             * @param array $jeperson
             */
            public function __construct(array $jeperson) {
                $this->jeperson = $jeperson;
            }

            /**
             * Keine Nachweise.
             *
             * @param int $lernendeid
             * @param int $von
             * @param int $bis
             * @return array
             */
            public function get_nachweise(int $lernendeid, int $von, int $bis): array {
                return [];
            }

            /**
             * Name der Quelle.
             *
             * @return string
             */
            public function get_quelle_name(): string {
                return 'Test';
            }

            /**
             * Schluessel der Quelle.
             *
             * @return string
             */
            public function get_quelle_key(): string {
                return 'test';
            }

            /**
             * Die Faelligkeiten der Person.
             *
             * @param int $lernendeid
             * @return faelligkeit[]
             */
            public function get_faelligkeiten(int $lernendeid): array {
                return $this->jeperson[$lernendeid] ?? [];
            }
        };

        return new collector([$quelle]);
    }

    /**
     * Eine Faelligkeit der Testquelle.
     *
     * @param string $text
     * @param int $datum
     * @param string|null $aufgabe
     * @param string|null $aktion
     * @return faelligkeit
     */
    private function faelligkeit(string $text, int $datum, ?string $aufgabe, ?string $aktion = null): faelligkeit {
        return new faelligkeit(
            'test',
            $text,
            $datum,
            'https://example.org/' . rawurlencode($text),
            null,
            true,
            $aufgabe,
            aktion: $aktion
        );
    }

    /**
     * Eine Berufsbildnerin mit so vielen zugeordneten Lernenden.
     *
     * @param int $anzahl
     * @return array [berufsbildnerin, lernende[]]
     */
    private function berufsbildnerin_mit(int $anzahl): array {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung');
        $berufsbildnerin = $this->getDataGenerator()->create_user();
        $lernende = [];
        for ($i = 0; $i < $anzahl; $i++) {
            $lernende[$i] = $this->lernende();
            $generator->create_zuordnung([
                'berufsbildnerid' => $berufsbildnerin->id,
                'lernendeid' => $lernende[$i]->id,
            ]);
        }

        return [$berufsbildnerin, $lernende];
    }

    /**
     * Eine lernende Person im laufenden ersten Semester.
     *
     * @return \stdClass
     */
    private function lernende(): \stdClass {
        $start = strtotime('first day of -2 months midnight');
        set_config('startmonat', (int) date('n', $start), 'local_berufsbildung');

        return $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_lernende([
            'jahrgang' => date('Y', $start),
        ]);
    }

    public function test_ohne_lehre_und_ohne_zuordnung_bleibt_der_block_leer(): void {
        $this->resetAfterTest();
        $person = $this->getDataGenerator()->create_user();
        $daten = new dashboard_daten($this->collector([]));

        $this->assertNull($daten->fuer_lernende((int) $person->id));
        $this->assertNull($daten->fuer_berufsbildner((int) $person->id));
        $this->assertSame('', inhalt::render((int) $person->id, $daten));
    }

    public function test_lernende_sehen_ihren_naechsten_schritt_und_den_einsatz(): void {
        $this->resetAfterTest();
        $jetzt = time();
        $lernende = $this->lernende();
        $id = (int) $lernende->id;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung');
        $block = $generator->create_block(['nummer' => 'S1', 'name' => 'Steuerungsbau', 'ist_betrieb' => true]);
        $generator->create_einsatz([
            'userid' => $id,
            'blockid' => (int) $block->get('id'),
            'von' => $jetzt - 35 * DAYSECS,
            'bis' => $jetzt + 28 * DAYSECS,
        ]);
        $daten = new dashboard_daten($this->collector([$id => [
            $this->faelligkeit('Eintrag', $jetzt + 8 * DAYSECS, faelligkeit::AUFGABE_LERNENDE),
            $this->faelligkeit('Visum', $jetzt + 2 * DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE),
            $this->faelligkeit('Rueckmeldung', $jetzt + 20 * DAYSECS, faelligkeit::AUFGABE_LERNENDE),
        ]]));

        $sicht = $daten->fuer_lernende($id, $jetzt);

        $this->assertSame(1, $sicht['stand']->semester);
        $this->assertSame('Eintrag', $sicht['naechster']->eigene_bezeichnung);
        $this->assertSame('Steuerungsbau', $sicht['einsatz']['name']);
        $texte = array_column($sicht['demnaechst'], 'text');
        $this->assertContains('Rueckmeldung', $texte);
        $this->assertNotContains('Visum', $texte);
        // Das Ende des Einsatzes steht im Einsatzkasten, nicht unter "Demnaechst".
        $this->assertSame(['Rueckmeldung'], $texte);
        $this->assertNull($sicht['einsatz']['folge']);
        $this->assertNull($daten->fuer_berufsbildner($id, $jetzt));

        $html = inhalt::render($id, $daten, $jetzt);
        $this->assertStringContainsString('Eintrag', $html);
        $this->assertStringContainsString('Steuerungsbau', $html);
    }

    public function test_berufsbildner_sehen_ihre_aufgaben_nach_dringlichkeit(): void {
        $this->resetAfterTest();
        $jetzt = time();
        $lernende = $this->lernende();
        $berufsbildner = $this->getDataGenerator()->create_user(['firstname' => 'Sandra', 'lastname' => 'Muster']);
        $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_zuordnung([
            'berufsbildnerid' => $berufsbildner->id,
            'lernendeid' => $lernende->id,
        ]);
        $daten = new dashboard_daten($this->collector([(int) $lernende->id => [
            $this->faelligkeit('Bericht', $jetzt - 3 * DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE),
            $this->faelligkeit('Gespraech', $jetzt + 3 * DAYSECS, null),
            $this->faelligkeit('Spaeter', $jetzt + 20 * DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE),
            $this->faelligkeit('Eigene Rueckmeldung', $jetzt + DAYSECS, faelligkeit::AUFGABE_LERNENDE),
        ]]));

        $sicht = $daten->fuer_berufsbildner((int) $berufsbildner->id, $jetzt);

        $this->assertSame(1, $sicht['anzahllernende']);
        $this->assertSame(['Bericht'], array_column($sicht['ueberfaellig'], 'bezeichnung'));
        $this->assertSame(['Gespraech'], array_column($sicht['woche'], 'bezeichnung'));
        $this->assertSame(1, $sicht['anzahlueberfaellig']);
        $this->assertSame(1, $sicht['anzahlspaeter']);
        $this->assertSame(['Spaeter'], array_column($sicht['spaeter'], 'bezeichnung'));
        $this->assertNull($daten->fuer_lernende((int) $berufsbildner->id, $jetzt));

        $html = inhalt::render((int) $berufsbildner->id, $daten, $jetzt);
        $this->assertStringContainsString('Bericht', $html);
        $this->assertStringContainsString(fullname($lernende), $html);
        $this->assertStringNotContainsString('Eigene Rueckmeldung', $html);
    }

    public function test_wann_nennt_tage_und_datum(): void {
        $this->resetAfterTest();
        $jetzt = mktime(10, 0, 0, 12, 11, 2026);

        $this->assertStringStartsWith('today', inhalt::wann($jetzt + HOURSECS, $jetzt));
        $this->assertStringStartsWith('tomorrow', inhalt::wann($jetzt + DAYSECS, $jetzt));
        $this->assertStringStartsWith('in 8 days', inhalt::wann($jetzt + 8 * DAYSECS, $jetzt));
        $this->assertStringStartsWith('overdue since yesterday', inhalt::wann($jetzt - DAYSECS, $jetzt));
        $this->assertStringStartsWith('overdue for 11 days', inhalt::wann($jetzt - 11 * DAYSECS, $jetzt));
    }

    public function test_gleiche_aufgaben_mit_derselben_frist_kommen_gebuendelt(): void {
        $this->resetAfterTest();
        $jetzt = time();
        [$berufsbildnerin, $lernende] = $this->berufsbildnerin_mit(4);
        $frist = $jetzt + 3 * DAYSECS;
        $jeperson = [];
        foreach ($lernende as $i => $person) {
            // Drei Berichte am selben Tag, aus verschiedenen Semestern; einer
            // einen Tag spaeter bleibt eine eigene Zeile.
            $jeperson[(int) $person->id] = [$this->faelligkeit(
                'Bericht Semester ' . ($i + 1),
                $i < 3 ? $frist : $frist + DAYSECS,
                faelligkeit::AUFGABE_ZUSTAENDIGE,
                'Erfassen'
            )];
        }
        $daten = new dashboard_daten($this->collector($jeperson));

        $sicht = $daten->fuer_berufsbildner((int) $berufsbildnerin->id, $jetzt);

        $this->assertSame(4, $sicht['anzahlwoche']);
        $this->assertCount(2, $sicht['woche']);
        $this->assertSame('Test', $sicht['woche'][0]['bezeichnung']);
        $this->assertCount(3, $sicht['woche'][0]['aufgaben']);
        $this->assertSame('Bericht Semester 4', $sicht['woche'][1]['bezeichnung']);

        $kontext = inhalt::aufgaben_kontext($sicht, $jetzt);
        $this->assertTrue($kontext['woche'][0]['gebuendelt']);
        $this->assertSame(get_string('buendel_personen', 'block_berufsbildung', 3), $kontext['woche'][0]['buendel']['personen']);
        $this->assertCount(3, $kontext['woche'][0]['buendel']['zeilen']);
        $this->assertSame('Erfassen', $kontext['woche'][0]['buendel']['zeilen'][0]['aktion']);
        $this->assertFalse($kontext['woche'][1]['gebuendelt']);

        $html = inhalt::render((int) $berufsbildnerin->id, $daten, $jetzt);
        $this->assertStringContainsString(get_string('buendel_anzeigen', 'block_berufsbildung', 3), $html);
        $this->assertStringContainsString(fullname($lernende[0]), $html);
    }

    public function test_schaltflaeche_nennt_die_aktion_der_quelle(): void {
        $this->resetAfterTest();
        $jetzt = time();
        [$berufsbildnerin, $lernende] = $this->berufsbildnerin_mit(1);
        $daten = new dashboard_daten($this->collector([(int) $lernende[0]->id => [
            $this->faelligkeit('Visum', $jetzt + DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE, 'Visieren'),
            $this->faelligkeit('Gespraech', $jetzt + 2 * DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE),
        ]]));

        $kontext = inhalt::aufgaben_kontext($daten->fuer_berufsbildner((int) $berufsbildnerin->id, $jetzt), $jetzt);

        $this->assertSame('Visieren', $kontext['woche'][0]['zeile']['aktion']);
        $this->assertSame(get_string('oeffnen', 'block_berufsbildung'), $kontext['woche'][1]['zeile']['aktion']);
    }

    public function test_zwischenspeicher_bis_eine_quelle_etwas_aendert(): void {
        $this->resetAfterTest();
        $jetzt = time();
        [$berufsbildnerin, $lernende] = $this->berufsbildnerin_mit(1);
        $id = (int) $lernende[0]->id;
        $vorher = new dashboard_daten($this->collector([$id => [
            $this->faelligkeit('Alt', $jetzt + DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE),
        ]]));
        $nachher = new dashboard_daten($this->collector([$id => [
            $this->faelligkeit('Neu', $jetzt + DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE),
        ]]));

        $vorher->fuer_berufsbildner((int) $berufsbildnerin->id, $jetzt);
        $sicht = $nachher->fuer_berufsbildner((int) $berufsbildnerin->id, $jetzt);
        $this->assertSame(['Alt'], array_column($sicht['woche'], 'bezeichnung'));

        \local_berufsbildung\api::termine_nachfuehren($id);

        $sicht = $nachher->fuer_berufsbildner((int) $berufsbildnerin->id, $jetzt);
        $this->assertSame(['Neu'], array_column($sicht['woche'], 'bezeichnung'));
    }

    /**
     * Ein Teil wie der des Bildungsberichts fuer Fachvorgesetzte.
     *
     * @param int $lernendeid
     * @param int $jetzt
     * @return teil
     */
    private function abteilung(int $lernendeid, int $jetzt): teil {
        return new teil(
            'test_abteilung',
            'Meine Abteilung',
            [
                new aufgabe($lernendeid, 'Arbeitsplatzbericht Montage', 'https://example.org/a', 'Ausfüllen', $jetzt - 2 * DAYSECS),
                new aufgabe(
                    $lernendeid,
                    'Arbeitsplatzbericht Lager',
                    'https://example.org/b',
                    'Gespräch bestätigen',
                    null,
                    'abgeschlossen am Mo, 07.12.'
                ),
            ],
            [['titel' => 'Jetzt in der Abteilung', 'eintraege' => [['lernendeid' => $lernendeid, 'text' => 'Montage · bis Fr']]]],
            new \moodle_url('/local/bildungsbericht/apb.php'),
            'Zu meinen Arbeitsplatzberichten'
        );
    }

    public function test_nur_fachvorgesetzt_heisst_der_block_wie_der_teil(): void {
        $this->resetAfterTest();
        $jetzt = time();
        $fv = $this->getDataGenerator()->create_user();
        $lernende = $this->lernende();
        $daten = new dashboard_daten(
            $this->collector([]),
            fn (int $userid): array => [$this->abteilung((int) $lernende->id, $jetzt)]
        );

        $ergebnis = inhalt::erstellen((int) $fv->id, $daten, $jetzt);

        $this->assertSame('Meine Abteilung', $ergebnis['titel']);
        $this->assertStringContainsString('Ausfüllen', $ergebnis['html']);
        $this->assertStringContainsString('Gespräch bestätigen', $ergebnis['html']);
        $this->assertStringContainsString('abgeschlossen am Mo, 07.12.', $ergebnis['html']);
        $this->assertStringContainsString('Jetzt in der Abteilung', $ergebnis['html']);
        $this->assertStringContainsString(get_string('offen', 'block_berufsbildung') . ' · 1', $ergebnis['html']);
        // Ein Teil allein: keine eigene Ueberschrift.
        $this->assertStringNotContainsString('<h4', $ergebnis['html']);

        $teil = $daten->fuer_teile((int) $fv->id, $jetzt)[0];
        $this->assertSame(1, $teil['anzahlueberfaellig']);
        $this->assertSame(1, $teil['anzahloffen']);
    }

    public function test_mehrere_rollen_mit_ueberschriften_in_fester_reihenfolge(): void {
        $this->resetAfterTest();
        $jetzt = time();
        [$berufsbildnerin, $lernende] = $this->berufsbildnerin_mit(1);
        $daten = new dashboard_daten(
            $this->collector([]),
            fn (int $userid): array => [$this->abteilung((int) $lernende[0]->id, $jetzt)]
        );

        $ergebnis = inhalt::erstellen((int) $berufsbildnerin->id, $daten, $jetzt);

        $this->assertSame(get_string('pluginname', 'block_berufsbildung'), $ergebnis['titel']);
        $html = $ergebnis['html'];
        $lernendenpos = strpos($html, '<h4 class="h5 mb-2">' . get_string('titel_berufsbildner', 'block_berufsbildung') . '</h4>');
        $abteilungpos = strpos($html, '<h4 class="h5 mb-2">Meine Abteilung</h4>');
        $this->assertNotFalse($lernendenpos);
        $this->assertNotFalse($abteilungpos);
        $this->assertLessThan($abteilungpos, $lernendenpos);
    }

    public function test_ruhige_woche_zeigt_die_naechsten_zwei_aufgaben(): void {
        $this->resetAfterTest();
        $jetzt = time();
        [$berufsbildnerin, $lernende] = $this->berufsbildnerin_mit(3);
        $jeperson = [];
        foreach ($lernende as $i => $person) {
            $jeperson[(int) $person->id] = [
                $this->faelligkeit('Spaeter ' . $i, $jetzt + (12 + 7 * $i) * DAYSECS, faelligkeit::AUFGABE_ZUSTAENDIGE, 'Erfassen'),
            ];
        }
        $daten = new dashboard_daten($this->collector($jeperson), fn (int $userid): array => []);

        $kontext = inhalt::aufgaben_kontext($daten->fuer_berufsbildner((int) $berufsbildnerin->id, $jetzt), $jetzt, '3 Lernende');

        $this->assertTrue($kontext['allesruhig']);
        $this->assertSame(['Spaeter 0', 'Spaeter 1'], array_map(static fn ($z) => $z['zeile']['text'], $kontext['naechste']));
        // Die dritte zaehlt als weitere, die Zahl der Lernenden steht in der Fusszeile.
        $this->assertSame(get_string('weitere_eine', 'block_berufsbildung'), $kontext['weitere']);
        $html = inhalt::render((int) $berufsbildnerin->id, $daten, $jetzt);
        $this->assertStringContainsString(get_string('alles_ruhig', 'block_berufsbildung'), $html);
        $this->assertStringContainsString(get_string('als_naechstes', 'block_berufsbildung'), $html);
        $this->assertStringNotContainsString('Spaeter 2', $html);
    }

    public function test_ueberfaelliges_steht_oben_und_nicht_unter_demnaechst(): void {
        $this->resetAfterTest();
        $jetzt = time();
        $lernende = $this->lernende();
        $id = (int) $lernende->id;
        $daten = new dashboard_daten($this->collector([$id => [
            $this->faelligkeit('Alt', $jetzt - 20 * DAYSECS, faelligkeit::AUFGABE_LERNENDE, 'Abschliessen'),
            $this->faelligkeit('Auch alt', $jetzt - 5 * DAYSECS, faelligkeit::AUFGABE_LERNENDE),
            $this->faelligkeit('Kommt', $jetzt + 5 * DAYSECS, faelligkeit::AUFGABE_LERNENDE),
        ]]), fn (int $userid): array => []);

        $sicht = $daten->fuer_lernende($id, $jetzt);

        $this->assertSame(['Alt', 'Auch alt'], array_map(static fn ($f) => $f->eigene_bezeichnung, $sicht['ueberfaellig']));
        $this->assertNull($sicht['naechster']);
        $this->assertSame(['Kommt'], array_column($sicht['demnaechst'], 'text'));

        $kontext = inhalt::lernende_kontext($sicht, $jetzt);
        $this->assertSame(2, $kontext['anzahlueberfaellig']);
        $this->assertSame('Abschliessen', $kontext['ueberfaellig'][0]['aktion']);
        $this->assertFalse($kontext['nichtsfaellig']);
    }

    public function test_datum_mit_fuehrender_null(): void {
        $this->resetAfterTest();
        $this->setTimezone('Europe/Zurich');
        $jetzt = make_timestamp(2026, 12, 11, 10);

        $this->assertStringEndsWith('03/01', inhalt::wann(make_timestamp(2027, 1, 3, 10), $jetzt));
    }

    public function test_der_naechste_einsatz_steht_im_einsatzkasten(): void {
        $this->resetAfterTest();
        $this->setTimezone('Europe/Zurich');
        $jetzt = time();
        $lernende = $this->lernende();
        $id = (int) $lernende->id;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung');
        $steuerung = $generator->create_block(['nummer' => 'S1', 'name' => 'Steuerungsbau', 'ist_betrieb' => true]);
        $ferien = $generator->create_block(['nummer' => 'F1', 'name' => 'Betriebsferien', 'ist_betrieb' => true]);
        $ende = usergetmidnight($jetzt + 9 * DAYSECS) + DAYSECS - 1;
        $generator->create_einsatz([
            'userid' => $id,
            'blockid' => (int) $steuerung->get('id'),
            'von' => $jetzt - 30 * DAYSECS,
            'bis' => $ende,
        ]);
        $generator->create_einsatz([
            'userid' => $id,
            'blockid' => (int) $ferien->get('id'),
            'von' => $ende + 1,
            'bis' => $ende + 14 * DAYSECS,
        ]);
        $daten = new dashboard_daten($this->collector([]), fn (int $userid): array => []);

        $sicht = $daten->fuer_lernende($id, $jetzt);

        $this->assertSame('Betriebsferien', $sicht['einsatz']['folge']['name']);
        $this->assertSame([], $sicht['demnaechst']);
        $kontext = inhalt::lernende_kontext($sicht, $jetzt);
        $this->assertStringEndsWith(
            get_string('einsatz_danach', 'block_berufsbildung', 'Betriebsferien'),
            $kontext['einsatz']['bis']
        );
    }
}
