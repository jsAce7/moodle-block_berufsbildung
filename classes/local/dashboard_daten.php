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
 * Was der Block zeigt, je nach Rolle der betrachtenden Person.
 *
 * @package    block_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace block_berufsbildung\local;

use local_berufsbildung\api;
use local_berufsbildung\hook_callbacks;
use local_berufsbildung\nachweis\collector;
use local_berufsbildung\nachweis\faelligkeit;

/**
 * Liest ausschliesslich ueber die oeffentlichen Schnittstellen von
 * local_berufsbildung: api, Nachweis-Collector und Sichtbarkeit der
 * Menuepunkte. Der Collector prueft die Zustaendigkeit selbst
 * (Architekturregel 7 von local_berufsbildung).
 *
 * Gezeigt wird nur die eigene Aufgabe (faelligkeit::im_kalender_von()):
 * Lernende sehen, was sie tun muessen, Berufsbildner/innen, was bei ihnen
 * liegt - wie im Kalender, nicht wie auf den Uebersichtsseiten, die auch
 * fremde Fristen nennen.
 */
class dashboard_daten {
    /** Wie viele Tage "diese Woche" umfasst. */
    const TAGE_WOCHE = 7;

    /** Wie weit "Demnaechst" bei Lernenden reicht, in Tagen. */
    const TAGE_DEMNAECHST = 60;

    /** Hoechstens so viele Eintraege unter "Demnaechst". */
    const MAX_DEMNAECHST = 3;

    /** @var collector|null Erst bei Bedarf gebaut, siehe collector(). */
    private ?collector $collector;

    /**
     * Kein new im Standardwert (Konvention von local_berufsbildung): der
     * Collector bindet die lib.php aller Plugins ein.
     *
     * @param collector|null $collector Fuer Tests mit eigenen Quellen
     */
    public function __construct(?collector $collector = null) {
        $this->collector = $collector;
    }

    /**
     * Der Collector, beim ersten Gebrauch gebaut.
     *
     * @return collector
     */
    private function collector(): collector {
        return $this->collector ??= new collector();
    }

    /**
     * Die Sicht der lernenden Person, null wenn sie keine laufende Lehre hat
     * (keine Lehre, externe üK-Teilnahme, vor Lehrbeginn, nach Lehrabschluss).
     *
     * @param int $userid
     * @param int|null $jetzt
     * @return array|null stand, naechster (faelligkeit|null), demnaechst (Liste
     *         von [datum, text, url|null]), einsatz (array|null)
     */
    public function fuer_lernende(int $userid, ?int $jetzt = null): ?array {
        $jetzt ??= time();
        if (!hook_callbacks::sieht_meine_lehre($userid) || api::get_ausbildungsphase($userid, $jetzt) !== api::PHASE_LAUFEND) {
            return null;
        }
        $stand = api::get_ausbildungsstand($userid, $jetzt);
        if ($stand === null) {
            return null;
        }

        $eigene = array_values(array_filter(
            $this->collector()->get_faelligkeiten($userid, $userid),
            static fn (faelligkeit $f): bool => $f->im_kalender_von(true)
        ));
        $naechster = $eigene[0] ?? null;

        $demnaechst = [];
        foreach (array_slice($eigene, 1) as $faelligkeit) {
            $demnaechst[] = [
                'datum' => $faelligkeit->datum,
                'text' => $faelligkeit->eigene_bezeichnung,
                'url' => $faelligkeit->url,
            ];
        }

        $einsatz = null;
        $aktuell = api::get_aktueller_einsatz($userid);
        if ($aktuell !== null) {
            $einsatz = [
                'name' => (string) api::get_block_name((int) $aktuell->get('blockid')),
                'von' => (int) $aktuell->get('von'),
                'bis' => (int) $aktuell->get('bis'),
            ];
            $demnaechst[] = [
                'datum' => $einsatz['bis'],
                'text' => get_string('einsatz_endet', 'block_berufsbildung', $einsatz['name']),
                'url' => null,
            ];
        }
        $folge = $this->folgeeinsatz($userid, $jetzt, $aktuell !== null ? (int) $aktuell->get('blockid') : null);
        if ($folge !== null) {
            $demnaechst[] = [
                'datum' => $folge['von'],
                'text' => get_string('einsatz_beginnt', 'block_berufsbildung', $folge['name']),
                'url' => null,
            ];
        }

        $grenze = $jetzt + self::TAGE_DEMNAECHST * DAYSECS;
        $demnaechst = array_values(array_filter($demnaechst, static fn (array $e): bool => $e['datum'] <= $grenze));
        usort($demnaechst, static fn (array $a, array $b): int => $a['datum'] <=> $b['datum']);

        return [
            'stand' => $stand,
            'naechster' => $naechster,
            'demnaechst' => array_slice($demnaechst, 0, self::MAX_DEMNAECHST),
            'einsatz' => $einsatz,
        ];
    }

    /**
     * Der naechste Einsatz in einem anderen Block als dem laufenden.
     *
     * @param int $userid
     * @param int $jetzt
     * @param int|null $laufenderblock
     * @return array|null name, von
     */
    private function folgeeinsatz(int $userid, int $jetzt, ?int $laufenderblock): ?array {
        $einsaetze = api::get_einsaetze($userid, $jetzt, $jetzt + self::TAGE_DEMNAECHST * DAYSECS);
        usort($einsaetze, static fn ($a, $b): int => (int) $a->get('von') <=> (int) $b->get('von'));
        foreach ($einsaetze as $einsatz) {
            if ((int) $einsatz->get('von') > $jetzt && (int) $einsatz->get('blockid') !== $laufenderblock) {
                return [
                    'name' => (string) api::get_block_name((int) $einsatz->get('blockid')),
                    'von' => (int) $einsatz->get('von'),
                ];
            }
        }

        return null;
    }

    /**
     * Die Sicht der Berufsbildnerin oder des Berufsbildners: die eigenen
     * Aufgaben bei allen heute zugeordneten Lernenden. Null ohne laufende
     * Zuordnung.
     *
     * @param int $userid
     * @param int|null $jetzt
     * @return array|null anzahllernende, ueberfaellig, woche (je Liste von
     *         [lernendeid, faelligkeit]), spaeter (Anzahl)
     */
    public function fuer_berufsbildner(int $userid, ?int $jetzt = null): ?array {
        $jetzt ??= time();
        if (!hook_callbacks::sieht_meine_lernenden($userid)) {
            return null;
        }
        $lernende = api::get_lernende_for($userid);
        if (empty($lernende)) {
            return null;
        }

        $wochenende = faelligkeit::ueberfaellig_ab($jetzt + self::TAGE_WOCHE * DAYSECS);
        $ueberfaellig = [];
        $woche = [];
        $spaeter = 0;
        foreach ($lernende as $lernendeid) {
            try {
                $faelligkeiten = $this->collector()->get_faelligkeiten($userid, (int) $lernendeid);
            } catch (\moodle_exception $e) {
                // Zuordnung waehrend des Aufrufs beendet: dann ist nichts zu tun.
                continue;
            }
            foreach ($faelligkeiten as $faelligkeit) {
                if (!$faelligkeit->im_kalender_von(false)) {
                    continue;
                }
                $eintrag = ['lernendeid' => (int) $lernendeid, 'faelligkeit' => $faelligkeit];
                if ($faelligkeit->ist_ueberfaellig($jetzt)) {
                    $ueberfaellig[] = $eintrag;
                } else if ($faelligkeit->datum < $wochenende) {
                    $woche[] = $eintrag;
                } else {
                    $spaeter++;
                }
            }
        }
        $nachdatum = static fn (array $a, array $b): int => $a['faelligkeit']->datum <=> $b['faelligkeit']->datum;
        usort($ueberfaellig, $nachdatum);
        usort($woche, $nachdatum);

        return [
            'anzahllernende' => count($lernende),
            'ueberfaellig' => $ueberfaellig,
            'woche' => $woche,
            'spaeter' => $spaeter,
        ];
    }
}
