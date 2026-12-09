<?php $activeTab = $activeTab ?? 'accueil'; ?>
<section class="page <?= in_array($activeTab, ['apropos', 'propos'], true) ? 'active' : '' ?>" id="page-apropos">
    <div class="about-hero">
        <span class="badge-tag">Immobilier &middot; Référence Sénégal</span>
        <h2><span>Ajamat Immobilier</span></h2>
        <p>La plateforme multi-services d'intermédiation et de gestion immobilière au Sénégal, facilitant l'accès au
            logement et à l'investissement.</p>
    </div>

    <div class="about-grid">
        <div class="about-card">
            <div class="card-icon">🎯</div>
            <h3>Notre Mission</h3>
            <p>Connecter directement les agences immobilières sénégalaises avec leurs clients locaux et la diaspora, en
                garantissant transparence, rapidité et fiabilité à chaque étape de la transaction.</p>
        </div>
        <div class="about-card">
            <div class="card-icon">🌍</div>
            <h3>Notre Vision</h3>
            <p>Moderniser l'écosystème immobilier sénégalais grâce au numérique, en offrant des outils de gestion
                transparents et sécurisés pour propriétaires, locataires et agences.</p>
        </div>
    </div>

    <div class="about-utility-section">
        <h3>💡 Pourquoi choisir Ajamat Immobilier ?</h3>
        <div class="features-grid">
            <div class="feature-box">
                <div class="feature-icon">🏢</div>
                <h4>Centralisation Globale</h4>
                <p>Accédez à toute l'offre immobilière (ventes, locations, séjour hôtelier, véhicules) sur un seul
                    portail dédié.</p>
            </div>
            <div class="feature-box">
                <div class="feature-icon">📱</div>
                <h4>Paiement Mobile Money</h4>
                <p>Réservation instantanée et règlement sécurisé des loyers via Wave, Orange Money et cartes bancaires.
                </p>
            </div>
            <div class="feature-box">
                <div class="feature-icon">📄</div>
                <h4>Gestion Automatisée</h4>
                <p>Édition et génération automatique des quittances, reçus de paiement et suivis administratifs.</p>
            </div>
            <div class="feature-box">
                <div class="feature-icon">🚀</div>
                <h4>Vitrine Digitalisée</h4>
                <p>Mise en avant des agences partenaires avec espace dédié pour maximiser leur visibilité locale et
                    internationale.</p>
            </div>
        </div>
    </div>
</section>
