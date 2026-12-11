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
     * @return faelligkeit
     */
    private function faelligkeit(string $text, int $datum, ?string $aufgabe): faelligkeit {
        return new faelligkeit('test', $text, $datum, 'https://example.org/' . rawurlencode($text), null, true, $aufgabe);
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
        $this->assertContains(get_string('einsatz_endet', 'block_berufsbildung', 'Steuerungsbau'), $texte);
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
        $this->assertSame(['Bericht'], array_map(static fn ($e) => $e['faelligkeit']->bezeichnung, $sicht['ueberfaellig']));
        $this->assertSame(['Gespraech'], array_map(static fn ($e) => $e['faelligkeit']->bezeichnung, $sicht['woche']));
        $this->assertSame(1, $sicht['spaeter']);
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
}
