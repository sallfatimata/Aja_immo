<?php
$activeTab  = $activeTab ?? 'proprietes';
$properties = $properties ?? [];
$agences    = $agences ?? [];

/* ================= CLIENT CONNECTE ================= */
// Session créée par C_auth::login() : user_id, role, isLoggedIn, nom, prenom, email, telephone
$connecte    = (bool) session()->get('isLoggedIn') && session()->get('user_id');
$roleSession = strtolower(trim((string) session()->get('role')));

// Tout compte connecté qui n'est ni admin ni partenaire est un client
$estConnecte = $connecte && !in_array($roleSession, ['admin', 'partenaire'], true);
$autreRole   = ($connecte && !$estConnecte) ? $roleSession : null;

$client = $estConnecte ? [
    'id'        => session()->get('user_id'),
    'nom'       => trim(session()->get('prenom') . ' ' . session()->get('nom')),
    'telephone' => (string) session()->get('telephone'),
    'email'     => (string) session()->get('email'),
] : [];

$bienDemande = (int) service('request')->getGet('bien'); // bien à rouvrir après connexion

/* ================= CONFIGURATION ================= */
// Unités de tarification (suffixe affiché après le prix)
$suffixeUnite = [
    'mois'    => ' / mois',
    'nuit'    => ' / nuit',
    'jour'    => ' / jour',
    'semaine' => ' / semaine',
    'sejour'  => ' / séjour',
];

// Montant affiché au client : doit rester IDENTIQUE à C_reservations::calculerMontant()
// (location = 1 mois ; vente / hôtel / véhicule = acompte de 10 %). Payé APRÈS acceptation de l'agence,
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
    // La catégorie est saisie librement par les agences (« Hôtel », « 4x4 », « Villa »…) :
    // on la rattache à l'un des trois secteurs.
    $c = mb_strtolower(trim((string) ($p['categorie'] ?? '')), 'UTF-8');
    $c = strtr($c, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']);
    foreach (['hotel', 'sejour', 'chambre', 'auberge', 'suite', 'motel', 'lodge'] as $k) {
        if (strpos($c, $k) !== false) return 'hotel';
    }
    foreach (['voiture', 'vehicule', 'auto', '4x4', 'suv', 'minibus', 'berline', 'pickup', 'camion', 'moto'] as $k) {
        if (strpos($c, $k) !== false) return 'voiture';
    }
    return 'immobilier';
};

// Unité du prix : champ « unite_prix » en priorité, sinon déduite du secteur
$unitePrix = function ($p, $cat) {
    $u = strtolower(trim((string) ($p['unite_prix'] ?? '')));
    if (in_array($u, ['mois', 'nuit', 'jour', 'semaine', 'sejour'], true)) return $u;
    $t = strtolower(trim((string) ($p['type_offre'] ?? '')));
    if ($t === 'nuit' || $cat === 'hotel') return 'nuit';
    if ($cat === 'voiture') return 'jour';
    return 'mois';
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

/* ================= PRIX / ACOMPTE ================= */
$prixTexteDe = function ($p, $cat) use ($suffixeUnite, $unitePrix) {
    $typeOffre = strtolower(trim((string) ($p['type_offre'] ?? '')));
    $suffix    = $typeOffre === 'vente' ? '' : ($suffixeUnite[$unitePrix($p, $cat)] ?? '');
    return number_format((float) ($p['prix'] ?? 0), 0, ',', '.') . ' FCFA' . $suffix;
};

$acompteDe = function ($p) use ($tauxAcompte, $acompteMin) {
    $prix = (float) ($p['prix'] ?? 0);
    if (strtolower(trim((string) ($p['type_offre'] ?? ''))) === 'location') {
        return (int) round($prix);
    }
    return (int) round(max($prix * $tauxAcompte, min($acompteMin, $prix)));
};

/* ================= DONNEES JAVASCRIPT ================= */
$propertiesForJs = array_map(
    function ($p) use ($placeholderImg, $normStatut, $normCat, $prepareImages, $prixTexteDe, $acompteDe, $unitePrix) {
        $cat        = $normCat($p);
        $typeOffre  = strtolower(trim((string) ($p['type_offre'] ?? '')));
        $imagesList = $prepareImages($p, $cat);
        $image      = !empty($imagesList[0]['url']) ? $imagesList[0]['url'] : ($placeholderImg[$cat] ?? $placeholderImg['immobilier']);

        return [
            'id'          => (int) ($p['id'] ?? 0),
            'titre'       => $p['titre'] ?? 'Sans titre',
            'categorie'   => strtoupper($cat),
            'type_offre'  => $typeOffre,
            'unite'       => $typeOffre === 'vente' ? '' : $unitePrix($p, $cat),
            'ville'       => $p['ville'] ?? '',
            'adresse'     => $p['adresse'] ?? '',
            'latitude'    => isset($p['latitude'])  && $p['latitude']  !== '' ? (float) $p['latitude']  : null,
            'longitude'   => isset($p['longitude']) && $p['longitude'] !== '' ? (float) $p['longitude'] : null,
            'prix'        => (float) ($p['prix'] ?? 0),
            'prixTexte'   => $prixTexteDe($p, $cat),
            'acompte'     => $acompteDe($p),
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
:focus-visible{outline:3px solid rgba(184,68,31,.55);outline-offset:2px}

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
.acompte-box .estim{display:block;margin-bottom:4px;color:var(--ink)}

/* Bloc « connexion requise » */
.bloc-connexion{text-align:center;padding:18px 6px}
.bloc-connexion .cadenas{width:64px;height:64px;border-radius:50%;background:rgba(184,68,31,.12);display:flex;align-items:center;justify-content:center;font-size:1.8rem;margin:0 auto 12px}
.bloc-connexion h6{font-family:'Fraunces',serif;color:var(--nuit);font-size:1.1rem}
.bloc-connexion ul{list-style:none;text-align:left;margin:14px auto 18px;max-width:280px;font-size:.82rem;color:rgba(30,26,18,.75)}
.bloc-connexion li{padding:3px 0}
.bloc-connexion li::before{content:'✓';color:var(--lagon);font-weight:700;margin-right:8px}
.bloc-connexion .btn-outline-ajamat{display:block;width:100%;border:2px solid var(--laterite);color:var(--laterite);background:transparent;border-radius:8px;padding:9px 20px;font-weight:600;transition:var(--transition-base)}
.bloc-connexion .btn-outline-ajamat:hover{background:var(--laterite);color:var(--creme)}
.compte-box{background:var(--creme);border:1px solid var(--line);border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:.83rem}

.statut-badge{display:inline-flex;align-items:center;gap:6px;color:#fff;font-size:11px;font-weight:700;line-height:1;padding:6px 11px;border-radius:999px;white-space:nowrap}
.statut-badge::before{content:'';width:7px;height:7px;border-radius:50%;background:#fff}
.statut-badge.statut-disponible{background:var(--statut-disponible)}
.statut-badge.statut-reserve{background:var(--statut-reserve)}
.statut-badge.statut-occupe{background:var(--statut-occupe)}
.statut-badge.on-media{position:absolute;top:12px;right:12px;z-index:3}

/* Suivi de la demande + paiement */
.suivi{display:flex;margin:14px 0 18px}
.suivi-step{flex:1;text-align:center;font-size:.72rem;font-weight:600;color:#94a3b8;position:relative;line-height:1.25}
.suivi-step .pt{width:30px;height:30px;border-radius:50%;background:#e2e8f0;color:#64748b;display:flex;align-items:center;justify-content:center;margin:0 auto 6px;font-weight:700;position:relative;z-index:2}
.suivi-step::before{content:'';position:absolute;top:14px;left:-50%;width:100%;height:3px;background:#e2e8f0;z-index:1}
.suivi-step:first-child::before{display:none}
.suivi-step.done,.suivi-step.current,.suivi-step.refuse{color:var(--ink)}
.suivi-step.done .pt{background:var(--lagon);color:#fff}
.suivi-step.done::before,.suivi-step.current::before{background:var(--lagon)}
.suivi-step.current .pt{background:var(--laterite);color:#fff;box-shadow:0 0 0 5px rgba(184,68,31,.2)}
.suivi-step.refuse .pt{background:var(--statut-occupe);color:#fff}
.etat{border-radius:10px;padding:10px 12px;margin-bottom:10px;font-size:.85rem}
.etat-ok{background:#d1fae5;color:#065f46}
.etat-wait{background:#fff7e0;color:#7a5600}
.etat-ko{background:#fee2e2;color:#991b1b}
.btn-payer-gros{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;background:linear-gradient(135deg,var(--laterite),var(--laterite-dark));color:#fff;border-radius:10px;padding:13px;font-weight:700;font-size:1rem;box-shadow:0 8px 20px rgba(184,68,31,.3);transition:var(--transition-base)}
.btn-payer-gros:hover{color:#fff;transform:translateY(-2px)}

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
nav a.nav-compte{border:1px solid var(--line-soft)}
.nav-toggle{display:none;background:none;border:1px solid var(--line-soft);color:var(--creme);border-radius:8px;padding:6px 12px;font-size:18px}

main{max-width:1180px;width:100%;margin:0 auto;padding:36px 24px;flex:1}
section.page{display:none}
section.page.active{display:block}

.sector-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin:30px 0}
.sector-card{position:relative;height:150px;border-radius:12px;overflow:hidden;cursor:pointer;border:3px solid transparent;transition:var(--transition-base)}
.sector-card .card-bg{position:absolute;inset:0;background-size:cover;background-position:center;transition:transform .5s ease}
.sector-card:hover .card-bg{transform:scale(1.06)}
.sector-card .card-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,.15) 0%,rgba(0,0,0,.8) 100%)}
.sector-card.active{border-color:var(--laterite);box-shadow:0 8px 24px rgba(184,68,31,.25)}
.sector-card .card-content{position:absolute;bottom:16px;left:16px;right:16px;color:#fff;z-index:2}
.sector-card h3{margin:0;font-size:1.15rem;color:#fff}
.sector-count{display:inline-block;background:rgba(255,255,255,.22);border-radius:999px;font:600 .72rem 'Inter',sans-serif;padding:2px 8px;margin-left:6px;vertical-align:middle}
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
main{padding:24px 16px}
.galerie-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.galerie-thumb{height:130px}
.lightbox-nav{width:38px;height:38px;font-size:20px}
.lightbox-prev{left:8px}
.lightbox-next{right:8px}
}
@media (prefers-reduced-motion:reduce){*{transition:none!important;scroll-behavior:auto!important}}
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
    <button class="nav-toggle" id="btn-toggle-menu" type="button" aria-label="Menu" aria-controls="nav" aria-expanded="false">☰</button>
    <nav id="nav" aria-label="Navigation principale">
        <a href="<?= base_url('accueil') ?>" class="<?= $activeTab === 'accueil' ? 'active' : '' ?>">Accueil</a>
        <a href="<?= base_url('proprietes') ?>" class="<?= $activeTab === 'proprietes' ? 'active' : '' ?>">Propriétés</a>
        <a href="<?= base_url('contact') ?>" class="<?= $activeTab === 'contact' ? 'active' : '' ?>">Contact</a>
        <a href="<?= base_url('propos') ?>" class="<?= $activeTab === 'propos' ? 'active' : '' ?>">À propos</a>
        <?php if ($estConnecte): ?>
            <a href="<?= base_url('client/espace') ?>" class="nav-compte">👤 Mon espace</a>
            <a href="<?= base_url('logout') ?>">Déconnexion</a>
        <?php else: ?>
            <a href="<?= base_url('login') ?>" class="nav-compte">🔐 Connexion</a>
        <?php endif; ?>
    </nav>
</div>
</header>

<!-- MAIN -->
<main>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-error" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section class="page active" id="page-proprietes">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div><h2 class="mb-1">GESTION DES BIENS</h2></div>
    </div>

    <!-- FILTRES -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <select id="filter-ville" class="form-select" aria-label="Filtrer par ville">
                <option value="tous">Toutes les villes</option>
                <?php foreach ($villesProprietes as $v): ?>
                    <option value="<?= esc(strtolower($v)) ?>"><?= esc(ucfirst($v)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <input type="search" id="search-input" class="form-control" aria-label="Rechercher un bien"
                   placeholder="Rechercher une ville, un quartier, une villa...">
        </div>
        <div class="col-md-2">
            <select id="filter-statut" class="form-select" aria-label="Filtrer par statut">
                <option value="tous">Tous les statuts</option>
                <?php foreach ($statutsLabels as $cle => $label): ?>
                    <option value="<?= esc($cle) ?>"><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select id="filter-tri" class="form-select" aria-label="Trier les biens">
                <option value="defaut">Trier par : Nouveautés</option>
                <option value="asc">Prix : Croissant</option>
                <option value="desc">Prix : Décroissant</option>
            </select>
        </div>
    </div>

    <!-- SECTEURS -->
    <div class="sector-cards" id="sector-tabs">
        <div class="sector-card active" data-sector="tous" role="button" tabindex="0">
            <div class="card-bg" style="background-image:url('<?= esc($placeholderImg['immobilier']) ?>');"></div>
            <div class="card-overlay"></div>
            <div class="card-content"><h3>✨ Tout <span class="sector-count" data-count="tous"></span></h3><p>Toutes les offres</p></div>
        </div>
        <div class="sector-card" data-sector="immobilier" role="button" tabindex="0">
            <div class="card-bg" style="background-image:url('<?= esc($placeholderImg['immobilier']) ?>');"></div>
            <div class="card-overlay"></div>
            <div class="card-content"><h3>🏠 Immobilier <span class="sector-count" data-count="immobilier"></span></h3><p>Villas, appartements</p></div>
        </div>
        <div class="sector-card" data-sector="hotel" role="button" tabindex="0">
            <div class="card-bg" style="background-image:url('<?= esc($placeholderImg['hotel']) ?>');"></div>
            <div class="card-overlay"></div>
            <div class="card-content"><h3>🏨 Hôtels <span class="sector-count" data-count="hotel"></span></h3><p>Chambres, suites</p></div>
        </div>
        <div class="sector-card" data-sector="voiture" role="button" tabindex="0">
            <div class="card-bg" style="background-image:url('<?= esc($placeholderImg['voiture']) ?>');"></div>
            <div class="card-overlay"></div>
            <div class="card-content"><h3>🚗 Véhicules <span class="sector-count" data-count="voiture"></span></h3><p>Voitures</p></div>
        </div>
    </div>

    <!-- LISTE DES BIENS -->
    <div class="grid" id="properties-grid">
    <?php if (empty($properties)): ?>
        <div style="grid-column:1/-1;text-align:center;padding:40px;color:#888;">
            Aucun bien enregistré pour le moment.
        </div>
    <?php else: ?>
        <?php foreach ($properties as $i => $p): ?>
            <?php
            $cat        = $normCat($p);
            $imagesList = $prepareImages($p, $cat);
            $image      = $imagesList[0]['url'] ?? $placeholderImg[$cat];
            $prixTexte  = $prixTexteDe($p, $cat);
            $statut     = $normStatut($p['statut'] ?? null);
            $nbPhotos   = count(array_unique(array_column($imagesList, 'url')));
            ?>
            <div class="card property-item"
                 data-id="<?= (int) ($p['id'] ?? 0) ?>"
                 data-secteur="<?= esc($cat) ?>"
                 data-ville="<?= esc(strtolower($p['ville'] ?? '')) ?>"
                 data-titre="<?= esc(strtolower($p['titre'] ?? '')) ?>"
                 data-lieu="<?= esc(strtolower(trim(($p['quartier'] ?? '') . ' ' . ($p['adresse'] ?? '')))) ?>"
                 data-statut="<?= esc($statut) ?>"
                 data-prix="<?= (float) ($p['prix'] ?? 0) ?>"
                 data-ordre="<?= (int) $i ?>">

                <div class="card-media" style="background-image:url('<?= esc($image) ?>');">
                    <span class="card-badge"><?= esc(strtoupper($cat)) ?></span>
                    <span class="statut-badge on-media statut-<?= esc($statut) ?>"><?= esc($statutsLabels[$statut]) ?></span>
                    <span class="card-price"><?= esc($prixTexte) ?></span>
                </div>

                <div class="card-body">
                    <h3><?= esc($p['titre'] ?? 'Sans titre') ?></h3>
                    <div class="card-loc">📍 <?= esc($p['adresse'] ?? '') ?><?= !empty($p['ville']) ? ' · ' . esc($p['ville']) : '' ?></div>
                    <button type="button" class="btn-visite" data-visite-id="<?= (int) ($p['id'] ?? 0) ?>">
                        📸 Visite
                        <span class="compteur"><?= $nbPhotos ?> <?= $nbPhotos > 1 ? 'photos' : 'photo' ?></span>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>

    <div id="no-results" class="text-center py-5 d-none text-muted">
        <p>Aucun bien ne correspond à vos critères de recherche.</p>
    </div>

</section>
</main>

<!-- MODAL DETAILS -->
<div class="modal fade" id="modalDetailBien" tabindex="-1" aria-hidden="true">
<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
<div class="modal-content" style="border-radius:16px;overflow:hidden;border:none;">

    <div class="modal-header bg-dark text-white py-3">
        <h5 class="modal-title font-monospace">Détails du bien</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
    </div>

    <div class="modal-body p-0">
    <div class="row g-0">

        <!-- IMAGE / DETAILS -->
        <div class="col-md-6 bg-light p-4 d-flex flex-column justify-content-between">
            <div>
                <div id="modal-bien-img" style="height:220px;background-size:cover;background-position:center;background-repeat:no-repeat;border-radius:10px;margin-bottom:12px;position:relative;background-color:#ddd;">
                    <span id="modal-bien-badge" class="badge bg-dark position-absolute top-0 start-0 m-2 px-2 py-1">IMMOBILIER</span>
                    <span id="modal-bien-statut" class="statut-badge on-media statut-disponible" style="top:8px;right:8px;">Disponible</span>
                </div>
                <h4 id="modal-bien-titre" class="fw-bold mb-1" style="font-size:1.2rem;color:var(--nuit);"></h4>
                <p id="modal-bien-adresse" class="text-muted mb-2" style="font-size:.85rem;"></p>
                <div class="d-flex gap-2 mb-2 flex-wrap" id="modal-bien-specs"></div>
                <h5 id="modal-bien-prix" class="text-danger fw-bold mb-2" style="font-size:1.1rem;">--</h5>
                <p id="modal-bien-description" style="font-size:.83rem;color:#555;line-height:1.4;max-height:90px;overflow-y:auto;margin-bottom:12px;"></p>
                <a id="modal-bien-carte" class="small d-none" target="_blank" rel="noopener" style="color:var(--laterite);font-weight:600;">🗺️ Voir sur la carte / itinéraire</a>
            </div>
        </div>

        <!-- RESERVATION (réservée aux clients connectés) -->
        <div class="col-md-6 p-4 bg-white">
            <h5 class="fw-bold mb-3" style="color:var(--nuit);">📅 Réserver ce bien</h5>

            <!-- Bien déjà réservé / occupé : message + suivi de la demande -->
            <div id="msg-indisponible" class="alert alert-warning d-none small"></div>

<?php if (!$estConnecte): ?>
            <!-- VISITEUR NON CONNECTE : connexion obligatoire -->
            <div id="bloc-connexion" class="bloc-connexion">
<?php if ($autreRole): ?>
                <div class="cadenas">ℹ️</div>
                <h6>Compte <?= esc($autreRole) ?></h6>
                <p class="small text-muted mb-3">
                    Vous êtes connecté avec un compte <strong><?= esc($autreRole) ?></strong>.
                    Pour réserver un bien, utilisez un compte <strong>client</strong>.
                </p>
                <a href="<?= base_url('logout') ?>" class="btn btn-ajamat w-100">Se déconnecter</a>
<?php else: ?>
                <div class="cadenas">🔐</div>
                <h6>Connectez-vous pour réserver</h6>
                <p class="small text-muted mb-3">
                    La réservation est réservée aux clients connectés.
                    Connectez-vous avec votre compte client pour envoyer votre demande.
                </p>
                <a id="lien-connexion" href="<?= base_url('login?type=client') ?>" class="btn btn-ajamat w-100">🔐 Se connecter</a>
<?php endif; ?>
            </div>
<?php else: ?>
            <!-- CLIENT CONNECTE : nom / téléphone / email viennent du compte -->
            <form id="form-reservation" action="<?= base_url('reservation/demander') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="property_id" id="modal-bien-id">

                <div class="compte-box">
                    Connecté en tant que <strong><?= esc($client['nom'] ?? '') ?></strong><br>
                    <span class="text-muted"><?= esc($client['telephone'] ?? '') ?> · <?= esc($client['email'] ?? '') ?></span>
                </div>

                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label small fw-bold" for="res-debut" id="lbl-debut">Date de début</label>
                        <input type="date" class="form-control form-control-sm" id="res-debut" name="date_debut" required value="<?= esc((string) old('date_debut')) ?>">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label small fw-bold" for="res-fin" id="lbl-fin">Date de fin</label>
                        <input type="date" class="form-control form-control-sm" id="res-fin" name="date_fin" value="<?= esc((string) old('date_fin')) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold" for="res-message">Message ou commentaires</label>
                    <textarea class="form-control form-control-sm" id="res-message" name="message"
                              rows="2" maxlength="2000" placeholder="Précisions sur votre demande..."><?= esc((string) old('message')) ?></textarea>
                </div>

                <div class="acompte-box">
                    <span class="estim d-none" id="modal-bien-estim"></span>
                    À payer après acceptation de l'agence : <strong id="modal-bien-acompte">—</strong>
                </div>

                <div class="d-flex gap-2 mb-2">
                    <button type="submit" class="btn btn-ajamat w-100 py-2" id="btn-payer">Envoyer ma demande</button>
                    <button type="button" class="btn btn-outline-secondary py-2 px-3" id="btn-annuler-reservation">Annuler</button>
                </div>

                <p class="text-center text-muted small mt-2 mb-0">
                    Suivez l'état de votre demande dans <a href="<?= base_url('client/espace') ?>" style="color:var(--laterite);font-weight:600;">Mon espace</a>.
                    Si l'agence accepte, vous recevez un lien de paiement (Wave ou Orange Money) valable 48 h. Aucun paiement n'est demandé maintenant.
                </p>
            </form>
<?php endif; ?>
        </div>

    </div>
    </div>

</div>
</div>
</div>

<!-- MODAL GALERIE -->
<div class="modal fade" id="modalGalerie" tabindex="-1" aria-hidden="true" data-bs-focus="false">
<div class="modal-dialog modal-xl modal-dialog-centered">
<div class="modal-content" style="border-radius:16px;overflow:hidden;border:none;">
    <div class="modal-header bg-dark text-white py-3">
        <h5 class="modal-title font-monospace" id="modalGalerieLabel">📸 Visite complète</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
    </div>
    <div class="modal-body p-4">
        <div class="galerie-tabs" id="galerie-tabs"></div>
        <div class="galerie-grid" id="galerie-grid"></div>
        <div class="galerie-vide d-none" id="galerie-vide">Aucune photo disponible pour ce bien.</div>
    </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ================= DONNEES PHP → JS ================= */
const listeBiens     = <?= json_encode($propertiesForJs, $jsonFlags) ?>;
const STATUTS        = <?= json_encode($statutsLabels, $jsonFlags) ?>;
const PIECES_LABELS  = <?= json_encode($piecesLabels, $jsonFlags) ?>;
const ID_ANCIEN_BIEN = <?= $oldPropertyId ?>;
const BIEN_DEMANDE   = <?= $bienDemande ?>;
const EST_CONNECTE   = <?= $estConnecte ? 'true' : 'false' ?>;
const TEL_CLIENT     = <?= json_encode((string) ($client['telephone'] ?? ''), $jsonFlags) ?>;
const URL_STATUT     = <?= json_encode(base_url('reservation/statut'), $jsonFlags) ?>;
let   CSRF_NAME      = <?= json_encode(csrf_token(), $jsonFlags) ?>;
let   CSRF_HASH      = <?= json_encode(csrf_hash(), $jsonFlags) ?>;

/* ================= VARIABLES ================= */
let secteurActif = 'tous';   // par défaut : toutes les offres
let bienActuel = null;
let imagesOngletActuel = [];
let imagesLightbox = [];
let indexLightbox = 0;

const biensById = new Map(listeBiens.map(b => [Number(b.id), b]));

const MESSAGES_INDISPO = {
    occupe:  '⛔ Ce bien est actuellement occupé. Contactez l’agence pour connaître ses disponibilités.',
    reserve: '⏳ Ce bien fait l’objet d’une réservation en cours.'
};

const SPECS = [
    {cle: 'chambres',    icone: '🛏️', un: 'Chambre',       plusieurs: 'Chambres'},
    {cle: 'salon',       icone: '🛋️', un: 'Salon',         plusieurs: 'Salons'},
    {cle: 'salles_bain', icone: '🚿', un: 'Salle de bain', plusieurs: 'Salles de bain'},
    {cle: 'toilettes',   icone: '🚽', un: 'Toilette',      plusieurs: 'Toilettes'},
    {cle: 'cuisine',     icone: '🍳', un: 'Cuisine',       plusieurs: 'Cuisines'}
];

const LIBELLE_OFFRE = {location: 'Location', vente: 'Vente', nuit: 'Par nuit'};

/* ================= ELEMENTS ================= */
const $ = id => document.getElementById(id);
const nav = $('nav');
const grid = $('properties-grid');
const noResults = $('no-results');
const modalDetail = bootstrap.Modal.getOrCreateInstance($('modalDetailBien'));
const modalGalerie = bootstrap.Modal.getOrCreateInstance($('modalGalerie'));

/* ================= UTILITAIRES ================= */
function formaterFcfa(n) {
    return String(Math.round(Number(n) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' FCFA';
}

function dateDuJour() {
    const d = new Date();
    return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

/* ================= MENU MOBILE ================= */
$('btn-toggle-menu').addEventListener('click', () => {
    const ouvert = nav.classList.toggle('open');
    $('btn-toggle-menu').setAttribute('aria-expanded', ouvert ? 'true' : 'false');
});

/* ================= SECTEURS ================= */
document.querySelectorAll('.sector-card').forEach(card => {
    const activer = () => {
        secteurActif = card.dataset.sector;
        document.querySelectorAll('.sector-card').forEach(i => i.classList.remove('active'));
        card.classList.add('active');
        filtrerBiens();
    };
    card.addEventListener('click', activer);
    card.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activer(); } });
});

/* ================= FILTRES ================= */
['filter-ville', 'filter-statut', 'filter-tri'].forEach(id => $(id).addEventListener('change', filtrerBiens));
$('search-input').addEventListener('input', filtrerBiens);

function filtrerBiens() {
    const recherche = $('search-input').value.toLowerCase().trim();
    const ville  = $('filter-ville').value.toLowerCase();
    const statut = $('filter-statut').value;
    const tri    = $('filter-tri').value;

    const items = Array.from(document.querySelectorAll('.property-item'));

    items.sort((a, b) => {
        if (tri === 'asc')  return parseFloat(a.dataset.prix) - parseFloat(b.dataset.prix);
        if (tri === 'desc') return parseFloat(b.dataset.prix) - parseFloat(a.dataset.prix);
        return parseInt(a.dataset.ordre) - parseInt(b.dataset.ordre);
    });

    let visibleCount = 0;

    items.forEach(item => {
        const visible =
            (secteurActif === 'tous' || item.dataset.secteur === secteurActif) &&
            (ville === 'tous' || item.dataset.ville === ville) &&
            (statut === 'tous' || item.dataset.statut === statut) &&
            (item.dataset.titre.includes(recherche) ||
             item.dataset.lieu.includes(recherche) ||
             item.dataset.ville.includes(recherche));

        item.style.display = visible ? '' : 'none';
        if (visible) visibleCount++;
        grid.appendChild(item);
    });

    noResults.classList.toggle('d-none', visibleCount > 0 || items.length === 0);
}

/* ================= CARTES → MODAL ================= */
grid.addEventListener('click', event => {
    const card = event.target.closest('.property-item');
    if (!card) return;

    const boutonVisite = event.target.closest('[data-visite-id]');
    if (boutonVisite) {
        event.preventDefault();
        event.stopPropagation();
        ouvrirVisite(card.dataset.id);
        return;
    }
    ouvrirDetailModal(card.dataset.id);
});

/* ================= FORMULAIRE DE RESERVATION (client connecté uniquement) ================= */
// Ces éléments n'existent que si le client est connecté : tout est protégé.
const formReservation = $('form-reservation');
const btnEnvoyer      = $('btn-payer');
const inputDebut      = $('res-debut');
const inputFin        = $('res-fin');

function reinitialiserBoutonEnvoi() {
    if (!btnEnvoyer) return;
    btnEnvoyer.disabled = false;
    btnEnvoyer.textContent = 'Envoyer ma demande';
}

function nbUnites() {
    // Nombre de nuits / jours entre les deux dates (0 si invalide)
    if (!inputDebut || !inputFin || !inputDebut.value || !inputFin.value) return 0;
    const diff = Math.round((new Date(inputFin.value) - new Date(inputDebut.value)) / 86400000);
    return diff > 0 ? diff : 0;
}

function majEstimation() {
    const el = $('modal-bien-estim');
    if (!el) return;
    const b = bienActuel;
    if (!b || !['nuit', 'jour'].includes(b.unite)) { el.classList.add('d-none'); return; }
    const n = nbUnites();
    if (n < 1) { el.classList.add('d-none'); return; }
    el.textContent = 'Total estimé : ' + n + (b.unite === 'nuit' ? ' nuit(s)' : ' jour(s)') + ' × ' + formaterFcfa(b.prix) + ' = ' + formaterFcfa(n * b.prix);
    el.classList.remove('d-none');
}

if (formReservation) {
    inputDebut.addEventListener('change', () => {
        inputFin.min = inputDebut.value || dateDuJour();
        if (inputFin.value && inputFin.value < inputFin.min) inputFin.value = '';
        majEstimation();
    });
    inputFin.addEventListener('change', majEstimation);

    formReservation.addEventListener('submit', () => {
        btnEnvoyer.disabled = true;
        btnEnvoyer.textContent = 'Envoi en cours…';
    });

    $('btn-annuler-reservation').addEventListener('click', () => {
        formReservation.reset();
        modalDetail.hide();
    });
}

window.addEventListener('pageshow', e => { if (e.persisted) reinitialiserBoutonEnvoi(); });

/* ================= DETAILS ================= */
function ouvrirDetailModal(id) {
    const bien = biensById.get(Number(id));
    if (!bien) return;
    bienActuel = bien;

    if ($('modal-bien-id')) $('modal-bien-id').value = bien.id;
    $('modal-bien-titre').textContent = bien.titre;
    $('modal-bien-adresse').textContent = '📍 ' + (bien.adresse ? bien.adresse + ', ' + bien.ville : bien.ville);
    $('modal-bien-prix').textContent = bien.prixTexte;
    $('modal-bien-description').textContent = bien.description;
    $('modal-bien-img').style.backgroundImage = 'url("' + bien.image + '")';
    $('modal-bien-badge').textContent = bien.categorie +
        (LIBELLE_OFFRE[bien.type_offre] ? ' · ' + LIBELLE_OFFRE[bien.type_offre] : '');

    // Lien carte (uniquement si le bien est géolocalisé)
    const lienCarte = $('modal-bien-carte');
    if (bien.latitude !== null && bien.longitude !== null) {
        lienCarte.href = 'https://www.google.com/maps/search/?api=1&query=' + bien.latitude + ',' + bien.longitude;
        lienCarte.classList.remove('d-none');
    } else {
        lienCarte.classList.add('d-none');
    }

    const statut = STATUTS[bien.statut] ? bien.statut : 'disponible';
    const badgeStatut = $('modal-bien-statut');
    badgeStatut.textContent = STATUTS[statut];
    badgeStatut.className = 'statut-badge on-media statut-' + statut;

    const specs = $('modal-bien-specs');
    specs.innerHTML = '';
    SPECS.forEach(s => {
        const n = Number(bien[s.cle] || 0);
        if (n > 0) {
            const p = document.createElement('span');
            p.className = 'badge bg-white text-dark border px-2 py-1';
            p.style.fontSize = '.75rem';
            p.textContent = `${s.icone} ${n} ${n > 1 ? s.plusieurs : s.un}`;
            specs.appendChild(p);
        }
    });
    if (!specs.children.length && bien.categorie !== 'VOITURE') {
        specs.innerHTML = '<span class="text-muted small">Aucun détail renseigné.</span>';
    }

    if (EST_CONNECTE) {
        // Libellés de dates adaptés au secteur
        const libDebut = {nuit: 'Arrivée', jour: 'Prise en charge'}[bien.unite] || 'Date de début';
        const libFin   = {nuit: 'Départ',  jour: 'Restitution'}[bien.unite]    || 'Date de fin';
        $('lbl-debut').textContent = libDebut;
        $('lbl-fin').textContent   = libFin;
        inputFin.required = ['nuit', 'jour'].includes(bien.unite);

        $('modal-bien-acompte').textContent = formaterFcfa(bien.acompte);
        const aujourdhui = dateDuJour();
        inputDebut.min = aujourdhui;
        inputFin.min   = inputDebut.value || aujourdhui;
        reinitialiserBoutonEnvoi();
        majEstimation();
    }

    // Bien indisponible : message + (si réservé et client connecté) suivi de la demande et paiement
    const indisponible = statut !== 'disponible';
    const msg = $('msg-indisponible');
    msg.innerHTML = '';
    if (indisponible) {
        const t = document.createElement('div');
        t.className = 'mb-2';
        t.textContent = MESSAGES_INDISPO[statut] || '';
        msg.appendChild(t);
        if (statut === 'reserve' && EST_CONNECTE) msg.appendChild(construireSuivi(bien));
    }
    msg.classList.toggle('d-none', !indisponible);

    // On masque le formulaire (ou le bloc de connexion) si le bien est indisponible
    const zoneReservation = formReservation || $('bloc-connexion');
    if (zoneReservation) zoneReservation.classList.toggle('d-none', indisponible);

    modalDetail.show();
}

/* ================= SUIVI DE DEMANDE + PAIEMENT ================= */
function construireSuivi(bien) {
    const box = document.createElement('div');
    box.innerHTML = `
        <div class="suivi" id="suivi-etapes">
            <div class="suivi-step done"><div class="pt">✓</div>Demande<br>envoyée</div>
            <div class="suivi-step current"><div class="pt">2</div>Validation<br>agence</div>
            <div class="suivi-step"><div class="pt">3</div>Paiement</div>
        </div>
        <p class="fw-semibold mb-2">C’est votre demande ? Vérifiez son état.</p>
        <button type="button" class="btn btn-ajamat btn-sm w-100 mb-2" id="suivi-btn">Vérifier l’état</button>
        <div id="suivi-resultat" aria-live="polite"></div>`;
    box.querySelector('#suivi-btn').addEventListener('click', () => verifierDemande(bien));
    return box;
}

async function verifierDemande(bien) {
    const out = $('suivi-resultat');
    const tel = TEL_CLIENT.trim();   // numéro du compte connecté
    if (tel.replace(/\D/g, '').length < 9) {
        out.innerHTML = '<div class="etat etat-ko">Numéro de téléphone invalide sur votre compte.</div>';
        return;
    }
    const btn = $('suivi-btn');
    btn.disabled = true; btn.textContent = '…';

    const fd = new FormData();
    fd.append('property_id', bien.id);
    fd.append('telephone', tel);
    fd.append(CSRF_NAME, CSRF_HASH);

    try {
        const rep = await fetch(URL_STATUT, {
            method: 'POST', body: fd, credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
        });
        const d = await rep.json();
        if (d.csrf) CSRF_HASH = d.csrf;
        afficherEtatDemande(d);
    } catch (e) {
        out.innerHTML = '<div class="etat etat-ko">Erreur de connexion, réessayez.</div>';
    }
    btn.disabled = false; btn.textContent = 'Vérifier l’état';
}

function afficherEtatDemande(d) {
    const out = $('suivi-resultat');
    const steps = document.querySelectorAll('#suivi-etapes .suivi-step');
    const set = (a, b, c) => [a, b, c].forEach((cl, i) => steps[i].className = 'suivi-step ' + cl);
    steps[1].querySelector('.pt').textContent = '2';
    steps[2].querySelector('.pt').textContent = '3';

    if (d.etat === 'acceptee' && d.lien) {
        set('done', 'done', 'current');
        steps[1].querySelector('.pt').textContent = '✓';
        out.innerHTML = `
            <div class="etat etat-ok">🎉 <strong>Bonne nouvelle !</strong> L’agence a accepté votre demande.</div>
            <a class="btn-payer-gros" id="btn-payer-final">💳 Payer ${formaterFcfa(d.montant)}</a>
            <div class="small text-muted text-center mt-2">Wave ou Orange Money · lien valable 48 h</div>`;
        $('btn-payer-final').href = d.lien;
    } else if (d.etat === 'payee') {
        set('done', 'done', 'done');
        steps[1].querySelector('.pt').textContent = '✓';
        steps[2].querySelector('.pt').textContent = '✓';
        out.innerHTML = '<div class="etat etat-ok">✅ Paiement reçu. Votre réservation est confirmée.</div>';
    } else if (d.etat === 'refusee') {
        set('done', 'refuse', '');
        steps[1].querySelector('.pt').textContent = '✕';
        out.innerHTML = `
            <div class="etat etat-ko">❌ L’agence n’a pas pu accepter cette demande. Le bien est de nouveau disponible.</div>
            <button type="button" class="btn btn-ajamat w-100" onclick="location.reload()">Refaire une demande</button>`;
    } else if (d.etat === 'en_attente') {
        set('done', 'current', '');
        out.innerHTML = '<div class="etat etat-wait">⏳ L’agence examine votre demande. Cliquez sur « Vérifier l’état » pour actualiser.</div>';
    } else {
        out.innerHTML = '<div class="etat etat-ko">Aucune demande trouvée sur votre compte pour ce bien.</div>';
    }
}

/* ================= GALERIE ================= */
function ouvrirVisite(id) {
    const bien = biensById.get(Number(id));
    if (!bien) {
        alert('Les informations de ce bien sont introuvables.');
        return;
    }
    bienActuel = bien;
    construireGalerie(bien);
    modalGalerie.show();
}

function construireGalerie(bien) {
    const tabsContainer = $('galerie-tabs');
    const galleryGrid = $('galerie-grid');
    const vide = $('galerie-vide');

    tabsContainer.innerHTML = '';
    galleryGrid.innerHTML = '';
    $('modalGalerieLabel').textContent = '📸 Visite complète — ' + (bien.titre || 'Bien immobilier');

    const images = (Array.isArray(bien.images) ? bien.images : [])
        .filter(img => img && typeof img === 'object' && img.url && String(img.url).trim() !== '');

    const groupes = {};
    images.forEach(img => {
        const piece = String(img.piece || 'general').toLowerCase().trim() || 'general';
        if (!groupes[piece]) groupes[piece] = [];
        if (!groupes[piece].includes(img.url)) groupes[piece].push(img.url);
    });

    const cles = Object.keys(groupes);
    imagesLightbox = [];
    cles.forEach(cle => {
        groupes[cle].forEach(url => {
            if (!imagesLightbox.includes(url)) imagesLightbox.push(url);
        });
    });

    if (!cles.length) {
        tabsContainer.classList.add('d-none');
        galleryGrid.classList.add('d-none');
        vide.classList.remove('d-none');
        return;
    }

    tabsContainer.classList.remove('d-none');
    galleryGrid.classList.remove('d-none');
    vide.classList.add('d-none');

    const labels = PIECES_LABELS[(bien.categorie || 'IMMOBILIER').toLowerCase()] || PIECES_LABELS.immobilier;

    cles.forEach((cle, index) => {
        const info = labels[cle] || {label: cle.replace(/_/g, ' '), icone: '📷'};
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'galerie-tab' + (index === 0 ? ' active' : '');
        bouton.textContent = `${info.icone} ${info.label} (${groupes[cle].length})`;
        bouton.addEventListener('click', () => afficherOngletGalerie(cle, groupes, bouton));
        tabsContainer.appendChild(bouton);
    });

    afficherOngletGalerie(cles[0], groupes, tabsContainer.firstElementChild);
    prechargerImages(imagesLightbox);
}

function afficherOngletGalerie(cle, groupes, btnActif) {
    imagesOngletActuel = groupes[cle] || [];

    document.querySelectorAll('.galerie-tab').forEach(btn => btn.classList.remove('active'));
    if (btnActif) btnActif.classList.add('active');

    const galleryGrid = $('galerie-grid');
    galleryGrid.innerHTML = '';

    imagesOngletActuel.forEach(url => {
        const div = document.createElement('div');
        div.className = 'galerie-thumb';
        div.style.backgroundImage = 'url("' + url + '")';
        div.title = 'Cliquer pour agrandir';
        div.addEventListener('click', () => ouvrirLightbox(url));
        galleryGrid.appendChild(div);
    });
}

/* ================= LIGHTBOX ================= */
function ouvrirLightbox(url) {
    if (!imagesLightbox.length) return;
    indexLightbox = Math.max(0, imagesLightbox.indexOf(url));
    majLightbox();
    $('lightbox-overlay').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function majLightbox() {
    if (!imagesLightbox.length) return;

    const image = $('lightbox-img');
    image.alt = 'Photo du bien';
    image.src = imagesLightbox[indexLightbox];
    image.onerror = function () {
        console.error('Image introuvable :', image.src);
        image.alt = 'Image introuvable';
    };

    $('lightbox-caption').textContent = (indexLightbox + 1) + ' / ' + imagesLightbox.length;

    const multi = imagesLightbox.length > 1;
    $('lightbox-prev').style.display = multi ? '' : 'none';
    $('lightbox-next').style.display = multi ? '' : 'none';
}

function naviguerLightbox(direction) {
    if (imagesLightbox.length < 2) return;
    indexLightbox = (indexLightbox + direction + imagesLightbox.length) % imagesLightbox.length;
    majLightbox();
}

function fermerLightbox() {
    $('lightbox-overlay').classList.remove('open');
    document.body.style.overflow = '';
}

$('lightbox-close').addEventListener('click', fermerLightbox);
$('lightbox-prev').addEventListener('click', () => naviguerLightbox(-1));
$('lightbox-next').addEventListener('click', () => naviguerLightbox(1));
$('lightbox-overlay').addEventListener('click', function (e) {
    if (e.target === this) fermerLightbox();
});

document.addEventListener('keydown', e => {
    if (!$('lightbox-overlay').classList.contains('open')) return;

    if (e.key === 'Escape') {
        e.stopPropagation();
        fermerLightbox();
    } else if (e.key === 'ArrowLeft') {
        naviguerLightbox(-1);
    } else if (e.key === 'ArrowRight') {
        naviguerLightbox(1);
    }
}, true);

function prechargerImages(images) {
    if (!Array.isArray(images)) return;
    images.forEach(url => {
        if (url) new Image().src = url;
    });
}

/* ================= COMPTEURS PAR SECTEUR ================= */
function majCompteurs() {
    const n = {tous: listeBiens.length, immobilier: 0, hotel: 0, voiture: 0};
    listeBiens.forEach(b => { const k = String(b.categorie).toLowerCase(); if (n[k] !== undefined) n[k]++; });
    document.querySelectorAll('[data-count]').forEach(el => { el.textContent = n[el.dataset.count]; });
}

/* ================= DOM READY ================= */
document.addEventListener('DOMContentLoaded', () => {
    majCompteurs();
    filtrerBiens();

    // Rouvre le bien choisi (erreur de formulaire, ou retour après connexion : ?bien=ID)
    const idAOuvrir = ID_ANCIEN_BIEN > 0 ? ID_ANCIEN_BIEN : BIEN_DEMANDE;
    if (idAOuvrir > 0 && biensById.has(idAOuvrir)) {
        ouvrirDetailModal(idAOuvrir);
    }
});
</script>
</body>
</html>