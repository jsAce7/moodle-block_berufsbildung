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
 * Zwischenspeicher des Blocks.
 *
 * @package    block_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$definitions = [
    // Faelligkeiten je lernende Person und Sprache, fuer das Dashboard
    // (local\dashboard_daten::faelligkeiten()). Sonst fragte jeder Aufruf
    // der Startseite alle Quellen fuer alle betreuten Lernenden. Geleert
    // ueber den Hook local_berufsbildung\hook\faelligkeiten_geaendert,
    // sobald eine Quelle etwas aendert; was sich nur mit der Zeit aendert,
    // holt die Lebensdauer nach.
    'faelligkeiten' => [
        'mode' => cache_store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => false,
        'ttl' => 600,
        'staticacceleration' => true,
        'staticaccelerationsize' => 32,
    ],
];
