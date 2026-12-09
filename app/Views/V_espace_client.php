<?php
/**
 * V_espace_client.php — Espace Client AJAMAT IMMOBILIER
 * Reçoit : $client, $reservations, $annonces (déjà passées par GeoSenegal::completer),
 *          $notifications, $signalements
 *
 * Arrivée depuis le bouton « Réserver » de l'accueil : client/espace?bien=ID
 * -> la fenêtre « Nouvelle demande » s'ouvre directement sur ce bien.
 */
$client        = $client ?? [];
$reservations  = $reservations ?? [];
$annonces      = $annonces ?? [];
$notifications = $notifications ?? [];
$signalements  = $signalements ?? [];

$gmapsKey = env('GOOGLE_MAPS_API_KEY', '');

$nomComplet = trim(($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? '')) ?: ($client['nom'] ?? 'Client');
$initiale   = mb_strtoupper(mb_substr($nomComplet, 0, 1)) ?: 'C';

$placeholderImg = [
    'immobilier' => base_url('assets/img/placeholder/immobilier.jpg'),
    'hotel'      => base_url('assets/img/placeholder/hotel.jpg'),
    'voiture'    => base_url('assets/img/placeholder/voiture.jpg'),
];
$secteurLabels = ['immobilier' => 'Immobilier', 'hotel' => 'Hôtel', 'voiture' => 'Voiture'];

/** Suffixe de prix selon l'enum type_offre (vente | location | nuit) et la catégorie. */
$suffixePrix = function (array $a): string {
    $type = $a['type_offre'] ?? '';
    if ($type === 'vente') {
        return '';
    }
    return ($type === 'nuit' || ($a['categorie'] ?? '') === 'hotel') ? ' / nuit' : ' / mois';
};

// Statuts réels de la table reservations : en_attente | acceptee | refusee
$statutBadges = [
    'en_attente' => ['En attente', 'st-wait'],
    'acceptee'   => ['Acceptée', 'st-ok'],
    'refusee'    => ['Refusée', 'st-ko'],
];
$statutsBien = [
    'disponible' => ['Disponible', 'st-ok'],
    'reserve'    => ['Réservé', 'st-wait'],
    'occupe'     => ['Occupé', 'st-ko'],
];

// Données de la carte Google Maps
$biensCarte = array_map(function ($a) use ($suffixePrix, $placeholderImg) {
    $cat = $a['categorie'] ?? 'immobilier';
    return [
        'id'        => (int) ($a['id'] ?? 0),
        'titre'     => $a['titre'] ?? 'Annonce',
        'secteur'   => $cat,
        'ville'     => $a['ville'] ?? '',
        'lieu'      => $a['adresse'] ?? '',
        'lat'       => (isset($a['latitude'])  && $a['latitude']  !== '') ? (float) $a['latitude']  : null,
        'lng'       => (isset($a['longitude']) && $a['longitude'] !== '') ? (float) $a['longitude'] : null,
        'approx'    => !empty($a['position_approx']),
        'prixTexte' => number_format((float) ($a['prix'] ?? 0), 0, ',', '.') . ' FCFA' . $suffixePrix($a),
        'image'     => !empty($a['image'])
            ? base_url('uploads/properties/' . $a['image'])
            : ($placeholderImg[$cat] ?? $placeholderImg['immobilier']),
    ];
}, $annonces);

$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashErrors  = session()->getFlashdata('errors');

$nbReservations  = count($reservations);
$nbAnnonces      = count($annonces);
$nbSignalements  = count($signalements);
$nbNonLues       = count(array_filter($notifications, fn ($n) => empty($n['lu']) && empty($n['is_read'])));

$db = \Config\Database::connect();

$properties = $db->table('offres')
    ->where('deleted_at', null)
    ->where('archive', 0)
    ->orderBy('created_at', 'DESC')
    ->get()
    ->getResultArray();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Espace Client — AJAMAT IMMOBILIER</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<style>
:root{--ink:#1E1A12;--nuit:#14213A;--nuit2:#1E3358;--lat:#B8441F;--latd:#8F3417;--lagon:#0C6B62;--sable:#ECDFC4;--creme:#FAF6EE;--band:#F3EBD8;--line:rgba(30,26,18,.12);--soft:rgba(250,246,238,.18)}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;scroll-padding-top:76px}
body{background:var(--creme);color:var(--ink);font-family:Inter,sans-serif;-webkit-font-smoothing:antialiased}
h1,h2,h3,h4,.display{font-family:Fraunces,serif;font-weight:600;letter-spacing:-.01em}
.mono{font-family:'IBM Plex Mono',monospace;letter-spacing:.06em;text-transform:uppercase}
a{color:inherit;text-decoration:none}
button,input,select,textarea{font-family:inherit}
button{cursor:pointer}
:focus-visible{outline:3px solid var(--lat);outline-offset:2px}
[hidden]{display:none!important}

.alert{padding:14px 18px;margin-bottom:14px;border-radius:10px;font-size:14.5px;font-weight:500}
.ok{background:#d1fae5;color:#065f46;border:1px solid #10b981}
.ko{background:#fee2e2;color:#991b1b;border:1px solid #ef4444}

header{position:sticky;top:0;z-index:50;background:var(--nuit);color:var(--creme);border-bottom:1px solid var(--soft)}
.hin{max-width:1180px;margin:auto;display:flex;align-items:center;justify-content:space-between;padding:14px 24px;gap:16px}
.logo{display:flex;align-items:center;gap:10px}
.logo .mark{width:34px;height:34px;border-radius:8px;background:linear-gradient(155deg,var(--lat),var(--latd));display:grid;place-items:center;font:700 17px Fraunces,serif}
.logo .w{font:600 20px Fraunces,serif}
.logo .t{font-size:10px;color:var(--sable);opacity:.75;display:block}
nav{display:flex;align-items:center;gap:6px}
nav a{color:var(--sable);font-size:13.5px;font-weight:500;padding:9px 14px;border-radius:999px;transition:.18s}
nav a:hover{background:rgba(250,246,238,.08);color:var(--creme)}
nav a.on{background:var(--lat);color:var(--creme)}
nav a.logout{border:1px solid rgba(250,246,238,.35);color:var(--creme)}
nav a.logout:hover{background:var(--lat);border-color:var(--lat)}
.burger{display:none;background:none;border:1px solid var(--soft);color:var(--creme);border-radius:8px;padding:8px 10px}

main{max-width:1180px;margin:auto;padding:28px 24px 60px}

.banner{background:linear-gradient(135deg,var(--nuit),var(--nuit2));color:var(--creme);border-radius:20px;padding:32px 36px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;position:relative;overflow:hidden}
.banner:after{content:'';position:absolute;right:-45px;top:-45px;width:200px;height:200px;background:var(--lat);opacity:.18;border-radius:50%}
.banner>*{position:relative;z-index:1}
.user-head{display:flex;align-items:center;gap:18px}
.avatar{width:62px;height:62px;border-radius:16px;background:linear-gradient(155deg,var(--lat),var(--latd));color:var(--creme);display:grid;place-items:center;font:700 24px Fraunces,serif;flex:0 0 auto;box-shadow:0 8px 20px rgba(0,0,0,.22)}
.eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:11px;color:var(--sable);margin-bottom:6px}
.eyebrow:before{content:'';width:18px;height:1px;background:var(--lat)}
.banner h1{font-size:32px;line-height:1.15}
.banner .meta{margin-top:6px;font-size:13.5px;color:var(--sable);display:flex;flex-wrap:wrap;gap:14px}

.btn{padding:11px 18px;border-radius:9px;font-size:13.5px;font-weight:600;border:1px solid transparent;transition:.15s;display:inline-flex;align-items:center;justify-content:center;gap:8px}
.btn:hover{transform:translateY(-2px)}
.btn[disabled]{opacity:.5;cursor:not-allowed;transform:none}
.b-acc{background:var(--lat);color:var(--creme)}.b-acc:hover{background:var(--latd)}
.b-lt{background:var(--creme);color:var(--nuit)}
.b-ol{border-color:rgba(250,246,238,.45);color:var(--creme)}
.b-gh{border-color:var(--line);background:#fff;color:var(--nuit)}
.b-ok{background:var(--lagon);color:#fff}
.btn-sm{padding:8px 13px;font-size:12.5px}

.stats{display:grid;grid-template-columns:repeat(4,1fr);background:#fff;border:1px solid var(--line);border-radius:16px;margin-top:20px;box-shadow:0 10px 28px rgba(20,33,58,.08)}
.stats .s{padding:20px 14px;text-align:center;border-right:1px solid var(--line)}
.stats .s:last-child{border:0}
.stats .n{font:700 28px Fraunces,serif;color:var(--lat)}
.stats .l{font-size:12.5px;color:rgba(30,26,18,.65);margin-top:2px}

.sec{margin-top:32px}
.band{background:var(--band);border:1px solid var(--line);border-radius:20px;padding:28px;margin-top:32px}
.panel{background:#fff;border:1px solid var(--line);border-radius:16px;padding:24px}
.panel-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px}
.panel-head h2{font-size:22px;color:var(--nuit)}
.panel-head h2:after{content:'';display:block;width:36px;height:3px;background:var(--lat);border-radius:2px;margin-top:6px}
.panel-head p{font-size:13.5px;color:#57534e;margin-top:4px}
.empty{text-align:center;padding:30px 18px;background:var(--creme);border:1px dashed var(--line);border-radius:12px;color:#57534e;font-size:14px}

.res-list{display:grid;gap:12px}
.res-item{border:1px solid var(--line);border-radius:12px;padding:16px 18px;background:var(--creme);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px}
.res-item h3{font-size:16px;color:var(--nuit);margin-bottom:4px}
.res-item h3 a:hover{color:var(--lat)}
.res-meta{font-size:12.5px;color:#57534e;display:flex;flex-wrap:wrap;gap:12px}
.res-side{display:flex;flex-direction:column;align-items:flex-end;gap:8px}
.st{font-size:11px;font-weight:600;padding:4px 11px;border-radius:999px;border:1px solid transparent;display:inline-block}
.st-ok{background:#d1fae5;color:#065f46;border-color:#10b981}
.st-wait{background:#fef3c7;color:#92400e;border-color:#f59e0b}
.st-ko{background:#fee2e2;color:#991b1b;border-color:#ef4444}

.g3{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;transition:.18s}
.card:hover{transform:translateY(-3px);box-shadow:0 12px 24px rgba(20,33,58,.1)}
.cm{height:170px;position:relative;background:var(--sable) center/cover;display:block}
.badge{position:absolute;top:10px;left:10px;background:rgba(20,33,58,.88);color:var(--creme);font-size:10px;padding:4px 10px;border-radius:999px}
.price{position:absolute;bottom:10px;right:10px;background:var(--creme);font-weight:700;font-size:12px;padding:5px 10px;border-radius:8px;color:var(--nuit)}
.cb{padding:16px 18px;display:flex;flex-direction:column;gap:8px;flex:1}
.cb h3{font-size:16.5px;color:var(--nuit)}
.cb h3 a:hover{color:var(--lat)}
.info-tag{font-size:12.5px;color:#475569;line-height:1.45}
.info-tag strong{color:var(--nuit)}
.cb-foot{margin-top:auto;padding-top:12px;border-top:1px dashed var(--line);display:flex;gap:8px;flex-wrap:wrap}

.grid-sub{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:32px;align-items:start}
.feed{display:grid;gap:10px}
.feed-item{background:var(--creme);border:1px solid var(--line);border-radius:12px;padding:14px 16px}
.feed-item.unread{border-left:4px solid var(--lat)}
.feed-item .title{font-weight:600;font-size:14px;color:var(--nuit);margin-bottom:4px}
.feed-item .desc{font-size:13px;color:#475569;line-height:1.5}
.feed-item .time{font-size:11.5px;color:#78716c;margin-top:6px}
.feed-item .rep{margin-top:8px;padding:8px 10px;background:#fff;border-radius:8px;font-size:12.5px;color:#334155}
details.sig{margin-bottom:14px;border:1px solid var(--line);border-radius:12px;background:var(--creme);padding:4px 16px}
details.sig>summary{cursor:pointer;font-weight:600;font-size:13.5px;color:var(--nuit);padding:10px 0}
details.sig form{display:grid;gap:10px;padding:6px 0 14px}

.overlay{display:none;position:fixed;inset:0;background:rgba(20,17,10,.58);z-index:100;align-items:center;justify-content:center;padding:24px 16px;overflow-y:auto;backdrop-filter:blur(2px)}
.overlay.on{display:flex}
.modal-box{background:var(--creme);width:100%;max-width:540px;border-radius:18px;overflow:hidden;border:1px solid var(--line);box-shadow:0 20px 50px rgba(20,33,58,.28)}
.modal-head{background:linear-gradient(135deg,var(--nuit),var(--nuit2));color:var(--creme);padding:20px 24px;display:flex;justify-content:space-between;align-items:center;gap:12px}
.modal-head h3{font-size:20px}
.modal-close{background:rgba(250,246,238,.14);color:var(--creme);border:0;width:34px;height:34px;border-radius:50%;font-size:20px;line-height:1}
.modal-body{padding:22px 24px 26px;display:grid;gap:14px}
.field{display:flex;flex-direction:column;gap:6px}
.field label{font-size:12.5px;font-weight:600;color:var(--nuit)}
.field input,.field select,.field textarea{padding:10px 12px;border-radius:9px;border:1px solid var(--line);background:#fff;color:var(--ink);font-size:14px;width:100%}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:6px;flex-wrap:wrap}

footer{border-top:1px solid var(--line);padding:26px 0;margin-top:40px}
footer .in{max-width:1180px;margin:auto;padding:0 24px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:10.5px;color:rgba(30,26,18,.55)}

@media(max-width:900px){
    .hin{flex-wrap:wrap}
    nav{display:none;width:100%;flex-direction:column;padding-top:10px}
    nav.open{display:flex}
    .burger{display:block}
    .g3,.grid-sub{grid-template-columns:1fr}
    .stats{grid-template-columns:1fr 1fr}
    .stats .s:nth-child(2){border-right:0}
    .stats .s:nth-child(-n+2){border-bottom:1px solid var(--line)}
}
@media(max-width:600px){
    .banner{padding:24px 20px}
    .banner h1{font-size:26px}
    .stats{grid-template-columns:1fr}
    .stats .s{border-right:0;border-bottom:1px solid var(--line)}
    .stats .s:last-child{border-bottom:0}
    .row2{grid-template-columns:1fr}
    .res-side{align-items:flex-start}
}
</style>
</head>
<body>

<header><div class="hin">
    <a href="<?= base_url() ?>" class="logo" aria-label="AJAMAT Immobilier, accueil">
        <div class="mark">A</div>
        <div><div class="w">AJAMAT</div><span class="t mono">Immobilier · Sénégal</span></div>
    </a>
    <button class="burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="nav" onclick="this.setAttribute('aria-expanded',document.getElementById('nav').classList.toggle('open'))">☰</button>
    <nav id="nav" aria-label="Navigation espace client">
        <a href="<?= base_url() ?>">Accueil</a>
        <a href="<?= base_url('proprietes') ?>">Propriétés</a>
        <a href="<?= base_url('client/espace') ?>" class="on" aria-current="page">Mon espace</a>
        <a href="#carte">Carte</a>
        <a href="#annonces-client">Annonces</a>
        <a href="<?= base_url('client/deconnexion') ?>" class="logout">Déconnexion</a>
    </nav>
</div></header>

<main id="contenu">

    <?php if ($flashSuccess || $flashError || !empty($flashErrors)): ?>
    <div style="margin-bottom:18px">
        <?php if ($flashSuccess): ?><div class="alert ok" role="status"><?= esc($flashSuccess) ?></div><?php endif; ?>
        <?php if ($flashError): ?><div class="alert ko" role="alert"><?= esc($flashError) ?></div><?php endif; ?>
        <?php if (!empty($flashErrors)): ?><div class="alert ko" role="alert"><ul style="padding-left:18px"><?php foreach ((array) $flashErrors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- En-tête client -->
    <section class="banner">
        <div class="user-head">
            <div class="avatar" aria-hidden="true"><?= esc($initiale) ?></div>
            <div>
                <div class="eyebrow mono">Espace client</div>
                <h1>Bonjour, <?= esc($nomComplet) ?></h1>
                <div class="meta">
                    <?php if (!empty($client['email'])): ?><span>✉️ <?= esc($client['email']) ?></span><?php endif; ?>
                    <?php if (!empty($client['telephone'])): ?><span>📞 <?= esc($client['telephone']) ?></span><?php endif; ?>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <!-- <button type="button" class="btn b-lt" onclick="ouvrirModalDemande(0, 'reservation')">Nouvelle demande</button> -->
            <a href="#annonces-client" class="btn b-ol">Voir toutes les annonces</a>
        </div>
    </section>

    <!-- Chiffres clés -->
    <div class="stats">
        <div class="s"><div class="n"><?= $nbReservations ?></div><div class="l">Mes demandes</div></div>
        <div class="s"><div class="n"><?= $nbAnnonces ?></div><div class="l">Annonces disponibles</div></div>
        <div class="s"><div class="n"><?= $nbNonLues ?></div><div class="l">Messages à consulter</div></div>
        <div class="s"><div class="n"><?= $nbSignalements ?></div><div class="l">Signalements</div></div>
    </div>

    <!-- Mes demandes -->
    <section class="sec panel" id="reservations">
        <div class="panel-head">
            <div>
                <h2>Mes demandes &amp; réservations</h2>
                <p>Suivez la réponse de l'agence. Une fois la demande acceptée, vous pouvez payer ici.</p>
            </div>
            <button type="button" class="btn b-acc" onclick="ouvrirModalDemande(0, 'reservation')">Nouvelle demande</button>
        </div>

        <?php if (empty($reservations)): ?>
            <div class="empty">
                Aucune demande pour le moment.<br>
                <a href="#annonces-client" class="btn b-gh" style="margin-top:12px">Parcourir les annonces</a>
            </div>
        <?php else: ?>
            <div class="res-list">
                <?php foreach ($reservations as $r):
                    $titreBien = $r['titre_bien'] ?? ('Annonce #' . ($r['offre_id'] ?? ''));
                    $statutRaw = strtolower((string) ($r['statut'] ?? 'en_attente'));
                    [$stLabel, $stClass] = $statutBadges[$statutRaw] ?? [ucfirst(str_replace('_', ' ', $statutRaw)), 'st-wait'];
                    $locRes  = trim(($r['adresse'] ?? '') . (!empty($r['ville']) ? ', ' . $r['ville'] : ''), ', ');
                    $dateDebut = !empty($r['date_debut']) ? date('d/m/Y', strtotime($r['date_debut'])) : '';
                    $dateFin   = !empty($r['date_fin']) ? date('d/m/Y', strtotime($r['date_fin'])) : '';
                    $paye      = ($r['pay_statut'] ?? '') === 'paye';
                    $payerLien = ($statutRaw === 'acceptee' && !$paye && !empty($r['pay_token']) && ($r['pay_statut'] ?? '') !== 'annule')
                        ? base_url('paiement/' . $r['pay_token']) : null;
                    $montantAffiche = (float) ($r['pay_montant'] ?? 0) ?: (float) ($r['montant'] ?? 0);
                ?>
                <article class="res-item">
                    <div>
                        <h3><a href="<?= base_url('proprietes/detail/' . (int) ($r['offre_id'] ?? 0)) ?>"><?= esc($titreBien) ?></a></h3>
                        <div class="res-meta">
                            <span><?= $estVisite ? '👀 Demande de visite' : '🔑 Réservation' ?></span>
                            <?php if (!empty($r['categorie'])): ?><span>🏷 <?= esc($secteurLabels[$r['categorie']] ?? ucfirst($r['categorie'])) ?></span><?php endif; ?>
                            <?php if ($locRes !== ''): ?><span>📍 <?= esc($locRes) ?></span><?php endif; ?>
                            <?php if ($dateDebut !== ''): ?><span>🗓 <?= esc($dateDebut) ?><?= $dateFin !== '' && $dateFin !== $dateDebut ? ' → ' . esc($dateFin) : '' ?></span><?php endif; ?>
                            <?php if ($montantAffiche > 0): ?><span>💰 <?= esc(number_format($montantAffiche, 0, ',', '.')) ?> FCFA</span><?php endif; ?>
                        </div>
                    </div>
                    <div class="res-side">
                        <span class="st <?= esc($stClass) ?>"><?= esc($stLabel) ?></span>
                        <?php if ($paye): ?>
                            <span class="st st-ok">Payée</span>
                        <?php elseif ($payerLien): ?>
                            <a href="<?= esc($payerLien, 'attr') ?>" class="btn b-ok btn-sm">Payer maintenant</a>
                        <?php elseif ($statutRaw === 'en_attente'): ?>
                            <span class="res-meta">En attente de réponse de l'agence</span>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Carte Google Maps -->
    <section class="sec panel" id="carte">
     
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
            
    </section>

    <!-- Toutes les annonces -->
    <section class="band" id="annonces-client">
        <div class="panel-head">
            <div>
                <h2>Toutes les annonces</h2>
                <p>Ouvrez une annonce pour voir toutes les photos et la localisation, puis réservez ou demandez une visite.</p>
            </div>
        </div>

        <?php if (empty($annonces)): ?>
            <div class="empty">Aucune annonce disponible pour le moment.</div>
        <?php else: ?>
            <div class="g3">
                <?php foreach ($annonces as $a):
                    $idA     = (int) ($a['id'] ?? 0);
                    $cat     = $a['categorie'] ?? 'immobilier';
                    $img     = !empty($a['image'])
                        ? base_url('uploads/properties/' . $a['image'])
                        : ($placeholderImg[$cat] ?? $placeholderImg['immobilier']);
                    $prixFmt = number_format((float) ($a['prix'] ?? 0), 0, ',', '.') . ' FCFA' . $suffixePrix($a);
                    $localisation = trim(($a['adresse'] ?? '') . (!empty($a['ville']) ? ', ' . $a['ville'] : ''), ', ');
                    $statutBien   = strtolower((string) ($a['statut'] ?? 'disponible'));
                    [$sbLabel, $sbClass] = $statutsBien[$statutBien] ?? ['Disponible', 'st-ok'];
                    $detailUrl = base_url('proprietes/detail/' . $idA);
                ?>
                <article class="card">
                    <a class="cm" href="<?= esc($detailUrl, 'attr') ?>" style="background-image:url('<?= esc($img, 'attr') ?>')" aria-label="Voir les détails de <?= esc($a['titre'] ?? 'cette annonce', 'attr') ?>">
                        <span class="badge mono"><?= esc($secteurLabels[$cat] ?? $cat) ?></span>
                        <span class="price"><?= esc($prixFmt) ?></span>
                    </a>
                    <div class="cb">
                        <h3><a href="<?= esc($detailUrl, 'attr') ?>"><?= esc($a['titre'] ?? 'Annonce') ?></a></h3>
                        <div class="info-tag"><strong>📍 Localisation :</strong> <?= esc($localisation !== '' ? $localisation : 'Sénégal') ?></div>
                        <div><span class="st <?= esc($sbClass) ?>"><?= esc($sbLabel) ?></span></div>
                        <div class="cb-foot">
                            <a href="<?= esc($detailUrl, 'attr') ?>" class="btn b-gh btn-sm">Voir les détails</a>
                            <button type="button" class="btn b-gh btn-sm" onclick="ouvrirModalDemande(<?= $idA ?>, 'visite')" <?= $statutBien === 'occupe' ? 'disabled' : '' ?>>Demander une visite</button>
                            <button type="button" class="btn b-acc btn-sm" onclick="ouvrirModalDemande(<?= $idA ?>, 'reservation')" <?= $statutBien !== 'disponible' ? 'disabled' : '' ?>>Réserver</button>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Messages & Signalements -->
    <div class="grid-sub">
        <section class="panel" id="notifications">
            <div class="panel-head"><div><h2>Messages</h2></div></div>
            <?php if (empty($notifications)): ?>
                <div class="empty">Aucun message pour l'instant.</div>
            <?php else: ?>
                <div class="feed">
                    <?php foreach ($notifications as $n):
                        $isUnread = empty($n['lu']) && empty($n['is_read']);
                    ?>
                    <div class="feed-item <?= $isUnread ? 'unread' : '' ?>">
                        <div class="title"><?= esc($n['titre'] ?? 'Message') ?></div>
                        <div class="desc"><?= esc($n['message'] ?? '') ?></div>
                        <?php if (!empty($n['created_at'])): ?><div class="time"><?= esc($n['created_at']) ?></div><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel" id="signalements">
            <div class="panel-head"><div><h2>Mes signalements</h2></div></div>

            <details class="sig">
                <summary>Signaler un problème</summary>
                <form action="<?= base_url('client/signalement/creer') ?>" method="POST">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="sig-bien">Annonce concernée (facultatif)</label>
                        <select name="property_id" id="sig-bien">
                            <option value="">— Aucune —</option>
                            <?php foreach ($annonces as $a): ?>
                                <option value="<?= (int) ($a['id'] ?? 0) ?>"><?= esc($a['titre'] ?? 'Annonce') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field"><label for="sig-objet">Objet *</label><input type="text" name="objet" id="sig-objet" maxlength="150" required></div>
                    <div class="field"><label for="sig-msg">Détail *</label><textarea name="message" id="sig-msg" rows="3" required></textarea></div>
                    <button type="submit" class="btn b-acc btn-sm">Envoyer le signalement</button>
                </form>
            </details>

            <?php if (empty($signalements)): ?>
                <div class="empty">Aucun signalement enregistré.</div>
            <?php else: ?>
                <div class="feed">
                    <?php foreach ($signalements as $s): ?>
                    <div class="feed-item">
                        <div class="title"><?= esc($s['objet'] ?? 'Signalement') ?> · <small><?= esc(str_replace('_', ' ', $s['statut'] ?? 'nouveau')) ?></small></div>
                        <div class="desc"><?= esc($s['message'] ?? '') ?></div>
                        <?php if (!empty($s['reponse_admin'])): ?><div class="rep"><strong>Réponse :</strong> <?= esc($s['reponse_admin']) ?></div><?php endif; ?>
                        <?php if (!empty($s['created_at'])): ?><div class="time"><?= esc($s['created_at']) ?></div><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

</main>

<!-- ================= MODAL NOUVELLE DEMANDE ================= -->
<div class="overlay" id="modal-demande" role="dialog" aria-modal="true" aria-labelledby="modal-demande-titre">
    <div class="modal-box">
        <div class="modal-head">
            <h3 id="modal-demande-titre">Nouvelle demande</h3>
            <button type="button" class="modal-close" aria-label="Fermer" onclick="fermerModalDemande()">&times;</button>
        </div>
        <form action="<?= base_url('client/demande/enregistrer') ?>" method="POST" class="modal-body">
            <?= csrf_field() ?>

            <div class="field">
                <label for="modal-type">Type de demande</label>
                <select name="type_demande" id="modal-type" onchange="majChampsDemande()">
                    <option value="reservation">Demande de réservation</option>
                    <option value="visite">Demande de visite</option>
                </select>
            </div>

            <div class="field">
                <label for="modal-annonce">Annonce *</label>
                <select name="property_id" id="modal-annonce" required>
                    <option value="">— Choisir une annonce —</option>
                    <?php foreach ($annonces as $a):
                        $locOption = trim(($a['adresse'] ?? '') . (!empty($a['ville']) ? ', ' . $a['ville'] : ''), ', ');
                        $stOpt = strtolower((string) ($a['statut'] ?? 'disponible'));
                    ?>
                        <option value="<?= (int) ($a['id'] ?? 0) ?>" <?= $stOpt === 'occupe' ? 'disabled' : '' ?>>
                            <?= esc($a['titre'] ?? 'Annonce') ?><?= $locOption !== '' ? ' — ' . esc($locOption) : '' ?><?= $stOpt !== 'disponible' ? ' (' . esc($statutsBien[$stOpt][0] ?? $stOpt) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row2">
                <div class="field">
                    <label for="modal-date" id="lbl-date">Date de début *</label>
                    <input type="date" name="date_debut" id="modal-date" min="<?= esc(date('Y-m-d')) ?>" value="<?= esc(date('Y-m-d')) ?>" required>
                </div>
                <div class="field" id="champ-fin">
                    <label for="modal-fin">Date de fin</label>
                    <input type="date" name="date_fin" id="modal-fin" min="<?= esc(date('Y-m-d')) ?>">
                </div>
            </div>

            <div class="field">
                <label for="modal-tel">Téléphone *</label>
                <input type="tel" name="telephone" id="modal-tel" value="<?= esc($client['telephone'] ?? '') ?>" required>
            </div>

            <div class="field">
                <label for="modal-message">Message / précisions</label>
                <textarea name="message" id="modal-message" rows="3" placeholder="Indiquez vos disponibilités ou vos questions…"></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn b-gh" onclick="fermerModalDemande()">Annuler</button>
                <button type="submit" class="btn b-acc">Envoyer la demande</button>
            </div>
        </form>
    </div>
</div>

<footer><div class="in">
    <div class="mono">&copy; <?= date('Y') ?> AJAMAT IMMOBILIER — Tous droits réservés.</div>
    <div class="mono">Espace client · Immobilier &amp; hôtellerie au Sénégal</div>
</div></footer>
<!-- ================= SCRIPT PRINCIPAL ================= -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
function majChampsDemande() {
    const visite = document.getElementById('modal-type').value === 'visite';
    document.getElementById('champ-fin').hidden = visite;
    document.getElementById('lbl-date').textContent = visite ? 'Date de visite souhaitée *' : 'Date de début *';
    if (visite) document.getElementById('modal-fin').value = '';
}

function ouvrirModalDemande(propertyId = 0, typeDemande = 'reservation') {
    document.getElementById('modal-type').value = typeDemande;
    document.getElementById('modal-annonce').value = propertyId > 0 ? String(propertyId) : '';
    majChampsDemande();
    document.getElementById('modal-demande').classList.add('on');
    document.body.style.overflow = 'hidden';
}

function fermerModalDemande() {
    document.getElementById('modal-demande').classList.remove('on');
    document.body.style.overflow = '';
}

// Bouton d'action de la bulle Google Maps : ouvre la demande de réservation du bien
window.surChoixBien = function (id) { ouvrirModalDemande(id, 'reservation'); };

document.getElementById('modal-demande').addEventListener('click', function (e) {
    if (e.target === this) fermerModalDemande();
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') fermerModalDemande();
});
majChampsDemande();

// Arrivée depuis « Réserver » de l'accueil (client/espace?bien=ID) : ouvre directement la demande
(function () {
    const id = parseInt(new URLSearchParams(location.search).get('bien'), 10);
    if (id > 0 && document.querySelector('#modal-annonce option[value="' + id + '"]:not([disabled])')) {
        ouvrirModalDemande(id, 'reservation');
        history.replaceState(null, '', location.pathname);
    }

    // localisation
        const biens =
        <?= json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const LBL = {
        chambres: 'Chambres',
        sallesbain: 'Salles de bain',
        verifie: 'Vérifié'
    };
    const RESERVER_URL = "<?= base_url('client/reserver') ?>";
    const DETAIL_URL = "<?= base_url('proprietes') ?>";
    let trigger = null;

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

        // Lien Google Maps vers la position du bien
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

    // La carte Google Maps (partial) appelle cette fonction : « Voir la fiche »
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
})();
</script>

</body>
</html>