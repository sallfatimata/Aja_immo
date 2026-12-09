<?php
/**
 * V_accueil.php — Vue publique AJAMAT IMMOBILIER (accueil + à propos)
 * Reçoit : $properties (issus de la table `offres`, déjà passés par GeoSenegal::completer),
 *          $agences, $activeTab ('accueil'|'apropos')
 *
 * Prérequis :
 *  - colonnes `latitude` et `longitude` dans la table `offres`
 *  - GOOGLE_MAPS_API_KEY dans le fichier .env (API « Maps JavaScript » activée)
 */
$activeTab  = $activeTab ?? 'accueil';
$properties = $properties ?? [];
$agences    = $agences ?? [];

$gmapsKey = env('GOOGLE_MAPS_API_KEY', '');

// « Réserver » : visiteur -> création de compte client -> espace client (C_client::reserver)
$urlReserver = base_url('client/reserver');
$urlDetail   = base_url('proprietes/detail');

$placeholderImg = [
    'immobilier' => base_url('assets/img/placeholder/immobilier.jpg'),
    'hotel'      => base_url('assets/img/placeholder/hotel.jpg'),
    'voiture'    => base_url('assets/img/placeholder/voiture.jpg'),
];
$secteurLabels = ['immobilier' => 'Immobilier', 'hotel' => 'Hôtel', 'voiture' => 'Voiture'];

$paymentMethods = [
    'wave'         => ['Wave', '🌊', 'Instantané depuis l\'appli Wave', true],
    'orange_money' => ['Orange Money', '🟠', 'Depuis votre compte Orange Money', true],
    'free_money'   => ['Free Money', '📶', 'Portefeuille Free Money', true],
    'carte'        => ['Carte bancaire', '💳', 'Visa / Mastercard, 3-D Secure', true],
    'virement'     => ['Virement', '🏦', 'Montants élevés ou depuis l\'étranger', false],
    'especes'      => ['Espèces en agence', '💵', 'Quittance remise sur place', false],
];
$onlineMethods = array_filter($paymentMethods, fn ($m) => $m[3]);

$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashErrors  = session()->getFlashdata('errors');

// Chargement des biens actifs avant les calculs de villes, compteurs et données JS
$db = \Config\Database::connect();
$properties = $db->table('offres')
    ->where('deleted_at', null)
    ->where('archive', 0)
    ->orderBy('created_at', 'DESC')
    ->get()
    ->getResultArray();

/**
 * Suffixe de prix selon l'enum `type_offre` ('vente' | 'location' | 'nuit')
 * et la catégorie (un hôtel est toujours facturé à la nuit).
 */
$suffixePrix = function (array $p): string {
    $type = $p['type_offre'] ?? '';
    $cat  = $p['categorie'] ?? '';
    if ($type === 'vente') {
        return '';
    }
    if ($type === 'nuit' || $cat === 'hotel') {
        return ' / nuit';
    }
    return ' / mois';
};

$propertiesForJs = array_map(function ($p) use ($suffixePrix, $placeholderImg) {
    $suffix = $suffixePrix($p);
    $image  = !empty($p['image']) ? base_url('uploads/properties/' . $p['image'])
        : ($placeholderImg[$p['categorie'] ?? ''] ?? $placeholderImg['immobilier']);
    return [
        'id'          => (int) $p['id'],
        'titre'       => $p['titre'],
        'secteur'     => $p['categorie'],
        'ville'       => $p['ville'] ?? '',
        'lieu'        => $p['adresse'] ?? '',
        // Coordonnées GPS : exactes (base) ou approximatives (GeoSenegal), null si rien n'est reconnu
        'lat'         => (isset($p['latitude'])  && $p['latitude']  !== '') ? (float) $p['latitude']  : null,
        'lng'         => (isset($p['longitude']) && $p['longitude'] !== '') ? (float) $p['longitude'] : null,
        'approx'      => !empty($p['position_approx']),
        'prix'        => (float) $p['prix'],
        'prixTexte'   => number_format((float) $p['prix'], 0, ',', '.') . ' FCFA' . $suffix,
        'image'       => $image,
        'description' => $p['description'] ?? '',
        'agence'      => $p['agence_nom'] ?? $p['agence'] ?? null,
        'stats'       => [
            'chambres'   => (int) ($p['chambres'] ?? 0),
            'sallesbain' => (int) ($p['salles_bain'] ?? 0),
            'verifie'    => !empty($p['est_verifie']) ? 'Oui' : 'Non',
        ],
    ];
}, $properties);

// Normalisation sans accents ni majuscules pour regrouper les villes de la base
$cleVille = function (string $s): string {
    $s = trim($s);
    if ($s === '') {
        return '';
    }
    if (function_exists('transliterator_transliterate')) {
        $s = transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
    }
    return mb_strtolower($s);
};

// Villes liées uniquement aux biens présents en base, avec comptage global et par secteur
$villesInfo = [];
foreach ($properties as $p) {
    $nom = trim((string) ($p['ville'] ?? ''));
    if ($nom === '') {
        continue;
    }
    $k = $cleVille($nom);
    if (!isset($villesInfo[$k])) {
        $villesInfo[$k] = [
            'nom'      => $nom,
            'nb'       => 0,
            'secteurs' => [],
        ];
    }
    $villesInfo[$k]['nb']++;
    $cat = (string) ($p['categorie'] ?? '');
    if ($cat !== '') {
        $villesInfo[$k]['secteurs'][$cat] = ($villesInfo[$k]['secteurs'][$cat] ?? 0) + 1;
    }
}

uasort($villesInfo, fn ($a, $b) => $b['nb'] <=> $a['nb'] ?: strcmp($a['nom'], $b['nom']));
$villesInfo       = array_values($villesInfo);
$villes           = array_column($villesInfo, 'nom');
$villesPopulaires = array_slice($villes, 0, 5);

$countTotal   = count($properties);
$countAgences = count($agences);
$countParSecteur = [];
foreach ($secteurLabels as $k => $_) {
    $countParSecteur[$k] = count(array_filter($properties, fn ($p) => ($p['categorie'] ?? '') === $k));
}

$navLinks = [
    'accueil'   => ['', 'Accueil'],
    'proprietes'=> ['proprietes', 'Propriétés'],
    'contact'   => ['contact', 'Contact'],
    'apropos'   => ['propos', 'À propos'],
];

$steps = [
    ['Je cherche', 'Filtrez par secteur, ville ou budget et consultez des fiches détaillées de biens vérifiés.'],
    ['Je contacte ou je réserve', 'Envoyez votre demande : l\'agence la valide et confirme la disponibilité.'],
    ['Je paie, je reçois ma quittance', 'Réglez par Mobile Money ou carte : votre reçu officiel est généré instantanément.'],
];
$benefits = [
    ['📢', 'Diffusion des annonces', 'Publiez vente, location, séjours et véhicules avec photos, prix et localisation.'],
    ['📊', 'Tableau de bord', 'Annonces, demandes, réservations et encaissements suivis en temps réel.'],
    ['💰', 'Encaissement simplifié', 'Wave, Orange Money, Free Money et cartes, sans courir après les loyers.'],
    ['🧾', 'Quittances automatiques', 'Chaque paiement validé produit un reçu PDF archivé.'],
    ['🌍', 'Locaux et diaspora', 'Touchez acheteurs et locataires au Sénégal comme à l\'étranger.'],
    ['✅', 'Badge « Partenaire vérifié »', 'Un sceau de confiance après contrôle de votre dossier.'],
];
$agencySteps = [
    ['Demande', 'Formulaire de contact, objet « partenariat ».'],
    ['Vérification', 'Contrôle des pièces de l\'agence.'],
    ['Activation', 'Compte, vitrine et encaissement configurés.'],
    ['Publication', 'Vos annonces en ligne, vos premières demandes.'],
];
$dossier = [
    'Nom commercial et raison sociale',
    'NINEA et RCCM',
    'Pièce d\'identité du gérant',
    'Adresse, téléphone et e-mail professionnels',
    'Numéro Wave / Orange Money ou compte bancaire',
    'Logo et photos de l\'agence',
];
$engagements = [
    'Annonces réelles, à jour, photos fidèles',
    'Prix clairs et conditions respectées',
    'Réponse aux demandes dans un délai raisonnable',
    'Retrait rapide des biens indisponibles',
    'Quittance remise pour chaque paiement',
    'Respect de la réglementation sénégalaise',
];
$faq = [
    ['Quels moyens de paiement puis-je utiliser ?', 'Wave, Orange Money, Free Money et cartes Visa / Mastercard en ligne ; virement et espèces possibles avec l\'agence.'],
    ['Comment obtenir ma quittance ?', 'Dès que le paiement est confirmé, elle est générée automatiquement et reste dans votre historique.'],
    ['Les agences sont-elles vérifiées ?', 'Oui : documents légaux contrôlés avant publication, et sceau « Partenaire vérifié » sur les biens.'],
    ['Comment mon agence peut-elle rejoindre AJAMAT ?', 'Écrivez via la page Contact (objet « partenariat ») : nous étudions votre dossier puis activons votre espace.'],
];
$aboutCards = [
    ['🎯', 'Notre mission', 'Connecter les agences sénégalaises à leurs clients locaux et à la diaspora, avec transparence, rapidité et fiabilité.'],
    ['🌍', 'Notre vision', 'Moderniser l\'immobilier sénégalais grâce au numérique et à des outils de gestion sécurisés.'],
    ['🏢', 'Pour les agences', 'Vitrine en ligne, tableau de bord, encaissement mobile et badge vérifié.'],
    ['👥', 'Pour les clients', 'Annonces vérifiées, réservation simple et paiement sécurisé avec reçu officiel.'],
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AJAMAT IMMOBILIER — Immobilier, hôtels et voitures au Sénégal</title>
    <meta name="description"
        content="AJAMAT IMMOBILIER : vente, location, hôtels et voitures partout au Sénégal, avec paiement Wave, Orange Money, Free Money ou carte et quittances automatiques.">
    <meta property="og:title" content="AJAMAT IMMOBILIER">
    <meta property="og:description" content="Trouvez votre prochain chez-vous partout au Sénégal.">
    <meta property="og:image" content="<?= base_url('assets/img/hero/hero-1.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <style>
    #carte_annonces {
        width: 100%;
        height: 450px;
        min-height: 450px;
    }

    :root {
        --ink: #1E1A12;
        --nuit: #14213A;
        --nuit2: #1E3358;
        --lat: #B8441F;
        --latd: #8F3417;
        --lagon: #0C6B62;
        --sable: #ECDFC4;
        --creme: #FAF6EE;
        --band: #F3EBD8;
        --line: rgba(30, 26, 18, .12);
        --soft: rgba(250, 246, 238, .18)
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0
    }

    html {
        scroll-behavior: smooth;
        scroll-padding-top: 70px
    }

    body {
        background: var(--creme);
        color: var(--ink);
        font-family: Inter, sans-serif;
        -webkit-font-smoothing: antialiased
    }

    h1,
    h2,
    h3,
    h4,
    .display {
        font-family: Fraunces, serif;
        font-weight: 600;
        letter-spacing: -.01em
    }

    .mono {
        font-family: 'IBM Plex Mono', monospace;
        letter-spacing: .06em;
        text-transform: uppercase
    }

    a {
        color: inherit;
        text-decoration: none
    }

    button {
        font-family: inherit;
        cursor: pointer
    }

    :focus-visible {
        outline: 3px solid var(--lat);
        outline-offset: 2px
    }

    .skip {
        position: absolute;
        left: -999px;
        top: 8px;
        z-index: 200;
        background: var(--creme);
        padding: 10px 16px;
        border-radius: 8px
    }

    .skip:focus {
        left: 8px
    }

    .alert {
        padding: 14px 18px;
        margin-bottom: 12px;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 500
    }

    .ok {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #10b981
    }

    .ko {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #ef4444
    }

    header {
        position: sticky;
        top: 0;
        z-index: 50;
        background: var(--nuit);
        color: var(--creme);
        border-bottom: 1px solid var(--soft)
    }

    .hin {
        max-width: 1180px;
        margin: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 24px;
        gap: 16px
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 10px
    }

    .logo .mark {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: linear-gradient(155deg, var(--lat), var(--latd));
        display: grid;
        place-items: center;
        font: 700 17px Fraunces, serif
    }

    .logo .w {
        font: 600 20px Fraunces, serif
    }

    .logo .t {
        font-size: 10px;
        color: var(--sable);
        opacity: .75;
        display: block
    }

    nav {
        display: flex;
        gap: 4px
    }

    nav a {
        color: var(--sable);
        font-size: 13.5px;
        font-weight: 500;
        padding: 9px 14px;
        border-radius: 999px;
        transition: .18s
    }

    nav a:hover {
        background: rgba(250, 246, 238, .08);
        color: var(--creme)
    }

    nav a.on {
        background: var(--lat);
        color: var(--creme)
    }

    .burger {
        display: none;
        background: none;
        border: 1px solid var(--soft);
        color: var(--creme);
        border-radius: 8px;
        padding: 8px 10px
    }

    main {
        max-width: 1180px;
        margin: auto;
        padding: 0 24px
    }

    .page {
        display: none;
        animation: fade .4s ease
    }

    .page.on {
        display: block
    }

    @keyframes fade {
        from {
            opacity: 0;
            transform: translateY(6px)
        }

        to {
            opacity: 1;
            transform: none
        }
    }

    .btn {
        padding: 13px 22px;
        border-radius: 9px;
        font-size: 14px;
        font-weight: 600;
        border: 1px solid transparent;
        transition: .15s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px
    }

    .btn:hover {
        transform: translateY(-2px)
    }

    .b-acc {
        background: var(--lat);
        color: var(--creme)
    }

    .b-acc:hover {
        background: var(--latd)
    }

    .b-gh {
        border-color: var(--line);
        background: var(--creme)
    }

    .b-lt {
        background: var(--creme);
        color: var(--nuit)
    }

    .b-ol {
        border-color: rgba(250, 246, 238, .45);
        color: var(--creme)
    }

    /* Hero */
    .hero {
        position: relative;
        overflow: hidden;
        margin: 0 -24px;
        padding: 72px 40px 96px;
        min-height: 78vh;
        display: flex;
        align-items: center;
        background: linear-gradient(135deg, var(--nuit), var(--nuit2))
    }

    .slides,
    .ov {
        position: absolute;
        inset: 0
    }

    .slides {
        z-index: 1
    }

    .ov {
        z-index: 2;
        background: linear-gradient(135deg, rgba(15, 23, 42, .88), rgba(15, 23, 42, .6))
    }

    .slide {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        opacity: 0;
        transform: scale(1.05);
        transition: opacity 1.5s, transform 7s ease-out
    }

    .slide.on {
        opacity: 1;
        transform: none
    }

    .hc {
        position: relative;
        z-index: 3;
        width: 100%;
        max-width: 1180px;
        margin: auto;
        color: var(--creme)
    }

    .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        color: var(--sable);
        margin-bottom: 16px
    }

    .eyebrow:before {
        content: '';
        width: 20px;
        height: 1px;
        background: var(--lat)
    }

    .hero h1 {
        font-size: 50px;
        line-height: 1.08;
        max-width: 17ch
    }

    .hero h1 em {
        font-style: normal;
        color: #E8845F
    }

    .lede {
        font-size: 17px;
        line-height: 1.6;
        color: rgba(250, 246, 238, .92);
        max-width: 54ch;
        margin-top: 18px
    }

    .sbox {
        margin-top: 28px;
        background: var(--creme);
        color: var(--ink);
        border-radius: 16px;
        padding: 14px;
        display: grid;
        grid-template-columns: 1.1fr 1.1fr auto;
        gap: 10px;
        max-width: 780px;
        box-shadow: 0 16px 40px rgba(0, 0, 0, .28)
    }

    .sbox label {
        display: flex;
        flex-direction: column;
        gap: 3px;
        font-size: 11px;
        font-weight: 600;
        color: rgba(30, 26, 18, .6);
        padding: 4px 10px
    }

    .sbox select,
    .sbox input {
        border: 0;
        background: transparent;
        font: 500 15px Inter, sans-serif;
        color: var(--ink);
        padding: 4px 0;
        width: 100%
    }

    .sbox label+label {
        border-left: 1px solid var(--line)
    }

    .chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 16px;
        align-items: center;
        font-size: 13px;
        color: var(--sable)
    }

    .chips a {
        border: 1px solid rgba(250, 246, 238, .35);
        border-radius: 999px;
        padding: 5px 13px;
        color: var(--creme);
        transition: .15s
    }

    .chips a:hover {
        background: rgba(250, 246, 238, .14)
    }

    /* Sections */
    .sec {
        padding: 60px 0 8px
    }

    .band {
        background: var(--band);
        margin: 56px -24px 0;
        padding: 56px 24px 60px
    }

    .band>.in {
        max-width: 1180px;
        margin: auto
    }

    .head {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 26px
    }

    .head h2 {
        font-size: 30px
    }

    .head h2:after {
        content: '';
        display: block;
        width: 48px;
        height: 3px;
        background: var(--lat);
        border-radius: 2px;
        margin-top: 10px
    }

    .head p {
        color: rgba(30, 26, 18, .62);
        font-size: 14.5px;
        margin-top: 10px;
        max-width: 58ch
    }

    .g3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 22px
    }

    .g4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px
    }

    .sector {
        position: relative;
        display: block;
        height: 190px;
        border-radius: 14px;
        overflow: hidden;
        transition: .3s
    }

    .sector:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px rgba(20, 33, 58, .18)
    }

    .sector .bg {
        position: absolute;
        inset: 0;
        background: var(--nuit2) center/cover;
        transition: transform .5s
    }

    .sector:hover .bg {
        transform: scale(1.08)
    }

    .sector .sh {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(0, 0, 0, .1), rgba(0, 0, 0, .85))
    }

    .sector .tx {
        position: absolute;
        bottom: 16px;
        left: 16px;
        right: 16px;
        color: #fff
    }

    .sector h3 {
        font-size: 1.2rem
    }

    .sector p {
        font-size: .82rem;
        opacity: .88;
        margin-top: 2px
    }

    .loc {
        font-size: 12.5px;
        color: rgba(30, 26, 18, .62)
    }

    .step {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 26px 22px;
        counter-increment: st
    }

    .step:before {
        content: counter(st);
        display: grid;
        place-items: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: var(--lat);
        color: var(--creme);
        font: 700 16px Fraunces, serif;
        margin-bottom: 14px
    }

    .steps {
        counter-reset: st
    }

    .step h3,
    .step h4 {
        font-size: 1.12rem;
        color: var(--nuit);
        margin-bottom: 6px
    }

    .step p,
    .bn p {
        font-size: .9rem;
        color: #475569;
        line-height: 1.55
    }

    .tag {
        display: inline-block;
        margin-top: 6px;
        font-size: 10.5px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        background: var(--creme);
        border: 1px solid var(--line)
    }

    .tag.on {
        background: #d1fae5;
        border-color: #10b981;
        color: #065f46
    }

    /* Agences */
    .intro {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 28px;
        align-items: center;
        background: linear-gradient(135deg, var(--nuit), var(--nuit2));
        color: var(--creme);
        border-radius: 20px;
        padding: 36px;
        position: relative;
        overflow: hidden
    }

    .intro:after {
        content: '';
        position: absolute;
        right: -50px;
        top: -50px;
        width: 220px;
        height: 220px;
        background: var(--lat);
        opacity: .16;
        border-radius: 50%
    }

    .intro h3 {
        font-size: 1.6rem;
        margin-bottom: 10px
    }

    .intro p {
        color: var(--sable);
        line-height: 1.7;
        font-size: 15px
    }

    .intro>* {
        position: relative;
        z-index: 1
    }

    .intro .act {
        display: grid;
        gap: 10px
    }

    .bn {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 22px;
        transition: .2s
    }

    .bn:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 22px rgba(20, 33, 58, .08)
    }

    .bn .bi {
        width: 42px;
        height: 42px;
        background: var(--creme);
        border: 1px solid var(--line);
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 1.25rem;
        margin-bottom: 12px
    }

    .bn h4 {
        font: 700 1rem Inter, sans-serif;
        color: var(--nuit);
        margin-bottom: 5px
    }

    details.more {
        margin-top: 22px;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 6px 22px
    }

    details.more>summary {
        cursor: pointer;
        font-weight: 700;
        color: var(--nuit);
        padding: 14px 0;
        list-style: none
    }

    details.more>summary:after {
        content: '+';
        float: right;
        color: var(--lat);
        font-size: 1.3rem
    }

    details.more[open]>summary:after {
        content: '−'
    }

    .two {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin: 20px 0
    }

    .ck {
        background: var(--creme);
        border-radius: 14px;
        padding: 22px
    }

    .ck h4 {
        font-size: 1.1rem;
        color: var(--nuit);
        margin-bottom: 12px
    }

    .ck ul {
        list-style: none;
        display: grid;
        gap: 9px
    }

    .ck li {
        font-size: .9rem;
        color: #334155;
        padding-left: 24px;
        position: relative
    }

    .ck li:before {
        content: '✓';
        position: absolute;
        left: 0;
        color: var(--lagon);
        font-weight: 700
    }

    .ag {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 8px
    }

    .ag .h {
        display: flex;
        align-items: center;
        gap: 12px
    }

    .ag .lg {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        background: var(--nuit);
        color: var(--creme);
        display: grid;
        place-items: center;
        font: 700 18px Fraunces, serif;
        overflow: hidden;
        flex: 0 0 auto
    }

    .ag .lg img {
        width: 100%;
        height: 100%;
        object-fit: cover
    }

    .ag h3 {
        font-size: 1rem
    }

    .ag .d {
        font-size: .88rem;
        color: #475569;
        line-height: 1.5
    }

    .ver {
        align-self: flex-start;
        font-size: 11px;
        font-weight: 600;
        color: #065f46;
        background: #d1fae5;
        border: 1px solid #10b981;
        padding: 3px 10px;
        border-radius: 999px
    }

    .faq {
        display: grid;
        gap: 10px
    }

    .faq details {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 16px 20px
    }

    .faq summary {
        font-weight: 600;
        color: var(--nuit);
        cursor: pointer
    }

    .faq p {
        margin-top: 10px;
        font-size: 14px;
        color: #475569;
        line-height: 1.6
    }

    .cta {
        margin: 64px 0;
        padding: 42px 40px;
        border-radius: 20px;
        color: var(--creme);
        background: linear-gradient(135deg, var(--nuit), var(--nuit2));
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 24px;
        flex-wrap: wrap;
        position: relative;
        overflow: hidden
    }

    .cta:after {
        content: '';
        position: absolute;
        right: -40px;
        bottom: -60px;
        width: 200px;
        height: 200px;
        background: var(--lat);
        opacity: .18;
        border-radius: 50%
    }

    .cta h2 {
        font-size: 26px;
        margin-bottom: 8px
    }

    .cta p {
        color: var(--sable);
        max-width: 52ch;
        line-height: 1.55
    }

    .cta .btn {
        position: relative;
        z-index: 1
    }

    /* À propos */
    #page-apropos {
        padding: 40px 0 10px
    }

    .ah {
        background: linear-gradient(135deg, var(--nuit), var(--nuit2));
        color: var(--creme);
        padding: 46px 30px;
        border-radius: 20px;
        text-align: center;
        margin-bottom: 30px
    }

    .ah .bt {
        display: inline-block;
        font-size: .75rem;
        color: var(--sable);
        padding: 6px 16px;
        border-radius: 999px;
        border: 1px solid rgba(236, 223, 196, .3);
        margin-bottom: 14px
    }

    .ah h2 {
        font-size: 2.2rem;
        margin-bottom: 12px
    }

    .ah p {
        max-width: 660px;
        margin: auto;
        line-height: 1.6;
        color: var(--sable)
    }

    /* Fiche */
    .overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(20, 17, 10, .55);
        z-index: 100;
        align-items: flex-start;
        justify-content: center;
        padding: 40px 20px;
        overflow-y: auto;
        backdrop-filter: blur(2px)
    }

    .overlay.on {
        display: flex
    }

    .sheet {
        background: var(--creme);
        width: 100%;
        max-width: 760px;
        border-radius: 18px;
        overflow: hidden;
        animation: fade .3s
    }

    .sm {
        height: 240px;
        position: relative;
        background: var(--sable) center/cover
    }

    .x {
        position: absolute;
        top: 14px;
        right: 14px;
        background: rgba(20, 17, 10, .6);
        color: #fff;
        border: 0;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        font-size: 20px
    }

    .seal {
        position: absolute;
        top: 14px;
        left: 14px;
        background: var(--creme);
        color: var(--nuit);
        font-size: 10px;
        padding: 6px 10px;
        border-radius: 999px
    }

    .seal:before {
        content: '✓ ';
        color: var(--lagon);
        font-weight: 700
    }

    .sb {
        padding: 26px 30px 30px
    }

    .sb .k {
        font-size: 11px;
        color: var(--latd);
        margin-bottom: 8px
    }

    .sb h2 {
        font-size: 26px;
        margin-bottom: 6px
    }

    .sb .loc {
        margin-bottom: 18px;
        font-size: 13.5px
    }

    .sp {
        background: var(--nuit);
        color: var(--creme);
        border-radius: 12px;
        padding: 20px 22px
    }

    .sp .amt {
        font: 600 24px Fraunces, serif
    }

    .sp .ag2 {
        font-size: 12px;
        color: var(--sable)
    }

    .pf {
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid var(--soft)
    }

    .pbtn {
        width: 100%;
        margin-top: 14px;
        background: var(--creme);
        color: var(--nuit)
    }

    .pnote {
        font-size: 12px;
        color: var(--sable);
        margin-top: 12px;
        line-height: 1.5
    }

    .ss {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin: 18px 0 4px
    }

    .ss .stt {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 12px;
        text-align: center
    }

    .ss .n {
        font: 600 19px Fraunces, serif
    }

    .ss .l {
        font-size: 10.5px;
        color: rgba(30, 26, 18, .55)
    }

    #sd {
        font-size: 14px;
        line-height: 1.65;
        color: #555;
        margin-top: 14px
    }

    @media(max-width:900px) {
        .hin {
            flex-wrap: wrap
        }

        nav {
            display: none;
            width: 100%;
            flex-direction: column;
            padding-top: 10px
        }

        nav.open {
            display: flex
        }

        .burger {
            display: block
        }

        .hero {
            padding: 52px 24px 84px;
            min-height: auto
        }

        .hero h1 {
            font-size: 34px;
            max-width: none
        }

        .sbox {
            grid-template-columns: 1fr 1fr
        }

        .sbox label+label {
            border: 0
        }

        .sbox .btn {
            grid-column: 1/-1
        }

        .g3,
        .g4 {
            grid-template-columns: 1fr 1fr
        }

        .intro,
        .two {
            grid-template-columns: 1fr
        }
    }

    @media(max-width:600px) {
        .hero h1 {
            font-size: 28px
        }

        .sbox {
            grid-template-columns: 1fr
        }

        .g3,
        .g4 {
            grid-template-columns: 1fr
        }

        .cta,
        .intro {
            padding: 28px 22px
        }

        .sb {
            padding: 22px 20px
        }
    }

    @media(prefers-reduced-motion:reduce) {
        * {
            animation: none !important;
            transition: none !important;
            scroll-behavior: auto !important
        }
    }

    .abonnement-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.10)
    }

    .abonnement-card {
        transition: all 0.3s ease
    }

    .btn-subscribe {
        display: block;
        text-align: center;
        text-decoration: none;
        width: 100%;
        margin-top: 22px;
        padding: 13px 18px;
        border: none;
        border-radius: 9px;
        background: var(--nuit);
        color: white;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        transition: .2s
    }

    .btn-subscribe:hover {
        background: var(--lat);
        transform: translateY(-2px)
    }

    .subscription-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 200;
        background: rgba(15, 23, 42, .75);
        padding: 20px;
        align-items: center;
        justify-content: center;
        overflow-y: auto
    }

    .subscription-modal.is-open {
        display: flex
    }

    .subscription-modal-content {
        width: 100%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        background: white;
        border-radius: 16px;
        animation: fade .25s ease
    }

    .subscription-modal-header {
        background: var(--nuit);
        color: white;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 16px 16px 0 0
    }

    .subscription-modal-header h3 {
        font-size: 21px;
        margin: 0
    }

    .subscription-close {
        background: transparent;
        border: 0;
        color: white;
        font-size: 28px;
        cursor: pointer
    }

    .subscription-modal-body {
        padding: 25px
    }

    .subscription-modal-body .form-group {
        margin-bottom: 18px
    }

    .subscription-modal-body label {
        display: block;
        margin-bottom: 7px;
        font-weight: 600;
        font-size: 14px
    }

    .subscription-modal-body input[type="text"],
    .subscription-modal-body input[type="email"] {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font: inherit
    }

    .subscription-modal-body input:focus {
        outline: 2px solid var(--lat);
        border-color: var(--lat)
    }

    .subscription-plan-info {
        background: #eff6ff;
        padding: 13px;
        border-radius: 9px;
        margin-bottom: 20px;
        color: var(--nuit)
    }

    .payment-option {
        display: flex !important;
        align-items: center;
        gap: 10px;
        padding: 12px;
        margin-bottom: 8px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        cursor: pointer
    }

    .payment-option:hover {
        border-color: var(--lat);
        background: #faf6ee
    }

    .payment-option input {
        accent-color: var(--lat)
    }

    .subscription-submit {
        width: 100%;
        padding: 14px;
        border: none;
        border-radius: 9px;
        background: var(--lat);
        color: white;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer
    }

    .subscription-submit:hover {
        background: var(--latd)
    }

    body.modal-open {
        overflow: hidden
    }

    [hidden] {
        display: none !important
    }
    </style>
</head>

<body>
    <a href="#contenu" class="skip">Aller au contenu</a>

    <?php if ($flashSuccess || $flashError || !empty($flashErrors)): ?>
    <div style="max-width:1180px;margin:14px auto 0;padding:0 24px">
        <?php if ($flashSuccess): ?><div class="alert ok" role="status"><?= esc($flashSuccess) ?></div><?php endif; ?>
        <?php if ($flashError): ?><div class="alert ko" role="alert"><?= esc($flashError) ?></div><?php endif; ?>
        <?php if (!empty($flashErrors)): ?><div class="alert ko" role="alert">
            <ul style="padding-left:18px"><?php foreach ((array) $flashErrors as $e): ?><li><?= esc($e) ?></li>
                <?php endforeach; ?></ul>
        </div><?php endif; ?>
    </div>
    <?php endif; ?>

    <header>
        <div class="hin">
            <a href="<?= base_url() ?>" class="logo" aria-label="AJAMAT Immobilier, accueil">
                <div class="mark">A</div>
                <div>
                    <div class="w">AJAMAT</div><span class="t mono">Immobilier · Sénégal</span>
                </div>
            </a>
            <button class="burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="nav"
                onclick="this.setAttribute('aria-expanded',document.getElementById('nav').classList.toggle('open'))">☰</button>
            <nav id="nav" aria-label="Navigation principale">
                <?php foreach ($navLinks as $key => [$url, $label]): ?>
                <a href="<?= base_url($url) ?>" class="<?= $activeTab === $key ? 'on' : '' ?>"
                    <?= $activeTab === $key ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <main id="contenu">

        <!-- ================= ACCUEIL ================= -->
        <section class="page <?= $activeTab === 'accueil' ? 'on' : '' ?>" id="page-accueil">

            <div class="hero">
                <div class="slides" aria-hidden="true">
                    <?php foreach ([1, 2, 3] as $i): ?><div class="slide <?= $i === 1 ? 'on' : '' ?>"
                        style="background-image:url('<?= base_url("assets/img/hero/hero-$i.jpg") ?>')"></div>
                    <?php endforeach; ?>
                </div>
                <div class="ov"></div>
                <div class="hc">
                    <div class="eyebrow mono">Bienvenue chez AJAMAT</div>
                    <h1>Le bien idéal pour votre prochain <em>chez-vous</em> au Sénégal.</h1>

                    <p class="lede">
                        Que vous recherchiez un logement, un hôtel ou une voiture,
                        AJAMAT IMMOBILIER vous accompagne dans votre recherche.
                        Explorez les offres, comparez les options et trouvez ce qui vous convient
                        en quelques clics, partout au Sénégal.
                    </p>
                    <form class="sbox" action="<?= base_url('proprietes') ?>" method="GET" role="search"
                        aria-label="Recherche rapide">
                        <label>Je cherche
                            <select name="secteur" id="heroSecteur">
                                <option value="">Tous les secteurs</option>
                                <?php foreach ($secteurLabels as $k => $v): ?>
                                <option value="<?= esc($k, 'attr') ?>"><?= esc($v) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Où ?
                            <select name="ville" id="heroVille">
                                <option value="">Partout au Sénégal</option>
                                <?php foreach ($villesInfo as $v): ?>
                                <option value="<?= esc($v['nom'], 'attr') ?>">
                                    <?= esc($v['nom']) ?> (<?= (int) $v['nb'] ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button class="btn b-acc" type="submit">Rechercher</button>
                    </form>

                    <?php if (!empty($villesPopulaires)): ?>
                    <div class="chips"><span>Destinations :</span>
                        <?php foreach ($villesPopulaires as $v): ?>
                        <a href="<?= base_url('proprietes?ville=' . urlencode($v)) ?>"><?= esc($v) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Secteurs -->
            <div class="sec" id="secteurs">
                <div class="head">
                    <div>
                        <h2>Explorer par secteur</h2>
                        <p>Logement, séjour ou véhicule : choisissez votre univers.</p>
                    </div>
                </div>
                <div class="g3">
                    <?php foreach ([
                        'immobilier' => ['🏠', 'Immobilier', 'Vente et location de maisons, appartements, terrains'],
                        'hotel'      => ['🏨', 'Hôtels', 'Séjours courts, réservation à la nuit'],
                        'voiture'    => ['🚗', 'Voitures', 'Location avec ou sans chauffeur'],
                    ] as $k => [$ic, $nom, $desc]): ?>
                    <a class="sector" href="<?= base_url('proprietes?secteur=' . urlencode($k)) ?>">
                        <div class="bg" style="background-image:url('<?= esc($placeholderImg[$k], 'attr') ?>')"></div>
                        <div class="sh"></div>
                        <div class="tx"><span aria-hidden="true" style="font-size:1.5rem"><?= $ic ?></span>
                            <h3><?= esc($nom) ?></h3>
                            <p><?= esc($desc) ?> · <?= (int) $countParSecteur[$k] ?> annonce(s)</p>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ================= CARTE DES ANNONCES (OPENSTREETMAP) ================= -->
            <div class="sec" id="carte">
                <div class="head">
                    <div>
                        <h2>Localisez les annonces</h2>
                        <p>
                            Explorez les biens immobiliers partout au Sénégal.
                            Cliquez sur un marqueur pour consulter les informations du bien.
                        </p>
                    </div>
                </div>

                <?= view('partials/carte_openstreetmap', [
                    'biens' => $properties
                ]) ?>
            </div>

            <!-- Comment ça marche -->
            <div class="band" id="fonctionnement">
                <div class="in">
                    <div class="head">
                        <div>
                            <h2>Comment ça marche ?</h2>
                            <p>De la recherche à la quittance, tout se fait en ligne.</p>
                        </div>
                    </div>
                    <div class="g3 steps">
                        <?php foreach ($steps as [$t, $d]): ?><div class="step">
                            <h3><?= esc($t) ?></h3>
                            <p><?= esc($d) ?></p>
                        </div><?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ================= FORMULES ET ABONNEMENTS ================= -->
            <div class="sec" id="paiement">

                <div class="head">
                    <div>
                        <h2>Nos moyens de paiement</h2>
                        <p>
                            Choisissez la formule qui vous convient :
                            mensuelle ou annuelle.
                            Gérez vos paiements en toute simplicité.
                        </p>
                    </div>
                </div>

                <div class="g3">

                    <!-- ESSAI GRATUIT -->
                    <div class="bn" style="border:2px solid #0C6B62;position:relative;">
                        <div class="bi">🎁</div>
                        <span class="tag on">Offert pendant 30 jours</span>
                        <h4 style="font-size:22px;margin-top:14px;">Essai gratuit</h4>
                        <p style="font-size:32px;font-weight:800;color:#0C6B62;margin:15px 0;">0 FCFA</p>
                        <p>Découvrez AJAMAT IMMOBILIER et explorez ses fonctionnalités gratuitement.</p>
                        <ul style="list-style:none;padding:0;margin-top:22px;display:grid;gap:13px;color:#334155;font-size:14px;">
                            <li>✓ Accès à la plateforme pendant 30 jours</li>
                            <li>✓ Découverte des fonctionnalités</li>
                            <li>✓ Gestion de votre espace immobilier</li>
                            <li>✓ Suivi de vos activités</li>
                            <li>✓ Aucun paiement au démarrage</li>
                        </ul>
                        <div style="background:#f0fdfa;padding:13px;border-radius:10px;margin-top:20px;">
                            <p style="margin:0;color:#0C6B62;font-weight:700;font-size:14px;">
                                Commencez gratuitement, sans engagement !
                            </p>
                        </div>
                    </div>

                    <!-- ABONNEMENT MENSUEL -->
                    <div class="bn abonnement-card" style="border:2px solid #1769aa;position:relative;">
                        <div class="bi">📅</div>
                        <span class="tag">Paiement mensuel</span>
                        <h4 style="font-size:22px;margin-top:14px;">Abonnement mensuel</h4>
                        <p style="font-size:29px;font-weight:800;color:#1769aa;margin:15px 0;">Tarif mensuel</p>
                        <span style="display:inline-block;background:#eff6ff;color:#1769aa;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:700;">
                            Durée : 1 mois
                        </span>
                        <p style="margin-top:15px;">Optez pour une formule flexible avec un paiement à effectuer chaque mois.</p>
                        <ul style="list-style:none;padding:0;margin-top:22px;display:grid;gap:13px;color:#334155;font-size:14px;">
                            <li>✓ Accès à la plateforme pendant 1 mois</li>
                            <li>✓ Paiement chaque mois</li>
                            <li>✓ Renouvellement mensuel</li>
                            <li>✓ Suivi de votre abonnement</li>
                            <li>✓ Consultation des transactions</li>
                            <li>✓ Reçus et justificatifs de paiement</li>
                        </ul>
                        <div style="background:#eff6ff;padding:13px;border-radius:10px;margin-top:20px;">
                            <p style="margin:0;color:#1769aa;font-size:13px;">
                                <strong>Flexibilité :</strong> renouvelez votre abonnement chaque mois selon vos besoins.
                            </p>
                        </div>
                        <button type="button" class="btn-subscribe" onclick="ouvrirModalAbonnement('mensuel')">
                            S'abonner maintenant →
                        </button>
                    </div>

                    <!-- ABONNEMENT ANNUEL -->
                    <div class="bn abonnement-card"
                        style="background:#fff7ed;border:2px solid #B8441F;position:relative;">
                        <div class="bi">🏆</div>
                        <span class="tag">Paiement annuel</span>
                        <h4 style="font-size:22px;margin-top:14px;color:#1e293b;">Abonnement annuel</h4>
                        <p style="font-size:29px;font-weight:800;color:#B8441F;margin:15px 0;">Tarif annuel</p>
                        <span style="display:inline-block;background:#fff;color:#B8441F;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:700;">
                            Durée : 12 mois
                        </span>
                        <p style="margin-top:15px;color:#334155;">
                            Profitez d'un accès à la plateforme pendant une année complète avec un seul paiement.
                        </p>
                        <ul style="list-style:none;padding:0;margin-top:22px;display:grid;gap:13px;color:#334155;font-size:14px;">
                            <li>✓ Accès à la plateforme pendant 12 mois</li>
                            <li>✓ Paiement une fois par an</li>
                            <li>✓ Renouvellement annuel</li>
                            <li>✓ Suivi de votre abonnement</li>
                            <li>✓ Consultation des transactions</li>
                            <li>✓ Reçus et justificatifs de paiement</li>
                        </ul>
                        <div style="background:#fff;padding:13px;border-radius:10px;margin-top:20px;">
                            <p style="margin:0;color:#9a3412;font-size:13px;">
                                <strong>Tranquillité :</strong> bénéficiez de 12 mois de service avec un seul règlement.
                            </p>
                        </div>
                        <button type="button" class="btn-subscribe" style="background:#B8441F;"
                            onclick="ouvrirModalAbonnement('annuel')">
                            Choisir cette formule →
                        </button>
                    </div>

                </div>

                <!-- ================= MODAL FORMULAIRE ABONNEMENT ================= -->
                <div class="subscription-modal" id="modalAbonnement" role="dialog" aria-modal="true"
                    aria-labelledby="modalAbonnementLabel" onclick="fermerModalExterieur(event)">
                    <div class="subscription-modal-content">
                        <div class="subscription-modal-header">
                            <h3 id="modalAbonnementLabel">Souscrire à un abonnement</h3>
                            <button type="button" class="subscription-close" onclick="fermerModalAbonnement()"
                                aria-label="Fermer">&times;</button>
                        </div>
                        <div class="subscription-modal-body">
                            <div class="subscription-plan-info">
                                <strong>Formule sélectionnée :</strong>
                                <span id="nomFormule">Abonnement mensuel</span>
                            </div>

                            <form action="<?= base_url('abonnement/payer') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="type_abonnement" id="typeAbonnement" value="mensuel">

                                <div class="form-group">
                                    <label for="nomAbonnement">Nom complet</label>
                                    <input type="text" id="nomAbonnement" name="nom" placeholder="Votre nom complet"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label for="emailAbonnement">Adresse e-mail</label>
                                    <input type="email" id="emailAbonnement" name="email"
                                        placeholder="exemple@email.com" required>
                                </div>

                                <div class="form-group">
                                    <label>Choisissez votre moyen de paiement</label>
                                    <div class="payment-methods">
                                        <?php $first = true; foreach ($onlineMethods as $code => $m): ?>
                                        <label class="payment-option">
                                            <input type="radio" name="operateur" value="<?= esc($code, 'attr') ?>"
                                                <?= $first ? 'checked' : '' ?> required>
                                            <span><?= esc($m[1]) ?> <?= esc($m[0]) ?></span>
                                        </label>
                                        <?php $first = false; endforeach; ?>
                                    </div>
                                </div>

                                <button type="submit" class="subscription-submit">Continuer vers le paiement →</button>
                                <p style="font-size:12px;color:#64748b;text-align:center;margin-top:14px;">
                                    Votre paiement sera traité de manière sécurisée.
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Agences -->
            <div class="band" id="agences">
                <div class="in">
                    <div class="head">
                        <div>
                            <h2>Espace agences partenaires</h2>
                            <p>Rejoignez AJAMAT : une vitrine, des clients et des encaissements au même endroit.</p>
                        </div>
                    </div>

                    <div class="intro">
                        <div>
                            <h3>Votre agence, visible partout au Sénégal</h3>
                            <p>Publiez vos offres, recevez les demandes de clients locaux et de la diaspora,
                                encaissez par Mobile Money ou carte et suivez toute votre activité depuis un espace unique.
                                Chaque agence est vérifiée avant publication pour garantir la confiance des clients.</p>
                        </div>
                        <div class="act">
                            <a href="<?= base_url('inscription') ?>" class="btn b-lt">Devenir agence partenaire</a>
                            <a href="<?= base_url('login') ?>" class="btn b-ol">J'ai déjà un espace</a>
                        </div>
                    </div>

                    <div class="g3" style="margin-top:22px">
                        <?php foreach ($benefits as [$ic, $t, $d]): ?><div class="bn">
                            <div class="bi" aria-hidden="true"><?= $ic ?></div>
                            <h4><?= esc($t) ?></h4>
                            <p><?= esc($d) ?></p>
                        </div><?php endforeach; ?>
                    </div>

                    <details class="more">
                        <summary>Étapes, dossier à fournir et engagements</summary>
                        <div class="g4 steps" style="margin-top:6px">
                            <?php foreach ($agencySteps as [$t, $d]): ?><div class="step">
                                <h4><?= esc($t) ?></h4>
                                <p><?= esc($d) ?></p>
                            </div><?php endforeach; ?>
                        </div>
                        <div class="two">
                            <div class="ck">
                                <h4>📁 Dossier à fournir</h4>
                                <ul><?php foreach ($dossier as $i): ?><li><?= esc($i) ?></li><?php endforeach; ?></ul>
                            </div>
                            <div class="ck">
                                <h4>🤝 Engagements de l'agence</h4>
                                <ul><?php foreach ($engagements as $i): ?><li><?= esc($i) ?></li><?php endforeach; ?></ul>
                            </div>
                        </div>
                    </details>

                    <?php if (!empty($agences)): ?>
                    <div class="head" style="margin-top:44px">
                        <div>
                            <h2>Nos agences</h2>
                            <p>Immobilier, hôtellerie et location de véhicules.</p>
                        </div>
                    </div>
                    <div class="g3">
                        <?php foreach (array_slice($agences, 0, 6) as $a):
                            $nom  = $a['nom'] ?? $a['name'] ?? 'Agence';
                            $ville = $a['ville'] ?? $a['adresse'] ?? '';
                            $desc = $a['description'] ?? '';
                            $logo = !empty($a['logo']) ? base_url('uploads/agences/' . $a['logo']) : null;
                            $ok   = !empty($a['est_verifie']) || !empty($a['verifie']);
                        ?>
                        <article class="ag">
                            <div class="h">
                                <div class="lg" aria-hidden="true"><?php if ($logo): ?><img
                                        src="<?= esc($logo, 'attr') ?>"
                                        alt=""><?php else: ?><?= esc(mb_strtoupper(mb_substr($nom, 0, 1))) ?><?php endif; ?>
                                </div>
                                <div>
                                    <h3><?= esc($nom) ?></h3><?php if ($ville): ?><div class="loc">📍
                                        <?= esc($ville) ?>
                                    </div><?php endif; ?>
                                </div>
                            </div>
                            <?php if ($desc): ?><p class="d"><?= esc(mb_strimwidth($desc, 0, 140, '…')) ?></p><?php endif; ?>
                            <?php if ($ok): ?><span class="ver">✓ Agence vérifiée</span><?php endif; ?>
                        </article>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- FAQ -->
            <div class="sec" id="faq">
                <div class="head">
                    <div>
                        <h2>Questions fréquentes</h2>
                    </div>
                </div>
                <div class="faq"><?php foreach ($faq as [$q, $r]): ?><details>
                        <summary><?= esc($q) ?></summary>
                        <p><?= esc($r) ?></p>
                    </details><?php endforeach; ?></div>
            </div>

            <div class="cta">
                <div>
                    <h2>Une question ? Une agence à inscrire ?</h2>
                    <p>Notre équipe vous répond et vous accompagne, du premier message à la première quittance.</p>
                </div>
                <a href="<?= base_url('contact') ?>" class="btn b-lt" style="position:relative;z-index:1">Nous contacter</a>
            </div>
        </section>

        <!-- ================= À PROPOS ================= -->
        <section class="page <?= $activeTab === 'apropos' ? 'on' : '' ?>" id="page-apropos">
            <div class="ah"><span class="bt mono">Immobilier · Référence Sénégal</span>
                <h2>Ajamat Immobilier</h2>
                <p>La plateforme d'intermédiation et de gestion immobilière qui facilite l'accès au logement et à
                    l'investissement au Sénégal.</p>
            </div>
            <div class="g4">
                <?php foreach ($aboutCards as [$ic, $t, $d]): ?><div class="bn">
                    <div class="bi" aria-hidden="true"><?= $ic ?></div>
                    <h4><?= esc($t) ?></h4>
                    <p><?= esc($d) ?></p>
                </div><?php endforeach; ?>
            </div>
            <div class="cta" style="margin-bottom:0">
                <div>
                    <h2>Prêt à nous rejoindre ?</h2>
                    <p>Découvrez les avantages, le dossier à fournir et les étapes pour devenir agence partenaire.</p>
                </div>
                <a href="<?= base_url('#agences') ?>" class="btn b-lt" style="position:relative;z-index:1">Voir l'espace agences</a>
            </div>
        </section>

    </main>

    <!-- ================= FICHE DÉTAIL ================= -->
    <div class="overlay" id="ov" role="dialog" aria-modal="true" aria-labelledby="st">
        <div class="sheet">
            <div class="sm" id="sm"><button class="x" type="button" aria-label="Fermer"
                    onclick="fermerDetail()">&times;</button>
                <div class="seal">Partenaire vérifié</div>
            </div>
            <div class="sb">
                <div class="k mono" id="sk"></div>
                <h2 id="st"></h2>
                <div class="loc" id="sl"></div>
                <div class="sp">
                    <div class="amt" id="sx"></div>
                    <div class="ag2" id="sa"></div>
                    <div class="pf">
                        <a class="btn pbtn" id="btnReserver" href="<?= esc($urlReserver, 'attr') ?>">Réserver ce bien →</a>
                        <a class="btn b-ol" id="btnDetail" href="<?= esc($urlDetail, 'attr') ?>"
                            style="width:100%;margin-top:10px">Voir tous les détails et photos</a>
                        <p class="pnote">Pour réserver, créez votre compte client (ou connectez-vous) : vous accédez
                            ensuite à votre espace client pour suivre votre demande et payer.</p>
                    </div>
                </div>
                <div class="ss" id="ssx"></div>

                <!-- Localisation du bien sur Google Maps -->
                <a id="sgm" class="btn b-gh" style="margin-top:14px" target="_blank" rel="noopener" hidden>📍 Voir sur Google Maps</a>

                <p id="sd"></p>
            </div>
        </div>
    </div>

    <!-- ================= SCRIPT PRINCIPAL ================= -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
    const biens = <?= json_encode($propertiesForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const VILLES_INFO = <?= json_encode($villesInfo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const LBL = {
        chambres: 'Chambres',
        sallesbain: 'Salles de bain',
        verifie: 'Vérifié'
    };
    const RESERVER_URL = "<?= base_url('client/reserver') ?>";
    const DETAIL_URL = "<?= base_url('proprietes') ?>";
    let trigger = null;

    // Filtrage dynamique des villes selon le secteur choisi dans la barre de recherche
    (function() {
        const sec = document.getElementById('heroSecteur');
        const vil = document.getElementById('heroVille');
        if (!sec || !vil || !Array.isArray(VILLES_INFO)) return;

        function mettreAJourVilles() {
            const secteurChoisi = sec.value;
            const villeActuelle = vil.value;
            vil.options.length = 1; // garde « Partout au Sénégal »

            VILLES_INFO.forEach(v => {
                const nb = secteurChoisi
                    ? ((v.secteurs && v.secteurs[secteurChoisi]) ? v.secteurs[secteurChoisi] : 0)
                    : (v.nb || 0);
                if (nb > 0) {
                    vil.add(new Option(`${v.nom} (${nb})`, v.nom));
                }
            });

            vil.value = [...vil.options].some(o => o.value === villeActuelle) ? villeActuelle : '';
        }

        sec.addEventListener('change', mettreAJourVilles);
        mettreAJourVilles();
    })();

    (function() {
        const s = document.querySelectorAll('.slide');
        if (s.length < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        let i = 0;
        setInterval(() => {
            s[i].classList.remove('on');
            i = (i + 1) % s.length;
            s[i].classList.add('on');
        }, 5000);
    })();

    function ouvrirDetail(id) {
        const b = biens.find(x => x.id === id);
        if (!b) return;
        trigger = document.activeElement;
        const $ = i => document.getElementById(i);
        $('sm').style.backgroundImage = `url('${b.image}')`;
        $('sk').textContent = (b.secteur || '').toUpperCase();
        $('st').textContent = b.titre;
        $('sl').textContent = '📍 ' + [b.lieu, b.ville].filter(Boolean).join(', ');
        $('sx').textContent = b.prixTexte;
        $('sa').textContent = b.agence ? 'Proposé par ' + b.agence : '';
        $('sd').textContent = b.description || 'Aucune description fournie.';
        $('btnReserver').href = RESERVER_URL + '/' + b.id;
        $('btnDetail').href = DETAIL_URL + '/' + b.id;

        const lien = $('sgm');
        if (b.lat !== null && b.lng !== null) {
            lien.href = 'https://www.google.com/maps/search/?api=1&query=' + b.lat + ',' + b.lng;
            lien.textContent = b.approx ? '📍 Voir la zone sur Google Maps' : '📍 Voir sur Google Maps';
            lien.hidden = false;
        } else {
            lien.hidden = true;
        }

        const box = $('ssx');
        box.innerHTML = '';
        Object.entries(b.stats || {}).forEach(([k, v]) => {
            const d = document.createElement('div');
            d.className = 'stt';
            const n = document.createElement('div');
            n.className = 'n';
            n.textContent = v;
            const l = document.createElement('div');
            l.className = 'l';
            l.textContent = (LBL[k] || k).toUpperCase();
            d.append(n, l);
            box.appendChild(d);
        });
        $('ov').classList.add('on');
        document.body.style.overflow = 'hidden';
        document.querySelector('#ov .x').focus();
    }

    function fermerDetail() {
        document.getElementById('ov').classList.remove('on');
        document.body.style.overflow = '';
        if (trigger) trigger.focus();
    }

    document.getElementById('ov').addEventListener('click', e => {
        if (e.target.id === 'ov') fermerDetail();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') fermerDetail();
    });

    window.surChoixBien = ouvrirDetail;

    // ================= MODAL ABONNEMENT =================
    function ouvrirModalAbonnement(type) {
        const modal = document.getElementById('modalAbonnement');
        const champType = document.getElementById('typeAbonnement');
        const nomFormule = document.getElementById('nomFormule');
        if (!modal || !champType || !nomFormule) return;

        champType.value = type;
        nomFormule.textContent = type === 'annuel' ? 'Abonnement annuel - 12 mois' : 'Abonnement mensuel - 1 mois';

        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
        setTimeout(() => document.getElementById('nomAbonnement').focus(), 100);
    }

    function fermerModalAbonnement() {
        document.getElementById('modalAbonnement').classList.remove('is-open');
        document.body.classList.remove('modal-open');
    }

    function fermerModalExterieur(event) {
        if (event.target.id === 'modalAbonnement') fermerModalAbonnement();
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') fermerModalAbonnement();
    });
    </script>
</body>

</html>