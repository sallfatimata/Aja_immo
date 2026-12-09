<?php
$activeTab = $activeTab ?? 'accueil';
$slides    = ['hero-1.jpg', 'hero-2.jpg', 'hero-3.jpg']; // public/assets/img/hero/
?>
<section class="page <?= $activeTab === 'accueil' ? 'active' : '' ?>" id="page-accueil">
    <div class="hero">
        <div class="hero-bg-slider">
            <?php foreach ($slides as $i => $file): ?>
            <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>"
                style="background-image:url('<?= asset_url('img/hero/' . $file) ?>');"></div>
            <?php endforeach; ?>
        </div>
        <div class="hero-overlay"></div>

        <div class="hero-content">
            <div>
                <div class="eyebrow mono">Toute l'offre immobilière sénégalaise en un clic</div>
                <h1>Le bien idéal, <em>partout au Sénégal</em>, en un seul endroit.</h1>
                <p class="lede">AJAMAT IMMOBILIER connecte les agences immobilières sénégalaises à leurs clients :
                    diffusion instantanée des annonces, paiement par Mobile Money, quittances automatiques et suivi en
                    temps réel — pour la vente, la location, l'hôtellerie et la location de véhicules.</p>
            </div>

            <?php // Pour réactiver la recherche rapide, retirer les "//" : ?>
            <?php // echo $this->include('home/quick_search'); ?>
        </div>
    </div>
</section>
