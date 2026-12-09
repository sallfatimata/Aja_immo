<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - AJAMAT IMMOBILIER</title>

    <!-- Polices Google & Bootstrap 5 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,700;1,9..144,600&family=IBM+Plex+Mono:wght@500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
    :root {
        --nuit: #14213A;
        --nuit-2: #1E3358;
        --laterite: #B8441F;
        --laterite-dark: #8F3417;
        --lagon: #0C6B62;
        --sable: #ECDFC4;
        --creme: #FAF6EE;
        --ink: #1E1A12;
        --line: rgba(30, 26, 18, 0.10);
        --line-soft: rgba(250, 246, 238, 0.15);
        --warn: #B8850F;
        --warn-bg: #FFF6E0;
        --ok: #10b981;
        --danger: #ef4444;
        --header-h: 70px;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        background-color: var(--creme);
        color: var(--ink);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        -webkit-font-smoothing: antialiased;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    h1, h2, h3, h5, .display {
        font-family: 'Fraunces', serif;
        font-weight: 600;
        color: var(--nuit);
    }

    .mono {
        font-family: 'IBM Plex Mono', monospace;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    /* BOUTONS */
    .btn-ajamat {
        background-color: var(--laterite);
        color: var(--creme);
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-weight: 600;
        transition: all 0.25s ease;
        text-decoration: none;
        display: inline-block;
    }

    .btn-ajamat:hover,
    .btn-ajamat:focus {
        background-color: var(--laterite-dark);
        color: var(--creme);
        box-shadow: 0 6px 16px rgba(184, 68, 31, 0.25);
        transform: translateY(-1px);
    }

    .btn-sm-action {
        font-size: 0.78rem;
        padding: 6px 12px;
        border-radius: 8px;
        font-weight: 600;
        border: 1px solid var(--line);
        background: #fff;
        white-space: nowrap;
        text-decoration: none;
        display: inline-block;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-accepter { background: var(--ok); color: #fff; border-color: var(--ok); }
    .btn-accepter:hover { background: #0ea371; color: #fff; }

    .btn-refuser, .btn-bloquer { color: var(--danger); border-color: rgba(239, 68, 68, .3); }
    .btn-refuser:hover, .btn-bloquer:hover { background: #fef2f2; color: var(--danger); }

    .btn-debloquer { color: var(--ok); border-color: rgba(16, 185, 129, .3); }
    .btn-debloquer:hover { background: #ecfdf5; color: var(--ok); }

    .btn-props { color: var(--lagon); border-color: rgba(12, 107, 98, .3); background: #f0fdf4; }
    .btn-props:hover { background: var(--lagon); color: #fff; }

    .action-form { display: inline; margin: 0; padding: 0; }

    /* NOTIFICATION */
    .alert-demandes {
        background: var(--warn-bg);
        border: 1px solid rgba(184, 133, 15, 0.35);
        color: #7A5A0A;
        border-radius: 14px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 28px;
        font-size: 0.92rem;
        box-shadow: 0 4px 12px rgba(184, 133, 15, 0.05);
    }

    .alert-demandes .txt { display: flex; align-items: center; gap: 10px; font-weight: 600; }
    .alert-demandes .badge-count { background: var(--laterite); color: #fff; border-radius: 999px; padding: 2px 10px; font-size: 0.78rem; font-weight: 700; }
    .alert-demandes a { color: var(--laterite-dark); font-weight: 700; text-decoration: underline; }

    /* STATISTIQUES (KPIs) */
    .admin-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-bottom: 32px;
    }

    .admin-stat-card {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 18px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 6px 20px rgba(20, 33, 58, 0.04);
        border-top: 4px solid var(--nuit);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .admin-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(20, 33, 58, 0.08);
    }

    .admin-stat-card.laterite { border-top-color: var(--laterite); }
    .admin-stat-card.lagon { border-top-color: var(--lagon); }
    .admin-stat-card.warn { border-top-color: var(--warn); }

    .admin-stat-icon {
        font-size: 1.4rem;
        background: var(--creme);
        border: 1px solid var(--line);
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .admin-stat-card span { display: block; font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
    .admin-stat-card strong { font-size: 1.3rem; color: var(--nuit); font-weight: 700; font-family: 'Fraunces', serif; }

    /* TABLEAUX */
    .admin-list-container {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 24px;
        margin-bottom: 32px;
        box-shadow: 0 6px 20px rgba(20, 33, 58, 0.03);
    }

    .admin-list-container.border-lagon { border-top: 5px solid var(--lagon); }
    .admin-list-container.border-laterite { border-top: 5px solid var(--laterite); }
    .admin-list-container.border-warn { border-top: 5px solid var(--warn); }

    .admin-list-header {
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--line);
        gap: 12px;
        flex-wrap: wrap;
    }

    .admin-table-wrapper { 
        width: 100%;
        overflow-x: auto; 
        -webkit-overflow-scrolling: touch;
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        white-space: nowrap;
    }

    .admin-table th {
        background: var(--creme);
        padding: 14px 16px;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--nuit);
        border-bottom: 1px solid var(--line);
        font-family: 'IBM Plex Mono', monospace;
    }

    .admin-table td {
        padding: 14px 16px;
        border-bottom: 1px solid var(--line);
        font-size: 0.9rem;
        vertical-align: middle;
    }

    .admin-table tr:hover td { background-color: rgba(250, 246, 238, 0.4); }
    .admin-table tr.row-attente td { background: var(--warn-bg); }

    .property-admin-info { display: flex; align-items: center; gap: 12px; }
    .property-admin-image {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: var(--creme);
        border: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
        overflow: hidden;
    }
    .property-admin-image img { width: 100%; height: 100%; object-fit: cover; }

    /* BADGES */
    .badge-compte {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-family: 'IBM Plex Mono', monospace;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        padding: 4px 10px;
        border-radius: 999px;
    }

    .badge-compte.inactif { background: var(--warn-bg); color: var(--warn); border: 1px solid rgba(184, 133, 15, .3); }
    .badge-compte.actif { background: #ecfdf5; color: var(--ok); border: 1px solid rgba(16, 185, 129, .3); }
    .badge-compte.bloque { background: #fef2f2; color: var(--danger); border: 1px solid rgba(239, 68, 68, .3); }

    .actions-cell { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }

    /* HEADER & SIDEBAR */
    header {
        position: sticky;
        top: 0;
        z-index: 1050;
        background: var(--nuit);
        color: var(--creme);
        border-bottom: 1px solid var(--line-soft);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }

    .header-inner {
        max-width: 100%;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 20px;
        gap: 16px;
    }

    .logo { display: flex; align-items: baseline; gap: 10px; }
    .logo .mark {
        width: 34px; height: 34px; border-radius: 9px;
        background: linear-gradient(155deg, var(--laterite), var(--laterite-dark));
        display: flex; align-items: center; justify-content: center;
        font-family: 'Fraunces', serif; font-weight: 700; font-size: 17px; color: var(--creme);
        box-shadow: 0 4px 10px rgba(184, 68, 31, 0.3);
    }
    .logo .word { font-family: 'Fraunces', serif; font-size: 20px; font-weight: 600; letter-spacing: -0.01em; }
    .logo .tag { font-size: 9.5px; color: var(--sable); opacity: .75; display: block; }

    nav { display: flex; align-items: center; gap: 6px; }
    nav a, nav button {
        background: none; border: none; color: var(--sable); font-size: 13px;
        padding: 8px 14px; border-radius: 999px; transition: all .2s ease; font-weight: 500; text-decoration: none;
    }
    nav a:hover, nav button:hover { background: rgba(250, 246, 238, 0.08); color: var(--creme); }

    /* BOUTON HAMBURGER MOBILE */
    .mobile-menu-btn {
        display: none;
        background: rgba(250, 246, 238, 0.1);
        border: 1px solid rgba(250, 246, 238, 0.2);
        color: var(--creme);
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 1.1rem;
        cursor: pointer;
    }

    .admin-layout { display: flex; flex: 1; align-items: flex-start; position: relative; }
    
    .admin-sidebar {
        width: 275px; flex-shrink: 0; background: var(--nuit-2); color: var(--creme);
        position: sticky; top: var(--header-h); height: calc(100vh - var(--header-h));
        padding: 24px 16px; overflow-y: auto; display: flex; flex-direction: column; justify-content: space-between;
        border-right: 1px solid rgba(255, 255, 255, 0.06);
        transition: transform 0.3s ease-in-out;
        z-index: 1040;
    }

    .admin-user-profile {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 12px 14px;
        margin-bottom: 24px;
    }

    .sidebar-title {
        font-family: 'IBM Plex Mono', monospace; font-size: 0.7rem;
        letter-spacing: 0.1em; text-transform: uppercase; color: var(--sable); opacity: .6; padding: 0 12px; margin-bottom: 10px;
    }

    .sidebar-link {
        display: flex; align-items: center; gap: 12px; padding: 11px 14px; margin-bottom: 6px;
        border-radius: 10px; color: var(--sable); text-decoration: none; font-size: 0.92rem; font-weight: 500; transition: all .2s ease;
    }
    .sidebar-link:hover { background: rgba(250, 246, 238, 0.08); color: var(--creme); transform: translateX(2px); }
    .sidebar-link.active { background: var(--laterite); color: var(--creme); font-weight: 600; box-shadow: 0 4px 12px rgba(184, 68, 31, 0.3); }
    .sidebar-link .badge-count {
        margin-left: auto; background: var(--warn); color: #fff; border-radius: 999px; padding: 2px 9px; font-size: 0.72rem; font-weight: 700;
    }

    .admin-content { flex: 1; min-width: 0; max-width: 1280px; padding: 32px 28px; }
    .admin-section { display: none; animation: fadeIn 0.3s ease-in-out; }
    .admin-section.active { display: block; }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* MEDIA QUERIES RESPONSIVE MOBILE */
    @media (max-width: 992px) {
        .mobile-menu-btn { display: inline-flex; align-items: center; justify-content: center; }
        
        .admin-layout { flex-direction: column; align-items: stretch; }
        
        .admin-sidebar {
            position: fixed;
            top: var(--header-h);
            left: 0;
            width: 280px;
            height: calc(100vh - var(--header-h));
            transform: translateX(-100%);
            box-shadow: 10px 0 30px rgba(0,0,0,0.3);
        }

        .admin-sidebar.open {
            transform: translateX(0);
        }

        .admin-user-profile { display: flex !important; }
        .sidebar-title { display: block; }

        .admin-content { padding: 20px 16px; }
        
        .admin-stats {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .admin-stat-card { padding: 14px; gap: 10px; }
        .admin-stat-icon { width: 40px; height: 40px; font-size: 1.1rem; border-radius: 10px; }
        .admin-stat-card strong { font-size: 1.1rem; }

        .admin-list-container { padding: 18px 14px; }
    }

    @media (max-width: 576px) {
        .admin-stats {
            grid-template-columns: 1fr;
        }
        
        .header-inner { padding: 12px 16px; }
        nav { display: none; } /* Masqué sur très petits écrans si géré dans la sidebar ou menu mobile */
    }
    </style>
</head>

<body>

    <header>
        <div class="header-inner">
            <div class="d-flex align-items-center gap-3">
                <!-- Bouton Menu Mobile Hamburger -->
                <button class="mobile-menu-btn" id="sidebarToggle" aria-label="Ouvrir le menu">
                    ☰
                </button>
                <div class="logo">
                    <div class="mark">A</div>
                    <div>
                        <div class="word">AJAMAT</div>
                        <span class="tag mono">Immobilier · Sénégal</span>
                    </div>
                </div>
            </div>
            <nav id="nav">
                <a href="<?= base_url('accueil') ?>">Accueil</a>
                <a href="<?= base_url('proprietes') ?>">Propriétés</a>
                <a href="<?= base_url('contact') ?>">Contact</a>
            </nav>
        </div>
    </header>

    <div class="admin-layout">

        <!-- =========================
             SIDEBAR ADMIN
        ========================= -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div>
                <!-- Profil Administrateur Connecté -->
                <div class="admin-user-profile d-flex align-items-center gap-3">
                    <div class="user-avatar text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                        style="width: 42px; height: 42px; font-size: 1.05rem; background: linear-gradient(135deg, var(--laterite), var(--laterite-dark)); box-shadow: 0 3px 8px rgba(184, 68, 31, 0.3);">
                        <?= strtoupper(substr(session()->get('prenom') ?? 'A', 0, 1)) ?>
                    </div>
                    <div style="overflow: hidden;">
                        <span class="fw-semibold text-white text-truncate d-block" style="font-size: 0.93rem; font-family: 'Fraunces', serif;">
                            <?= esc(session()->get('prenom') ?? 'Admin') ?> <?= esc(session()->get('nom') ?? '') ?>
                        </span>
                        <small class="text-sable opacity-75 d-block" style="font-size: 0.72rem; letter-spacing: 0.04em;">Administrateur</small>
                    </div>
                </div>

                <div class="sidebar-title">Navigation</div>

                <a href="#" class="sidebar-link active" data-section="dashboard">
                    📊 <span>Tableau de bord</span>
                </a>

                <a href="#" class="sidebar-link" data-section="comptes">
                    👥 <span>Utilisateurs &amp; Demandes</span>
                    <?php if (!empty($nbDemandes) && $nbDemandes > 0): ?>
                    <span class="badge-count"><?= esc($nbDemandes) ?></span>
                    <?php endif; ?>
                </a>

                <a href="#" class="sidebar-link" data-section="agences">
                    🏢 <span>Agences Partenaires</span>
                </a>

                <a href="#" class="sidebar-link" data-section="annonces">
                    🏠 <span>Gestion des Annonces</span>
                </a>

                <a href="#" class="sidebar-link" data-section="reservations">
                    📅 <span>Réservations</span>
                </a>

                <a href="#" class="sidebar-link" data-section="abonnements">
                    💳 <span>Abonnements</span>
                </a>

                <a href="#" class="sidebar-link" data-section="litiges">
                    ⚠️ <span>Signalements</span>
                    <?php if (!empty($nbLitiges) && $nbLitiges > 0): ?>
                    <span class="badge-count"><?= esc($nbLitiges) ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="sidebar-footer mt-4 pt-3 border-top border-secondary">
                <a href="<?= base_url('logout') ?>" class="sidebar-link text-danger"
                    onclick="return confirm('Voulez-vous vous déconnecter ?');">
                    🚪 <span>Déconnexion</span>
                </a>
            </div>
        </aside>

        <!-- =========================
             CONTENU PRINCIPAL
        ========================= -->
        <div class="admin-content">

            <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm" role="alert">
                <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
                <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h2 class="mb-0" id="page-title">Tableau de bord</h2>
                </div>
            </div>

            <!-- ======================================================
                 SECTION 1 : DASHBOARD & INDICATEURS + GRAPHIQUES
            ======================================================= -->
            <div class="admin-section active" id="section-dashboard">

                <?php if (!empty($nbDemandes) && $nbDemandes > 0): ?>
                <div class="alert-demandes">
                    <div class="txt">
                        🔔 <span class="badge-count"><?= esc($nbDemandes) ?></span>
                        <?= $nbDemandes > 1 ? 'nouvelles demandes de comptes sont' : 'nouvelle demande de compte est' ?>
                        en attente de validation.
                    </div>
                    <a href="#" data-section="comptes">Traiter maintenant →</a>
                </div>
                <?php endif; ?>

                <!-- GRILLE DES INDICATEURS CLÉS -->
                <h3 class="mb-3 fs-5">Indicateurs clés de la Marketplace</h3>
                <div class="admin-stats">
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">🏢</div>
                        <div><span>Agences inscrites</span><strong><?= $totalAgencesInscrites ?? 0 ?></strong></div>
                    </div>
                    <div class="admin-stat-card lagon">
                        <div class="admin-stat-icon">✅</div>
                        <div><span>Agences vérifiées</span><strong><?= $totalAgencesVerifiees ?? 0 ?></strong></div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">🏠</div>
                        <div><span>Annonces totales</span><strong><?= count($properties ?? []) ?></strong></div>
                    </div>
                    <div class="admin-stat-card warn">
                        <div class="admin-stat-icon">⏳</div>
                        <div><span>Annonces en attente</span><strong><?= $totalAnnoncesAttente ?? 0 ?></strong></div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">💰</div>
                        <div><span>Chiffre d'affaires</span><strong><?= number_format((float)($chiffreAffaires ?? 0), 0, ',', ' ') ?> F</strong></div>
                    </div>
                    <div class="admin-stat-card lagon">
                        <div class="admin-stat-icon">📊</div>
                        <div><span>Commissions générées</span><strong><?= number_format((float)($commissionsGenerees ?? 0), 0, ',', ' ') ?> F</strong></div>
                    </div>
                    <div class="admin-stat-card">
                        <div class="admin-stat-icon">👤</div>
                        <div><span>Nouveaux clients</span><strong><?= $nouveauxClients ?? 0 ?></strong></div>
                    </div>
                    <div class="admin-stat-card laterite">
                        <div class="admin-stat-icon">📈</div>
                        <div><span>Taux conversion</span><strong><?= $tauxConversion ?? '0%' ?></strong></div>
                    </div>
                </div>

                <!-- GRAPHIQUES DE PILOTAGE DYNAMIQUES -->
                <div class="row mt-4">
                    <div class="col-lg-6 mb-4 mb-lg-0">
                        <div class="bg-white p-3 p-md-4 rounded-4 border shadow-sm h-100">
                            <h5 class="mb-1">Répartition des offres</h5>
                            <p class="text-muted small mb-3">Proportion par secteur d'activité (Immobilier, Hôtels, Véhicules)</p>
                            <div style="position: relative; height: 260px;">
                                <canvas id="chartDonutBiens"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="bg-white p-3 p-md-4 rounded-4 border shadow-sm h-100">
                            <h5 class="mb-1">État des Réservations</h5>
                            <p class="text-muted small mb-3">Comparatif Demandes, Confirmées et Annulées</p>
                            <div style="position: relative; height: 260px;">
                                <canvas id="chartBarReservations"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ======================================================
                 SECTION 2 : UTILISATEURS
            ======================================================= -->
            <div class="admin-section admin-list-container border-lagon" id="section-comptes">
                <div class="admin-list-header d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0 fs-4">Liste des utilisateurs et demandes de comptes</h3>
                    </div>
                </div>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Nom Prénom</th>
                                <th>Rôle</th>
                                <th>Contact</th>
                                <th>Statut</th>
                                <th>Date d'inscription</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($agencesAffichees)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Aucun compte à afficher.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($agencesAffichees as $agence): ?>
                            <?php
                            $statutCompte = $agence['statut'] ?? 'inactif';
                            $labels = ['inactif' => '⏳ En attente', 'actif' => '✓ Actif', 'bloque' => '⛔ Bloqué'];
                            ?>
                            <tr class="<?= $statutCompte === 'inactif' ? 'row-attente' : '' ?>">
                                <td>
                                    <div class="property-admin-info">
                                        <div class="property-admin-image">👤</div>
                                        <div>
                                            <strong><?= esc(($agence['nom'] ?? '') . ' ' . ($agence['prenom'] ?? '')) ?></strong>
                                            <small class="text-muted d-block"><?= esc($agence['email'] ?? '') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="mono fw-bold"><?= esc($agence['role'] ?? 'utilisateur') ?></span></td>
                                <td><?= esc($agence['telephone'] ?? '—') ?></td>
                                <td><span class="badge-compte <?= esc($statutCompte) ?>"><?= $labels[$statutCompte] ?? ucfirst($statutCompte) ?></span></td>
                                <td><small><?= esc($agence['created_at'] ?? '—') ?></small></td>
                                <td>
                                    <div class="actions-cell">
                                        <?php if ($statutCompte === 'inactif'): ?>
                                        <form method="post" action="<?= base_url('admin/agences/accepter/' . $agence['id']) ?>" class="action-form" onsubmit="return confirm('Accepter ce compte ?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-sm-action btn-accepter">✅ Accepter</button>
                                        </form>
                                        <form method="post" action="<?= base_url('admin/agences/refuser/' . $agence['id']) ?>" class="action-form" onsubmit="return confirm('Refuser cette demande ?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-sm-action btn-refuser">✖ Refuser</button>
                                        </form>
                                        <?php elseif ($statutCompte === 'actif'): ?>
                                        <form method="post" action="<?= base_url('admin/agences/bloquer/' . $agence['id']) ?>" class="action-form" onsubmit="return confirm('Bloquer cet utilisateur ?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-sm-action btn-bloquer">⛔ Bloquer</button>
                                        </form>
                                        <?php else: ?>
                                        <form method="post" action="<?= base_url('admin/agences/debloquer/' . $agence['id']) ?>" class="action-form" onsubmit="return confirm('Débloquer cet utilisateur ?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn-sm-action btn-debloquer">🔓 Débloquer</button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================
                 SECTION 3 : AGENCES PARTENAIRES
            ======================================================= -->
            <div class="admin-section admin-list-container border-laterite" id="section-agences">
                <div class="admin-list-header d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 class="mb-0 fs-4">Liste des Agences Partenaires</h3>
                        <p class="text-muted small">Contrôlez les agences et accédez à leurs catalogues respectifs.</p>
                    </div>
                </div>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Agence</th>
                                <th>Localisation</th>
                                <th>Responsable &amp; Contact</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($listeAgencesImmo)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Aucune agence répertoriée.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($listeAgencesImmo as $item): ?>
                            <tr>
                                <td>
                                    <div class="property-admin-info">
                                        <div class="property-admin-image">
                                            <?php if (!empty($item['logo'])): ?>
                                            <img src="<?= base_url('uploads/agences/' . esc($item['logo'])) ?>" alt="Logo">
                                            <?php else: ?><span>🏢</span><?php endif; ?>
                                        </div>
                                        <div>
                                            <strong><?= esc($item['nom'] ?? '') ?></strong>
                                            <small class="text-muted d-block"><?= esc($item['email'] ?? '') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= esc($item['ville'] ?? '') ?></strong>
                                    <small class="text-muted d-block"><?= esc($item['adresse'] ?? '') ?></small>
                                </td>
                                <td>
                                    <strong><?= esc($item['responsable'] ?? '—') ?></strong>
                                    <small class="text-muted d-block"><?= esc($item['telephone'] ?? '—') ?></small>
                                </td>
                                <td>
                                    <form method="post" action="<?= base_url('admin/agences/toggle-statut/' . $item['id']) ?>" class="action-form">
                                        <?= csrf_field() ?>
                                        <?php if (($item['statut'] ?? 'active') === 'active'): ?>
                                        <button type="submit" class="btn-sm-action btn-bloquer">⛔ Désactiver</button>
                                        <?php else: ?>
                                        <button type="submit" class="btn-sm-action btn-debloquer">✓ Activer</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                                <td>
                                    <a class="btn-sm-action btn-props" href="<?= base_url('admin/agence/proprietes/' . $item['id']) ?>">Voir biens</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================
                 SECTION 4 : GESTION DES ANNONCES
            ======================================================= -->
            <div class="admin-section admin-list-container border-lagon" id="section-annonces">
                <div class="admin-list-header">
                    <h3 class="mb-0 fs-4">Validation et gestion des annonces</h3>
                    <p class="text-muted small mb-0">Modérez et validez les offres publiées par les différentes agences.</p>
                </div>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Annonce</th>
                                <th>Agence</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($properties)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Aucune annonce enregistrée.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($properties as $prop): ?>
                            <tr>
                                <td>
                                    <div class="property-admin-info">
                                        <div class="property-admin-image">🏠</div>
                                        <div>
                                            <strong><?= esc($prop['titre']) ?></strong>
                                            <small class="text-muted"><?= esc($prop['ville']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= esc($prop['agence_nom'] ?? 'Agence indépendante') ?></td>
                                <td><span class="mono"><?= esc($prop['categorie']) ?></span></td>
                                <td><strong><?= number_format((float)$prop['prix'], 0, ',', ' ') ?> F</strong></td>
                                <td><span class="badge-compte actif"><?= esc($prop['statut'] ?? 'disponible') ?></span></td>
                                <td>
                                    <a href="<?= base_url('proprietes/details/' . $prop['id']) ?>" target="_blank" class="btn-sm-action btn-props">👁️ Voir</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================
                 SECTION 5 : RÉSERVATIONS
            ======================================================= -->
            <div class="admin-section admin-list-container border-laterite" id="section-reservations">
                <div class="admin-list-header">
                    <h3 class="mb-0 fs-4">Suivi global des réservations</h3>
                    <p class="text-muted small mb-0">Consultez l'ensemble des demandes et réservations validées sur la plateforme.</p>
                </div>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Bien / Offre</th>
                                <th>Client</th>
                                <th>Agence concernée</th>
                                <th>Dates</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($listeReservationsAdmin ?? [])): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Aucune réservation centralisée.</td>
                            </tr>
                            <?php else: ?>
                            <!-- Boucle des réservations -->
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================
                 SECTION 6 : ABONNEMENTS ET PAIEMENTS
            ======================================================= -->
            <div class="admin-section admin-list-container border-lagon" id="section-abonnements">
                <div class="admin-list-header">
                    <h3 class="mb-0 fs-4">Abonnements et paiements</h3>
                    <p class="text-muted small mb-0">Suivi des formules commerciales souscrites par les agences.</p>
                </div>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Agence / Client</th>
                                <th>Abonnement</th>
                                <th>Montant</th>
                                <th>Opérateur</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Reçu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($listeAbonnements)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Aucun abonnement enregistré.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($listeAbonnements as $abo): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($abo['nom'] ?? '') ?></strong>
                                    <small class="text-muted d-block"><?= esc($abo['email'] ?? '') ?></small>
                                </td>
                                <td><?= esc(ucfirst($abo['type_abonnement'] ?? '')) ?></td>
                                <td><strong><?= number_format((float)($abo['montant'] ?? 0), 0, ',', ' ') ?> FCFA</strong></td>
                                <td><?= esc($abo['operateur'] ?? '—') ?></td>
                                <td><?= esc($abo['date_creation'] ?? '—') ?></td>
                                <td>
                                    <?php if (($abo['statut'] ?? '') === 'paye'): ?>
                                    <span class="badge-compte actif">✓ Payé</span>
                                    <?php else: ?>
                                    <span class="badge-compte inactif">⏳ En attente</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (($abo['statut'] ?? '') === 'paye'): ?>
                                    <a href="<?= base_url('admin/abonnements/recu/' . $abo['id_abonnement']) ?>" target="_blank" class="btn-sm-action btn-props">📄 Télécharger</a>
                                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================
                 SECTION 7 : SIGNALEMENTS, LITIGES ET RÉCLAMATIONS
            ======================================================= -->
            <div class="admin-section admin-list-container border-warn" id="section-litiges">
                <div class="admin-list-header d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-0 fs-4">Gestion des signalements et litiges</h3>
                        <p class="text-muted small mb-0">Traitez les réclamations clients et les litiges signalés concernant les annonces ou agences.</p>
                    </div>
                </div>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID / Date</th>
                                <th>Auteur / Plaignant</th>
                                <th>Objet du litige</th>
                                <th>Cible concernée</th>
                                <th>Statut</th>
                                <th>Actions de modération</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($listeLitiges ?? [])): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Aucun signalement ou litige en cours. Tout est en ordre !
                                </td>
                            </tr>
                            <?php else: ?>
                            <!-- Boucle d'affichage des litiges -->
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div><!-- /.admin-content -->
    </div><!-- /.admin-layout -->

    <!-- BOOTSTRAP JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- CHART.JS POUR LES GRAPHIQUES -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        if (typeof Chart === 'undefined') return;

        // 1. Diagramme Circulaire (Donut) pour les Biens
        const ctxDonut = document.getElementById('chartDonutBiens');
        if (ctxDonut) {
            new Chart(ctxDonut, {
                type: 'doughnut',
                data: {
                    labels: ['Immobilier', 'Hôtels', 'Véhicules'],
                    datasets: [{
                        data: [
                            <?= (int) ($countImmo ?? 0) ?>,
                            <?= (int) ($countHotel ?? 0) ?>,
                            <?= (int) ($countVoiture ?? 0) ?>
                        ],
                        backgroundColor: ['#B8441F', '#0C6B62', '#14213A'],
                        borderWidth: 3,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: { family: 'Inter', size: 11, weight: 500 },
                                padding: 15
                            }
                        }
                    }
                }
            });
        }

        // 2. Diagramme en Barres pour les Réservations
        const ctxBar = document.getElementById('chartBarReservations');
        if (ctxBar) {
            new Chart(ctxBar, {
                type: 'bar',
                data: {
                    labels: ['Demandes', 'Confirmées', 'Annulées'],
                    datasets: [{
                        label: 'Volume',
                        data: [
                            <?= (int) ($totalDemandesResa ?? 0) ?>,
                            <?= (int) ($totalResaConfirmees ?? 0) ?>,
                            <?= (int) ($totalResaAnnulees ?? 0) ?>
                        ],
                        backgroundColor: ['#B8850F', '#10b981', '#ef4444'],
                        borderRadius: 8,
                        maxBarThickness: 40
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: 'rgba(30,26,18,0.05)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    });
    </script>

    <!-- NAVIGATION SIDEBAR, MOBILE TOGGLE & SESSION -->
    <script>
    (function() {
        const links = document.querySelectorAll('.sidebar-link');
        const sections = document.querySelectorAll('.admin-section');
        const title = document.getElementById('page-title');
        const sidebar = document.getElementById('adminSidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');

        // Gestion ouverture / fermeture menu mobile
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                sidebar.classList.toggle('open');
            });

            // Fermer le menu mobile en cliquant en dehors
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 992 && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            });
        }

        const titles = {
            dashboard: 'Tableau de bord général',
            comptes: 'Gestion des utilisateurs',
            agences: 'Gestion des agences',
            annonces: 'Gestion des annonces',
            reservations: 'Suivi des réservations',
            abonnements: 'Abonnements',
            litiges: 'Signalements & réclamations'
        };

        function showSection(name) {
            sections.forEach(function(s) {
                s.classList.toggle('active', s.id === 'section-' + name);
            });

            links.forEach(function(l) {
                l.classList.toggle('active', l.dataset.section === name);
            });

            if (title) title.textContent = titles[name] || titles.dashboard;

            try {
                sessionStorage.setItem('adminSection', name);
            } catch (e) {}

            // Fermer la sidebar automatiquement sur mobile après un clic sur un lien
            if (window.innerWidth <= 992 && sidebar) {
                sidebar.classList.remove('open');
            }
        }

        document.querySelectorAll('[data-section]').forEach(function(el) {
            el.addEventListener('click', function(e) {
                e.preventDefault();
                showSection(el.dataset.section);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });

        var saved = 'dashboard';
        try {
            saved = sessionStorage.getItem('adminSection') || 'dashboard';
        } catch (e) {}
        showSection(saved);
    })();
    </script>
</body>

</html>