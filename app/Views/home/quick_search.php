<?php
/**
 * Recherche rapide (optionnelle) — redirige vers /proprietes?secteur=&q=&ville=
 * (proprietes.js lit ces paramètres au chargement).
 */
$properties = $properties ?? [];
$agences    = $agences ?? [];
$villes     = $villesProprietes
    ?? array_values(array_unique(array_filter(array_column($properties, 'ville'))));
sort($villes);
?>
<div class="dash">
    <div class="dash-head">
        <span class="mono">Trouvez votre bien</span>
        <span class="mono"><span class="dot-live"></span><?= count($properties) ?> annonces</span>
    </div>

    <form method="get" action="<?= base_url('proprietes') ?>" class="qs-form">
        <div class="qs-tabs">
            <label><input type="radio" name="secteur" value="immobilier" checked><span>🏠 Immobilier</span></label>
            <label><input type="radio" name="secteur" value="hotel"><span>🏨 Hôtels</span></label>
            <label><input type="radio" name="secteur" value="voiture"><span>🚗 Voitures</span></label>
        </div>

        <input type="text" name="q" class="qs-field" placeholder="Quartier, type de bien, nom..." aria-label="Recherche">

        <select name="ville" class="qs-field" aria-label="Ville">
            <option value="tous">Toutes les villes</option>
            <?php foreach ($villes as $v): ?>
            <option value="<?= esc($v, 'attr') ?>"><?= esc(ucfirst($v)) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn-nuit qs-btn">Rechercher →</button>
    </form>

    <div class="qs-stats mono">
        <span><strong><?= count($agences) ?></strong> agences</span>
        <span><strong><?= count($properties) ?></strong> biens</span>
        <span><strong><?= count($villes) ?></strong> villes</span>
    </div>
</div>
