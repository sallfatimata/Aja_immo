<?php
/**
 * V_accueil.php
 * Vue "One-Page / Multivues" optimisée pour AJAMAT IMMOBILIER.
 * 
 * Reçoit : $properties (array), $agences (array), $activeTab (string)
 */

$activeTab  = $activeTab ?? 'proprietes';
$properties = $properties ?? [];
$agences    = $agences ?? [];

$typeSuffix = [
    'location' => ' /mois',
    'vente'    => '',
    'nuit'     => ' /nuit'
];

$placeholderImg = [
    'immobilier' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=500&q=80',
    'hotel'      => 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?auto=format&fit=crop&w=500&q=80',
    'voiture'    => 'https://images.unsplash.com/photo-1583121274602-3e2820c69888?auto=format&fit=crop&w=500&q=80'
];

if (!isset($villesProprietes)) {
    $villesProprietes = array_unique(array_filter(array_column($properties, 'ville')));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AJAMAT IMMOBILIER - Propriétés & Agences</title>
    
    <!-- Polices Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;700&family=IBM+Plex+Mono:wght@400;500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- CSS Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        :root {
            --ink: #1E1A12; 
            --nuit: #14213A; 
            --nuit-2: #1E3358;
            --laterite: #B8441F; 
            --laterite-dark: #8F3417; 
            --lagon: #0C6B62;
            --sable: #ECDFC4; 
            --creme: #FAF6EE;
            --line: rgba(30,26,18,0.12); 
            --line-soft: rgba(250,246,238,0.18);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body { background: var(--creme); color: var(--ink); font-family: 'Inter', sans-serif; -webkit-font-smoothing: antialiased; min-height: 100vh; display: flex; flex-direction: column; }
        h1, h2, h3, .display { font-family: 'Fraunces', serif; font-weight: 600; letter-spacing: -0.01em; }
        .mono { font-family: 'IBM Plex Mono', monospace; letter-spacing: 0.06em; text-transform: uppercase; }
        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; cursor: pointer; }
        ::selection { background: var(--laterite); color: var(--creme); }

        /* ---------- Boutons & Formulaires ---------- */
        .btn-ajamat {
            background-color: var(--laterite);
            color: var(--creme);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-ajamat:hover {
            background-color: var(--laterite-dark);
            color: var(--creme);
            transform: translateY(-1px);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--laterite);
            box-shadow: 0 0 0 0.25rem rgba(184, 68, 31, 0.25);
        }

        /* ---------- Alerts ---------- */
        .alert { padding: 15px 20px; margin-bottom: 20px; border-radius: 8px; font-size: 15px; font-weight: 500; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }

        /* ---------- HEADER ---------- */
        header { 
            position: sticky; 
            top: 0; 
            z-index: 100; 
            background: var(--nuit); 
            color: var(--creme); 
            border-bottom: 1px solid var(--line-soft); 
        }

        .header-inner { 
            max-width: 1200px; 
            margin: 0 auto; 
            display: flex; 
            align-items: center; 
            justify-content: space-between; 
            padding: 14px 24px; 
            gap: 32px;
        }

        .logo { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            text-decoration: none;
            flex-shrink: 0;
        }

        .logo .mark { 
            width: 38px; 
            height: 38px; 
            border-radius: 8px; 
            background: linear-gradient(155deg, var(--laterite), var(--laterite-dark)); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-family: 'Fraunces', serif; 
            font-weight: 700; 
            font-size: 18px; 
            color: var(--creme); 
        }

        .logo-text {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .logo .word { 
            font-family: 'Fraunces', serif; 
            font-size: 19px; 
            font-weight: 600; 
            line-height: 1.1;
            color: var(--creme);
        }

        .logo .tag { 
            font-size: 10px; 
            color: var(--sable); 
            opacity: 0.8; 
            margin-top: 2px;
        }

        nav { 
            display: flex; 
            align-items: center; 
            gap: 8px; 
        }

        nav a { 
            background: none; 
            border: none; 
            color: var(--sable); 
            font-size: 14px; 
            padding: 8px 16px; 
            border-radius: 20px; 
            transition: all .18s ease; 
            font-weight: 500; 
            display: inline-block;
            text-align: center;
        }

        nav a:hover { 
            background: rgba(250,246,238,0.1); 
            color: var(--creme); 
        }

        nav a.active { 
            background: var(--laterite); 
            color: var(--creme); 
        }

        .nav-toggle { 
            display: none; 
            background: none; 
            border: 1px solid var(--line-soft); 
            color: var(--creme); 
            border-radius: 8px; 
            padding: 6px 12px; 
            font-size: 18px;
        }

        /* ---------- Layout & Sections ---------- */
        main { max-width: 1180px; width: 100%; margin: 0 auto; padding: 30px 24px; flex: 1; }
        section.page { display: none; animation: fade .45s ease; }
        section.page.active { display: block; }
        @keyframes fade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        /* ---------- Secteurs & Cartes ---------- */
        .sector-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin: 30px 0 40px 0; }
        .sector-card { position: relative; height: 160px; border-radius: 12px; overflow: hidden; cursor: pointer; border: 3px solid transparent; transition: all .3s ease; }
        .sector-card .card-bg { position: absolute; inset: 0; background-size: cover; background-position: center; transition: transform .5s ease; }
        .sector-card:hover .card-bg { transform: scale(1.08); }
        .sector-card .card-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.85) 100%); }
        .sector-card.active { border-color: var(--laterite); box-shadow: 0 8px 25px rgba(184,68,31,0.3); }
        .sector-card .card-content { position: absolute; bottom: 15px; left: 15px; right: 15px; color: white; z-index: 2; }
        .sector-card h3 { margin: 0; font-size: 1.2rem; font-family: 'Fraunces', serif; }
        .sector-card p { margin: 2px 0 0; font-size: 0.82rem; opacity: .85; }

        /* ---------- Grille de Biens ---------- */
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 22px; padding-bottom: 30px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 14px; overflow: hidden; transition: transform .18s ease, box-shadow .18s ease; cursor: pointer; }
        .card:hover { transform: translateY(-4px); box-shadow: 0 14px 28px rgba(20,33,58,0.12); }
        .card-media { height: 180px; position: relative; background-size: cover; background-position: center; }
        .card-badge { position: absolute; top: 10px; left: 10px; background: rgba(20,33,58,0.85); color: var(--creme); font-size: 10px; padding: 4px 9px; border-radius: 999px; }
        .card-price { position: absolute; bottom: 10px; right: 10px; background: var(--creme); color: var(--ink); font-size: 12.5px; font-weight: 700; padding: 5px 10px; border-radius: 8px; }
        .card-body { padding: 16px 18px 18px; }
        .card-body h3 { font-size: 16px; font-weight: 600; margin-bottom: 4px; }
        .card-loc { font-size: 12.5px; color: rgba(30,26,18,0.55); display: flex; align-items: center; gap: 5px; }

        /* ---------- Footer ---------- */
        footer { border-top: 1px solid var(--line); padding: 26px 0; background: var(--creme); }
        footer .inner { max-width: 1180px; margin: 0 auto; padding: 0 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        footer .mono { font-size: 10.5px; color: rgba(30,26,18,0.45); }

        /* ---------- RESPONSIVE HEADER ---------- */
        @media (max-width: 868px) {
            .header-inner { flex-wrap: wrap; padding: 12px 16px; }
            .nav-toggle { display: block; }
            
            nav { 
                display: none; 
                width: 100%; 
                flex-direction: column; 
                align-items: stretch; 
                padding-top: 12px; 
                gap: 6px;
            }
            
            nav.open { display: flex; }
            
            nav a { 
                text-align: left; 
                border-radius: 8px; 
                padding: 10px 14px;
            }
        }
    </style>
</head>
<body>

<!-- EN-TÊTE HARMONISÉ -->
<header>
    <div class="header-inner">
        <a href="<?= base_url('accueil') ?>" class="logo">
            <div class="mark">A</div>
            <div class="logo-text">
                <span class="word">AJAMAT</span>
                <span class="tag mono">Immobilier &middot; Sénégal</span>
            </div>
        </a>

        <button class="nav-toggle" id="btn-toggle-menu" aria-label="Menu">☰</button>

        <nav id="nav">
            <a href="<?= base_url('accueil') ?>" class="<?= $activeTab === 'accueil' ? 'active' : '' ?>">Accueil</a> 
            <a href="<?= base_url('proprietes') ?>" class="<?= $activeTab === 'proprietes' ? 'active' : '' ?>">Propriétés</a> 
            <a href="<?= base_url('agences') ?>" class="<?= $activeTab === 'agences' ? 'active' : '' ?>">Agences</a>  
            <a href="<?= base_url('contact') ?>" class="<?= $activeTab === 'contact' ? 'active' : '' ?>">Contact</a>
            <a href="<?= base_url('propos') ?>" class="<?= $activeTab === 'propos' ? 'active' : '' ?>">À propos</a>  
        </nav>
    </div>
</header>

<!-- CONTENU PRINCIPAL -->
<main>
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-error"><?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- SECTION PROPRIÉTÉS -->
    <section class="page <?= $activeTab === 'proprietes' ? 'active' : '' ?>" id="page-proprietes">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h2 class="mb-1">GESTION DES BIENS</h2>
                <p class="text-muted mb-0">Les articles disponibles partout au Sénégal.</p>
            </div>
        </div>

        <!-- BARRE DE RECHERCHE & FILTRES -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <input type="text" id="search-input" class="form-control" placeholder="Rechercher une ville, un quartier, une villa..." oninput="filtrerBiens()">
            </div>
            <div class="col-md-3">
                <select id="filter-ville" class="form-select" onchange="filtrerBiens()">
                    <option value="tous">Toutes les villes</option>
                    <?php foreach ($villesProprietes as $v): ?>
                        <option value="<?= esc($v) ?>"><?= esc(ucfirst($v)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select id="filter-tri" class="form-select" onchange="filtrerBiens()">
                    <option value="defaut">Trier par : Nouveautés</option>
                    <option value="asc">Prix : Croissant</option>
                    <option value="desc">Prix : Décroissant</option>
                </select>
            </div>
        </div>

        <!-- FILTRE PAR SECTEUR -->
        <div class="sector-cards" id="sector-tabs">
            <div class="sector-card active" data-sector="immobilier" onclick="changerSecteur('immobilier', this)">
                <div class="card-bg" style="background-image:url('<?= $placeholderImg['immobilier'] ?>');"></div>
                <div class="card-overlay"></div>
                <div class="card-content"><h3>🏠 Immobilier</h3><p>Maisons, appartements</p></div>
            </div>
            <div class="sector-card" data-sector="hotel" onclick="changerSecteur('hotel', this)">
                <div class="card-bg" style="background-image:url('<?= $placeholderImg['hotel'] ?>');"></div>
                <div class="card-overlay"></div>
                <div class="card-content"><h3>🏨 Hôtels</h3><p>Chambres, suites</p></div>
            </div>
            <div class="sector-card" data-sector="voiture" onclick="changerSecteur('voiture', this)">
                <div class="card-bg" style="background-image:url('<?= $placeholderImg['voiture'] ?>');"></div>
                <div class="card-overlay"></div>
                <div class="card-content"><h3>🚗 Véhicules</h3><p>Voitures, SUV</p></div>
            </div>
        </div>

        <!-- GRILLE DES BIENS -->
        <div class="grid" id="properties-grid"> 
            <?php if (empty($properties)): ?>
                <div style="grid-column:1/-1;text-align:center;padding:40px;color:#888;">Aucun bien enregistré pour le moment.</div>
            <?php else: ?>
                <?php foreach ($properties as $p): ?>
                    <?php
                    $cat       = strtolower($p['categorie'] ?? 'immobilier');
                    $suffix    = $typeSuffix[$p['type_offre'] ?? ''] ?? '';
                    $image     = !empty($p['image']) ? base_url('public/uploads/properties/' . $p['image']) : ($placeholderImg[$cat] ?? $placeholderImg['immobilier']);
                    $prixTexte = number_format((float) ($p['prix'] ?? 0), 0, ',', '.') . ' FCFA' . $suffix;
                    ?>
                    <div class="card property-item" 
                         data-secteur="<?= esc($cat) ?>" 
                         data-ville="<?= esc(strtolower($p['ville'] ?? '')) ?>" 
                         data-titre="<?= esc(strtolower($p['titre'] ?? '')) ?>" 
                         data-lieu="<?= esc(strtolower($p['adresse'] ?? '')) ?>" 
                         data-prix="<?= (float) ($p['prix'] ?? 0) ?>" 
                         onclick="ouvrirDetail(<?= (int) $p['id'] ?>)">
                        <div class="card-media" style="background-image:url('<?= esc($image) ?>');">
                            <span class="card-badge"><?= esc(strtoupper($cat)) ?></span>
                            <span class="card-price"><?= esc($prixTexte) ?></span>
                        </div>
                        <div class="card-body">
                            <h3><?= esc($p['titre'] ?? 'Sans titre') ?></h3>
                            <div class="card-loc">📍 <?= esc($p['adresse'] ?? '') ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- SECTION AGENCES -->
    <section class="page <?= $activeTab === 'agences' ? 'active' : '' ?>" id="page-agences">
        <h2>Nos Agences Partenaires</h2>
        <div class="grid mt-3">
            <?php if (empty($agences)): ?>
                <div style="grid-column:1/-1;text-align:center;padding:40px;color:#888;">Aucune agence disponible.</div>
            <?php else: ?>
                <?php foreach ($agences as $a): ?>
                    <div class="card p-3">
                        <h3><?= esc($a['nom'] ?? '') ?></h3>
                        <p>📍 <?= esc($a['ville'] ?? '') ?> - <?= esc($a['quartier'] ?? '') ?></p>
                        <p>📞 <?= esc($a['telephone'] ?? '') ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- SECTION CONTACT -->
    <section class="page <?= $activeTab === 'contact' ? 'active' : '' ?>" id="page-contact">
        <h2>Contactez-nous</h2>
        <p class="text-muted">Des questions ? Remplissez le formulaire ci-dessous.</p>
    </section>

    <!-- SECTION À PROPOS -->
    <section class="page <?= $activeTab === 'propos' ? 'active' : '' ?>" id="page-apropos">
        <h2>À propos d'AJAMAT</h2>
        <p class="text-muted">Plateforme immobilière de référence au Sénégal.</p>
    </section>
</main>

<!-- PIED DE PAGE -->
<footer>
    <div class="inner">
        <div>&copy; <?= date('Y') ?> AJAMAT Immobilier</div>
        <div class="mono">Tous droits réservés</div>
    </div>
</footer>

<!-- SCRIPTS JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let secteurActif = 'immobilier';

// Toggle Menu Mobile
document.getElementById('btn-toggle-menu').addEventListener('click', function() {
    document.getElementById('nav').classList.toggle('open');
});

function changerSecteur(secteur, elem) {
    secteurActif = secteur;
    document.querySelectorAll('.sector-card').forEach(c => c.classList.remove('active'));
    elem.classList.add('active');
    filtrerBiens();
}

function filtrerBiens() {
    const recherche = document.getElementById('search-input').value.toLowerCase();
    const ville = document.getElementById('filter-ville').value.toLowerCase();
    const items = document.querySelectorAll('.property-item');

    items.forEach(item => {
        const itemSecteur = item.getAttribute('data-secteur');
        const itemVille = item.getAttribute('data-ville');
        const itemTitre = item.getAttribute('data-titre');
        const itemLieu = item.getAttribute('data-lieu');

        const matchSecteur = (itemSecteur === secteurActif);
        const matchVille = (ville === 'tous' || itemVille === ville);
        const matchSearch = (itemTitre.includes(recherche) || itemLieu.includes(recherche));

        if (matchSecteur && matchVille && matchSearch) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

/**
 * Fonction de redirection vers la vue détaillée du bien 
 * et gestion de la réservation.
 */
function ouvrirDetail(id) {
    window.location.href = "<?= base_url('admib/properties/detail/') ?>" + id;
}

document.addEventListener('DOMContentLoaded', filtrerBiens);
</script>

</body>
</html>