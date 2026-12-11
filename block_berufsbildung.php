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
 * Block "Berufsbildung" fuer das Dashboard.
 *
 * @package    block_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_berufsbildung\output\inhalt;
use local_berufsbildung\hook_callbacks;

/**
 * Zeigt Lernenden ihren naechsten Schritt und Berufsbildner/innen ihre
 * Aufgaben. Gedacht fuer den Hauptbereich des Dashboards; ohne laufende
 * Lehre oder Zuordnung bleibt er leer und damit ausgeblendet.
 */
class block_berufsbildung extends block_base {
    /**
     * Titel des Blocks.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_berufsbildung');
    }

    /**
     * Der Titel nennt, was der Block zeigt: "Meine Lernenden", "Meine Lehre",
     * wer beides ist, sieht "Berufsbildung".
     */
    public function specialization() {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return;
        }
        $lernende = hook_callbacks::sieht_meine_lernenden((int) $USER->id);
        $lehre = hook_callbacks::sieht_meine_lehre((int) $USER->id);
        if ($lernende && !$lehre) {
            $this->title = get_string('titel_berufsbildner', 'block_berufsbildung');
        } else if ($lehre && !$lernende) {
            $this->title = get_string('titel_lernende', 'block_berufsbildung');
        }
    }

    /**
     * Nur auf dem Dashboard.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => false, 'my' => true];
    }

    /**
     * Einmal je Dashboard genuegt.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Keine Einstellungen.
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * Inhalt fuer die angemeldete Person.
     *
     * @return stdClass
     */
    public function get_content() {
        global $USER;

        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';
        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }
        $this->content->text = inhalt::render((int) $USER->id);

        return $this->content;
    }
}
