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
use local_berufsbildung\dashboard\aufgabe;
use local_berufsbildung\dashboard\teil;
use local_berufsbildung\hook\faelligkeiten_geaendert;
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

    /**
     * Ab so vielen gleichen Aufgaben mit derselben Frist erscheinen sie
     * bei Berufsbildner/innen als eine Zeile, etwa die Bildungsberichte
     * aller Lernenden am Semesterende.
     */
    const BUENDELN_AB = 3;

    /** @var collector|null Erst bei Bedarf gebaut, siehe collector(). */
    private ?collector $collector;

    /** @var callable|null Liefert die Teile der Plugins, siehe fuer_teile(). */
    private $teilequelle;

    /** @var array|null Namen der Quellen, beim ersten Gebrauch geholt. */
    private ?array $quellennamen = null;

    /**
     * Kein new im Standardwert (Konvention von local_berufsbildung): der
     * Collector bindet die lib.php aller Plugins ein.
     *
     * @param collector|null $collector Fuer Tests mit eigenen Quellen
     * @param callable|null $teilequelle Fuer Tests: fn(int $userid): teil[], sonst teil::alle()
     */
    public function __construct(?collector $collector = null, ?callable $teilequelle = null) {
        $this->collector = $collector;
        $this->teilequelle = $teilequelle;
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
     * Die Faelligkeiten einer lernenden Person aus dem Zwischenspeicher
     * (db/caches.php: faelligkeiten), sonst ueber den Collector.
     *
     * Der Collector prueft die Zustaendigkeit; aus dem Zwischenspeicher
     * kommt nur, wer die Person selbst ist oder sie laut
     * api::get_lernende_for() heute betreut - so rufen fuer_lernende() und
     * fuer_berufsbildner() diese Methode auf. Die Faelligkeiten selbst
     * haengen nicht von der abrufenden Person ab (quelle_mit_faelligkeiten
     * kennt nur die lernende), wohl aber von der Sprache.
     *
     * Geleert wird ein Eintrag ueber den Hook faelligkeiten_geaendert
     * (vergiss()), sonst nach zehn Minuten.
     *
     * @param int $abrufendeid
     * @param int $lernendeid
     * @return faelligkeit[]
     */
    private function faelligkeiten(int $abrufendeid, int $lernendeid): array {
        $cache = \cache::make('block_berufsbildung', 'faelligkeiten');
        $sprache = current_language();
        $jesprache = $cache->get($lernendeid);
        if (!is_array($jesprache)) {
            $jesprache = [];
        }
        if (!isset($jesprache[$sprache])) {
            $jesprache[$sprache] = $this->collector()->get_faelligkeiten($abrufendeid, $lernendeid);
            $cache->set($lernendeid, $jesprache);
        }

        return $jesprache[$sprache];
    }

    /**
     * Leert den Zwischenspeicher einer Person, sobald eine Quelle meldet,
     * dass sich ihre Faelligkeiten geaendert haben (db/hooks.php).
     *
     * @param faelligkeiten_geaendert $hook
     */
    public static function vergiss(faelligkeiten_geaendert $hook): void {
        \cache::make('block_berufsbildung', 'faelligkeiten')->delete($hook->lernendeid);
    }

    /**
     * Die Sicht der lernenden Person, null wenn sie keine laufende Lehre hat
     * (keine Lehre, externe üK-Teilnahme, vor Lehrbeginn, nach Lehrabschluss).
     *
     * @param int $userid
     * @param int|null $jetzt
     * @return array|null stand, ueberfaellig (faelligkeit[]), naechster
     *         (faelligkeit|null, nur ohne Ueberfaelliges), demnaechst (Liste
     *         von [datum, text, url|null]), einsatz (name, von, bis, folge
     *         [name, von]|null; oder null)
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
            $this->faelligkeiten($userid, $userid),
            static fn (faelligkeit $f): bool => $f->im_kalender_von(true)
        ));
        // Ueberfaelliges steht oben im roten Kasten, nie unter "Demnaechst";
        // ohne Ueberfaelliges ist die erste kommende Aufgabe der naechste Schritt.
        $ueberfaellig = array_values(array_filter($eigene, static fn (faelligkeit $f): bool => $f->ist_ueberfaellig($jetzt)));
        $kommend = array_values(array_filter($eigene, static fn (faelligkeit $f): bool => !$f->ist_ueberfaellig($jetzt)));
        $naechster = empty($ueberfaellig) ? ($kommend[0] ?? null) : null;

        $demnaechst = [];
        foreach ($naechster !== null ? array_slice($kommend, 1) : $kommend as $faelligkeit) {
            $demnaechst[] = [
                'datum' => $faelligkeit->datum,
                'text' => $faelligkeit->eigene_bezeichnung,
                'url' => $faelligkeit->url,
            ];
        }

        // Der laufende Einsatz und was danach kommt stehen im Einsatzkasten
        // ("bis So, 20.12. · danach Betriebsferien"), nicht noch einmal unter
        // "Demnaechst". Nur ohne laufenden Einsatz steht die naechste
        // Station dort.
        $einsatz = null;
        $aktuell = api::get_aktueller_einsatz($userid);
        $folge = $this->folgeeinsatz($userid, $jetzt, $aktuell !== null ? (int) $aktuell->get('blockid') : null);
        if ($aktuell !== null) {
            $einsatz = [
                'name' => (string) api::get_block_name((int) $aktuell->get('blockid')),
                'von' => (int) $aktuell->get('von'),
                'bis' => (int) $aktuell->get('bis'),
                'folge' => $folge,
            ];
        } else if ($folge !== null) {
            $demnaechst[] = [
                'datum' => $folge['von'],
                'text' => get_string('naechste_station', 'block_berufsbildung', $folge['name']),
                'url' => null,
            ];
        }

        $grenze = $jetzt + self::TAGE_DEMNAECHST * DAYSECS;
        $demnaechst = array_values(array_filter($demnaechst, static fn (array $e): bool => $e['datum'] <= $grenze));
        usort($demnaechst, static fn (array $a, array $b): int => $a['datum'] <=> $b['datum']);

        return [
            'stand' => $stand,
            'ueberfaellig' => $ueberfaellig,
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
     * @return array|null anzahllernende und die Einteilung aus einteilen()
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

        $aufgaben = [];
        foreach ($lernende as $lernendeid) {
            try {
                $faelligkeiten = $this->faelligkeiten($userid, (int) $lernendeid);
            } catch (\moodle_exception $e) {
                // Zuordnung waehrend des Aufrufs beendet: dann ist nichts zu tun.
                continue;
            }
            foreach ($faelligkeiten as $faelligkeit) {
                if ($faelligkeit->im_kalender_von(false)) {
                    $aufgaben[] = $this->als_aufgabe((int) $lernendeid, $faelligkeit);
                }
            }
        }

        return ['anzahllernende' => count($lernende)] + self::einteilen($aufgaben, $jetzt);
    }

    /**
     * Eine Faelligkeit als Aufgabe. Gebuendelt wird nach Quelle und
     * Handlung; heissen die Aufgaben eines Buendels verschieden ("...,
     * Semester 3" und "..., Semester 5"), traegt es den Namen der Quelle.
     *
     * @param int $lernendeid
     * @param faelligkeit $faelligkeit
     * @return aufgabe
     */
    private function als_aufgabe(int $lernendeid, faelligkeit $faelligkeit): aufgabe {
        return new aufgabe(
            $lernendeid,
            $faelligkeit->bezeichnung,
            $faelligkeit->url,
            $faelligkeit->aktion ?? get_string('oeffnen', 'block_berufsbildung'),
            $faelligkeit->datum,
            null,
            $faelligkeit->quellekey . '|' . ($faelligkeit->aktion ?? ''),
            ($this->quellennamen ??= $this->collector()->get_quelle_namen())[$faelligkeit->quellekey] ?? null
        );
    }

    /**
     * Die Teile der aufsetzenden Plugins (local_berufsbildung\dashboard\teil),
     * etwa "Meine Abteilung" fuer Fachvorgesetzte, je mit der Einteilung
     * ihrer Aufgaben.
     *
     * @param int $userid
     * @param int|null $jetzt
     * @return array Liste von ['teil' => teil] + einteilen()
     */
    public function fuer_teile(int $userid, ?int $jetzt = null): array {
        $jetzt ??= time();
        $teile = $this->teilequelle !== null ? ($this->teilequelle)($userid) : teil::alle($userid);

        return array_map(
            static fn (teil $teil): array => ['teil' => $teil] + self::einteilen($teil->aufgaben, $jetzt),
            $teile
        );
    }

    /**
     * Teilt Aufgaben ein: ueberfaellig, diese Woche (sieben Tage), ohne
     * Frist und spaeter, die Listen gebuendelt. Von "spaeter" zeigt der
     * Block die ersten unter "Als Nächstes", den Rest als Zahl.
     *
     * @param aufgabe[] $aufgaben
     * @param int $jetzt
     * @return array anzahlueberfaellig, ueberfaellig, anzahlwoche, woche,
     *         anzahloffen, offen, anzahlspaeter, spaeter (je Liste von
     *         Buendeln, siehe buendeln())
     */
    public static function einteilen(array $aufgaben, int $jetzt): array {
        $wochenende = faelligkeit::ueberfaellig_ab($jetzt + self::TAGE_WOCHE * DAYSECS);
        $ueberfaellig = [];
        $woche = [];
        $offen = [];
        $spaeter = [];
        foreach ($aufgaben as $aufgabe) {
            if ($aufgabe->frist === null) {
                $offen[] = $aufgabe;
            } else if ($jetzt >= faelligkeit::ueberfaellig_ab($aufgabe->frist)) {
                $ueberfaellig[] = $aufgabe;
            } else if ($aufgabe->frist < $wochenende) {
                $woche[] = $aufgabe;
            } else {
                $spaeter[] = $aufgabe;
            }
        }

        return [
            'anzahlueberfaellig' => count($ueberfaellig),
            'ueberfaellig' => self::buendeln($ueberfaellig),
            'anzahlwoche' => count($woche),
            'woche' => self::buendeln($woche),
            'anzahloffen' => count($offen),
            'offen' => self::buendeln($offen),
            'anzahlspaeter' => count($spaeter),
            'spaeter' => self::buendeln($spaeter),
        ];
    }

    /**
     * Fasst gleiche Aufgaben zusammen: derselbe Buendel-Schluessel und
     * derselbe Fristtag (oder beide ohne Frist). Erst ab BUENDELN_AB
     * Aufgaben, sonst bleibt jede ein Buendel fuer sich. Sortiert nach Frist,
     * Aufgaben ohne Frist in ihrer Reihenfolge.
     *
     * @param aufgabe[] $aufgaben
     * @return array Liste von [bezeichnung, frist (int|null), aufgaben]
     */
    private static function buendeln(array $aufgaben): array {
        $gruppen = [];
        foreach ($aufgaben as $nr => $aufgabe) {
            $schluessel = $aufgabe->buendel === ''
                ? 'einzeln|' . $nr
                : $aufgabe->buendel . '|' . ($aufgabe->frist !== null ? faelligkeit::ueberfaellig_ab($aufgabe->frist) : '');
            $gruppen[$schluessel][] = $aufgabe;
        }

        $buendel = [];
        foreach ($gruppen as $gruppe) {
            if (count($gruppe) < self::BUENDELN_AB) {
                foreach ($gruppe as $aufgabe) {
                    $buendel[] = ['bezeichnung' => $aufgabe->bezeichnung, 'frist' => $aufgabe->frist, 'aufgaben' => [$aufgabe]];
                }
                continue;
            }
            usort($gruppe, static fn (aufgabe $a, aufgabe $b): int => (int) $a->frist <=> (int) $b->frist);
            $bezeichnungen = array_unique(array_map(static fn (aufgabe $a): string => $a->bezeichnung, $gruppe));
            $buendel[] = [
                'bezeichnung' => count($bezeichnungen) === 1 ? $gruppe[0]->bezeichnung : $gruppe[0]->buendelname,
                'frist' => $gruppe[0]->frist,
                'aufgaben' => $gruppe,
            ];
        }
        // Stabil nach Frist; ohne Frist ans Ende.
        usort($buendel, static fn (array $a, array $b): int => ($a['frist'] ?? PHP_INT_MAX) <=> ($b['frist'] ?? PHP_INT_MAX));

        return $buendel;
    }
}
