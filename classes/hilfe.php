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
 * Hilfeabschnitte des Dashboard-Blocks.
 *
 * @package    block_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace block_berufsbildung;

use context_system;
use local_berufsbildung\hilfe\abschnitt;
use local_berufsbildung\hook_callbacks;

/**
 * Die Texte stehen nur auf Deutsch in templates/hilfe/ und duzen alle, wie
 * in den anderen Plugins der Berufsbildung.
 */
final class hilfe {
    /** Nach "Meine Lehre" bzw. "Meine Lernenden", vor den Fach-Plugins. */
    private const REIHENFOLGE = 50;

    /**
     * Die Abschnitte fuer die angemeldete Person.
     *
     * @return abschnitt[]
     */
    public static function abschnitte(): array {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return [];
        }
        $userid = (int) $USER->id;
        $abschnitte = [];

        if (hook_callbacks::sieht_meine_lehre($userid)) {
            $abschnitte[] = self::abschnitt(abschnitt::LERNENDE, 'dashboard-lernende', 'lernende');
        }
        if (hook_callbacks::sieht_meine_lernenden($userid)) {
            $abschnitte[] = self::abschnitt(abschnitt::BERUFSBILDNER, 'dashboard-berufsbildner', 'berufsbildner');
        }
        if (has_capability('moodle/my:configsyspages', context_system::instance())) {
            $abschnitte[] = self::abschnitt(abschnitt::ADMINISTRATION, 'dashboard-einrichten', 'einrichten');
        }

        return $abschnitte;
    }

    /**
     * Ein Abschnitt: Titel im Sprachstring hilfe:<name>, Text im Template
     * hilfe/<name>.
     *
     * @param string $zielgruppe
     * @param string $anker
     * @param string $name
     * @return abschnitt
     */
    private static function abschnitt(string $zielgruppe, string $anker, string $name): abschnitt {
        return new abschnitt(
            $zielgruppe,
            $anker,
            get_string('hilfe:' . $name, 'block_berufsbildung'),
            'block_berufsbildung/hilfe/' . $name,
            [],
            self::REIHENFOLGE
        );
    }
}
