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
 * Tests fuer die Hilfeabschnitte.
 *
 * @package    block_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace block_berufsbildung;

use advanced_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(\block_berufsbildung\hilfe::class)]
/**
 * Wer welche Abschnitte sieht, und dass sie rendern.
 *
 * @covers \block_berufsbildung\hilfe
 */
final class hilfe_test extends advanced_testcase {
    public function test_ohne_lehre_und_zuordnung_keine_abschnitte(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertSame([], hilfe::abschnitte());
    }

    public function test_admin_sieht_die_einrichtung_und_alles_rendert(): void {
        global $OUTPUT, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/local/berufsbildung/hilfe.php');
        $PAGE->set_context(\context_system::instance());

        $anker = array_map(static fn ($a) => $a->anker, hilfe::abschnitte());
        $this->assertSame(['dashboard-einrichten'], $anker);

        foreach (['lernende', 'berufsbildner', 'einrichten'] as $name) {
            $html = $OUTPUT->render_from_template('block_berufsbildung/hilfe/' . $name, []);
            $this->assertStringContainsString('Dashboard', $html);
        }
    }

    public function test_callback_meldet_die_abschnitte(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/blocks/berufsbildung/lib.php');

        $this->assertCount(1, block_berufsbildung_berufsbildung_hilfe());
    }
}
