<?php
/**
 * V_accueil.php
 * Vue unique (style "one-page") pour AJAMAT IMMOBILIER.
 *
 * Reçoit toujours : $properties (array), $agences (array), $activeTab (string)
 * Optionnel : $editProperty, $editAgence (pour préremplir un formulaire de modification)
 *
 * IMPORTANT SÉCURITÉ :
 * Le fait de masquer l'onglet "Admin" ci-dessous (isAdmin) est un confort
 * d'affichage, PAS une protection. La vraie protection doit être faite
 * côté serveur avec un Filter CI4 sur le groupe de routes /admin/*.
 * Voir app/Filters/AdminFilter.php fourni séparément + Config/Filters.php.
 */

$activeTab  = $activeTab ?? 'accueil';
$properties = $properties ?? [];
$agences    = $agences ?? [];

// L'onglet Admin (et son contenu) ne doivent être visibles qu'à un
// utilisateur réellement authentifié en tant qu'administrateur.
// Adapter la clé de session à ce que fait votre Auth::attemptLogin().
$isAdmin = (bool) (session()->get('role') === 'admin');

// ------------------------------------------------------------------
// Mapping des données DB -> format attendu par le JS front (filtres,
// tri, fiche détail) afin de réutiliser telles quelles les fonctions
// filtrerBiens() / filtrerAgences() déjà présentes côté client.
// ------------------------------------------------------------------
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

$propertiesForJs = array_map(function ($p) use ($typeSuffix, $placeholderImg) {
    $suffix = $typeSuffix[$p['type_offre']] ?? '';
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
        'prixTexte'   => number_format((float) $p['prix'], 0, ',', '.') . ' FCFA' . $suffix,
        'image'       => $image,
        'description' => $p['description'],
        // BUG CORRIGÉ : le nom de l'agence n'était jamais transmis au JS,
        // donc la fiche détail affichait toujours une ligne vide.
        // Adapter la clé source à votre jointure (agence_nom, agence, etc.).
        'agence'      => $p['agence_nom'] ?? $p['agence'] ?? null,
        'stats'       => [
            'chambres'   => (int) ($p['chambres'] ?? 0),
            'sallesbain' => (int) ($p['salles_bain'] ?? 0),
            'verifie'    => !empty($p['est_verifie']) ? 'Oui' : 'Non',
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

$countTotal   = count($properties);
$countImmo    = count(array_filter($properties, fn ($p) => $p['categorie'] === 'immobilier'));
$countHotel   = count(array_filter($properties, fn ($p) => $p['categorie'] === 'hotel'));
$countVoiture = count(array_filter($properties, fn ($p) => $p['categorie'] === 'voiture'));

// AMÉLIORATION : les villes de filtre étaient codées en dur (dakar, saly,
// thies, stlouis, ziguinchor). Une ville ajoutée via l'admin n'apparaissait
// donc jamais dans les filtres. On les déduit maintenant des données réelles.
$villesProprietes = array_values(array_unique(array_filter(array_map(
    fn ($p) => $p['ville'] ?? null,
    $properties
))));
sort($villesProprietes);

$villesAgences = array_values(array_unique(array_filter(array_map(
    fn ($a) => $a['ville'] ?? null,
    $agences
))));
sort($villesAgences);

$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashErrors  = session()->getFlashdata('errors'); // tableau de messages de validation
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AJAMAT IMMOBILIER</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap"
        rel="stylesheet">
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
        --line: rgba(30, 26, 18, 0.12);
        --line-soft: rgba(250, 246, 238, 0.18);
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    html {
        scroll-behavior: smooth;
    }

    body {
        background: var(--creme);
        color: var(--ink);
        font-family: 'Inter', sans-serif;
        -webkit-font-smoothing: antialiased;
        min-height: 100vh;
    }

    h1,
    h2,
    h3,
    .display {
        font-family: 'Fraunces', serif;
        font-weight: 600;
        letter-spacing: -0.01em;
    }

    .mono {
        font-family: 'IBM Plex Mono', monospace;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    a {
        color: inherit;
        text-decoration: none;
    }

    button {
        font-family: inherit;
        cursor: pointer;
    }

    ::selection {
        background: var(--laterite);
        color: var(--creme);
    }

    /* ---------- Alerts ---------- */
    .alert {
        padding: 15px 20px;
        margin-bottom: 20px;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 500;
    }

    .alert-success {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #10b981;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #ef4444;
    }

    /* ---------- Header ---------- */
    header {
        position: sticky;
        top: 0;
        z-index: 50;
        background: var(--nuit);
        color: var(--creme);
        border-bottom: 1px solid var(--line-soft);
    }

    .header-inner {
        max-width: 1180px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 24px;
        gap: 16px;
    }

    .logo {
        display: flex;
        align-items: baseline;
        gap: 10px;
    }

    .logo .mark {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: linear-gradient(155deg, var(--laterite), var(--laterite-dark));
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Fraunces', serif;
        font-weight: 700;
        font-size: 17px;
        color: var(--creme);
        flex: 0 0 auto;
    }

    .logo .word {
        font-family: 'Fraunces', serif;
        font-size: 20px;
        font-weight: 600;
        letter-spacing: 0.01em;
    }

    .logo .tag {
        font-size: 10px;
        color: var(--sable);
        opacity: .75;
        display: block;
        margin-top: 1px;
    }

    nav {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    /* CORRIGÉ : cette règle ne visait que "nav button", donc vos liens
       <a class="nav-link"> restaient sans padding/couleur sur desktop.
       On l'étend à "nav a.nav-link". */
    nav button,
    nav a.nav-link {
        background: none;
        border: none;
        color: var(--sable);
        font-size: 13.5px;
        padding: 9px 14px;
        border-radius: 999px;
        transition: background .18s ease, color .18s ease;
        font-weight: 500;
        text-decoration: none;
    }

    nav button:hover,
    nav a.nav-link:hover {
        background: rgba(250, 246, 238, 0.08);
        color: var(--creme);
    }

    nav button.active,
    nav a.nav-link.active {
        background: var(--laterite);
        color: var(--creme);
    }

    .nav-toggle {
        display: none;
        background: none;
        border: 1px solid var(--line-soft);
        color: var(--creme);
        border-radius: 8px;
        padding: 8px 10px;
    }

    main {
        max-width: 1180px;
        margin: 0 auto;
        padding: 0 24px;
    }

    section.page {
        display: none;
        animation: fade .45s ease;
    }

    section.page.active {
        display: block;
    }

    @keyframes fade {
        from {
            opacity: 0;
            transform: translateY(6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* ---------- Hero (Accueil) ---------- */
    .hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        padding: 80px 40px;
        min-height: 85vh;
        border-bottom: 1px solid var(--line);
    }

    .hero-bg-slider {
        position: absolute;
        inset: 0;
        z-index: 1;
    }

    .hero-slide {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        opacity: 0;
        transition: opacity 1.5s ease-in-out, transform 7s ease-out;
        transform: scale(1.05);
    }

    .hero-slide.active {
        opacity: 1;
        transform: scale(1);
    }

    .hero-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(15, 23, 42, 0.85) 0%, rgba(15, 23, 42, 0.65) 100%);
        z-index: 2;
    }

    .hero-content {
        position: relative;
        z-index: 3;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        align-items: center;
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
    }

    .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        color: var(--sable);
        margin-bottom: 18px;
    }

    .eyebrow::before {
        content: '';
        width: 20px;
        height: 1px;
        background: var(--laterite);
    }

    .hero h1 {
        font-size: 48px;
        line-height: 1.06;
        max-width: 11ch;
        color: var(--creme);
    }

    .hero h1 em {
        font-style: normal;
        color: var(--laterite);
    }

    .hero p.lede {
        font-size: 16.5px;
        line-height: 1.6;
        color: rgba(249, 247, 242, 0.92);
        max-width: 46ch;
        margin-top: 20px;
    }

    .hero-actions {
        display: flex;
        gap: 12px;
        margin-top: 30px;
    }

    .btn {
        padding: 13px 22px;
        border-radius: 9px;
        font-size: 14px;
        font-weight: 600;
        border: 1px solid transparent;
        transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-primary {
        background: var(--nuit);
        color: var(--creme);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(20, 33, 58, 0.25);
    }

    .btn-ghost {
        border-color: var(--line);
        color: var(--ink);
        background: var(--creme);
    }

    .btn-ghost:hover {
        background: rgba(30, 26, 18, 0.04);
    }

    .dash {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 16px;
        padding: 26px;
        color: var(--creme);
        position: relative;
        overflow: hidden;
    }

    .dash::after {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 85% 0%, rgba(184, 68, 31, 0.35), transparent 55%);
        pointer-events: none;
    }

    .dash-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
        position: relative;
    }

    .dash-head .mono {
        font-size: 10.5px;
        color: var(--sable);
        opacity: .8;
    }

    .dot-live {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #5EDD9C;
        display: inline-block;
        margin-right: 6px;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: .35;
        }
    }

    .dash-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        position: relative;
    }

    .dash-card {
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 15px;
    }

    .dash-card .num {
        font-family: 'Fraunces', serif;
        font-size: 26px;
        font-weight: 600;
    }

    .dash-card .lbl {
        font-size: 11.5px;
        color: var(--sable);
        opacity: .8;
        margin-top: 4px;
    }

    .dash-foot {
        margin-top: 14px;
        font-size: 11.5px;
        color: var(--sable);
        opacity: .7;
        position: relative;
    }

    /* ---------- Recherche rapide (Accueil) ---------- */
    .qs-form {
        display: flex;
        flex-direction: column;
        gap: 12px;
        position: relative;
        z-index: 1;
    }

    .qs-tabs {
        display: flex;
        gap: 6px;
        background: rgba(255, 255, 255, 0.12);
        padding: 4px;
        border-radius: 10px;
    }

    .qs-tabs label {
        flex: 1;
        cursor: pointer;
    }

    .qs-tabs input {
        display: none;
    }

    .qs-tabs span {
        display: block;
        text-align: center;
        padding: 9px 4px;
        font-size: 12.5px;
        border-radius: 7px;
        color: var(--sable);
        transition: .2s;
    }

    .qs-tabs input:checked+span {
        background: var(--laterite);
        color: var(--creme);
        font-weight: 600;
    }

    .qs-field {
        width: 100%;
        padding: 13px 14px;
        border: none;
        border-radius: 9px;
        font-size: 14px;
        background: rgba(255, 255, 255, 0.95);
        color: var(--ink);
    }

    .qs-btn {
        background: var(--laterite);
        justify-content: center;
        width: 100%;
    }

    .qs-btn:hover {
        background: var(--laterite-dark);
    }

    .qs-stats {
        display: flex;
        justify-content: space-between;
        margin-top: 16px;
        font-size: 10.5px;
        color: var(--sable);
        position: relative;
        z-index: 1;
    }

    .qs-stats strong {
        font-family: 'Fraunces', serif;
        font-size: 16px;
        color: var(--creme);
        margin-right: 3px;
    }

    /* ---------- Section headers ---------- */
    .sec-head {
        padding: 52px 0 26px;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 16px;
    }

    .sec-head h2 {
        font-size: 30px;
    }

    .sec-head p {
        color: rgba(30, 26, 18, 0.6);
        font-size: 14px;
        margin-top: 6px;
        max-width: 52ch;
    }

    /* ---------- Recherche & filtres (Propriétés) ---------- */
    .search-bar-container {
        display: flex;
        gap: 15px;
        background: #ffffff;
        padding: 16px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .search-input-wrapper {
        position: relative;
        flex: 2;
        min-width: 260px;
    }

    .search-input-wrapper .search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1.1rem;
    }

    .search-input-wrapper input {
        width: 100%;
        padding: 12px 14px 12px 42px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 0.95rem;
        outline: none;
        transition: border-color .2s;
    }

    .search-input-wrapper input:focus {
        border-color: #2563eb;
    }

    .filter-group {
        flex: 1;
        min-width: 180px;
    }

    .filter-group select {
        width: 100%;
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #fff;
        font-size: 0.95rem;
        color: var(--ink);
        cursor: pointer;
    }

    /* ---------- Onglets secteur (cartes visuelles) ---------- */
    .sector-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin: 30px 0 40px 0;
    }

    .sector-card {
        position: relative;
        height: 160px;
        border-radius: 12px;
        overflow: hidden;
        cursor: pointer;
        border: 3px solid transparent;
        transition: all .3s ease;
    }

    .sector-card .card-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        transition: transform .5s ease;
    }

    .sector-card:hover .card-bg {
        transform: scale(1.08);
    }

    .sector-card .card-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.2) 0%, rgba(0, 0, 0, 0.85) 100%);
    }

    .sector-card.active {
        border-color: var(--laterite);
        box-shadow: 0 8px 25px rgba(184, 68, 31, 0.3);
    }

    .sector-card .card-content {
        position: absolute;
        bottom: 15px;
        left: 15px;
        right: 15px;
        color: white;
        z-index: 2;
    }

    .sector-card .icon {
        font-size: 1.5rem;
        display: block;
        margin-bottom: 4px;
    }

    .sector-card h3 {
        margin: 0;
        font-size: 1.2rem;
        font-family: 'Fraunces', serif;
    }

    .sector-card p {
        margin: 2px 0 0;
        font-size: 0.82rem;
        opacity: .85;
    }

    /* ---------- Grille de biens ---------- */
    .grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 22px;
        padding-bottom: 64px;
    }

    .card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        overflow: hidden;
        transition: transform .18s ease, box-shadow .18s ease;
        cursor: pointer;
    }

    .card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px rgba(20, 33, 58, 0.12);
    }

    .card-media {
        height: 150px;
        position: relative;
        background-size: cover;
        background-position: center;
    }

    .card-badge {
        position: absolute;
        top: 10px;
        left: 10px;
        background: rgba(20, 33, 58, 0.85);
        color: var(--creme);
        font-size: 10px;
        padding: 4px 9px;
        border-radius: 999px;
    }

    .card-price {
        position: absolute;
        bottom: 10px;
        right: 10px;
        background: var(--creme);
        color: var(--ink);
        font-size: 12.5px;
        font-weight: 700;
        padding: 5px 10px;
        border-radius: 8px;
    }

    .card-body {
        padding: 16px 18px 18px;
    }

    .card-body h3 {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .card-loc {
        font-size: 12.5px;
        color: rgba(30, 26, 18, 0.55);
        display: flex;
        align-items: center;
        gap: 5px;
    }

    /* ---------- Fiche détail (overlay) ---------- */
    .overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(20, 17, 10, 0.55);
        z-index: 100;
        align-items: flex-start;
        justify-content: center;
        padding: 40px 20px;
        overflow-y: auto;
        backdrop-filter: blur(2px);
    }

    .overlay.active {
        display: flex;
    }

    .sheet {
        background: var(--creme);
        width: 100%;
        max-width: 760px;
        border-radius: 18px;
        overflow: hidden;
        animation: rise .3s ease;
    }

    @keyframes rise {
        from {
            opacity: 0;
            transform: translateY(16px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .sheet-media {
        height: 230px;
        position: relative;
        background-size: cover;
        background-position: center;
    }

    .sheet-close {
        position: absolute;
        top: 14px;
        right: 14px;
        background: rgba(20, 17, 10, 0.4);
        color: #fff;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        font-size: 16px;
    }

    .seal {
        position: absolute;
        top: 14px;
        left: 14px;
        background: var(--creme);
        color: var(--nuit);
        font-size: 10px;
        padding: 6px 10px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        gap: 6px;
        border: 1px solid rgba(20, 33, 58, 0.15);
    }

    .seal::before {
        content: '✓';
        color: var(--lagon);
        font-weight: 700;
    }

    .sheet-body {
        padding: 28px 30px 30px;
    }

    .sheet-body .kicker {
        font-size: 11px;
        color: var(--laterite-dark);
        margin-bottom: 8px;
    }

    .sheet-body h2 {
        font-size: 26px;
        margin-bottom: 6px;
    }

    .sheet-body .loc {
        color: rgba(30, 26, 18, 0.6);
        font-size: 13.5px;
        margin-bottom: 20px;
    }

    .sheet-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        margin-bottom: 24px;
    }

    .sheet-stats div {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 12px;
        text-align: center;
    }

    .sheet-stats .n {
        font-family: 'Fraunces', serif;
        font-size: 19px;
        font-weight: 600;
    }

    .sheet-stats .l {
        font-size: 10.5px;
        color: rgba(30, 26, 18, 0.55);
        margin-top: 2px;
    }

    .sheet-price {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--nuit);
        color: var(--creme);
        border-radius: 12px;
        padding: 18px 22px;
        margin-bottom: 10px;
        gap: 14px;
        flex-wrap: wrap;
    }

    .sheet-price .amt {
        font-family: 'Fraunces', serif;
        font-size: 24px;
    }

    .sheet-price .agence {
        font-size: 12px;
        color: var(--sable);
        opacity: .85;
        margin-top: 2px;
    }

    /* ---------- Agences (page publique) ---------- */
    .agences-filter-card {
        background: #fff;
        padding: 20px;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        margin-bottom: 35px;
        border: 1px solid #e2e8f0;
    }

    .filter-row {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    .search-input-box {
        position: relative;
        flex: 2;
        min-width: 260px;
    }

    .search-input-box .search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1rem;
    }

    .search-input-box input {
        width: 100%;
        padding: 12px 14px 12px 42px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.95rem;
        outline: none;
    }

    .search-input-box input:focus {
        border-color: #2563eb;
    }

    .filter-row select {
        padding: 12px 16px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        font-size: 0.95rem;
        cursor: pointer;
        flex: 1;
        min-width: 180px;
    }

    .agence-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
        gap: 24px;
        padding-bottom: 64px;
    }

    .agence-card {
        background: #fff;
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid var(--line);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
        transition: transform .3s ease, box-shadow .3s ease;
    }

    .agence-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 35px rgba(0, 0, 0, 0.1);
    }

    .agence-header {
        position: relative;
        height: 100px;
        background: linear-gradient(135deg, var(--nuit), var(--nuit-2));
    }

    .badge-verified {
        position: absolute;
        top: 12px;
        left: 12px;
        background: #10b981;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 20px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .agence-body {
        padding: 20px;
    }

    .agence-profile {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-top: -45px;
        margin-bottom: 15px;
    }

    .agence-logo {
        width: 65px;
        height: 65px;
        border-radius: 12px;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }

    .agence-title-group {
        margin-top: 25px;
    }

    .agence-name {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--nuit);
        margin: 0;
    }

    .agence-desc {
        font-size: 0.9rem;
        color: #475569;
        line-height: 1.45;
        margin-bottom: 18px;
    }

    .agence-info-list {
        background: #f8fafc;
        padding: 14px;
        border-radius: 10px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        font-size: 0.85rem;
        color: #334155;
        margin-bottom: 16px;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-icon {
        font-size: 1rem;
        width: 20px;
        text-align: center;
    }

    .agence-actions {
        display: flex;
        gap: 8px;
    }

    .agence-actions .btn {
        flex: 1;
        padding: 10px 6px;
        font-size: 0.85rem;
        font-weight: 600;
        text-align: center;
    }

    .btn-whatsapp {
        background-color: #25d366;
        color: #fff;
        border: none;
    }

    .btn-whatsapp:hover {
        background-color: #1eb954;
    }

    .agence-empty {
        text-align: center;
        padding: 65px 20px;
        background: #fff;
        border: 1px dashed #D9E1E6;
        border-radius: 18px;
    }

    .agence-empty-icon {
        font-size: 45px;
        margin-bottom: 13px;
    }

    .agence-empty h3 {
        color: var(--nuit);
        margin-bottom: 7px;
    }

    .agence-empty p {
        color: #84919C;
        font-size: 13px;
        margin-bottom: 20px;
    }

    /* ---------- Contact ---------- */
    .contact-wrap {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 48px;
        padding-bottom: 70px;
    }

    form.contact {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .field label {
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 6px;
        display: block;
        color: rgba(30, 26, 18, 0.7);
    }

    .field input,
    .field textarea,
    .field select {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid var(--line);
        border-radius: 9px;
        font-family: 'Inter', sans-serif;
        font-size: 14px;
        background: #fff;
    }

    .field textarea {
        resize: vertical;
        min-height: 110px;
    }

    .contact-info {
        background: var(--nuit);
        color: var(--creme);
        border-radius: 16px;
        padding: 30px;
    }

    .contact-info h3 {
        font-size: 19px;
        margin-bottom: 10px;
    }

    .contact-info p {
        font-size: 13.5px;
        color: var(--sable);
        opacity: .85;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .contact-row {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        margin-bottom: 16px;
        font-size: 13.5px;
    }

    .contact-row .ic {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: rgba(250, 246, 238, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }

    /* ---------- À propos ---------- */
    #page-apropos {
        padding: 50px 6%;
    }

    .about-hero {
        text-align: center;
        padding: 3rem 1rem 2rem;
        max-width: 800px;
        margin: 0 auto;
    }

    .about-hero h2 span {
        color: var(--laterite);
    }

    .badge-tag {
        display: inline-block;
        background: #e8f5e9;
        color: #2e7d32;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .about-stats {
        display: flex;
        justify-content: center;
        gap: 2rem;
        margin: 1.5rem 0 3rem;
        flex-wrap: wrap;
    }

    .stat-item {
        text-align: center;
        background: #f8f9fa;
        padding: 1.2rem 2rem;
        border-radius: 12px;
        min-width: 160px;
    }

    .stat-number {
        display: block;
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--ink);
    }

    .stat-label {
        font-size: 0.85rem;
        color: #666;
    }

    .about-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3rem;
    }

    .about-card {
        background: #fff;
        border: 1px solid #eef2f5;
        border-radius: 12px;
        padding: 2rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }

    .card-icon,
    .feature-icon {
        font-size: 2rem;
        margin-bottom: 0.8rem;
    }

    .about-utility-section h3 {
        text-align: center;
        margin-bottom: 1.5rem;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 1.2rem;
    }

    .feature-box {
        background: #fdfdfd;
        border: 1px solid #eaedf0;
        padding: 1.5rem;
        border-radius: 10px;
        transition: transform .2s ease;
    }

    .feature-box:hover {
        transform: translateY(-4px);
    }

    /* ---------- Admin ---------- */
    .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 30px;
        margin-bottom: 30px;
        flex-wrap: wrap;
    }

    .admin-eyebrow {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 2px;
        opacity: .5;
        margin-bottom: 10px;
    }

    .admin-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
        margin-bottom: 35px;
    }

    .admin-stat-card {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 22px;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 18px;
        transition: .3s ease;
    }

    .admin-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, .07);
    }

    .admin-stat-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 13px;
        background: #f2f2ef;
        font-size: 21px;
    }

    .admin-stat-card span {
        display: block;
        font-size: 11px;
        color: #888;
        margin-bottom: 4px;
    }

    .admin-stat-card strong {
        font-size: 22px;
    }

    .admin-form-container {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9999;
        padding: 30px;
        box-sizing: border-box;
        background: rgba(8, 40, 63, 0.72);
        backdrop-filter: blur(7px);
        overflow-y: auto;
        align-items: center;
        justify-content: center;
    }

    .admin-form-container.active {
        display: flex;
    }

    .admin-form-container .admin-form-header,
    .admin-form-container .admin-form {
        width: 100%;
        max-width: 700px;
        box-sizing: border-box;
        background: #fff;
        animation: modalUp .3s ease;
    }

    .admin-form-container .admin-form-header {
        padding: 25px 30px 20px;
        border-radius: 22px 22px 0 0;
        border-bottom: 1px solid #E7EDF2;
        position: relative;
    }

    .admin-form-container .admin-form {
        padding: 25px 30px 30px;
        border-radius: 0 0 22px 22px;
        margin: 0;
    }

    .admin-form-container .admin-form-header h3 {
        color: var(--nuit);
        font-size: 25px;
        margin: 7px 0;
    }

    .admin-form-container .admin-form-header p {
        color: #71808D;
        margin: 0;
        font-size: 13px;
    }

    .admin-close {
        position: absolute;
        right: 22px;
        top: 22px;
        width: 42px;
        height: 42px;
        border: none;
        border-radius: 50%;
        background: #FFF0F0;
        color: #D94A4A;
        font-size: 25px;
        line-height: 1;
        cursor: pointer;
        transition: .25s;
    }

    .admin-close:hover {
        background: #D94A4A;
        color: #fff;
        transform: rotate(90deg);
    }

    @keyframes modalUp {
        from {
            opacity: 0;
            transform: translateY(25px) scale(.98);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .field-full {
        grid-column: 1/-1;
    }

    .admin-form .field label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .admin-form input,
    .admin-form select,
    .admin-form textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 13px 15px;
        border: 1px solid #ddd;
        border-radius: 10px;
        font-family: inherit;
        background: #fafafa;
        outline: none;
        transition: .2s;
    }

    .admin-form input:focus,
    .admin-form select:focus,
    .admin-form textarea:focus {
        border-color: var(--nuit);
        background: #fff;
    }

    .admin-form textarea {
        resize: vertical;
    }

    .admin-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 25px;
        padding-top: 25px;
        border-top: 1px solid #eee;
    }

    .admin-list-container {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 24px;
        overflow: hidden;
        margin-bottom: 30px;
    }

    .admin-list-header {
        padding: 30px;
        border-bottom: 1px solid #eee;
    }

    .admin-list-header h3 {
        margin: 0;
        font-size: 22px;
    }

    .admin-table-wrapper {
        overflow-x: auto;
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 900px;
    }

    .admin-table th {
        text-align: left;
        padding: 15px 20px;
        background: #fafafa;
        color: #777;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .admin-table td {
        padding: 16px 20px;
        border-top: 1px solid #eee;
        font-size: 13px;
        vertical-align: middle;
    }

    .admin-table tbody tr {
        transition: .2s;
    }

    .admin-table tbody tr:hover {
        background: #fafafa;
    }

    .property-admin-info {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 230px;
    }

    .property-admin-image {
        width: 55px;
        height: 55px;
        border-radius: 10px;
        overflow: hidden;
        background: #f1f1ee;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .property-admin-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .property-admin-info strong {
        display: block;
        font-size: 13px;
        margin-bottom: 4px;
    }

    .property-admin-info small {
        color: #999;
        font-size: 10px;
    }

    footer {
        border-top: 1px solid var(--line);
        padding: 26px 0;
        margin-top: 20px;
    }

    footer .inner {
        max-width: 1180px;
        margin: 0 auto;
        padding: 0 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    footer .mono {
        font-size: 10.5px;
        color: rgba(30, 26, 18, 0.45);
    }

    /* ---------- Responsive ---------- */
    @media (max-width:900px) {
        .header-inner {
            flex-wrap: wrap;
        }

        .nav-toggle {
            display: block;
        }

        .hero-content {
            grid-template-columns: 1fr;
        }

        .hero h1 {
            font-size: 34px;
            max-width: none;
        }

        .grid,
        .agence-grid {
            grid-template-columns: 1fr 1fr;
        }

        .contact-wrap {
            grid-template-columns: 1fr;
        }

        .about-grid,
        .features-grid {
            grid-template-columns: 1fr;
        }

        .sheet-stats {
            grid-template-columns: repeat(2, 1fr);
        }

        .admin-stats {
            grid-template-columns: 1fr 1fr;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width:600px) {

        .grid,
        .agence-grid {
            grid-template-columns: 1fr;
        }

        .dash-grid {
            grid-template-columns: 1fr 1fr;
        }

        .hero h1 {
            font-size: 28px;
        }

        .admin-stats {
            grid-template-columns: 1fr;
        }

        .admin-form-container {
            padding: 10px;
            align-items: flex-start;
        }

        .admin-form-container .admin-form-header {
            padding: 18px 20px;
        }

        .admin-form-container .admin-form {
            padding: 18px;
            max-height: 70vh;
            overflow-y: auto;
        }
    }

    @media (prefers-reduced-motion:reduce) {
        * {
            animation: none !important;
            transition: none !important;
        }
    }
    </style>
    <style>
    /* --------------------------------------------------
       SECTION À PROPOS - STYLES SPÉCIFIQUES
    -------------------------------------------------- */
    #page-apropos {
        padding-bottom: 50px;
    }

    /* Hero Unit */
    .about-hero {
        background: linear-gradient(135deg, var(--nuit), var(--nuit-2));
        color: var(--creme);
        padding: 48px 32px;
        border-radius: 20px;
        text-align: center;
        margin-bottom: 32px;
        box-shadow: 0 10px 30px rgba(20, 33, 58, 0.12);
        position: relative;
        overflow: hidden;
    }

    .about-hero::after {
        content: '';
        position: absolute;
        bottom: -30px;
        right: -30px;
        width: 150px;
        height: 150px;
        background: var(--laterite);
        opacity: 0.15;
        border-radius: 50%;
        pointer-events: none;
    }

    .about-hero .badge-tag {
        display: inline-block;
        background: rgba(236, 223, 196, 0.15);
        color: var(--sable);
        font-family: 'IBM Plex Mono', monospace;
        font-size: 0.75rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 6px 16px;
        border-radius: 999px;
        border: 1px solid rgba(236, 223, 196, 0.25);
        margin-bottom: 16px;
    }

    .about-hero h2 {
        font-family: 'Fraunces', serif;
        font-size: 2.25rem;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 16px;
    }

    .about-hero h2 span {
        color: var(--sable);
    }

    .about-hero p {
        max-width: 680px;
        margin: 0 auto;
        font-size: 1.05rem;
        line-height: 1.6;
        color: var(--sable);
        opacity: 0.9;
    }

    /* Grille Mission & Vision */
    .about-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 24px;
        margin-bottom: 40px;
    }

    .about-card {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 28px;
        /* CORRIGÉ : le ";" manquant à la fin de box-shadow cassait la ligne transition suivante */
        box-shadow: 0 4px 15px rgba(20, 33, 58, 0.03);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .about-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(20, 33, 58, 0.08);
    }

    .about-card .card-icon {
        width: 52px;
        height: 52px;
        background: var(--creme);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 20px;
        border: 1px solid var(--line);
    }

    .about-card h3 {
        font-size: 1.35rem;
        color: var(--nuit);
        margin-bottom: 12px;
    }

    .about-card p {
        font-size: 0.95rem;
        color: #475569;
        line-height: 1.6;
        margin: 0;
    }

    /* Section Pourquoi choisir */
    .about-utility-section {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 20px;
        padding: 36px 28px;
        box-shadow: 0 4px 15px rgba(20, 33, 58, 0.03);
    }

    .about-utility-section h3 {
        font-size: 1.5rem;
        color: var(--nuit);
        text-align: center;
        margin-bottom: 32px;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 24px;
    }

    .feature-box {
        background: var(--creme);
        border-radius: 14px;
        padding: 24px;
        border: 1px solid rgba(30, 26, 18, 0.06);
        transition: transform 0.2s ease, border-color 0.2s ease;
    }

    .feature-box:hover {
        transform: translateY(-2px);
        border-color: var(--laterite);
    }

    .feature-box .feature-icon {
        width: 44px;
        height: 44px;
        background: #ffffff;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-bottom: 16px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }

    .feature-box h4 {
        font-family: 'Inter', sans-serif;
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--nuit);
        margin-bottom: 8px;
    }

    .feature-box p {
        font-size: 0.88rem;
        color: #475569;
        line-height: 1.5;
        margin: 0;
    }
    </style>
</head>

<body>

    <?php if ($flashSuccess || $flashError || !empty($flashErrors)): ?>
    <div style="max-width:1180px;margin:14px auto 0;padding:0 24px;">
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
    <?php endif; ?>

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
                <a href="<?= base_url('accueil') ?>"
                    class="nav-link <?= $activeTab === 'accueil' ? 'active' : '' ?>">Accueil</a>
                <a href="<?= base_url('proprietes') ?>"
                    class="nav-link <?= $activeTab === 'proprietes' ? 'active' : '' ?>">Propriétés</a>
                <a href="<?= base_url('contact') ?>"
                    class="nav-link <?= $activeTab === 'contact' ? 'active' : '' ?>">Contact</a>
                <a href="<?= base_url('propos') ?>" class="nav-link <?= $activeTab === 'propos' ? 'active' : '' ?>">À
                    propos</a>
            </nav>
        </div>
    </header>

    <main>


        <!-- CONTACT -->
        <section class="page <?= $activeTab === 'contact' ? 'active' : '' ?>" id="page-contact">
            <div class="sec-head">
                <div>
                    <h2>Contactez-nous</h2>
                    <p>Une question ou un projet immobilier ? Nos équipes sont à votre écoute.</p>
                </div>
            </div>

            <div class="contact-wrap">
                <form class="contact" method="post" action="<?= base_url('contact/envoyer') ?>">
                    <?= csrf_field() ?>
                    <div class="field"><label for="c-nom">Nom complet</label><input type="text" name="nom_complet"
                            id="c-nom" required placeholder="Ex: Mamadou Ndiaye"></div>
                    <div class="field"><label for="c-email">Adresse e-mail</label><input type="email" name="email"
                            id="c-email" required placeholder="nom@exemple.com"></div>
                    <div class="field">
                        <label for="c-sujet">Sujet</label>
                        <select name="objet" id="c-sujet">
                            <option value="information">Demande d'information</option>
                            <option value="partenariat">Devenir agence partenaire</option>
                            <option value="support">Support technique</option>
                        </select>
                    </div>
                    <div class="field"><label for="c-telephone">Téléphone</label><input type="text" name="telephone"
                            id="c-telephone" placeholder="+221 7X XXX XX XX"></div>
                    <div class="field"><label for="c-message">Message</label><textarea name="message" id="c-message"
                            required placeholder="Votre message..."></textarea></div>
                    <button type="submit" class="btn btn-primary">Envoyer le message</button>
                </form>

                <div class="contact-info">
                    <h3>AJAMAT IMMOBILIER</h3>
                    <p>Le carrefour de l'immobilier connecté au Sénégal.</p>
                    <div class="contact-row">
                        <div class="ic">📍</div>
                        <div>Avenue Léopold Sédar Senghor, Dakar, Sénégal</div>
                    </div>
                    <div class="contact-row">
                        <div class="ic">📞</div>
                        <div>+221 33 800 00 00 / +221 77 000 00 00</div>
                    </div>
                    <div class="contact-row">
                        <div class="ic">✉️</div>
                        <div>contact@ajamat-immobilier.sn</div>
                    </div>
                </div>
            </div>
        </section>



    </main>

    <!-- FICHE DÉTAIL -->
    <div class="overlay" id="detail-overlay">
        <div class="sheet">
            <div class="sheet-media" id="sheet-media">
                <button class="sheet-close" onclick="fermerDetail()">&times;</button>
                <div class="seal">Partenaire Vérifié</div>
            </div>
            <div class="sheet-body">
                <div class="kicker mono" id="sheet-secteur">IMMOBILIER</div>
                <h2 id="sheet-titre">Titre du bien</h2>
                <div class="loc" id="sheet-loc">📍 Emplacement</div>
                <div class="sheet-price">
                    <div>
                        <div class="amt" id="sheet-prix">0 FCFA</div>
                        <div class="agence" id="sheet-agence"></div>
                    </div>
                    <button class="btn btn-primary" onclick="goPage('contact')">Réserver / contacter l'agence</button>
                </div>
                <div class="sheet-stats" id="sheet-stats"></div>
                <p id="sheet-desc" style="font-size:14px; line-height:1.6; color:#555; margin-top:14px;"></p>
            </div>
        </div>
    </div>

    <footer>
        <div class="inner">
            <div class="mono">&copy; 2026 AJAMAT IMMOBILIER — Tous droits réservés.</div>
            <div class="mono">Plateforme Immobilière & Hôtelière du Sénégal</div>
        </div>
    </footer>

    <script>
    // Données injectées depuis la base (PHP -> JS), utilisées pour la fiche détail.
    // Le rendu des grilles (biens + agences) est fait en PHP dans la vue ;
    // le JS ne fait que filtrer/trier/masquer le DOM déjà rendu.
    let biens = <?= json_encode($propertiesForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function previewImage(event, targetId) {
        const file = event.target.files[0];
        if (file) {
            const preview = document.getElementById(targetId);
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        }
    }

    let secteurActif = "immobilier";

    // CORRIGÉ : la fonction ne retrouvait le lien actif que parmi les
    // <button data-page="...">. Vos liens sont des <a class="nav-link">,
    // ils sont désormais aussi désactivés/réactivés correctement.
    function goPage(pageId) {
        const target = document.getElementById('page-' + pageId);
        if (!target) return; // ex: 'admin' demandé mais section absente pour un non-admin

        document.querySelectorAll('section.page').forEach(sec => sec.classList.remove('active'));
        document.querySelectorAll('nav button, nav a.nav-link').forEach(btn => btn.classList.remove('active'));

        target.classList.add('active');
        const btn = document.querySelector(`nav button[data-page="${pageId}"], nav a.nav-link[href$="${pageId}"]`);
        if (btn) btn.classList.add('active');

        if (pageId === 'proprietes') filtrerBiens();
        else if (pageId === 'agences') filtrerAgences();

        document.getElementById('nav').classList.remove('open');
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }

    function initHeroSlider() {
        const slides = document.querySelectorAll('.hero-slide');
        if (!slides.length) return;
        let current = 0;
        setInterval(() => {
            slides[current].classList.remove('active');
            current = (current + 1) % slides.length;
            slides[current].classList.add('active');
        }, 5000);
    }

    function changerSecteur(secteur, elem) {
        secteurActif = secteur;
        document.querySelectorAll('#sector-tabs .sector-card').forEach(card => card.classList.remove('active'));
        if (elem) elem.classList.add('active');
        filtrerBiens();
    }

    function filtrerBiens() {
        const searchVal = document.getElementById('search-input')?.value.toLowerCase() || "";
        const villeVal = document.getElementById('filter-ville')?.value || "tous";
        const triVal = document.getElementById('filter-tri')?.value || "defaut";

        const container = document.getElementById('properties-grid');
        if (!container) return;

        const cards = Array.from(container.querySelectorAll('.card'));
        let visibles = [];

        cards.forEach(card => {
            const matchSecteur = card.dataset.secteur === secteurActif;
            const matchVille = villeVal === 'tous' || card.dataset.ville === villeVal;
            const matchQuery = card.dataset.titre.includes(searchVal) || card.dataset.lieu.includes(searchVal);

            card.style.display = (matchSecteur && matchVille && matchQuery) ? '' : 'none';
            if (matchSecteur && matchVille && matchQuery) visibles.push(card);
        });

        if (triVal === 'asc') visibles.sort((a, b) => parseFloat(a.dataset.prix) - parseFloat(b.dataset.prix));
        if (triVal === 'desc') visibles.sort((a, b) => parseFloat(b.dataset.prix) - parseFloat(a.dataset.prix));
        visibles.forEach(card => container.appendChild(card));

        let emptyMsg = container.querySelector('.empty-msg');
        if (visibles.length === 0) {
            if (!emptyMsg) {
                emptyMsg = document.createElement('div');
                emptyMsg.className = 'empty-msg';
                emptyMsg.style.cssText = 'grid-column:1/-1;text-align:center;padding:40px;color:#888;';
                emptyMsg.textContent = 'Aucun bien correspondant à vos critères.';
                container.appendChild(emptyMsg);
            }
        } else if (emptyMsg) {
            emptyMsg.remove();
        }
    }

    function ouvrirDetail(id) {
        const bien = biens.find(b => b.id === id);
        if (!bien) return;

        document.getElementById('sheet-media').style.backgroundImage = `url('${bien.image}')`;
        document.getElementById('sheet-secteur').innerText = bien.secteur.toUpperCase();
        document.getElementById('sheet-titre').innerText = bien.titre;
        document.getElementById('sheet-loc').innerText = '📍 ' + bien.lieu;
        document.getElementById('sheet-prix').innerText = bien.prixTexte;
        // BUG CORRIGÉ : le nom de l'agence est maintenant réellement affiché.
        document.getElementById('sheet-agence').innerText = bien.agence ? ('Proposé par ' + bien.agence) : '';
        document.getElementById('sheet-desc').innerText = bien.description || "Aucune description fournie.";

        const statsContainer = document.getElementById('sheet-stats');
        statsContainer.innerHTML = Object.entries(bien.stats || {}).map(([k, v]) => `
        <div><div class="n">${v}</div><div class="l">${k.toUpperCase()}</div></div>
    `).join('');

        document.getElementById('detail-overlay').classList.add('active');
    }

    function fermerDetail() {
        document.getElementById('detail-overlay').classList.remove('active');
    }
    document.getElementById('detail-overlay').addEventListener('click', e => {
        if (e.target.id === 'detail-overlay') fermerDetail();
    });

    function filtrerAgences() {
        const searchVal = document.getElementById('search-agence')?.value.toLowerCase() || "";
        const villeVal = document.getElementById('filter-agence-ville')?.value || "tous";

        const container = document.querySelector('#page-agences .agence-grid');
        if (!container) return;

        const cards = container.querySelectorAll('.agence-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const matchNom = (card.dataset.nom || "").includes(searchVal);
            const matchVille = villeVal === 'tous' || card.dataset.ville === villeVal;
            const show = matchNom && matchVille;
            card.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        let emptyMsg = container.querySelector('.empty-msg-agence');
        if (visibleCount === 0) {
            if (!emptyMsg) {
                emptyMsg = document.createElement('div');
                emptyMsg.className = 'empty-msg-agence';
                emptyMsg.style.cssText = 'grid-column:1/-1;text-align:center;padding:40px;color:#888;';
                emptyMsg.textContent = 'Aucune agence trouvée.';
                container.appendChild(emptyMsg);
            }
        } else if (emptyMsg) {
            emptyMsg.remove();
        }
    }

    function toggleModal(id, show) {
        const modal = document.getElementById(id);
        if (!modal) return;
        if (show) {
            modal.classList.add('active');
        } else {
            modal.classList.remove('active');
            const form = modal.querySelector('form');
            if (form) form.reset();
            const preview = modal.querySelector('img[id$="-preview"]');
            if (preview) preview.style.display = 'none';
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        initHeroSlider();
        goPage('<?= esc($activeTab, 'js') ?>');
    });
    </script>
</body>

</html>