<?php
/**
 * Project: LMOnext
 * Filename: handler_ko.php
 * Fileversion: 1.5.1
 *
 * PHP version 8.2
 *
 * @author    Dietmar Kersting <webmaster@liga-manager-online.org>
 * @author    Torsten Hofmann <entwickler@bastel-code.de>
 * @copyright 2026 Dietmar Kersting, Torsten Hofmann
 * @license   GPL-3.0-only
 *
 */

// ── KO-Team-Picker: echtes Team oder Platzhalter-Label ───────────────────────
/**
 * Drei Zustände (Beitrag: Nutzeranfrage - bei einem größer gewählten
 * KO-Bracket als die tatsächliche Teilnehmerzahl, z.B. 16er-Bracket für 13
 * Teams, braucht man für die 3 übrigen Freilos-Plätze kein Dummy-Team in
 * teams_global mehr):
 *   - Team:        $teamId > 0
 *   - Platzhalter: $teamId === 0, $label ist freier Text (z.B. "Sieger
 *                  Achtelfinale 1") - noch unbekannter künftiger Gegner.
 *   - Freilos:     $teamId === 0, $label === KO_FREILOS_MARKER - diese
 *                  Seite hat BEWUSST keinen Gegner, die andere Seite rückt
 *                  automatisch vor (siehe data_loader.php: prevWinners-
 *                  Berechnung für die Team-Auswahl der nächsten Runde).
 */
function renderKoTeamPicker(int $pIdx, string $slot, int $teamId, string $label, array $allTeams): string {
    $isFreilos     = ($teamId === 0 && $label === KO_FREILOS_MARKER);
    $isPlaceholder = ($teamId === 0 && !$isFreilos);
    $selStyle = 'flex:1;min-width:140px;background:var(--bg);border:1px solid var(--border);'
              . 'color:var(--text);border-radius:var(--radius);padding:5px 8px;font-size:.85rem';
    $inpStyle = 'flex:1;min-width:140px;background:var(--bg);border:1px solid var(--yellow);'
              . 'color:var(--text);border-radius:var(--radius);padding:5px 8px;font-size:.85rem';
    $freilosStyle = 'flex:1;min-width:140px;background:var(--bg);border:1px dashed var(--muted);'
                   . 'color:var(--muted);border-radius:var(--radius);padding:5px 8px;font-size:.85rem;'
                   . 'font-style:italic';
    $toggleStyle = 'background:none;border:1px solid var(--border);color:var(--muted);'
                 . 'border-radius:var(--radius);padding:3px 7px;font-size:.75rem;cursor:pointer;'
                 . 'white-space:nowrap;flex-shrink:0';

    $isTeamState = !$isPlaceholder && !$isFreilos;

    $sel  = '<select name="'.($isTeamState ? $slot.'_'.$pIdx : '').'" id="sel-'.$slot.'-'.$pIdx.'"'
           . ($isTeamState ? ' style="'.$selStyle.'"' : ' style="'.$selStyle.';display:none"').'>';
    $sel .= '<option value="0">'.h(t('sp_option_placeholder')).'</option>';
    foreach ($allTeams as $t) {
        $sel .= '<option value="'.(int)$t['id'].'"'.((int)$t['id']===$teamId?' selected':'').'>'.h($t['name']).'</option>';
    }
    $sel .= '</select>';

    // WICHTIG: $inp trägt den Namen slot_label_pIdx NUR im Platzhalter-
    // Zustand. Im Freilos-Zustand übernimmt stattdessen das separate
    // versteckte Feld unten ($hidLabel) diesen Namen - zwei Felder mit
    // demselben name gleichzeitig im POST wären sonst mehrdeutig
    // (abhängig von der DOM-Reihenfolge, welcher Wert tatsächlich ankommt).
    $inp = '<input type="text" name="'.($isPlaceholder ? $slot.'_label_'.$pIdx : '').'" id="lbl-'.$slot.'-'.$pIdx.'"'
         . ' value="'.($isPlaceholder ? h($label) : '').'" placeholder="'.h(t('sp_placeholder_example_winner')).'"'
         . ($isPlaceholder ? ' style="'.$inpStyle.'"' : ' style="'.$inpStyle.';display:none"').'>';

    // Freilos: nur eine schreibgeschützte Anzeige, kein Freitext nötig -
    // der eigentliche Wert geht über das versteckte Feld $hidLabel unten.
    $freilosDisp = '<span id="fr-'.$slot.'-'.$pIdx.'" style="'.$freilosStyle.($isFreilos ? '' : ';display:none').'">'
                 . h(t('sp_freilos_label')).'</span>';

    $btn = '<button type="button" title="'.h(t('sp_tooltip_toggle_team_placeholder')).'" style="'.$toggleStyle.'"'
         . ' onclick="koTogglePicker(\''.h($slot).'\','.$pIdx.')">'
         . ($isFreilos ? h(t('sp_btn_team_short')) : ($isPlaceholder ? h(t('sp_btn_freilos_short')) : h(t('sp_btn_placeholder_short')))).'</button>';

    $hid = ($isPlaceholder || $isFreilos)
        ? '<input type="hidden" name="'.$slot.'_'.$pIdx.'" id="hid-'.$slot.'-'.$pIdx.'" value="0">'
        : '';
    $hidLabel = $isFreilos
        ? '<input type="hidden" name="'.$slot.'_label_'.$pIdx.'" id="lblhid-'.$slot.'-'.$pIdx.'" value="'.h(KO_FREILOS_MARKER).'">'
        : '';

    return $sel.$inp.$freilosDisp.$btn.$hid.$hidLabel;
}

/**
 * Gibt zurück ob Team A (true) oder Team B (false) in Spiel $s Heimrecht hat.
 *
 * Playoff-Modi (LMO-Quelltext):
 *   0 = 1-1-1-...      A,B,A,B,A,B,A  (alternierend, A beginnt)
 *   1 = 2-2-1           A,A,B,B,A[,B,A] (Best-of-5; bei Best-of-7 wie Modus 2, laut Originalanzeige)
 *   2 = 2-2-1-1-1       A,A,B,B,A,B,A  (Best-of-7)
 *   3 = 2-3-2           A,A,B,B,B,A,A  (Best-of-7)
 *
 * Bei Modus 2 (Hin+Rück) und Modus 1 (Einzelspiel) wird playoffmode ignoriert.
 */
function koHeimatTeamA(int $spielNr, int $rundeModus, int $playoffMode): bool {
    require_once dirname(__DIR__) . '/src/Liga/KoSeries.php';
    return \LMOnext\Liga\KoSeries::heimatTeamA($spielNr, $rundeModus, $playoffMode);
}


/**
 * Richtet die Heimrechte bereits angelegter Best-of-Spiele (Runden mit
 * Modus 3/5/7) nach dem Heimrecht-Schema $playoffMode neu aus. Team A ist
 * immer die Heim-Mannschaft von Spiel 1. Ist ein Spiel anders herum
 * eingetragen als das Schema verlangt, werden Heim/Gast samt Tore, Labels
 * und seitenbezogener Zusatzdaten getauscht - die Ergebnisse bleiben damit
 * beim richtigen Team.
 *
 * @return int Anzahl der gedrehten Spiele
 */
function koReorientLegs(PDO $db, int $ligaId, int $playoffMode) : int
{
    $swapped = 0;
    $sST = $db->prepare('SELECT id, modus FROM '.tbl('liga_spieltage').' WHERE liga_id=? AND modus>=3');
    $sST->execute([$ligaId]);
    foreach ($sST->fetchAll() as $st) {
        $sP = $db->prepare('SELECT id, heim_id, heim_label, gast_id, gast_label, h_tore, g_tore, extra_data, spiel_nr
                              FROM '.tbl('liga_partien').' WHERE spieltag_id=?');
        $sP->execute([(int)$st['id']]);
        $pairs = [];
        foreach ($sP->fetchAll() as $p) {
            $parts = explode('_', (string)$p['spiel_nr']);
            if (count($parts) !== 2) { continue; }
            $pairs[(int)$parts[0]][(int)$parts[1]] = $p;
        }
        foreach ($pairs as $legs) {
            if (!isset($legs[1])) { continue; }
            $aId = $legs[1]['heim_id']; $aLabel = $legs[1]['heim_label'];
            foreach ($legs as $nr => $p) {
                if ($nr === 1) { continue; }
                $wantAHome = koHeimatTeamA($nr, (int)$st['modus'], $playoffMode);
                $isAHome = ($aId !== null) ? ($p['heim_id'] !== null && (int)$p['heim_id'] === (int)$aId)
                                           : ($p['heim_label'] === $aLabel);
                if ($wantAHome === $isAHome) { continue; }
                $extra = $p['extra_data'];
                if (is_string($extra) && $extra !== '') {
                    $dec = json_decode($extra, true);
                    if (is_array($dec)) {
                        $swapHG = static function (array $a) use (&$swapHG) : array {
                            if (array_key_exists('h', $a) && array_key_exists('g', $a)) {
                                [$a['h'], $a['g']] = [$a['g'], $a['h']];
                                return $a;
                            }
                            foreach ($a as $k => $v) { if (is_array($v)) { $a[$k] = $swapHG($v); } }
                            return $a;
                        };
                        $dec = $swapHG($dec);
                        $extra = json_encode($dec, JSON_UNESCAPED_UNICODE);
                    }
                }
                $u = $db->prepare('UPDATE '.tbl('liga_partien').' SET heim_id=?, heim_label=?, gast_id=?, gast_label=?, h_tore=?, g_tore=?, extra_data=? WHERE id=?');
                $u->execute([$p['gast_id'], $p['gast_label'], $p['heim_id'], $p['heim_label'], $p['g_tore'], $p['h_tore'], $extra, (int)$p['id']]);
                $swapped++;
            }
        }
    }
    return $swapped;
}


$action = $_GET['action'] ?? 'dashboard';

// ── KO-Runde: Partien komplett neu setzen (löschen + einfügen) ───────────────
if ($action === 'save_ko_runde' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    $lid  = (int)($_POST['liga_id']     ?? 0);
    $stNr = (int)($_POST['spieltag_nr'] ?? 0);
    $stid = (int)($_POST['spieltag_id'] ?? 0);
    if ($stid <= 0 || $lid <= 0) {
        flash(t('ko_flash_invalid_round_id'), 'error');
        redirect('?action=spieltag&liga_id='.$lid.'&nr='.$stNr);
    }
    try {
        $db  = getDB();
        $mod = (int)($_POST['runde_modus'] ?? KO_MODUS_DEFAULT);
        if (!isset(KO_MODUS[$mod])) { $mod = KO_MODUS_DEFAULT; }

        // Playoff-Modus aus liga_options lesen
        $sOpt = $db->prepare('SELECT option_value FROM '.tbl('liga_options').' WHERE liga_id=? AND option_key="playoffmode"');
        $sOpt->execute([$lid]);
        $playoffMode = (int)($sOpt->fetchColumn() ?: 0);

        $db->beginTransaction();

        $db->prepare('UPDATE '.tbl('liga_spieltage').' SET modus=? WHERE id=?')->execute([$mod, $stid]);
        $db->prepare('DELETE FROM '.tbl('liga_partien').' WHERE spieltag_id=?')->execute([$stid]);

        $stmt = $db->prepare(
            'INSERT INTO '.tbl('liga_partien').'
             (spieltag_id, heim_id, gast_id, heim_label, gast_label, h_tore, g_tore, zeit, notiz, status, bericht_url, spiel_nr)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );

        $paarungCount  = (int)($_POST['pair_count'] ?? 0);
        $insertedTotal = 0;

        for ($i = 0; $i < $paarungCount; $i++) {
            $hid    = (int)($_POST['heim_'.$i] ?? 0);
            $gid    = (int)($_POST['gast_'.$i] ?? 0);
            $hLabel = trim($_POST['heim_label_'.$i] ?? '');
            $gLabel = trim($_POST['gast_label_'.$i] ?? '');

            $hValid = $hid > 0 || $hLabel !== '';
            $gValid = $gid > 0 || $gLabel !== '';
            if (!$hValid || !$gValid) { continue; }
            if ($hid > 0 && $gid > 0 && $hid === $gid) { continue; }

            $hIdDb    = $hid > 0 ? $hid : null;
            $gIdDb    = $gid > 0 ? $gid : null;
            $hLabelDb = $hid > 0 ? null : ($hLabel !== '' ? $hLabel : null);
            $gLabelDb = $gid > 0 ? null : ($gLabel !== '' ? $gLabel : null);

            $paarungNr = $i + 1;

            for ($s = 1; $s <= $mod; $s++) {
                // Heimrecht nach playoffMode bestimmen
                $aHatHeim = koHeimatTeamA($s, $mod, $playoffMode);

                if ($aHatHeim) {
                    $spielHId = $hIdDb;    $spielGId = $gIdDb;
                    $spielHL  = $hLabelDb; $spielGL  = $gLabelDb;
                } else {
                    $spielHId = $gIdDb;    $spielGId = $hIdDb;
                    $spielHL  = $gLabelDb; $spielGL  = $hLabelDb;
                }

                $hTore  = isset($_POST['h_'.$i.'_'.$s]) && $_POST['h_'.$i.'_'.$s] !== ''
                    ? (int)$_POST['h_'.$i.'_'.$s] : null;
                $gTore  = isset($_POST['g_'.$i.'_'.$s]) && $_POST['g_'.$i.'_'.$s] !== ''
                    ? (int)$_POST['g_'.$i.'_'.$s] : null;
                $zeit   = trim($_POST['at_'.$i.'_'.$s] ?? '');
                $zeitDb = parseAnstossInput($zeit);

                $status  = (int)($_POST['status_'.$i.'_'.$s] ?? 0);
                if ($status < 0 || $status > 2) { $status = 0; }
                $bericht = trim($_POST['bericht_'.$i.'_'.$s] ?? '');
                $berichtDb = $bericht !== '' ? $bericht : null;
                $notiz   = trim($_POST['notiz_'.$i.'_'.$s] ?? '');
                $notizDb = $notiz !== '' ? $notiz : null;

                $stmt->execute([$stid, $spielHId, $spielGId, $spielHL, $spielGL,
                                $hTore, $gTore, $zeitDb, $notizDb, $status, $berichtDb, $paarungNr.'_'.$s]);
                $insertedTotal++;
            }
        }

        $db->commit();
        flash(t('ko_flash_round_saved', ['nr' => $stNr, 'pairs' => $paarungCount, 'matches' => $insertedTotal]));
    } catch (Throwable $e) {
        if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
        flash(t('flash_error_prefix', ['msg' => $e->getMessage()]), 'error');
    }
    redirect('?action=spieltag&liga_id='.$lid.'&nr='.$stNr);
}


// ── KO-Runden nachträglich anlegen (fehlende liga_spieltage-Einträge) ─────────
if ($action === 'fix_ko_rounds' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    $lid = (int)($_POST['liga_id'] ?? 0);
    if ($lid > 0) {
        try {
            $db = getDB();
            // Erwartete Rundenanzahl aus liga_options
            $sOpt = $db->prepare('SELECT option_value FROM '.tbl('liga_options').' WHERE liga_id=? AND option_key="Rounds"');
            $sOpt->execute([$lid]); $totalRounds = (int)($sOpt->fetchColumn() ?: 0);
            // Vorhandene Runden
            $sEx = $db->prepare('SELECT nummer FROM '.tbl('liga_spieltage').' WHERE liga_id=? ORDER BY nummer');
            $sEx->execute([$lid]); $existing = array_column($sEx->fetchAll(), 'nummer');
            $existingSet = array_flip($existing);
            $added = 0;
            $stmtIns = $db->prepare('INSERT INTO '.tbl('liga_spieltage').' (liga_id, nummer, modus) VALUES (?,?,?)');
            for ($r = 1; $r <= $totalRounds; $r++) {
                if (!isset($existingSet[$r])) {
                    $stmtIns->execute([$lid, $r, KO_MODUS_DEFAULT]);
                    $added++;
                }
            }
            flash($added > 0 ? t('ko_flash_rounds_added', ['n' => $added]) : t('ko_flash_rounds_all_exist'));
        } catch (Throwable $e) { flash(t('flash_error_prefix', ['msg' => $e->getMessage()]), 'error'); }
    }
    redirect('?action=liga_detail&id='.$lid);
}

