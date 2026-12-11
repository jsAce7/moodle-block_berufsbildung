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

/**
 * Zeigt Lernenden ihren naechsten Schritt, Berufsbildner/innen und
 * Fachvorgesetzten ihre Aufgaben. Gedacht fuer den Hauptbereich des
 * Dashboards; wer keine dieser Rollen hat, sieht einen leeren und damit
 * ausgeblendeten Block.
 */
class block_berufsbildung extends block_base {
    /**
     * Titel des Blocks.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_berufsbildung');
    }

    /** @var array|null Titel und HTML aus inhalt::erstellen(), einmal je Aufruf. */
    private ?array $ergebnis = null;

    /**
     * Der Titel nennt, was der Block zeigt: mit einem Teil dessen Titel
     * ("Meine Lernenden", "Meine Abteilung", "Meine Lehre"), mit mehreren
     * "Berufsbildung". Dafuer wird der Inhalt schon hier berechnet;
     * get_content() verwendet ihn.
     */
    public function specialization() {
        $this->title = $this->ergebnis()['titel'] ?? get_string('pluginname', 'block_berufsbildung');
    }

    /**
     * Titel und HTML fuer die angemeldete Person, einmal berechnet.
     *
     * @return array ['titel' => string|null, 'html' => string]
     */
    private function ergebnis(): array {
        global $USER;

        if ($this->ergebnis === null) {
            $this->ergebnis = isloggedin() && !isguestuser()
                ? inhalt::erstellen((int) $USER->id)
                : ['titel' => null, 'html' => ''];
        }

        return $this->ergebnis;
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
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = $this->ergebnis()['html'];
        $this->content->footer = '';

        return $this->content;
    }
}
