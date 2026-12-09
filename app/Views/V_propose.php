<?php
/**
 * V_accueil.php
 * Vue unique (style "one-page") pour AJAMAT IMMOBILIER.
 *
 * Reçoit toujours : $properties (array), $agences (array),$activeTab (string)
 * Optionnel : $editProperty,$editAgence (pour préremplir un formulaire de modification)
 */

$activeTab  =$activeTab ?? 'accueil';
$properties =$properties ?? [];
$agences    =$agences ?? [];

$isAdmin = (bool) (session()->get('role') === 'admin');

$typeSuffix = [
    'vente'           => '',
    'location_longue' => ' / mois',
    'location_courte' => ' / nuit',
];

$placeholderImg = [
    'immobilier' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=600&q=80',
    'hotel'      => 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?auto=format&fit=crop&w=600&q=80',
    'voiture'    => 'https://images.unsplash.com/photo-1583121274602-3e2820c69888?auto=format&fit=crop&w=600&q=80',
];

$propertiesForJs = array_map(function ($p) use ($typeSuffix, $placeholderImg) {$suffix = $typeSuffix[$p['type_offre']] ?? '';
    $image  = !empty($p['image'])
        ? base_url('uploads/properties/' . $p['image'])
        : ($placeholderImg[$p['categorie']] ?? $placeholderImg['immobilier']);

    return [
        'id'          => (int) $p['id'],
        'titre'       => $p['titre'],
        'secteur'     => $p['categorie'],
        'ville'       => $p['ville'],
        'lieu'        => $p['adresse'],
        'prix'        => (float) $p['prix'],
        'prixTexte'   => number_format((float) $p['prix'], 0, ',', '.') . ' FCFA' .$suffix,
        'image'       => $image,
        'description' => $p['description'],
        'agence'      => $p['agence_nom'] ?? $p['agence'] ?? null,
        'stats'       => [
            'chambres'   => (int) ($p['chambres'] ?? 0),
            'sallesbain' => (int) ($p['salles_bain'] ?? 0),             'verifie'    => !empty($p['est_verifie']) ? 'Oui' : 'Non',
        ],
    ];
}, $properties);

$agencesForJs = array_map(function ($a) {
    $logo = !empty($a['logo'])
        ? base_url('uploads/agences/' . $a['logo'])
        : 'https://images.unsplash.com/photo-1560179707-f14e90ef3623?auto=format&fit=crop&w=150&q=80';

    return [
        'id'       => (int) $a['id'],
        'nom'      => $a['nom'],
        'ville'    => $a['ville'],
        'quartier' => $a['quartier'] ?? '',
        'desc'     => $a['description'] ?? '',
        'logo'     => $logo,
        'phone'    => $a['telephone'],
        'statut'   => $a['statut'],
    ];
}, $agences);

$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');$flashErrors  = session()->getFlashdata('errors');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AJAMAT IMMOBILIER - Sénégal</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
:root{
  --ink:#1E1A12; --nuit:#14213A; --nuit-2:#1E3358;
  --laterite:#B8441F; --laterite-dark:#8F3417; --lagon:#0C6B62;
  --sable:#ECDFC4; --creme:#FAF6EE;
  --line:rgba(30,26,18,0.12); --line-soft:rgba(250,246,238,0.18);
}
*{box-sizing:border-box; margin:0; padding:0;}
html{scroll-behavior:smooth;}
body{background:var(--creme); color:var(--ink); font-family:'Inter',sans-serif; -webkit-font-smoothing:antialiased; min-height:100vh;}
h1,h2,h3,.display{font-family:'Fraunces',serif; font-weight:600; letter-spacing:-0.01em;}
.mono{font-family:'IBM Plex Mono',monospace; letter-spacing:0.06em; text-transform:uppercase;}
a{color:inherit; text-decoration:none;}
button{font-family:inherit; cursor:pointer;}
::selection{background:var(--laterite); color:var(--creme);}

/* --- Alertes --- */
.alert{padding:15px 20px; margin-bottom:20px; border-radius:10px; font-size:14.5px; font-weight:500; box-shadow:0 4px 12px rgba(0,0,0,0.03);}
.alert-success{background:#d1fae5; color:#065f46; border:1px solid #10b981;}
.alert-error{background:#fee2e2; color:#991b1b; border:1px solid #ef4444;}

/* --- Header & Navigation --- */
header{position:sticky; top:0; z-index:50; background:var(--nuit); color:var(--creme); border-bottom:1px solid var(--line-soft); box-shadow:0 4px 20px rgba(0,0,0,0.08);}
 .header-inner {
        max-width: 1180px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 24px;
        gap: 16px;
    }
.logo{display:flex; align-items:baseline; gap:10px;}
.logo .mark{width:36px; height:36px; border-radius:10px; background:linear-gradient(155deg,var(--laterite),var(--laterite-dark)); display:flex; align-items:center; justify-content:center; font-family:'Fraunces',serif; font-weight:700; font-size:18px; color:var(--creme); flex:0 0 auto;}
.logo .word{font-family:'Fraunces',serif; font-size:21px; font-weight:600; letter-spacing:0.01em;}
.logo .tag{font-size:10px; color:var(--sable); opacity:.75; display:block; margin-top:1px;}
nav{display:flex; align-items:center; gap:8px;}
nav button, nav a.nav-link{background:none; border:none; color:var(--sable); font-size:14px; padding:10px 16px; border-radius:999px; transition:all .2s ease; font-weight:500; text-decoration:none;}
nav button:hover, nav a.nav-link:hover{background:rgba(250,246,238,0.1); color:var(--creme);}
nav button.active, nav a.nav-link.active{background:var(--laterite); color:var(--creme); font-weight:600;}
.nav-toggle{display:none; background:none; border:1px solid var(--line-soft); color:var(--creme); border-radius:8px; padding:8px 12px; font-size:18px;}

main{max-width:1180px; margin:0 auto; padding:20px 24px 60px;}
section.page{display:none; animation:fade .4s ease;}
section.page.active{display:block;}
@keyframes fade{from{opacity:0; transform:translateY(8px);} to{opacity:1; transform:translateY(0);}}

/* --- Page À Propos --- */
#page-apropos { padding-top: 20px; }
.about-hero {
    background: linear-gradient(135deg, var(--nuit), var(--nuit-2));
    color: var(--creme); padding: 56px 32px; border-radius: 20px;
    text-align: center; margin-bottom: 36px; box-shadow: 0 12px 35px rgba(20, 33, 58, 0.15);
    position: relative; overflow: hidden;
}
.about-hero::after {
    content: ''; position: absolute; bottom: -40px; right: -40px;
    width: 180px; height: 180px; background: var(--laterite);
    opacity: 0.15; border-radius: 50%; pointer-events: none;
}
.badge-tag {
    display: inline-block; background: rgba(236, 223, 196, 0.15); color: var(--sable);
    font-family: 'IBM Plex Mono', monospace; font-size: 0.75rem; letter-spacing: 0.08em;
    text-transform: uppercase; padding: 6px 16px; border-radius: 999px;
    border: 1px solid rgba(236, 223, 196, 0.25); margin-bottom: 16px;
}
.about-hero h2 { font-size: 2.5rem; font-weight: 700; color: #ffffff; margin-bottom: 16px; }
.about-hero h2 span { color: var(--sable); }
.about-hero p { max-width: 700px; margin: 0 auto; font-size: 1.05rem; line-height: 1.65; color: var(--sable); opacity: 0.9; }

.about-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-bottom: 40px; }
.about-card {
    background: #ffffff; border: 1px solid var(--line); border-radius: 16px; padding: 32px;
    box-shadow: 0 6px 20px rgba(20, 33, 58, 0.04); transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.about-card:hover { transform: translateY(-5px); box-shadow: 0 16px 30px rgba(20, 33, 58, 0.08); }
.about-card .card-icon {
    width: 56px; height: 56px; background: var(--creme); border-radius: 14px;
    display: flex; align-items: center; justify-content: center; font-size: 1.6rem;
    margin-bottom: 20px; border: 1px solid var(--line);
}
.about-card h3 { font-size: 1.4rem; color: var(--nuit); margin-bottom: 12px; }
.about-card p { font-size: 0.95rem; color: #475569; line-height: 1.65; margin: 0; }

.about-utility-section {
    background: #ffffff; border: 1px solid var(--line); border-radius: 20px;
    padding: 40px 32px; box-shadow: 0 6px 20px rgba(20, 33, 58, 0.04);
}
.about-utility-section h3 { font-size: 1.6rem; color: var(--nuit); text-align: center; margin-bottom: 32px; }
.features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }
.feature-box {
    background: var(--creme); border-radius: 14px; padding: 24px;
    border: 1px solid rgba(30, 26, 18, 0.06); transition: transform 0.25s ease, border-color 0.25s ease;
}
.feature-box:hover { transform: translateY(-3px); border-color: var(--laterite); }
.feature-box .feature-icon {
    width: 46px; height: 46px; background: #ffffff; border-radius: 12px;
    display: flex; align-items: center; justify-content: center; font-size: 1.3rem;
    margin-bottom: 16px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
}
.feature-box h4 { font-size: 1.05rem; font-weight: 700; color: var(--nuit); margin-bottom: 8px; }
.feature-box p { font-size: 0.88rem; color: #475569; line-height: 1.55; margin: 0; }

/* --- Footer --- */
footer{border-top:1px solid var(--line); padding:30px 0; margin-top:40px; background: #ffffff;}
footer .inner{max-width:1180px; margin:0 auto; padding:0 24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;}
footer .mono{font-size:11px; color:rgba(30,26,18,0.55);}

/* --- Responsive --- */
@media (max-width:900px){
  .header-inner{flex-wrap:wrap;}
  nav{display:none; width:100%; flex-direction:column; align-items:stretch; padding-top:12px; gap:4px;}
  nav.open{display:flex;}
  nav button, nav a.nav-link{text-align:left; padding:12px 16px;}
  .nav-toggle{display:block;}
  .about-grid, .features-grid{grid-template-columns:1fr;}
}
</style>
</head>

<body>

<div style="max-width:1180px;margin:16px auto 0;padding:0 24px;">
    <?php if ($flashSuccess): ?><div class="alert alert-success"><?= esc($flashSuccess) ?></div><?php endif; ?>
    <?php if ($flashError): ?><div class="alert alert-error"><?= esc($flashError) ?></div><?php endif; ?>
    <?php if (!empty($flashErrors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0;padding-left:18px;">
            <?php foreach ($flashErrors as $err): ?><li><?= esc($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>


<header>
    <div class="header-inner">
        <div class="logo">
            <div class="mark">A</div>
            <div>
                <div class="word">AJAMAT</div>
                <span class="tag mono">Immobilier &middot; Sénégal</span>
            </div>
        </div>
        <button class="nav-toggle" onclick="document.getElementById('nav').classList.toggle('open')">☰</button>
         <nav id="nav">
            <a href="<?= base_url('accueil') ?>" class="nav-link <?= $activeTab === 'accueil' ? 'active' : '' ?>">Accueil</a>
            <a href="<?= base_url('proprietes') ?>" class="nav-link <?= $activeTab === 'proprietes' ? 'active' : '' ?>">Propriétés</a>
            <a href="<?= base_url('contact') ?>" class="nav-link <?= $activeTab === 'contact' ? 'active' : '' ?>">Contact</a>
            <a href="<?= base_url('propos') ?>" class="nav-link <?= $activeTab === 'apropos' ? 'active' : '' ?>">À propos</a>
        </nav>
    </div>
</header>

<main>
    <!-- SECTION À PROPOS -->
    <section class="page <?= $activeTab === 'apropos' ? 'active' : '' ?>" id="page-apropos">
        <div class="about-hero">
            <span class="badge-tag">Immobilier &middot; Référence Sénégal</span>
            <h2><span>Ajamat Immobilier</span></h2>
            <p>La plateforme multi-services d'intermédiation et de gestion immobilière au Sénégal, facilitant l'accès au logement et à l'investissement de qualité.</p>
        </div>

        <div class="about-grid">
            <div class="about-card">
                <div class="card-icon">🎯</div>
                <h3>Notre Mission</h3>
                <p>Connecter directement les agences immobilières sénégalaises avec leurs clients locaux et la diaspora, en garantissant transparence, rapidité et fiabilité à chaque étape de la transaction.</p>
            </div>
            <div class="about-card">
                <div class="card-icon">🌍</div>
                <h3>Notre Vision</h3>
                <p>Moderniser l'écosystème immobilier sénégalais grâce au numérique, en offrant des outils de gestion transparents et sécurisés pour propriétaires, locataires et agences partenaires.</p>
            </div>
        </div>

        <div class="about-utility-section">
            <h3>💡 Pourquoi choisir Ajamat Immobilier ?</h3>
            <div class="features-grid">
                <div class="feature-box">
                    <div class="feature-icon">🏢</div>
                    <h4>Centralisation Globale</h4>
                    <p>Accédez à toute l'offre immobilière (ventes, locations, séjour hôtelier, véhicules) sur un seul portail dédié.</p>
                </div>
                <div class="feature-box">
                    <div class="feature-icon">📱</div>
                    <h4>Paiement Mobile Money</h4>
                    <p>Réservation instantanée et règlement sécurisé des loyers via Wave, Orange Money et cartes bancaires.</p>
                </div>
                <div class="feature-box">
                    <div class="feature-icon">📄</div>
                    <h4>Gestion Automatisée</h4>
                    <p>Édition et génération automatique des quittances, reçus de paiement et suivis administratifs.</p>
                </div>
                <div class="feature-box">
                    <div class="feature-icon">🚀</div>
                    <h4>Vitrine Digitalisée</h4>
                    <p>Mise en avant des agences partenaires avec espace dédié pour maximiser leur visibilité locale et internationale.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<footer>
    <div class="inner">
        <div class="mono">&copy; 2026 AJAMAT IMMOBILIER — Tous droits réservés.</div>
        <div class="mono">Plateforme Immobilière & Hôtelière du Sénégal</div>
    </div>
</footer>

<script>
let biens = <?= json_encode($propertiesForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

function goPage(pageId) {
    const target = document.getElementById('page-' + pageId);
    if (!target) return;

    document.querySelectorAll('section.page').forEach(sec => sec.classList.remove('active'));
    document.querySelectorAll('nav button, nav a.nav-link').forEach(btn => btn.classList.remove('active'));

    target.classList.add('active');
    const btn = document.querySelector(`nav [data-page="${pageId}"], nav a[href$="${pageId}"]`);
    if (btn) btn.classList.add('active');

    document.getElementById('nav').classList.remove('open');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

window.addEventListener('DOMContentLoaded', () => {
    goPage('<?= esc($activeTab, 'js') ?>');
});
</script>
</body>
</html>