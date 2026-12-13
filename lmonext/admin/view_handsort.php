<?php
/**
 * Project: LMOnext
 * Filename: view_handsort.php
 * Fileversion: 1.1.0
 *
 * PHP version 8.2
 *
 * @author    Dietmar Kersting <webmaster@liga-manager-online.org>
 * @author    Torsten Hofmann <entwickler@bastel-code.de>
 * @copyright 2026 Dietmar Kersting, Torsten Hofmann
 * @license   GPL-3.0-only
 *
 */

// ── View: Tabelle von Hand sortieren ──────────────────────────────────────
// Erwartet $handsortData (admin/data_loader.php): liga, nr, spieltage, rows
// (berechnete Tabelle nach Spieltag nr, OHNE Handsortierung), places (aktuell
// gespeicherte Zielplätze in Reihenfolge der berechneten Tabelle oder null).
$hsLid     = (int)$handsortData['liga']['id'];
$hsNr      = (int)$handsortData['nr'];
$hsRows    = $handsortData['rows'];
$hsPlaces  = $handsortData['places'];
$hsEnabled = ($handsortData['opts']['HandS'] ?? '0') === '1';
?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
        <a href="?action=liga_spieltage&id=<?php echo $hsLid; ?>" class="back-link" style="margin-bottom:0">← <?php echo h($handsortData['liga']['name']); ?></a>
        <a href="?action=spieltag&liga_id=<?php echo $hsLid; ?>&nr=<?php echo $hsNr; ?>" class="btn btn-muted btn-sm" style="margin-left:auto"><?php echo h(t('tab_btn_results')); ?></a>
      </div>
      <div class="card">
        <h2><?php echo h(t('hs_heading', ['name' => $handsortData['liga']['name']])); ?></h2>
<?php if (!$hsEnabled) { ?>
        <p class="text-muted"><?php echo h(t('hs_not_enabled')); ?></p>
        <a href="?action=liga_settings&id=<?php echo $hsLid; ?>&tab=spielsystem" class="btn btn-muted"><?php echo h(t('ld_btn_settings')); ?></a>
<?php } else { ?>
        <p class="text-muted" style="font-size:.85rem;margin-bottom:14px"><?php echo h(t('hs_info')); ?></p>
<?php if (($handsortData['opts']['Direct'] ?? '0') === '1') { ?>
        <p style="font-size:.85rem;margin-bottom:14px;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);background:var(--surface2)"><?php echo h(t('hs_warn_direct')); ?></p>
<?php } ?>

        <form method="get" style="margin-bottom:14px;display:flex;gap:8px;align-items:center">
          <input type="hidden" name="action" value="handsort">
          <input type="hidden" name="liga_id" value="<?php echo $hsLid; ?>">
          <label for="hs-nr"><?php echo h(t('hs_matchday')); ?></label>
          <select name="nr" id="hs-nr" onchange="this.form.submit()">
<?php foreach ($handsortData['spieltage'] as $n) { ?>
            <option value="<?php echo (int)$n; ?>"<?php echo $n === $hsNr ? ' selected' : ''; ?>><?php echo (int)$n; ?></option>
<?php } ?>
          </select>
          <noscript><button type="submit" class="btn btn-muted btn-sm">OK</button></noscript>
        </form>

        <p style="font-size:.85rem;margin-bottom:10px"><strong><?php echo h(t($hsPlaces !== null ? 'hs_state_manual' : 'hs_state_calc')); ?></strong></p>

        <form method="post" action="?action=save_handsort">
          <input type="hidden" name="liga_id" value="<?php echo $hsLid; ?>">
          <input type="hidden" name="spieltag_nr" value="<?php echo $hsNr; ?>">
          <table class="tbl">
            <thead>
              <tr>
                <th style="width:80px"><?php echo h(t('hs_col_calc')); ?></th>
                <th><?php echo h(t('hs_col_team')); ?></th>
                <th style="width:60px;text-align:center"><?php echo h(t('hs_col_pts')); ?></th>
                <th style="width:140px;text-align:center"><?php echo h(t('hs_col_place')); ?></th>
              </tr>
            </thead>
            <tbody>
<?php foreach ($hsRows as $i => $r) {
    $place = $hsPlaces !== null ? $hsPlaces[$i] : $i + 1; ?>
              <tr>
                <td class="text-muted"><?php echo $i + 1; ?></td>
                <td style="font-weight:500"><?php echo h($r['name']); ?></td>
                <td style="text-align:center"><?php echo (int)$r['pkt']; ?></td>
                <td style="text-align:center"><input type="number" name="place_<?php echo (int)$r['id']; ?>" value="<?php echo (int)$place; ?>" min="1" max="<?php echo count($hsRows); ?>" style="width:70px;text-align:center" required></td>
              </tr>
<?php } ?>
            </tbody>
          </table>
          <div style="display:flex;gap:10px;margin-top:14px">
            <button type="submit" class="btn btn-success"><?php echo h(t('hs_btn_save')); ?></button>
            <button type="submit" name="hs_reset" value="1" class="btn btn-muted" formnovalidate><?php echo h(t('hs_btn_reset')); ?></button>
          </div>
          <?php echo csrfField(); ?>
        </form>
<?php } ?>
      </div>
