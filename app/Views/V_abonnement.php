<?php
$activeTab  = $activeTab ?? 'proprietes';
$properties = $properties ?? [];
$agences    = $agences ?? [];

/* ================= CONFIGURATION ================= */
$typeSuffix = ['location' => ' / mois', 'vente' => '', 'nuit' => ' / nuit'];

// Montant affiché au client : IDENTIQUE à C_reservations::calculerMontant()
// (location = 1 mois ; vente / véhicule = acompte de 10 %). Il est payé APRÈS acceptation de l'agence
// et toujours recalculé côté serveur.
$tauxAcompte = 0.10;
$acompteMin  = 5000;

$placeholderImg = [
    'immobilier' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=85',
    'hotel'      => 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?auto=format&fit=crop&w=1000&q=85',
    'voiture'    => 'https://images.unsplash.com/photo-1583121274602-3e2820c69888?auto=format&fit=crop&w=1000&q=85',
];

$statutsLabels = ['disponible' => 'Disponible', 'reserve' => 'Réservé', 'occupe' => 'Occupé'];

$normStatut = function ($s) use ($statutsLabels) {
    $s = strtolower(trim((string) $s));
    return isset($statutsLabels[$s]) ? $s : 'disponible';
};

$normCat = function ($p) {
    $c = strtolower(trim((string) ($p['categorie'] ?? 'immobilier')));
    return in_array($c, ['immobilier', 'hotel', 'voiture'], true) ? $c : 'immobilier';
};

/* ================= LABELS DES PIECES ================= */
$piecesLabels = [
    'immobilier' => [
        'salon'      => ['label' => 'Salon',         'icone' => '🛋️'],
        'chambre'    => ['label' => 'Chambres',      'icone' => '🛏️'],
        'cuisine'    => ['label' => 'Cuisine',       'icone' => '🍳'],
        'salle_bain' => ['label' => 'Salle de bain', 'icone' => '🚿'],
        'toilette'   => ['label' => 'Toilettes',     'icone' => '🚽'],
        'garage'     => ['label' => 'Garage',        'icone' => '🚗'],
        'exterieur'  => ['label' => 'Extérieur',     'icone' => '🌳'],
        'general'    => ['label' => 'Vue générale',  'icone' => '📷'],
    ],
    'hotel' => [
        'chambre'    => ['label' => 'Chambre',       'icone' => '🛏️'],
        'salle_bain' => ['label' => 'Salle de bain', 'icone' => '🚿'],
        'reception'  => ['label' => 'Réception',     'icone' => '🛎️'],
        'piscine'    => ['label' => 'Piscine',       'icone' => '🏊'],
        'restaurant' => ['label' => 'Restaurant',    'icone' => '🍽️'],
        'exterieur'  => ['label' => 'Extérieur',     'icone' => '🌳'],
        'general'    => ['label' => 'Vue générale',  'icone' => '📷'],
    ],
    'voiture' => [
        'exterieur'    => ['label' => 'Extérieur',       'icone' => '🚗'],
        'interieur'    => ['label' => 'Intérieur',       'icone' => '💺'],
        'moteur'       => ['label' => 'Moteur',          'icone' => '🔧'],
        'tableau_bord' => ['label' => 'Tableau de bord', 'icone' => '🎛️'],
        'general'      => ['label' => 'Vue générale',    'icone' => '📷'],
    ],
];

/* ================= URL D'IMAGE ================= */
$prepareImageUrl = function ($filename) {
    $filename = trim((string) $filename);
    if ($filename === '') return null;
    if (preg_match('#^https?://#i', $filename)) return $filename;

    $filename = ltrim($filename, '/');
    $basename = basename($filename);

    $candidats = [
        'uploads/properties/' . $basename,
        'public/uploads/properties/' . $basename,
        ltrim(preg_replace('#^public/#', '', $filename), '/'),
        $filename,
    ];

    foreach ($candidats as $c) {
        $c = ltrim($c, '/');
        if ($c !== '' && is_file(FCPATH . $c)) return base_url($c);
    }

    return base_url('uploads/properties/' . $basename);
};

/* ================= IMAGES D'UN BIEN ================= */
$prepareImages = function ($p, $cat) use ($placeholderImg, $prepareImageUrl) {
    $result = [];
    $images = $p['images'] ?? [];

    if (is_string($images)) {
        $decoded = json_decode($images, true);
        if (json_last_error() === JSON_ERROR_NONE) $images = $decoded;
    }

    if (is_array($images) && !empty($images)) {
        foreach ($images as $img) {
            if (is_string($img))      $a = ['image' => $img];
            elseif (is_array($img))   $a = $img;
            elseif (is_object($img))  $a = (array) $img;
            else continue;

            $filename = trim((string) ($a['image'] ?? $a['url'] ?? $a['filename']
                ?? $a['nom_fichier'] ?? $a['file'] ?? $a['path'] ?? ''));
            if ($filename === '') continue;

            $url = $prepareImageUrl($filename);
            if (!$url) continue;

            $piece = trim((string) ($a['piece'] ?? $a['type_piece'] ?? $a['categorie'] ?? 'general'));
            if ($piece === '') $piece = 'general';
            $piece = str_replace([' ', '-'], '_', strtolower($piece));

            $result[] = ['url' => $url, 'piece' => $piece];
        }
    }

    $mainUrl = !empty($p['image']) ? $prepareImageUrl($p['image']) : null;

    if (!$mainUrl && !empty($result)) {
        $mainUrl = $result[0]['url'];
    }

    if ($mainUrl) {
        $result = array_values(array_filter($result, function ($e) use ($mainUrl) {
            return !($e['url'] === $mainUrl && $e['piece'] === 'general');
        }));
        array_unshift($result, ['url' => $mainUrl, 'piece' => 'general']);
    }

    if (empty($result)) {
        $result[] = ['url' => $placeholderImg[$cat] ?? $placeholderImg['immobilier'], 'piece' => 'general'];
    }

    return $result;
};

/* ================= DONNEES JAVASCRIPT ================= */
$propertiesForJs = array_map(
    function ($p) use ($typeSuffix, $placeholderImg, $normStatut, $normCat, $prepareImages, $tauxAcompte, $acompteMin) {
        $cat        = $normCat($p);
        $typeOffre  = strtolower(trim((string) ($p['type_offre'] ?? '')));
        $suffix     = $typeSuffix[$typeOffre] ?? '';
        $imagesList = $prepareImages($p, $cat);
        $image      = !empty($imagesList[0]['url']) ? $imagesList[0]['url'] : ($placeholderImg[$cat] ?? $placeholderImg['immobilier']);
        $prix       = (float) ($p['prix'] ?? 0);

        return [
            'id'          => (int) ($p['id'] ?? 0),
            'titre'       => $p['titre'] ?? 'Sans titre',
            'categorie'   => strtoupper($cat),
            'type_offre'  => $typeOffre,
            'ville'       => $p['ville'] ?? '',
            'adresse'     => $p['adresse'] ?? '',
            'prix'        => $prix,
            'prixTexte'   => number_format($prix, 0, ',', '.') . ' FCFA' . $suffix,
            'acompte'     => (int) round($typeOffre === 'location' ? $prix : $prix * $tauxAcompte),
            'image'       => $image,
            'images'      => $imagesList,
            'description' => !empty($p['description']) ? $p['description'] : 'Aucune description disponible pour ce bien.',
            'chambres'    => (int) ($p['chambres'] ?? 0),
            'salles_bain' => (int) ($p['salles_bain'] ?? 0),
            'salon'       => (int) ($p['salon'] ?? 0),
            'toilettes'   => (int) ($p['toilettes'] ?? 0),
            'cuisine'     => (int) ($p['cuisine'] ?? 0),
            'statut'      => $normStatut($p['statut'] ?? null),
        ];
    },
    $properties
);

/* ================= VILLES ================= */
if (!isset($villesProprietes)) {
    $villesProprietes = array_unique(array_filter(array_column($properties, 'ville')));
}

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$oldPropertyId = (int) old('property_id');
?>
<?php
$formule = $formule ?? 'mensuel';

$isMensuel = $formule === 'mensuel';

$nomFormule = $isMensuel
    ? 'Abonnement mensuel'
    : 'Abonnement annuel';

$duree = $isMensuel ? '1 mois' : '12 mois';

$tarif = $isMensuel
    ? 'À définir / mois'
    : 'À définir / an';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AJAMAT IMMOBILIER - Propriétés</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
:root{--ink:#1E1A12;--nuit:#14213A;--nuit-2:#1E3358;--laterite:#B8441F;--laterite-dark:#8F3417;--lagon:#0C6B62;--sable:#ECDFC4;--creme:#FAF6EE;--line:rgba(30,26,18,.12);--line-soft:rgba(250,246,238,.18);--transition-base:all .25s cubic-bezier(.4,0,.2,1);--statut-disponible:#0C6B62;--statut-reserve:#9A6700;--statut-occupe:#B42318}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{background:var(--creme);color:var(--ink);font-family:'Inter',sans-serif;min-height:100vh;display:flex;flex-direction:column}
h1,h2,h3,h4,.display{font-family:'Fraunces',serif;font-weight:600;letter-spacing:-.01em}
.mono{font-family:'IBM Plex Mono',monospace;letter-spacing:.06em;text-transform:uppercase}
a{color:inherit;text-decoration:none}
button{font-family:inherit;cursor:pointer}

.btn-ajamat{background:var(--laterite);color:var(--creme);border:none;border-radius:8px;padding:10px 20px;font-weight:600;transition:var(--transition-base)}
.btn-ajamat:hover{background:var(--laterite-dark);color:var(--creme);transform:translateY(-2px)}
.btn-ajamat:disabled{opacity:.7;cursor:not-allowed;transform:none}
.btn-visite{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;background:var(--nuit);color:var(--creme);border:none;border-radius:8px;padding:10px 16px;font-weight:600;font-size:.85rem;transition:var(--transition-base);margin-top:12px}
.btn-visite:hover{background:var(--nuit-2);color:#fff;transform:translateY(-2px)}
.btn-visite .compteur{background:rgba(250,246,238,.18);padding:2px 8px;border-radius:999px;font-size:.75rem}

.form-control,.form-select{border-radius:8px;border-color:var(--line);padding:10px 14px}
.form-control:focus,.form-select:focus{border-color:var(--laterite);box-shadow:0 0 0 .25rem rgba(184,68,31,.18)}

.alert{padding:15px 20px;margin-bottom:20px;border-radius:10px;font-size:14.5px;font-weight:500}
.alert-success{background:#d1fae5;color:#065f46;border:1px solid #10b981}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #ef4444}

.acompte-box{background:var(--creme);border:1px solid var(--line);border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:.85rem}
.acompte-box strong{color:var(--laterite);font-size:1rem}

.statut-badge{display:inline-flex;align-items:center;gap:6px;color:#fff;font-size:11px;font-weight:700;line-height:1;padding:6px 11px;border-radius:999px;white-space:nowrap}
.statut-badge::before{content:'';width:7px;height:7px;border-radius:50%;background:#fff}
.statut-badge.statut-disponible{background:var(--statut-disponible)}
.statut-badge.statut-reserve{background:var(--statut-reserve)}
.statut-badge.statut-occupe{background:var(--statut-occupe)}
.statut-badge.on-media{position:absolute;top:12px;right:12px;z-index:3}

header{position:sticky;top:0;z-index:100;background:var(--nuit);color:var(--creme);border-bottom:1px solid var(--line-soft)}
.header-inner{max-width:1180px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;padding:16px 24px;gap:16px}
.logo{display:flex;align-items:center;gap:12px;flex-shrink:0}
.logo .mark{width:38px;height:38px;border-radius:8px;background:linear-gradient(155deg,var(--laterite),var(--laterite-dark));display:flex;align-items:center;justify-content:center;font-family:'Fraunces',serif;font-weight:700;font-size:18px;color:var(--creme)}
.logo-text{display:flex;flex-direction:column}
.logo .word{font-family:'Fraunces',serif;font-size:19px;font-weight:600;line-height:1.1;color:var(--creme)}
.logo .tag{font-size:10px;color:var(--sable);opacity:.8;margin-top:2px}
nav{display:flex;align-items:center;gap:6px}
nav a{color:var(--sable);font-size:14px;padding:8px 16px;border-radius:20px;transition:var(--transition-base);font-weight:500}
nav a:hover{background:rgba(250,246,238,.1);color:var(--creme)}
nav a.active{background:var(--laterite);color:var(--creme)}
.nav-toggle{display:none;background:none;border:1px solid var(--line-soft);color:var(--creme);border-radius:8px;padding:6px 12px;font-size:18px}

main{max-width:1180px;width:100%;margin:0 auto;padding:36px 24px;flex:1}
section.page{display:none}
section.page.active{display:block}

.sector-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin:30px 0}
.sector-card{position:relative;height:150px;border-radius:12px;overflow:hidden;cursor:pointer;border:3px solid transparent;transition:var(--transition-base)}
.sector-card .card-bg{position:absolute;inset:0;background-size:cover;background-position:center;transition:transform .5s ease}
.sector-card:hover .card-bg{transform:scale(1.06)}
.sector-card .card-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,.15) 0%,rgba(0,0,0,.8) 100%)}
.sector-card.active{border-color:var(--laterite);box-shadow:0 8px 24px rgba(184,68,31,.25)}
.sector-card .card-content{position:absolute;bottom:16px;left:16px;right:16px;color:#fff;z-index:2}
.sector-card h3{margin:0;font-size:1.15rem}
.sector-card p{margin:2px 0 0;font-size:.82rem;opacity:.85}

.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:24px;padding-bottom:20px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;transition:var(--transition-base);cursor:pointer}
.card:hover{transform:translateY(-5px);box-shadow:0 16px 32px rgba(20,33,58,.1);border-color:rgba(184,68,31,.2)}
.card-media{height:200px;position:relative;background-size:cover;background-position:center;background-color:#ddd}
.property-item[data-statut="occupe"] .card-media::after{content:'';position:absolute;inset:0;background:rgba(20,33,58,.45);pointer-events:none}
.card-badge{position:absolute;top:12px;left:12px;z-index:3;background:rgba(20,33,58,.85);backdrop-filter:blur(4px);color:var(--creme);font-size:10.5px;font-weight:600;padding:5px 10px;border-radius:999px}
.card-price{position:absolute;bottom:12px;right:12px;z-index:3;background:var(--creme);color:var(--ink);font-size:13px;font-weight:700;padding:6px 12px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.1)}
.card-body{padding:18px 20px}
.card-body h3{font-size:16px;font-weight:600;margin-bottom:6px;color:var(--nuit)}
.card-loc{font-size:13px;color:rgba(30,26,18,.6);display:flex;align-items:center;gap:6px}

.galerie-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px}
.galerie-tab{background:var(--creme);border:1px solid var(--line);color:var(--ink);border-radius:999px;padding:7px 14px;font-size:.8rem;font-weight:600;transition:var(--transition-base);white-space:nowrap}
.galerie-tab:hover{border-color:var(--laterite)}
.galerie-tab.active{background:var(--laterite);border-color:var(--laterite);color:var(--creme)}
.galerie-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;max-height:60vh;overflow-y:auto;padding:4px}
.galerie-thumb{height:160px;border-radius:12px;background-size:cover;background-position:center;background-repeat:no-repeat;cursor:pointer;border:1px solid var(--line);transition:var(--transition-base);position:relative;overflow:hidden;background-color:#eee}
.galerie-thumb::after{content:'🔍';position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0);color:#fff;font-size:26px;opacity:0;transition:var(--transition-base)}
.galerie-thumb:hover{transform:scale(1.02);box-shadow:0 8px 20px rgba(20,33,58,.18)}
.galerie-thumb:hover::after{opacity:1;background:rgba(0,0,0,.25)}
.galerie-vide{text-align:center;color:rgba(30,26,18,.5);padding:40px 0;font-size:.9rem}

.lightbox-overlay{position:fixed;inset:0;background:rgba(10,10,10,.94);z-index:3000;display:none;align-items:center;justify-content:center;flex-direction:column}
.lightbox-overlay.open{display:flex}
.lightbox-overlay img{max-width:88vw;max-height:78vh;border-radius:10px;box-shadow:0 20px 50px rgba(0,0,0,.5);object-fit:contain}
.lightbox-caption{color:var(--sable);margin-top:14px;font-size:.85rem;font-family:'IBM Plex Mono',monospace}
.lightbox-close{position:absolute;top:20px;right:24px;background:rgba(250,246,238,.12);color:var(--creme);border:none;border-radius:50%;width:40px;height:40px;font-size:18px;z-index:5}
.lightbox-nav{position:absolute;top:50%;transform:translateY(-50%);background:rgba(250,246,238,.12);color:var(--creme);border:none;border-radius:50%;width:46px;height:46px;font-size:26px;line-height:1;z-index:5}
.lightbox-prev{left:20px}
.lightbox-next{right:20px}

footer{border-top:1px solid var(--line);padding:28px 0;background:var(--creme)}
footer .inner{max-width:1180px;margin:0 auto;padding:0 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
footer .mono{font-size:10.5px;color:rgba(30,26,18,.45)}

@media (max-width:868px){
.header-inner{flex-wrap:wrap;padding:12px 16px}
.nav-toggle{display:block}
nav{display:none;width:100%;flex-direction:column;align-items:stretch;padding-top:12px;gap:6px}
nav.open{display:flex}
nav a{text-align:left;border-radius:8px;padding:10px 14px}
.galerie-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.galerie-thumb{height:130px}
.lightbox-nav{width:38px;height:38px;font-size:20px}
.lightbox-prev{left:8px}
.lightbox-next{right:8px}
}
</style>
<style>
    .subscription-container {
        max-width: 850px;
        margin: 40px auto;
        padding: 20px;
    }

    .subscription-card {
        background: #fff;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 5px 25px rgba(0,0,0,.08);
    }

    .subscription-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .subscription-header h2 {
        color: #102b46;
        font-weight: 700;
    }

    .subscription-plan {
        background: #f1f6fb;
        border: 1px solid #d9e6f2;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 25px;
    }

    .subscription-plan h4 {
        color: #1769aa;
        margin-bottom: 10px;
    }

    .form-group {
        margin-bottom: 18px;
    }

    .form-group label {
        font-weight: 600;
        margin-bottom: 8px;
        display: block;
    }

    .form-control {
        width: 100%;
        padding: 12px;
        border: 1px solid #d5dce5;
        border-radius: 8px;
    }

    .payment-option {
        border: 1px solid #d5dce5;
        border-radius: 9px;
        padding: 13px;
        margin-bottom: 10px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .payment-option:hover {
        border-color: #1769aa;
        background: #f5f9fd;
    }

    .btn-subscribe {
        width: 100%;
        background: #1769aa;
        color: #fff;
        border: none;
        padding: 14px;
        border-radius: 9px;
        font-weight: 700;
        font-size: 16px;
        cursor: pointer;
    }

    .btn-subscribe:hover {
        background: #102b46;
    }

    .back-link {
        display: inline-block;
        margin-bottom: 20px;
        color: #1769aa;
        text-decoration: none;
    }
</style>
</head>
<body>

<!-- HEADER -->
<header>
<div class="header-inner">
    <a href="<?= base_url('accueil') ?>" class="logo">
        <div class="mark">A</div>
        <div class="logo-text">
            <span class="word">AJAMAT</span>
            <span class="tag mono">Immobilier · Sénégal</span>
        </div>
    </a>
    <button class="nav-toggle" id="btn-toggle-menu" type="button" aria-label="Menu">☰</button>
    <nav id="nav">
        <a href="<?= base_url('accueil') ?>" class="<?= $activeTab === 'accueil' ? 'active' : '' ?>">Accueil</a>
        <a href="<?= base_url('proprietes') ?>" class="<?= $activeTab === 'proprietes' ? 'active' : '' ?>">Propriétés</a>
        <a href="<?= base_url('contact') ?>" class="<?= $activeTab === 'contact' ? 'active' : '' ?>">Contact</a>
        <a href="<?= base_url('propos') ?>" class="<?= $activeTab === 'propos' ? 'active' : '' ?>">À propos</a>
    </nav>
</div>
</header>

<!-- MAIN -->
<main>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section class="page active" id="page-proprietes">

   

   

   <div class="subscription-container">

    <a href="<?= base_url('/') ?>" class="back-link">
        ← Retour à l'accueil
    </a>

    <div class="subscription-card">

        <div class="subscription-header">
            <h2>Finaliser votre abonnement</h2>
            <p>Renseignez vos informations pour continuer.</p>
        </div>

        <div class="subscription-plan">
            <h4><?= esc($nomFormule) ?></h4>

            <p>
                <strong>Durée :</strong>
                <?= esc($duree) ?>
            </p>

            <p>
                <strong>Tarif :</strong>
                <?= esc($tarif) ?>
            </p>

            <p>
                <strong>Renouvellement :</strong>
                <?= $isMensuel
                    ? 'Chaque mois'
                    : 'Chaque année' ?>
            </p>
        </div>

        <form action="<?= base_url('abonnement/payer') ?>"
              method="post">

            <?= csrf_field() ?>

            <input type="hidden"
                   name="formule"
                   value="<?= esc($formule) ?>">

            <h4>Informations du souscripteur</h4>

            <div class="form-group">
                <label for="nom">Nom complet *</label>
                <input type="text"
                       name="nom"
                       id="nom"
                       class="form-control"
                       placeholder="Votre nom complet"
                       required>
            </div>

            <div class="form-group">
                <label for="email">Adresse e-mail *</label>
                <input type="email"
                       name="email"
                       id="email"
                       class="form-control"
                       placeholder="exemple@email.com"
                       required>
            </div>

            <div class="form-group">
                <label for="telephone">Téléphone *</label>
                <input type="tel"
                       name="telephone"
                       id="telephone"
                       class="form-control"
                       placeholder="77 XXX XX XX"
                       required>
            </div>

            <hr>

            <h4>Choisir un moyen de paiement</h4>

            <label class="payment-option">
                <input type="radio"
                       name="moyen_paiement"
                       value="wave"
                       required>
                <span>Wave</span>
            </label>

            <label class="payment-option">
                <input type="radio"
                       name="moyen_paiement"
                       value="orange_money">
                <span>Orange Money</span>
            </label>

            <label class="payment-option">
                <input type="radio"
                       name="moyen_paiement"
                       value="free_money">
                <span>Free Money</span>
            </label>

            <label class="payment-option">
                <input type="radio"
                       name="moyen_paiement"
                       value="carte_bancaire">
                <span>Carte bancaire (Visa / Mastercard)</span>
            </label>

            <div class="form-group" style="margin-top:25px;">
                <label>
                    <input type="checkbox"
                           name="conditions"
                           value="1"
                           required>
                    J'accepte les conditions générales d'utilisation
                    et de souscription.
                </label>
            </div>

            <button type="submit" class="btn-subscribe">
                Continuer vers le paiement →
            </button>

        </form>

    </div>
</div>

   


</section>
</main>


</div>
</div>
</div>



<!-- LIGHTBOX -->
<div class="lightbox-overlay" id="lightbox-overlay">
    <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Fermer">✕</button>
    <button type="button" class="lightbox-nav lightbox-prev" id="lightbox-prev" aria-label="Photo précédente">‹</button>
    <img id="lightbox-img" src="" alt="Photo du bien">
    <button type="button" class="lightbox-nav lightbox-next" id="lightbox-next" aria-label="Photo suivante">›</button>
    <div class="lightbox-caption" id="lightbox-caption"></div>
</div>

<!-- FOOTER -->
<footer>
    <div class="inner">
        <div class="mono">&copy; 2026 AJAMAT IMMOBILIER — Tous droits réservés.</div>
        <div class="mono">Plateforme Immobilière & Hôtelière du Sénégal</div>
    </div>
</footer>

</body>
</html>