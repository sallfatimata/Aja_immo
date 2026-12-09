<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <title>Espace partenaire - AJAMAT IMMOBILIER</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
    :root {
        --nuit: #14213A;
        --nuit-2: #1E3358;
        --laterite: #B8441F;
        --laterite-dark: #8F3417;
        --sable: #ECDFC4;
        --creme: #FAF6EE;
        --ink: #1E1A12;
        --muted: #64748b;
        --line: rgba(30, 26, 18, 0.12);
        --ok: #10b981;
        --danger: #ef4444;
    }

    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }

    body {
        background: var(--creme);
        color: var(--ink);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        -webkit-font-smoothing: antialiased;
        min-height: 100vh;
        margin: 0;
    }

    h1, h2, h3, h4 { font-family: 'Fraunces', serif; font-weight: 600; color: var(--nuit); }
    a { color: inherit; text-decoration: none; }

    :focus-visible { outline: 3px solid rgba(184, 68, 31, .55); outline-offset: 2px; }

    /* BOUTONS */
    .btn-primary { background: var(--laterite); border-color: var(--laterite); font-weight: 600; border-radius: 8px; }
    .btn-primary:hover, .btn-primary:focus { background: var(--laterite-dark) !important; border-color: var(--laterite-dark) !important; }
    .btn-secondary { background: #e2e8f0; border-color: #cbd5e1; color: #334155; font-weight: 600; border-radius: 8px; }
    .btn-secondary:hover { background: #cbd5e1; color: #1e293b; }

    .btn-sm-action {
        font-size: .82rem; padding: 8px 14px; border-radius: 8px; font-weight: 600;
        border: 1px solid transparent; cursor: pointer; display: inline-block; transition: background .2s;
    }
    .btn-accepter { background: var(--ok); color: #fff; }
    .btn-accepter:hover { background: #0ea371; color: #fff; }
    .btn-refuser { background: #fef2f2; color: var(--danger); border-color: rgba(239, 68, 68, .3); }
    .btn-refuser:hover { background: var(--danger); color: #fff; }
    .btn-whatsapp { background: #e7f8ee; color: #128c4a; border-color: rgba(18, 140, 74, .25); }
    .btn-whatsapp:hover { background: #128c4a; color: #fff; }
    .action-form { display: inline-block; margin: 0; }

    /* HEADER */
    header {
        position: sticky; top: 0; z-index: 1000; background: var(--nuit); color: var(--creme);
        box-shadow: 0 4px 20px rgba(0, 0, 0, .08);
    }
    .header-inner {
        max-width: 1180px; margin: 0 auto; padding: 14px 24px;
        display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
    }
    .logo { display: flex; align-items: center; gap: 10px; }
    .logo .mark {
        width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center;
        background: linear-gradient(155deg, var(--laterite), var(--laterite-dark));
        font-family: 'Fraunces', serif; font-weight: 700; font-size: 17px; color: var(--creme);
    }
    .logo .word { font-family: 'Fraunces', serif; font-size: 20px; font-weight: 600; color: #fff; line-height: 1.1; }
    .logo .tag { font-size: 11px; color: var(--sable); opacity: .8; display: block; }
    nav { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    nav a { color: var(--sable); font-size: 13.5px; padding: 9px 14px; border-radius: 999px; font-weight: 500; transition: background .18s; }
    nav a:hover { background: rgba(250, 246, 238, .08); color: var(--creme); }

    /* ESPACE PARTENAIRE */
    .partner-workspace {
        background: #fff; border-radius: 20px; border: 1px solid var(--line);
        box-shadow: 0 10px 30px rgba(20, 33, 58, .05); padding: 30px; margin-bottom: 40px;
    }

    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 26px; }
    .stat-card {
        background: #f8fafc; padding: 20px; border-radius: 14px; border: 1px solid var(--line);
        position: relative; overflow: hidden;
    }
    .stat-card::after { content: ''; position: absolute; left: 0; bottom: 0; width: 100%; height: 3px; background: var(--laterite); }
    .stat-card .val { font-family: 'Fraunces', serif; font-size: 1.9rem; font-weight: 700; color: var(--nuit); margin-bottom: 2px; }
    .stat-card .lbl { font-size: .82rem; color: var(--muted); font-weight: 600; }

    /* ONGLETS (défilement horizontal sur mobile) */
    .partner-nav-tabs {
        display: flex; gap: 10px; overflow-x: auto; scrollbar-width: thin;
        border-bottom: 2px solid #e2e8f0; margin-bottom: 24px; padding-bottom: 14px;
    }
    .partner-tab-btn {
        flex: 0 0 auto; background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px 16px; border-radius: 10px;
        font-weight: 600; font-size: .88rem; cursor: pointer; color: #475569; white-space: nowrap;
        transition: background .2s; display: flex; align-items: center; gap: 8px;
    }
    .partner-tab-btn:hover { background: #f1f5f9; color: var(--nuit); }
    .partner-tab-btn.active { background: var(--nuit); color: #fff; border-color: var(--nuit); }
    .tab-count {
        background: var(--laterite); color: #fff; border-radius: 999px; font-size: .72rem; padding: 1px 7px; font-weight: 700;
    }

    .dashboard-section { display: none; }
    .dashboard-section.active-section { display: block; }

    .admin-list-container {
        background: #fff; border-radius: 16px; border: 1px solid var(--line); padding: 22px;
    }

    /* BARRE D'OUTILS (recherche / filtres) */
    .toolbar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; }
    .toolbar .form-control, .toolbar .form-select { max-width: 260px; border-radius: 8px; }
    .chip {
        border: 1px solid #cbd5e1; background: #f8fafc; color: #475569; border-radius: 999px;
        padding: 6px 14px; font-size: .82rem; font-weight: 600; cursor: pointer;
    }
    .chip.active { background: var(--nuit); border-color: var(--nuit); color: #fff; }

    /* TABLE ANNONCES */
    .admin-table-wrapper { overflow-x: auto; }
    .admin-table { width: 100%; border-collapse: collapse; }
    .admin-table th {
        text-align: left; font-size: .78rem; color: var(--muted); padding: 12px; border-bottom: 2px solid var(--line);
    }
    .admin-table td { padding: 14px 12px; border-bottom: 1px solid var(--line); font-size: .9rem; vertical-align: middle; }
    .property-admin-info { display: flex; align-items: center; gap: 12px; }
    .property-admin-image {
        width: 56px; height: 56px; border-radius: 10px; overflow: hidden; background: var(--creme);
        display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.3rem;
    }
    .property-admin-image img { width: 100%; height: 100%; object-fit: cover; }
    .property-admin-info small { display: block; color: var(--muted); font-size: .78rem; }
    .price-unit { color: var(--muted); font-weight: 500; font-size: .8rem; }

    .pagination-bar { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; gap: 10px; flex-wrap: wrap; }

    /* RESERVATIONS */
    .res-item { border: 1px solid var(--line); border-radius: 12px; padding: 16px; margin-bottom: 12px; }
    .res-meta { color: var(--muted); font-size: .85rem; }
    .res-dates { color: var(--laterite-dark); font-weight: 600; font-size: .9rem; }

    /* CALENDRIER */
    .cal-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
    .cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
    .cal-dow { text-align: center; font-size: .75rem; color: var(--muted); font-weight: 600; padding: 4px 0; }
    .cal-day {
        min-height: 54px; border: 1px solid var(--line); border-radius: 8px; padding: 4px 6px; font-size: .8rem;
        background: #fff; cursor: pointer; text-align: left;
    }
    .cal-day.empty { border: none; background: none; cursor: default; }
    .cal-day.busy { background: #fdecea; border-color: rgba(184, 68, 31, .4); }
    .cal-day.pending { background: #fff7e0; border-color: rgba(217, 160, 0, .5); }
    .cal-day.today { box-shadow: inset 0 0 0 2px var(--nuit); }
    .cal-day .n { font-weight: 700; display: block; }
    .cal-day .c { font-size: .7rem; color: var(--laterite-dark); }
    .legend span { display: inline-flex; align-items: center; gap: 6px; font-size: .8rem; margin-right: 14px; color: var(--muted); }
    .legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; border: 1px solid var(--line); }

    /* ABONNEMENT */
    .abo-step { font-size: .8rem; font-weight: 700; color: var(--laterite); text-transform: uppercase; letter-spacing: .05em; margin: 22px 0 10px; }
    .abo-step:first-child { margin-top: 0; }
    .plan-grid, .pay-grid { display: grid; gap: 14px; }
    .plan-grid { grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
    .pay-grid  { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
    .opt { position: relative; }
    .opt input { position: absolute; opacity: 0; pointer-events: none; }
    .opt label {
        display: block; height: 100%; border: 1px solid var(--line); border-radius: 14px; padding: 16px;
        cursor: pointer; background: #fff; transition: border-color .15s, background .15s;
    }
    .opt input:checked + label { border: 2px solid var(--laterite); background: #fffaf6; padding: 15px; }
    .opt input:focus-visible + label { outline: 3px solid rgba(184, 68, 31, .55); outline-offset: 2px; }
    .opt input:disabled + label { opacity: .7; cursor: default; }
    .plan-prix { font-family: 'Fraunces', serif; font-size: 1.4rem; color: var(--nuit); font-weight: 700; }
    .plan-prix small { font-family: 'Inter', sans-serif; font-size: .75rem; color: var(--muted); font-weight: 500; }
    .plan ul { padding-left: 18px; margin: 10px 0 0; font-size: .86rem; color: #475569; }
    .pay-opt label { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: .92rem; }
    .pay-opt .ico { font-size: 1.4rem; }
    .abo-recap { background: var(--creme); border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; margin-top: 18px; }

    /* AGENCES (consultation publique) */
    .agence-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; }
    .agence-card { background: #fff; border: 1px solid var(--line); border-radius: 16px; overflow: hidden; }
    .agence-header { background: linear-gradient(135deg, var(--nuit), var(--nuit-2)); padding: 14px; text-align: right; }
    .badge-verified { background: rgba(16, 185, 129, .18); color: #7ff0c4; border-radius: 999px; padding: 3px 10px; font-size: .75rem; font-weight: 600; }
    .agence-body { padding: 18px; }
    .agence-profile { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
    .agence-logo { width: 44px; height: 44px; background: var(--creme); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
    .agence-name { font-size: 1.05rem; margin: 0; }
    .agence-desc { color: #475569; font-size: .88rem; }
    .info-item { display: flex; gap: 8px; font-size: .85rem; color: var(--muted); }

    /* MODALS */
    .modal-content { border-radius: 18px; border: 1px solid var(--line); overflow: hidden; }
    .modal-header { background: linear-gradient(135deg, var(--nuit), var(--nuit-2)); color: #fff; padding: 20px 24px; }
    .modal-body { padding: 26px; }
    .modal-footer { background: var(--creme); padding: 16px 24px; border-top: 1px solid var(--line); }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .header-inner { padding: 12px 16px; }
        nav { width: 100%; justify-content: space-between; }
        nav a { padding: 8px 10px; font-size: 13px; }
        .partner-workspace { padding: 16px; border-radius: 14px; }
        .admin-list-container { padding: 14px; }
        .toolbar .form-control, .toolbar .form-select { max-width: 100%; flex: 1 1 100%; }

        /* tableau -> cartes */
        .admin-table thead { display: none; }
        .admin-table, .admin-table tbody, .admin-table tr, .admin-table td { display: block; width: 100%; }
        .admin-table tr { border: 1px solid var(--line); border-radius: 12px; padding: 10px; margin-bottom: 12px; }
        .admin-table td { border: none; padding: 6px 4px; }
        .admin-table td[data-label]::before {
            content: attr(data-label); display: block; font-size: .72rem; color: var(--muted); font-weight: 600;
        }
        .cal-day { min-height: 44px; padding: 2px 4px; }
        .cal-day .c { display: none; }
        .res-actions { width: 100%; }
        .res-actions .btn-sm-action { flex: 1; text-align: center; }
    }

    @media (prefers-reduced-motion: reduce) { * { transition: none !important; scroll-behavior: auto !important; } }
    </style>
</head>

<body>

    <?php
    /* ------------------------------------------------------------------
     * 1. DONNÉES DE SESSION ET AGENCE CONNECTÉE
     * ------------------------------------------------------------------ */
    $activeTab    = $activeTab ?? 'agences';
    $userConnecte = $userConnecte ?? null;

    $userId            = session()->get('user_id');
    $userRole          = session()->get('role');
    $agenceConnecteeId = session()->get('agence_id');

    $agenceConnectee = null;
    foreach ($agences ?? [] as $a) {
        if ($agenceConnecteeId && (int) $a['id'] === (int) $agenceConnecteeId) {
            $agenceConnectee = $a;
            break;
        }
    }

    if ($userRole === 'partenaire' && empty($agenceConnectee) && !empty($userId)) {
        foreach ($agences ?? [] as $a) {
            if (isset($a['id_user']) && (int) $a['id_user'] === (int) $userId) {
                $agenceConnectee   = $a;
                $agenceConnecteeId = $a['id'];
                break;
            }
        }
    }

    $estAgenceConnectee   = !empty($agenceConnectee);
    $partenaireSansAgence = ($userRole === 'partenaire') && !$estAgenceConnectee;

    $prenomCompte = $prenomCompte ?? ($userConnecte['prenom'] ?? session()->get('prenom') ?? '');

    /* ------------------------------------------------------------------
     * 2. OUTILS D'AFFICHAGE (calculés une seule fois)
     * ------------------------------------------------------------------ */

    // États d'une réservation : [libellé, couleur Bootstrap]
    $statutsRes = [
        'reserve'          => ['En attente de validation', 'warning'],
        'en_attente'       => ['En attente de validation', 'warning'],
        'accepte'          => ['Acceptée · en attente de paiement', 'info'],
        'acceptee'         => ['Acceptée · en attente de paiement', 'info'],
        'valide'           => ['Validée', 'success'],
        'refusee'          => ['Refusée', 'danger'],
        'payee'            => ['Payée et confirmée', 'success'],
        'confirmee'        => ['Payée et confirmée', 'success'],
        'attente_paiement' => ['En attente de paiement', 'primary'],
        'paye'             => ['Payée et confirmée', 'success'],
        'confirme'         => ['Payée et confirmée', 'success'],
        'refuse'           => ['Refusée', 'danger'],
        'annule'           => ['Annulée', 'secondary'],
        'termine'          => ['Terminée', 'dark'],
    ];
    $statutsAValider = ['reserve', 'en_attente'];
    $statutsPayes    = ['paye', 'payee', 'confirme', 'confirmee', 'valide'];
    $statutsAttentePaiement = ['accepte', 'acceptee', 'attente_paiement'];

    // Unité de tarification selon le secteur
    $unitePrix = function (array $p): string {
        if (!empty($p['unite_prix'])) {
            return (string) $p['unite_prix'];
        }
        $c = strtolower((string) ($p['categorie'] ?? ''));
        foreach (['hotel', 'hôtel', 'sejour', 'séjour', 'chambre'] as $k) {
            if (strpos($c, $k) !== false) { return 'nuit'; }
        }
        foreach (['voiture', 'vehicule', 'véhicule', 'auto', '4x4', 'suv'] as $k) {
            if (strpos($c, $k) !== false) { return 'jour'; }
        }
        return 'mois';
    };

    $imageUrl = function (array $p): string {
        $i = (string) ($p['image'] ?? $p['photo'] ?? '');
        if ($i === '') { return ''; }
        return preg_match('#^https?://#i', $i) ? $i : base_url(ltrim($i, '/'));
    };

    // Numéro WhatsApp au format sénégalais (+221)
    $whatsapp = function (?string $tel): string {
        $d = preg_replace('/\D+/', '', (string) $tel);
        if ($d === '') { return ''; }
        if (strlen($d) === 9) { $d = '221' . $d; }
        return 'https://wa.me/' . $d;
    };

    // Nombre de nuits / jours entre deux dates (0 si invalide)
    $nbJours = function (?string $debut, ?string $fin): int {
        try {
            if (!$debut || !$fin) { return 0; }
            $diff = (new DateTime($debut))->diff(new DateTime($fin))->days;
            return max(1, (int) $diff);
        } catch (Throwable $e) {
            return 0;
        }
    };

    /* >>> ADAPTEZ ICI les routes de vos formulaires (voir app/Config/Routes.php) <<< */
    $reservationsEnAjax = true;   // true : Accepter/Refuser sans recharger la page (le contrôleur renvoie du JSON)
    $routeAccepter     = base_url('admin/reservations/accepter');  // + /{id}  (POST)
    $routeRefuser      = base_url('admin/reservations/refuser');   // + /{id}  (POST)
    $routeAjoutBien    = base_url('admin/properties/store');
    $routeModifBien    = base_url('admin/properties/update');   // l'id du bien est ajouté à la fin
    $routeAjoutAgence  = base_url('admin/agences/store');
    $routeModifProfil  = base_url('admin/profil/update');
    $routeAbonnement   = base_url('admin/abonnement/souscrire');

    $nomCompte       = $nomCompte       ?? ($userConnecte['nom']       ?? session()->get('nom')    ?? '');
    $emailCompte     = $emailCompte     ?? ($userConnecte['email']     ?? session()->get('email')  ?? '');
    $telephoneCompte = $telephoneCompte ?? ($userConnecte['telephone'] ?? '');
    $villeCompte     = $villeCompte     ?? ($userConnecte['ville']     ?? '');

    $fcfa = fn($n) => number_format((float) $n, 0, ',', ' ') . ' FCFA';

    /* ------------------------------------------------------------------
     * 3. DONNÉES : offres de l'agence + table « reservations »
     * ------------------------------------------------------------------ */
    $mesBiens        = [];
    $offresById      = [];
    $mesReservations = [];
    $clients         = [];
    $calendrierData  = [];
    $nbEnAttente     = 0;
    $nbConfirmees    = 0;
    $nbAttentePaiement = 0;
    $caEstime        = 0;

    if ($estAgenceConnectee) {
        foreach ($properties ?? [] as $p) {
            if ((int) ($p['agence_id'] ?? 0) !== (int) $agenceConnecteeId) {
                continue;
            }
            $offresById[(int) $p['id']] = $p;
            if (empty($p['archive'])) {
                $mesBiens[] = $p;
            }
        }

        foreach ($reservations ?? [] as $res) {
            if ((int) ($res['agence_id'] ?? 0) !== (int) $agenceConnecteeId || !empty($res['deleted_at'])) {
                continue;
            }
            $st = strtolower(trim($res['statut'] ?? 'en_attente'));
            if (!isset($statutsRes[$st])) {
                $st = 'en_attente';
            }
            $offre = $offresById[(int) ($res['offre_id'] ?? 0)] ?? [];

            $r = [
                'id'               => $res['id'],
                'statut'           => $st,
                'titre'            => $offre['titre'] ?? ('Offre n° ' . ($res['offre_id'] ?? '?')),
                'categorie'        => $offre['categorie'] ?? '',
                'unite_prix'       => $offre['unite_prix'] ?? '',
                'prix'             => $offre['prix'] ?? 0,
                'client_nom'       => $res['nom_client'] ?? 'Client',
                'client_telephone' => $res['telephone'] ?? '',
                'client_email'     => $res['email'] ?? '',
                'date_debut'       => $res['date_debut'] ?? '',
                'date_fin'         => $res['date_fin'] ?? '',
                'message'          => $res['message'] ?? '',
                'montant'          => (float) ($res['montant'] ?? 0),
                'created_at'       => $res['created_at'] ?? '',
            ];
            $mesReservations[] = $r;

            if (in_array($st, $statutsAValider, true)) { $nbEnAttente++; }
            if (in_array($st, $statutsAttentePaiement, true)) { $nbAttentePaiement++; }
            if (in_array($st, $statutsPayes, true)) {
                $nbConfirmees++;
                $caEstime += $r['montant'];
            }

            $cle = $r['client_telephone'] . '|' . $r['client_nom'];
            if (!isset($clients[$cle])) {
                $clients[$cle] = [
                    'nom' => $r['client_nom'], 'tel' => $r['client_telephone'],
                    'email' => $r['client_email'], 'ville' => '', 'nb' => 0, 'demandes' => [],
                ];
            }
            $clients[$cle]['nb']++;
            $clients[$cle]['demandes'][] = [
                'bien' => $r['titre'], 'debut' => $r['date_debut'], 'fin' => $r['date_fin'],
                'statut' => $statutsRes[$st][0], 'message' => $r['message'],
            ];

            if ($r['date_debut'] && $r['date_fin']) {
                $calendrierData[] = [
                    'bien' => $r['titre'], 'debut' => $r['date_debut'], 'fin' => $r['date_fin'],
                    'statut' => $st, 'libelle' => $statutsRes[$st][0],
                    'client' => $r['client_nom'], 'tel' => $r['client_telephone'], 'email' => $r['client_email'],
                ];
            }
        }
    }

    $avis          = $avis          ?? [];
    $paiements     = $paiements     ?? [];
    $notifications = $notifications ?? [];
    $paiementParRes = [];
    foreach ($paiements as $pa) {
        if (!empty($pa['reservation_id'])) { $paiementParRes[(int) $pa['reservation_id']] = $pa; }
    }

    /* ------------------------------------------------------------------
     * 4. ABONNEMENT : formules et moyens de paiement
     *    (tarifs d'affichage ; le serveur doit recalculer le prix lui-même)
     * ------------------------------------------------------------------ */
    $formule = strtolower((string) ($agenceConnectee['formule'] ?? 'decouverte'));

    // Tarifs en FCFA / mois (valeurs d'exemple, à ajuster)
    $tarifs = ['decouverte' => 0, 'professionnelle' => 15000, 'premium' => 30000];

    $formules = [
        'decouverte'      => ['Découverte',      ["Nombre d'annonces limité", 'Fiche agence', 'Réception des demandes']],
        'professionnelle' => ['Professionnelle', ["Plus d'annonces", 'Statistiques de consultation', "Mise en avant d'offres"]],
        'premium'         => ['Premium',         ['Visibilité renforcée', 'Vitrine personnalisée', 'Statistiques avancées']],
    ];

    // [libellé, pastille, numéro de téléphone requis ?]
    $moyensPaiement = [
        'wave'         => ['Wave',           '🌊', true],
        'orange_money' => ['Orange Money',   '🟠', true],
        'free_money'   => ['Free Money',     '🔴', true],
        'carte'        => ['Carte bancaire', '💳', false],
    ];

    // Champs utiles au formulaire de modification (allège le HTML)
    $champsModif = array_flip(['id', 'titre', 'categorie', 'statut', 'ville', 'quartier', 'adresse', 'prix', 'unite_prix', 'description']);
    ?>

    <!-- HEADER -->
    <header>
        <div class="header-inner">
            <div class="logo">
                <div class="mark" aria-hidden="true">A</div>
                <div>
                    <div class="word">AJAMAT</div>
                    <span class="tag">Immobilier · Hôtels · Véhicules</span>
                </div>
            </div>
            <nav aria-label="Navigation principale">
                <a href="<?= base_url('accueil') ?>">Accueil</a>
                <a href="<?= base_url('proprietes') ?>">Propriétés</a>
                <a href="<?= base_url('contact') ?>">Contact</a>
                <a href="<?= base_url('logout') ?>" onclick="return confirm('Voulez-vous vous déconnecter ?');">Déconnexion</a>
            </nav>
        </div>
    </header>

    <?php if ($partenaireSansAgence): ?>
    <div class="container mt-4">
        <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2 shadow-sm">
            <div>
                <h4 class="mb-1">Bienvenue <?= esc($prenomCompte) ?> !</h4>
                <p class="mb-0">Votre compte est actif. Créez votre agence pour publier vos premières offres.</p>
            </div>
            <button type="button" class="btn btn-primary" data-modal="modalAddAgence">🏢 Créer votre agence</button>
        </div>
    </div>
    <?php endif; ?>

    <div id="zoneToasts" aria-live="polite" style="position:fixed;top:76px;right:16px;z-index:2000;display:flex;flex-direction:column;gap:8px;max-width:min(420px,calc(100vw - 32px))"></div>

    <main class="container my-4 my-md-5">
        <?php
        $flashs = ['success' => 'success', 'message' => 'success', 'info' => 'info', 'warning' => 'warning', 'error' => 'danger', 'errors' => 'danger'];
        foreach ($flashs as $cle => $couleurFlash):
            $msgFlash = session()->getFlashdata($cle);
            if (empty($msgFlash)) { continue; }
            if (is_array($msgFlash)) { $msgFlash = implode(' · ', $msgFlash); }
        ?>
        <div class="alert alert-<?= $couleurFlash ?> alert-dismissible fade show shadow-sm" role="alert" id="flashMessage">
            <?= esc($msgFlash) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
        <?php endforeach; ?>

        <?php if ($estAgenceConnectee): ?>

        <div class="partner-workspace">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h2 class="mb-1">Espace de <?= esc($agenceConnectee['nom']) ?></h2>
                    <p class="text-muted mb-0">Gérez vos offres, vos réservations et vos clients.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-secondary btn-sm" data-modal="modalEditProfile">⚙️ Modifier le profil</button>
                    <button type="button" class="btn btn-primary btn-sm" data-modal="modalAddProperty">+ Ajouter une offre</button>
                </div>
            </div>

            <!-- INDICATEURS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="val"><?= count($mesBiens) ?></div>
                    <div class="lbl">Annonces actives</div>
                </div>
                <div class="stat-card">
                    <div class="val" id="statATraiter"><?= $nbEnAttente ?></div>
                    <div class="lbl">Demandes à traiter</div>
                </div>
                <div class="stat-card">
                    <div class="val" id="statConfirmees"><?= $nbConfirmees ?></div>
                    <div class="lbl">Réservations confirmées</div>
                </div>
                <div class="stat-card">
                    <div class="val" style="font-size:1.5rem"><?= $fcfa($caEstime) ?></div>
                    <div class="lbl">Montants encaissés</div>
                </div>
            </div>

            <!-- ONGLETS -->
            <div class="partner-nav-tabs" role="tablist" aria-label="Sections de l'espace partenaire">
                <button type="button" role="tab" class="partner-tab-btn active" data-tab="annonces">🏠 Mes annonces</button>
                <button type="button" role="tab" class="partner-tab-btn" data-tab="reservations">
                    📅 Réservations <span class="tab-count" id="tabCount"<?= $nbEnAttente ? '' : ' hidden' ?>><?= $nbEnAttente ?></span>
                </button>
                <button type="button" role="tab" class="partner-tab-btn" data-tab="calendrier">📆 Calendrier</button>
                <button type="button" role="tab" class="partner-tab-btn" data-tab="clients">👥 Clients et avis</button>
                <button type="button" role="tab" class="partner-tab-btn" data-tab="finances">💳 Paiements</button>
                <!-- <button type="button" role="tab" class="partner-tab-btn" data-tab="abonnement">⚡ Abonnement</button> -->
            </div>

            <!-- 1. MES ANNONCES -->
            <div id="tab-annonces" class="dashboard-section active-section" role="tabpanel">
                <div class="admin-list-container">
                    <h3 class="mb-3 h4">Vos offres publiées</h3>

                    <div class="toolbar">
                        <input type="search" id="rechercheAnnonce" class="form-control" placeholder="Rechercher un titre, une ville…" aria-label="Rechercher une annonce">
                        <select id="filtreCategorie" class="form-select" aria-label="Filtrer par secteur">
                            <option value="">Tous les secteurs</option>
                            <?php foreach (array_unique(array_filter(array_column($mesBiens, 'categorie'))) as $cat): ?>
                            <option value="<?= esc(strtolower($cat)) ?>"><?= esc($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Offre</th>
                                    <th>Secteur</th>
                                    <th>Ville</th>
                                    <th>Statut</th>
                                    <th>Prix</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="annoncesBody">
                                <?php if (empty($mesBiens)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Aucune annonce pour le moment. Cliquez sur « Ajouter une offre » pour commencer.</td></tr>
                                <?php else: foreach ($mesBiens as $p): $img = $imageUrl($p); ?>
                                <tr class="annonce-row"
                                    data-search="<?= esc(strtolower(($p['titre'] ?? '') . ' ' . ($p['ville'] ?? '') . ' ' . ($p['quartier'] ?? ''))) ?>"
                                    data-cat="<?= esc(strtolower($p['categorie'] ?? '')) ?>">
                                    <td data-label="Offre">
                                        <div class="property-admin-info">
                                            <div class="property-admin-image">
                                                <?php if ($img): ?>
                                                <img src="<?= esc($img) ?>" alt="" loading="lazy" decoding="async" fetchpriority="low" width="56" height="56">
                                                <?php else: ?>🏠<?php endif; ?>
                                            </div>
                                            <div>
                                                <strong><?= esc($p['titre'] ?? '') ?></strong>
                                                <small><?= esc(trim(($p['quartier'] ?? '') . ' ' . ($p['adresse'] ?? ''))) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Secteur"><strong><?= esc($p['categorie'] ?? '') ?></strong></td>
                                    <td data-label="Ville"><?= esc(strtoupper($p['ville'] ?? '')) ?></td>
                                    <td data-label="Statut"><span class="badge bg-success"><?= esc($p['statut'] ?? 'disponible') ?></span></td>
                                    <td data-label="Prix">
                                        <strong><?= number_format((float) ($p['prix'] ?? 0), 0, ',', ' ') ?> FCFA</strong>
                                        <span class="price-unit">/ <?= esc($unitePrix($p)) ?></span>
                                    </td>
                                    <td data-label="Actions">
                                        <button type="button" class="btn-sm-action btn-secondary"
                                            data-bien='<?= json_encode(array_intersect_key($p, $champsModif), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>'
                                            data-action="modifier">✏️ Modifier</button>
                                    </td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="pagination-bar">
                        <span class="text-muted small" id="annoncesInfo"></span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-secondary btn-sm" id="annoncesPrec">← Précédent</button>
                            <button type="button" class="btn btn-secondary btn-sm" id="annoncesSuiv">Suivant →</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. RÉSERVATIONS -->
            <div id="tab-reservations" class="dashboard-section" role="tabpanel">
                <div class="admin-list-container">
                    <h3 class="mb-3 h4">Suivi des réservations</h3>

                    <?php if (empty($mesReservations)): ?>
                        <div class="alert alert-light border text-center py-4 text-muted mb-0">Aucune demande reçue pour le moment. Elles apparaîtront ici dès qu'un client réservera une de vos offres.</div>
                    <?php else: ?>
                        <div class="toolbar" id="filtresReservations">
                            <button type="button" class="chip active" data-filtre="">Toutes (<?= count($mesReservations) ?>)</button>
                            <button type="button" class="chip" data-filtre="a-traiter">À traiter (<?= $nbEnAttente ?>)</button>
                            <button type="button" class="chip" data-filtre="paiement">En attente de paiement (<?= $nbAttentePaiement ?>)</button>
                            <button type="button" class="chip" data-filtre="confirme">Confirmées (<?= $nbConfirmees ?>)</button>
                        </div>

                        <div id="listeReservations">
                        <?php foreach ($mesReservations as $r):
                            $st   = strtolower(trim($r['statut']));
                            [$lib, $couleur] = $statutsRes[$st];
                            $groupe = in_array($st, $statutsAValider, true) ? 'a-traiter' : (in_array($st, $statutsAttentePaiement, true) ? 'paiement' : (in_array($st, $statutsPayes, true) ? 'confirme' : 'autre'));
                            $nj   = $nbJours($r['date_debut'] ?? null, $r['date_fin'] ?? null);
                        ?>
                            <div class="res-item d-flex justify-content-between align-items-center flex-wrap gap-3" data-groupe="<?= $groupe ?>">
                                <div>
                                    <strong><?= esc($r['titre']) ?></strong>
                                    <span class="badge res-badge bg-<?= $couleur ?><?= $couleur === 'warning' ? ' text-dark' : '' ?> ms-2"><?= esc($lib) ?></span>
                                    <div class="res-meta mt-1">
                                        👤 <?= esc($r['client_nom'] ?? 'Client') ?> · 📞 <?= esc($r['client_telephone'] ?: '—') ?>
                                    </div>
                                    <div class="res-dates mt-1">
                                        📅 Du <?= esc($r['date_debut'] ?: 'non précisé') ?> au <?= esc($r['date_fin'] ?: 'non précisé') ?>
                                        <?php if ($nj > 0 && in_array($unitePrix($r), ['nuit', 'jour'], true)): ?>
                                            · <?= $nj ?> <?= $unitePrix($r) === 'nuit' ? 'nuit(s)' : 'jour(s)' ?>
                                            · Total estimé : <?= $fcfa(((float) ($r['prix'] ?? 0)) * $nj) ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($r['message'])): ?><div class="res-meta mt-1">💬 <?= esc($r['message']) ?></div><?php endif; ?>
                                    <?php $pay = $paiementParRes[(int) $r['id']] ?? null;
                                    if ($pay && !empty($pay['token'])): $lienPaiement = base_url('paiement/' . $pay['token']); ?>
                                    <div class="bloc-paiement mt-1">
                                        <div class="res-meta">💳 À payer : <strong><?= $fcfa($pay['montant'] ?? 0) ?></strong> · statut du paiement : <?= esc($pay['statut'] ?? '') ?></div>
                                        <div class="mt-1 d-flex gap-2 flex-wrap align-items-center">
                                            <input type="text" class="form-control form-control-sm" style="max-width:320px" readonly value="<?= esc($lienPaiement) ?>" onfocus="this.select()" aria-label="Lien de paiement">
                                            <button type="button" class="btn-sm-action btn-secondary" data-copier="<?= esc($lienPaiement) ?>">Copier le lien</button>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($r['montant'] > 0 && !$pay): ?><div class="res-meta mt-1">💰 Montant : <strong><?= $fcfa($r['montant']) ?></strong></div><?php endif; ?>
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-wrap res-actions">
                                    <?php if (in_array($st, $statutsAValider, true)): ?>
                                    <form method="post" action="<?= $routeAccepter . '/' . $r['id'] ?>" class="action-form d-flex gap-2 align-items-center flex-wrap" data-resultat="accepte"<?= $reservationsEnAjax ? ' data-ajax="1"' : '' ?>
                                          onsubmit="return confirm('Accepter cette demande ? Le lien de paiement sera généré pour le client.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-sm-action btn-accepter">✓ Accepter</button>
                                    </form>
                                    <form method="post" action="<?= $routeRefuser . '/' . $r['id'] ?>" class="action-form" data-resultat="supprime"<?= $reservationsEnAjax ? ' data-ajax="1"' : '' ?>
                                          onsubmit="return confirm('Refuser cette demande ?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-sm-action btn-refuser">✕ Refuser</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 3. CALENDRIER -->
            <div id="tab-calendrier" class="dashboard-section" role="tabpanel">
                <div class="admin-list-container">
                    <h3 class="mb-3 h4">Calendrier des disponibilités</h3>
                    <?php if (empty($calendrierData)): ?>
                        <div class="alert alert-light border text-center py-4 text-muted mb-0">Aucune période réservée. Vos offres sont toutes disponibles.</div>
                    <?php else: ?>
                        <div class="cal-head">
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-secondary btn-sm" id="calPrec" aria-label="Mois précédent">←</button>
                                <strong id="calTitre" style="min-width:140px;text-align:center"></strong>
                                <button type="button" class="btn btn-secondary btn-sm" id="calSuiv" aria-label="Mois suivant">→</button>
                            </div>
                            <select id="calBien" class="form-select" style="max-width:260px" aria-label="Filtrer par offre">
                                <option value="">Toutes les offres</option>
                                <?php foreach (array_unique(array_column($calendrierData, 'bien')) as $b): ?>
                                <option value="<?= esc($b) ?>"><?= esc($b) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="legend mb-2">
                            <span><i style="background:#fdecea"></i>Réservé</span>
                            <span><i style="background:#fff7e0"></i>En attente</span>
                            <span><i style="background:#fff"></i>Disponible</span>
                        </div>
                        <div class="cal-grid" id="calGrille"></div>
                        <div id="calDetail" class="mt-3 p-3 rounded border bg-light small" style="display:none"></div>

                        <h4 class="h5 mt-4 mb-2">Périodes réservées</h4>
                        <div id="calListe">
                        <?php foreach ($calendrierData as $c): ?>
                            <div class="res-item">
                                <strong><?= esc($c['bien']) ?></strong>
                                <span class="badge bg-secondary ms-2"><?= esc($c['libelle']) ?></span>
                                <div class="res-dates mt-1">📅 Du <?= esc($c['debut']) ?> au <?= esc($c['fin']) ?></div>
                                <div class="res-meta">👤 <?= esc($c['client'] ?: 'Client') ?><?php if ($c['tel']): ?> · 📞 <?= esc($c['tel']) ?><?php endif; ?><?php if ($c['email']): ?> · ✉️ <?= esc($c['email']) ?><?php endif; ?></div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 4. CLIENTS ET AVIS -->
            <div id="tab-clients" class="dashboard-section" role="tabpanel">
                <div class="admin-list-container">
                    <h3 class="mb-3 h4">Vos clients</h3>
                    <?php if (empty($clients)): ?>
                        <div class="alert alert-light border text-center py-4 text-muted">Aucun client pour le moment.</div>
                    <?php else: ?>
                        <div class="mb-4">
                        <?php foreach ($clients as $c): $wa = $whatsapp($c['tel']); ?>
                            <div class="res-item">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div>
                                        <strong>👤 <?= esc($c['nom']) ?></strong>
                                        <div class="res-meta mt-1">
                                            📞 <?= esc($c['tel'] ?: 'Non renseigné') ?>
                                            <?php if (!empty($c['email'])): ?> · ✉️ <a href="mailto:<?= esc($c['email']) ?>"><?= esc($c['email']) ?></a><?php endif; ?>
                                            <?php if (!empty($c['ville'])): ?> · 📍 <?= esc($c['ville']) ?><?php endif; ?>
                                        </div>
                                    </div>
                                   
                                </div>
                                <details class="mt-2">
                                    <summary class="small fw-semibold" style="cursor:pointer">Voir l'historique des demandes</summary>
                                    <ul class="list-unstyled small mt-2 mb-0">
                                    <?php foreach ($c['demandes'] as $d): ?>
                                        <li class="py-1 border-top">
                                            <strong><?= esc($d['bien']) ?></strong> · <?= esc($d['statut']) ?><br>
                                            📅 Du <?= esc($d['debut'] ?: 'non précisé') ?> au <?= esc($d['fin'] ?: 'non précisé') ?>
                                            <?php if (!empty($d['message'])): ?><br>💬 <?= esc($d['message']) ?><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                    </ul>
                                </details>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <h3 class="mb-3 h4">Avis clients</h3>
                    <?php if (empty($avis)): ?>
                        <div class="alert alert-light border text-center py-4 text-muted mb-0">Aucun avis pour le moment. Les clients pourront noter leur séjour ou leur location une fois la prestation terminée.</div>
                    <?php else: foreach ($avis as $a): ?>
                        <div class="res-item">
                            <strong><?= esc($a['client_nom'] ?? 'Client') ?></strong>
                            <span class="ms-2"><?= str_repeat('★', (int) ($a['note'] ?? 0)) . str_repeat('☆', 5 - (int) ($a['note'] ?? 0)) ?></span>
                            <p class="mb-0 mt-1 text-muted"><?= esc($a['commentaire'] ?? '') ?></p>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- 5. PAIEMENTS -->
            <div id="tab-finances" class="dashboard-section" role="tabpanel">
                <div class="admin-list-container">
                    <h3 class="mb-3 h4">Paiements et commissions</h3>
                    <?php if (empty($paiements)): ?>
                        <div class="alert alert-light border text-center py-4 text-muted mb-0">Aucune transaction enregistrée pour le moment.</div>
                    <?php else: ?>
                        <div class="admin-table-wrapper">
                            <table class="admin-table">
                                <thead><tr><th>Date</th><th>Référence</th><th>Moyen</th><th>Montant</th><th>Statut</th></tr></thead>
                                <tbody>
                                <?php foreach ($paiements as $pa): ?>
                                    <tr>
                                        <td data-label="Date"><?= esc($pa['created_at'] ?? '') ?></td>
                                        <td data-label="Référence"><?= esc($pa['reference'] ?? $pa['token'] ?? '—') ?></td>
                                        <td data-label="Moyen"><?= esc($pa['moyen'] ?? '—') ?></td>
                                        <td data-label="Montant"><strong><?= $fcfa($pa['montant'] ?? 0) ?></strong></td>
                                        <td data-label="Statut"><span class="badge bg-secondary"><?= esc($pa['statut'] ?? '') ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 6. ABONNEMENT ET NOTIFICATIONS -->
            <!-- <div id="tab-abonnement" class="dashboard-section" role="tabpanel">
                <div class="admin-list-container">
                    <form method="post" action="<?= $routeAbonnement ?>" id="formAbonnement">
                        <?= csrf_field() ?>

                        <div class="abo-step">1 · Choisissez votre formule</div>
                        <div class="plan-grid">
                        <?php foreach ($formules as $cle => [$nomFormule, $avantages]): $actuelle = ($formule === $cle); ?>
                            <div class="opt plan">
                                <input type="radio" name="formule" id="f-<?= $cle ?>" value="<?= $cle ?>"
                                       data-prix="<?= (int) $tarifs[$cle] ?>" data-nom="<?= esc($nomFormule) ?>"<?= $actuelle ? ' checked disabled' : '' ?>>
                                <label for="f-<?= $cle ?>">
                                    <strong><?= esc($nomFormule) ?></strong>
                                    <?php if ($actuelle): ?><span class="badge bg-success ms-1">Actuelle</span><?php endif; ?>
                                    <div class="plan-prix"><?= $tarifs[$cle] > 0 ? $fcfa($tarifs[$cle]) . ' <small>/ mois</small>' : 'Gratuit' ?></div>
                                    <ul><?php foreach ($avantages as $av): ?><li><?= esc($av) ?></li><?php endforeach; ?></ul>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        </div>

                        <div id="blocPaiement" hidden>
                            <div class="abo-step">2 · Moyen de paiement</div>
                            <div class="pay-grid">
                            <?php foreach ($moyensPaiement as $cle => [$nomMoyen, $ico, $besoinTel]): ?>
                                <div class="opt pay-opt">
                                    <input type="radio" name="moyen" id="m-<?= $cle ?>" value="<?= $cle ?>" data-tel="<?= $besoinTel ? '1' : '0' ?>" data-nom="<?= esc($nomMoyen) ?>">
                                    <label for="m-<?= $cle ?>"><span class="ico" aria-hidden="true"><?= $ico ?></span><?= esc($nomMoyen) ?></label>
                                </div>
                            <?php endforeach; ?>
                            </div>

                            <div id="blocTel" class="mt-3" hidden>
                                <label class="form-label small fw-bold" for="aboTel">Numéro du compte à débiter</label>
                                <input type="tel" name="telephone_paiement" id="aboTel" class="form-control" style="max-width:300px"
                                       placeholder="+221 77 000 00 00" value="<?= esc($telephoneCompte) ?>" autocomplete="tel">
                            </div>

                            <div class="abo-recap" aria-live="polite">
                                <div id="aboRecap" class="small text-muted">Sélectionnez un moyen de paiement.</div>
                                <button type="submit" class="btn btn-primary mt-2" id="aboSubmit" disabled>Payer et activer la formule</button>
                            </div>
                        </div>
                    </form>

                    <div class="abo-step">Notifications</div>
                    <ul class="list-unstyled mb-0">
                        <?php if ($nbEnAttente): ?>
                        <li class="py-2 border-bottom small">🔔 <?= $nbEnAttente ?> demande(s) de réservation attendent votre réponse.</li>
                        <?php endif; ?>
                        <?php foreach (array_slice($notifications, 0, 10) as $notif): ?>
                        <li class="py-2 border-bottom text-muted small">🔔 <?= esc($notif['message'] ?? '') ?></li>
                        <?php endforeach; ?>
                        <?php if (!$nbEnAttente && empty($notifications)): ?>
                        <li class="py-2 text-muted small">Aucune nouvelle notification.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div> -->
        </div>
        <?php endif; ?>

        <!-- AGENCES PARTENAIRES -->
        <h3 class="mt-5 mb-3">Les agences partenaires</h3>
        <div class="agence-grid mb-5">
            <?php foreach ($agences ?? [] as $agence): ?>
            <div class="agence-card">
                <div class="agence-header"><span class="badge-verified">✓ Active</span></div>
                <div class="agence-body">
                    <div class="agence-profile">
                        <div class="agence-logo" aria-hidden="true">🏢</div>
                        <h4 class="agence-name"><?= esc($agence['nom']) ?></h4>
                    </div>
                    <?php if (!empty($agence['description'])): ?>
                    <p class="agence-desc"><?= esc($agence['description']) ?></p>
                    <?php endif; ?>
                    <div class="info-item"><span>📍</span><span><?= esc($agence['ville'] ?? '') ?></span></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php if ($estAgenceConnectee): ?>
    <!-- MODAL : AJOUTER UNE OFFRE -->
    <div class="modal fade" id="modalAddProperty" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" method="post" action="<?= $routeAjoutBien ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="agence_id" value="<?= (int) $agenceConnecteeId ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-white mb-0">Ajouter une offre</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Titre *</label><input type="text" name="titre" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Secteur *</label>
                            <input type="text" name="categorie" class="form-control" list="listeSecteurs" required placeholder="Ex. : Appartement, Hôtel, Voiture">
                        </div>
                        <div class="col-md-6"><label class="form-label">Statut</label>
                            <select name="statut" class="form-select"><option value="disponible">Disponible</option><option value="indisponible">Indisponible</option></select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Ville *</label><input type="text" name="ville" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Quartier</label><input type="text" name="quartier" class="form-control"></div>
                        <div class="col-12"><label class="form-label">Adresse</label><input type="text" name="adresse" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Prix (FCFA) *</label><input type="number" min="0" step="1" name="prix" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Unité du prix</label>
                            <select name="unite_prix" class="form-select"><option value="mois">par mois</option><option value="nuit">par nuit</option><option value="jour">par jour</option><option value="semaine">par semaine</option></select>
                        </div>
                        <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
                        <div class="col-12"><label class="form-label">Photo principale</label><input type="file" name="image" accept="image/*" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer l'offre</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL : MODIFIER UNE OFFRE -->
    <div class="modal fade" id="modalEditProperty" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" method="post" id="formEditProperty" action="<?= $routeModifBien ?>" data-base="<?= $routeModifBien ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title text-white mb-0">Modifier l'offre</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Titre *</label><input type="text" name="titre" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Secteur *</label><input type="text" name="categorie" class="form-control" list="listeSecteurs" required></div>
                        <div class="col-md-6"><label class="form-label">Statut</label>
                            <select name="statut" class="form-select"><option value="disponible">Disponible</option><option value="indisponible">Indisponible</option></select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Ville *</label><input type="text" name="ville" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Quartier</label><input type="text" name="quartier" class="form-control"></div>
                        <div class="col-12"><label class="form-label">Adresse</label><input type="text" name="adresse" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Prix (FCFA) *</label><input type="number" min="0" step="1" name="prix" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Unité du prix</label>
                            <select name="unite_prix" class="form-select"><option value="mois">par mois</option><option value="nuit">par nuit</option><option value="jour">par jour</option><option value="semaine">par semaine</option></select>
                        </div>
                        <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
                        <div class="col-12"><label class="form-label">Nouvelle photo (laisser vide pour garder l'actuelle)</label><input type="file" name="image" accept="image/*" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                </div>
            </form>
        </div>
    </div>

    <datalist id="listeSecteurs">
        <option value="Appartement"><option value="Villa"><option value="Maison"><option value="Bureau"><option value="Terrain">
        <option value="Hôtel"><option value="Résidence meublée"><option value="Voiture"><option value="4x4"><option value="Minibus">
    </datalist>

    <!-- MODAL : MODIFIER LE PROFIL -->
    <div class="modal fade" id="modalEditProfile" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= $routeModifProfil ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title text-white mb-0">Modifier mon profil</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Prénom</label><input type="text" name="prenom" class="form-control" value="<?= esc($prenomCompte) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Nom</label><input type="text" name="nom" class="form-control" value="<?= esc($nomCompte) ?>"></div>
                        <div class="col-12"><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" value="<?= esc($emailCompte) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Téléphone</label><input type="tel" name="telephone" class="form-control" value="<?= esc($telephoneCompte) ?>"></div>
                        <div class="col-md-6"><label class="form-label">Ville</label><input type="text" name="ville" class="form-control" value="<?= esc($villeCompte) ?>"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($partenaireSansAgence): ?>
    <!-- MODAL : CRÉER UNE AGENCE -->
    <div class="modal fade" id="modalAddAgence" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="<?= $routeAjoutAgence ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id_user" value="<?= (int) $userId ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-white mb-0">Créer votre agence</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Nom de l'agence *</label><input type="text" name="nom" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Ville *</label><input type="text" name="ville" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Téléphone</label><input type="tel" name="telephone" class="form-control"></div>
                        <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer l'agence</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Données du calendrier : un seul bloc JSON -->
    <script type="application/json" id="donneesCalendrier"><?= json_encode($calendrierData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>
    <script>
    (function () {
        'use strict';

        /* ---------- Outils généraux ---------- */
        window.ouvrirModal = function (id) {
            var el = document.getElementById(id);
            if (!el) {
                alert('La fenêtre « ' + id + ' » est introuvable dans cette page.');
                return;
            }
            if (!window.bootstrap) { alert('Bootstrap n\'est pas chargé (vérifiez la connexion Internet).'); return; }
            bootstrap.Modal.getOrCreateInstance(el).show();
        };

        document.addEventListener('click', function (e) {
            var m = e.target.closest('[data-modal]');
            if (m) { e.preventDefault(); ouvrirModal(m.dataset.modal); return; }

            var t = e.target.closest('.partner-tab-btn[data-tab]');
            if (t) { switchPartnerTab(t.dataset.tab, t); return; }

            var cp = e.target.closest('[data-copier]');
            if (cp) {
                var lien = cp.dataset.copier;
                (navigator.clipboard ? navigator.clipboard.writeText(lien) : Promise.reject()).then(function () { cp.textContent = 'Lien copié ✓'; })
                    .catch(function () { window.prompt('Copiez ce lien :', lien); });
                return;
            }

            var mod = e.target.closest('[data-action="modifier"]');
            if (mod) {
                if (typeof window.gererClicModification === 'function') { window.gererClicModification(mod); }
            }
        });

        var debounce = function (fn, ms) {
            var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); };
        };

        /* ---------- Onglets (mémorisés dans l'URL : #reservations) ---------- */
        var calendrierPret = false;

        window.switchPartnerTab = function (tabId, btn) {
            document.querySelectorAll('.dashboard-section').forEach(function (s) { s.classList.remove('active-section'); });
            document.querySelectorAll('.partner-tab-btn').forEach(function (b) {
                b.classList.remove('active'); b.setAttribute('aria-selected', 'false');
            });
            var cible = document.getElementById('tab-' + tabId);
            if (!cible) { return; }
            cible.classList.add('active-section');
            if (!btn) { btn = document.querySelector('.partner-tab-btn[data-tab="' + tabId + '"]'); }
            if (btn) { btn.classList.add('active'); btn.setAttribute('aria-selected', 'true'); btn.scrollIntoView({ inline: 'center', block: 'nearest' }); }
            if (history.replaceState) { history.replaceState(null, '', '#' + tabId); }
            if (tabId === 'calendrier' && !calendrierPret) { calendrierPret = true; initCalendrier(); }
        };

        var hash = location.hash.replace('#', '');
        var memo = null;
        try { memo = sessionStorage.getItem('ajamatOnglet'); sessionStorage.removeItem('ajamatOnglet'); } catch (e) {}
        if (!hash && memo) { hash = memo; }
        if (hash && document.getElementById('tab-' + hash)) { switchPartnerTab(hash); }

        function toast(message, type) {
            var zone = document.getElementById('zoneToasts'); if (!zone) { alert(message); return; }
            var d = document.createElement('div');
            d.className = 'alert alert-' + (type || 'success') + ' shadow mb-0';
            d.setAttribute('role', 'alert');
            d.textContent = message;
            zone.appendChild(d);
            setTimeout(function () { d.remove(); }, 7000);
        }

        function majCsrf(token) {
            var meta = document.querySelector('meta[name="csrf-name"]');
            if (!token || !meta) { return; }
            document.querySelectorAll('input[type="hidden"][name="' + meta.content + '"]').forEach(function (i) { i.value = token; });
        }

        function recompter() {
            var items = document.querySelectorAll('#listeReservations .res-item');
            var n = { 'a-traiter': 0, 'paiement': 0, 'confirme': 0 };
            items.forEach(function (it) { if (n.hasOwnProperty(it.dataset.groupe)) { n[it.dataset.groupe]++; } });
            var st = document.getElementById('statATraiter'); if (st) { st.textContent = n['a-traiter']; }
            var sc = document.getElementById('statConfirmees'); if (sc) { sc.textContent = n['confirme']; }
            var tc = document.getElementById('tabCount'); if (tc) { tc.textContent = n['a-traiter']; tc.hidden = n['a-traiter'] === 0; }
            document.querySelectorAll('#filtresReservations .chip').forEach(function (c) {
                var f = c.dataset.filtre, v = f === '' ? items.length : n[f];
                if (v !== undefined) { c.textContent = c.textContent.replace(/\(\d+\)\s*$/, '(' + v + ')'); }
            });
        }

        /* Affiche le lien de paiement dans la carte juste après l'acceptation */
        function afficherLienPaiement(carte, lien, montant) {
            if (!carte || !lien || carte.querySelector('.bloc-paiement')) { return; }

            var bloc = document.createElement('div');
            bloc.className = 'bloc-paiement mt-1';

            var info = document.createElement('div');
            info.className = 'res-meta';
            info.textContent = '💳 À payer : ' + (montant ? montant + ' FCFA' : '') + ' · lien de paiement :';

            var ligne = document.createElement('div');
            ligne.className = 'mt-1 d-flex gap-2 flex-wrap align-items-center';

            var inp = document.createElement('input');
            inp.type = 'text'; inp.readOnly = true; inp.value = lien;
            inp.className = 'form-control form-control-sm'; inp.style.maxWidth = '320px';
            inp.setAttribute('aria-label', 'Lien de paiement');
            inp.addEventListener('focus', function () { this.select(); });

            var cp = document.createElement('button');
            cp.type = 'button'; cp.className = 'btn-sm-action btn-secondary';
            cp.textContent = 'Copier le lien'; cp.dataset.copier = lien;

            ligne.appendChild(inp); ligne.appendChild(cp);
            bloc.appendChild(info); bloc.appendChild(ligne);
            carte.firstElementChild.appendChild(bloc);
        }

        function traiterEnAjax(f) {
            var bouton = f.querySelector('button[type="submit"]');
            var texte = bouton ? bouton.textContent : '';
            if (bouton) { bouton.disabled = true; bouton.textContent = 'Traitement…'; }
            var carte = f.closest('.res-item');

            fetch(f.action, {
                method: 'POST',
                body: new FormData(f),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            }).then(function (rep) {
                return rep.text().then(function (txt) {
                    var data = null;
                    try { data = JSON.parse(txt); } catch (e) {}
                    return { ok: rep.ok, status: rep.status, data: data };
                });
            }).then(function (r) {
                if (!r.data) {
                    throw new Error(r.status === 404 ? 'Route introuvable (404) : vérifiez Routes.php.' : 'Réponse inattendue du serveur (code ' + r.status + '). Rechargez la page.');
                }
                majCsrf(r.data.csrf);
                if (!r.data.success) { throw new Error(r.data.message || 'Opération impossible.'); }

                toast(r.data.message || 'Opération réussie.', 'success');

                if (f.dataset.resultat === 'supprime' && carte) {
                    carte.remove();
                } else if (carte) {
                    // Acceptée : en attente de paiement (et non « validée »)
                    var badge = carte.querySelector('.res-badge');
                    if (badge) { badge.className = 'badge res-badge bg-info ms-2'; badge.textContent = 'Acceptée · en attente de paiement'; }
                    carte.dataset.groupe = 'paiement';
                    carte.querySelectorAll('.action-form').forEach(function (x) { x.remove(); });
                    afficherLienPaiement(carte, r.data.lien, r.data.montant);
                }
                recompter();
            }).catch(function (err) {
                toast(err.message, 'danger');
                if (bouton) { bouton.disabled = false; bouton.textContent = texte; }
            });
        }

        document.addEventListener('submit', function (e) {
            var f = e.target.closest('.action-form'); if (!f) { return; }
            if (e.defaultPrevented) { return; }   // « Annuler » dans la confirmation
            if (f.dataset.ajax === '1') { e.preventDefault(); traiterEnAjax(f); return; }
            try { sessionStorage.setItem('ajamatOnglet', 'reservations'); } catch (x) {}
            var b = f.querySelector('button[type="submit"]');
            if (b) { setTimeout(function () { b.disabled = true; b.textContent = 'Traitement…'; }, 0); }
        });

        var flash = document.getElementById('flashMessage');
        if (flash) { flash.scrollIntoView({ block: 'center' }); setTimeout(function () { if (window.bootstrap) { bootstrap.Alert.getOrCreateInstance(flash).close(); } }, 8000); }

        /* Modification d'une offre : remplit le formulaire avec les données du bien */
        window.gererClicModification = function (btn) {
            var bien = {};
            try { bien = JSON.parse(btn.dataset.bien || '{}'); } catch (e) { alert('Données du bien illisibles.'); return; }
            var form = document.getElementById('formEditProperty');
            if (!form) { alert('Le formulaire de modification est introuvable.'); return; }
            form.action = form.dataset.base.replace(/\/$/, '') + '/' + bien.id;
            Object.keys(bien).forEach(function (k) {
                var champ = form.elements[k];
                if (champ && champ.type !== 'file' && champ.type !== 'hidden') { champ.value = bien[k] == null ? '' : bien[k]; }
            });
            ouvrirModal('modalEditProperty');
        };

        /* ---------- Annonces : recherche + filtre + pagination (côté navigateur) ---------- */
        var lignes = Array.prototype.slice.call(document.querySelectorAll('.annonce-row'));
        var PAR_PAGE = 8, page = 1;
        var champ = document.getElementById('rechercheAnnonce');
        var filtreCat = document.getElementById('filtreCategorie');
        var info = document.getElementById('annoncesInfo');
        var btnPrec = document.getElementById('annoncesPrec');
        var btnSuiv = document.getElementById('annoncesSuiv');

        function rendreAnnonces() {
            if (!lignes.length) { if (info) { info.textContent = ''; } if (btnPrec) { btnPrec.disabled = btnSuiv.disabled = true; } return; }
            var q = (champ.value || '').toLowerCase().trim();
            var cat = filtreCat.value;
            var visibles = lignes.filter(function (l) {
                return (!q || l.dataset.search.indexOf(q) !== -1) && (!cat || l.dataset.cat === cat);
            });
            var pages = Math.max(1, Math.ceil(visibles.length / PAR_PAGE));
            if (page > pages) { page = pages; }
            var debut = (page - 1) * PAR_PAGE;
            lignes.forEach(function (l) { l.style.display = 'none'; });
            visibles.slice(debut, debut + PAR_PAGE).forEach(function (l) { l.style.display = ''; });
            info.textContent = visibles.length ? ('Page ' + page + ' sur ' + pages + ' · ' + visibles.length + ' offre(s)') : 'Aucun résultat';
            btnPrec.disabled = page <= 1;
            btnSuiv.disabled = page >= pages;
        }
        if (champ) {
            champ.addEventListener('input', debounce(function () { page = 1; rendreAnnonces(); }, 200));
            filtreCat.addEventListener('change', function () { page = 1; rendreAnnonces(); });
            btnPrec.addEventListener('click', function () { page--; rendreAnnonces(); });
            btnSuiv.addEventListener('click', function () { page++; rendreAnnonces(); });
            rendreAnnonces();
        }

        /* ---------- Réservations : filtres ---------- */
        var filtres = document.getElementById('filtresReservations');
        if (filtres) {
            filtres.addEventListener('click', function (e) {
                var chip = e.target.closest('.chip'); if (!chip) { return; }
                filtres.querySelectorAll('.chip').forEach(function (c) { c.classList.remove('active'); });
                chip.classList.add('active');
                var f = chip.dataset.filtre;
                document.querySelectorAll('#listeReservations .res-item').forEach(function (it) {
                    it.style.display = (!f || it.dataset.groupe === f) ? '' : 'none';
                });
            });
        }

        /* ---------- Abonnement : formule + moyen de paiement ---------- */
        var formAbo = document.getElementById('formAbonnement');
        if (formAbo) {
            var blocPaiement = document.getElementById('blocPaiement'),
                blocTel = document.getElementById('blocTel'),
                recap = document.getElementById('aboRecap'),
                btnAbo = document.getElementById('aboSubmit'),
                telAbo = document.getElementById('aboTel');
            var fmt = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' FCFA'; };

            formAbo.addEventListener('change', function () {
                var fo = formAbo.querySelector('input[name="formule"]:checked:not(:disabled)');
                var mo = formAbo.querySelector('input[name="moyen"]:checked');
                blocPaiement.hidden = !(fo && Number(fo.dataset.prix) > 0);
                if (blocPaiement.hidden) { return; }
                var besoinTel = mo && mo.dataset.tel === '1';
                blocTel.hidden = !besoinTel;
                telAbo.required = !!besoinTel;
                btnAbo.disabled = !mo;
                recap.textContent = mo
                    ? 'Formule ' + fo.dataset.nom + ' · ' + fmt(fo.dataset.prix) + ' / mois · via ' + mo.dataset.nom
                    : 'Sélectionnez un moyen de paiement.';
            });
            formAbo.addEventListener('submit', function () {
                btnAbo.disabled = true; btnAbo.textContent = 'Redirection…';
            });
        }

        /* ---------- Calendrier (construit seulement à la première ouverture) ---------- */
        function initCalendrier() {
            var brut = document.getElementById('donneesCalendrier');
            var grille = document.getElementById('calGrille');
            if (!brut || !grille) { return; }

            var periodes = [];
            try { periodes = JSON.parse(brut.textContent); } catch (e) { return; }

            var inactifs = ['refuse', 'annule', 'termine'];
            var enAttente = ['reserve', 'en_attente', 'accepte', 'acceptee', 'attente_paiement'];
            var mois = new Date(); mois.setDate(1);
            var futures = periodes.filter(function (p) { return inactifs.indexOf(p.statut) === -1 && new Date(p.fin) >= new Date(new Date().toDateString()); })
                                  .sort(function (x, y) { return new Date(x.debut) - new Date(y.debut); });
            var ref = futures[0] || periodes[0];
            if (ref) { mois = new Date(ref.debut); mois.setDate(1); }
            var MOIS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
            var JOURS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
            var selBien = document.getElementById('calBien');
            var detail = document.getElementById('calDetail');

            function jour(s) { var d = new Date(s); d.setHours(0, 0, 0, 0); return d; }

            function rendre() {
                var an = mois.getFullYear(), m = mois.getMonth();
                document.getElementById('calTitre').textContent = MOIS[m] + ' ' + an;
                var bien = selBien.value;
                var actives = periodes.filter(function (p) { return inactifs.indexOf(p.statut) === -1 && (!bien || p.bien === bien); });

                var frag = document.createDocumentFragment();
                JOURS.forEach(function (j) { var d = document.createElement('div'); d.className = 'cal-dow'; d.textContent = j; frag.appendChild(d); });

                var decalage = (new Date(an, m, 1).getDay() + 6) % 7;
                for (var i = 0; i < decalage; i++) { var v = document.createElement('div'); v.className = 'cal-day empty'; frag.appendChild(v); }

                var nbJ = new Date(an, m + 1, 0).getDate();
                var auj = new Date(); auj.setHours(0, 0, 0, 0);

                for (var n = 1; n <= nbJ; n++) {
                    var date = new Date(an, m, n);
                    var occ = actives.filter(function (p) { return date >= jour(p.debut) && date <= jour(p.fin); });
                    var cell = document.createElement('button');
                    cell.type = 'button';
                    cell.className = 'cal-day' + (occ.length ? (occ.some(function (p) { return enAttente.indexOf(p.statut) === -1; }) ? ' busy' : ' pending') : '') + (date.getTime() === auj.getTime() ? ' today' : '');
                    cell.innerHTML = '<span class="n">' + n + '</span>' + (occ.length ? '<span class="c">' + occ.length + ' rés.</span>' : '');
                    cell.dataset.occ = JSON.stringify(occ);
                    cell.dataset.date = n + ' ' + MOIS[m] + ' ' + an;
                    frag.appendChild(cell);
                }
                grille.replaceChildren(frag);
                detail.style.display = 'none';
            }

            function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; }

            grille.addEventListener('click', function (e) {
                var c = e.target.closest('.cal-day'); if (!c || c.classList.contains('empty')) { return; }
                var occ = JSON.parse(c.dataset.occ || '[]');
                detail.style.display = '';
                if (!occ.length) { detail.innerHTML = '<strong>' + esc(c.dataset.date) + '</strong> : disponible.'; return; }
                detail.innerHTML = '<strong>' + esc(c.dataset.date) + ' : réservé</strong>' + occ.map(function (p) {
                    return '<div class="mt-2 pt-2 border-top"><strong>' + esc(p.bien) + '</strong> · ' + esc(p.libelle) +
                        '<br>📅 Du ' + esc(p.debut) + ' au ' + esc(p.fin) +
                        '<br>👤 ' + esc(p.client || 'Client') + (p.tel ? ' · 📞 ' + esc(p.tel) : '') + (p.email ? ' · ✉️ ' + esc(p.email) : '') + '</div>';
                }).join('');
            });
            document.getElementById('calPrec').addEventListener('click', function () { mois.setMonth(mois.getMonth() - 1); rendre(); });
            document.getElementById('calSuiv').addEventListener('click', function () { mois.setMonth(mois.getMonth() + 1); rendre(); });
            selBien.addEventListener('change', rendre);
            rendre();
        }
        if (hash === 'calendrier') { calendrierPret = true; initCalendrier(); }
    })();
    </script>
</body>
</html>