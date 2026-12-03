<?php
/**
 * Project: LMOnext
 * Filename: src/Liga/KoSeries.php
 * Fileversion: 1.1.0
 *
 * PHP version 8.2
 *
 * @author    Dietmar Kersting <webmaster@liga-manager-online.org>
 * @author    Torsten Hofmann <entwickler@bastel-code.de>
 * @copyright 2026 Dietmar Kersting, Torsten Hofmann
 * @license   GPL-3.0-only
 */
declare(strict_types=1);

namespace LMOnext\Liga;

/**
 * Wertet eine KO-Paarung (alle Spiele mit gleicher Paarungsnummer) aus.
 * Die Zuordnung erfolgt immer ueber die Team-ID, nie ueber Heim-/Gast-Position,
 * da das Heimrecht je Spiel wechseln kann.
 */
final class KoSeries
{
    /**
     * Heimrecht: true = Team A (Heim von Spiel 1) hat in Spiel $spielNr Heimrecht.
     * Playoff-Modi: 0 = 1-1-1-..., 1 = 2-2-1, 2 = 2-2-1-1-1, 3 = 2-3-2.
     * Bei Einzelspiel/Hin-Rueck wird der Playoff-Modus ignoriert.
     * Einzige Quelle fuer das Schema (Admin: koHeimatTeamA() ruft diese Methode).
     */
    public static function heimatTeamA(int $spielNr, int $rundeModus, int $playoffMode) : bool
    {
        if ($rundeModus <= 2) {
            return $spielNr === 1;
        }
        return match ($playoffMode) {
            1, 2    => in_array($spielNr, [1, 2, 5, 7], true),
            3       => in_array($spielNr, [1, 2, 6, 7], true),
            default => $spielNr % 2 === 1,
        };
    }

    /**
     * @param array $legs  Partien einer Paarung (nach spiel_nr sortiert)
     * @param int   $modus 1 Einzelspiel, 2 Hin-/Rueckspiel, 3/5/7 Best of
     * @return array{a:int,b:int,scoreA:int,scoreB:int,played:int,total:int,complete:bool,winner:int}
     *         winner: Team-ID des Siegers, 0 = noch offen/unentschieden
     */
    public static function evaluate(array $legs, int $modus) : array
    {
        $a = (int)($legs[0]['heim_id'] ?? 0);
        $b = (int)($legs[0]['gast_id'] ?? 0);
        $goalsA = 0; $goalsB = 0; $winsA = 0; $winsB = 0; $played = 0;
        foreach ($legs as $p) {
            $h = $p['h_tore'] ?? null; $g = $p['g_tore'] ?? null;
            if ($h === null || $g === null || (int)$h === -1 || (int)$g === -1) {
                continue;
            }
            $played++;
            $h = (int)$h; $g = (int)$g;
            $hId = (int)($p['heim_id'] ?? 0);
            if ($hId === $a) { $tA = $h; $tB = $g; } else { $tA = $g; $tB = $h; }
            $goalsA += $tA; $goalsB += $tB;
            if ($tA > $tB) { $winsA++; } elseif ($tB > $tA) { $winsB++; }
        }
        $total = count($legs);
        if ($modus >= 3) {
            $need   = intdiv($modus, 2) + 1;
            $winner = $winsA >= $need ? $a : ($winsB >= $need ? $b : 0);
            return ['a' => $a, 'b' => $b, 'scoreA' => $winsA, 'scoreB' => $winsB,
                    'played' => $played, 'total' => $total, 'complete' => $winner !== 0, 'winner' => $winner];
        }
        $complete = $total > 0 && $played === $total;
        $winner   = 0;
        if ($complete) {
            $winner = $goalsA > $goalsB ? $a : ($goalsB > $goalsA ? $b : 0);
        }
        return ['a' => $a, 'b' => $b, 'scoreA' => $goalsA, 'scoreB' => $goalsB,
                'played' => $played, 'total' => $total, 'complete' => $complete, 'winner' => $winner];
    }
}
