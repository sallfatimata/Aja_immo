<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8">
<style>
 body{font-family:DejaVu Sans,sans-serif;color:#1E1A12;font-size:12px}
 .top{background:#14213A;color:#FAF6EE;padding:14px 18px}
 .top h1{margin:0;font-size:20px} .top small{color:#ECDFC4}
 table{width:100%;border-collapse:collapse;margin-top:14px}
 td{padding:7px 4px;border-bottom:1px solid #ddd} td:first-child{color:#666;width:38%}
 .tot{margin-top:14px;font-size:16px;font-weight:bold;color:#B8441F;text-align:right}
 .foot{margin-top:18px;font-size:10px;color:#777}
</style></head><body>
<div class="top"><h1>AJAMAT IMMOBILIER</h1><small>QUITTANCE DE PAIEMENT N° <?= esc($numero) ?></small></div>
<table>
 <tr><td>Reçu de</td><td><?= esc($q['nom']) ?> (<?= esc($q['email']) ?>)</td></tr>
 <tr><td>Objet</td><td><?= esc($label) ?></td></tr>
 <tr><td>Période</td><td>du <?= date('d/m/Y', strtotime($q['date_debut'])) ?> au <?= date('d/m/Y', strtotime($q['date_fin'])) ?></td></tr>
 <tr><td>Référence</td><td><?= esc($q['reference_paiement']) ?></td></tr>
 <tr><td>Date de paiement</td><td><?= date('d/m/Y H:i', strtotime($q['paye_le'])) ?></td></tr>
 <tr><td>Moyen de paiement</td><td>PayDunya (<?= esc($q['operateur']) ?>)</td></tr>
</table>
<div class="tot">Montant payé : <?= number_format((float) $q['montant'], 0, ',', ' ') ?> FCFA</div>
<div class="foot">Document généré automatiquement après confirmation du paiement.</div>
</body></html>