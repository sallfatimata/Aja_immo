<?php
// Page de retour après inscription/connexion (ex. proprietes?bien=12)
$retour     = (string) (service('request')->getGet('retour') ?? old('retour') ?? '');
$roleChoisi = old('role') ?: 'client';
$erreurs    = session()->getFlashdata('errors') ?? [];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inscription - AJAMAT IMMOBILIER</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,700;1,9..144,600&family=IBM+Plex+Mono:wght@500;600&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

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
        --line: rgba(30, 26, 18, 0.12);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Inter', system-ui, sans-serif;
        background: linear-gradient(135deg, var(--nuit) 0%, var(--nuit-2) 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--ink);
        padding: 20px;
        position: relative;
    }

    body::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 85% 15%, rgba(184, 68, 31, 0.25), transparent 55%);
        pointer-events: none;
    }

    .register-wrapper { width: 100%; max-width: 520px; position: relative; z-index: 2; }

    .register-card {
        background: var(--creme);
        border-radius: 18px;
        padding: 36px 32px;
        box-shadow: 0 20px 50px rgba(20, 33, 58, 0.35);
    }

    .register-card h1 {
        font-family: 'Fraunces', serif;
        font-weight: 600;
        font-size: 1.7rem;
        color: var(--nuit);
        margin-bottom: 6px;
    }

    .subtitle { color: rgba(30, 26, 18, 0.6); font-size: 0.88rem; margin-bottom: 22px; }

    .form-label { font-weight: 600; font-size: 0.85rem; color: var(--nuit); margin-bottom: 6px; }

    .form-control {
        border: 1px solid var(--line);
        border-radius: 9px;
        padding: 11px 14px;
        font-size: 0.92rem;
        background: #ffffff;
    }

    .form-control:focus { border-color: var(--laterite); box-shadow: 0 0 0 0.2rem rgba(184, 68, 31, 0.15); }

    /* Choix du type de compte */
    .role-choix { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; }
    .role-choix input { position: absolute; opacity: 0; pointer-events: none; }
    .role-carte {
        display: block;
        border: 2px solid var(--line);
        background: #fff;
        border-radius: 12px;
        padding: 12px 14px;
        cursor: pointer;
        transition: all .2s ease;
        height: 100%;
    }
    .role-carte .titre { font-weight: 700; font-size: .9rem; color: var(--nuit); display: block; }
    .role-carte .desc { font-size: .74rem; color: rgba(30, 26, 18, .6); display: block; margin-top: 2px; line-height: 1.3; }
    .role-choix input:checked + .role-carte {
        border-color: var(--laterite);
        background: rgba(184, 68, 31, .07);
        box-shadow: 0 0 0 3px rgba(184, 68, 31, .12);
    }
    .role-choix input:focus-visible + .role-carte { outline: 3px solid rgba(184, 68, 31, .55); outline-offset: 2px; }

    .info-role {
        font-size: .8rem;
        border-radius: 9px;
        padding: 10px 12px;
        margin-bottom: 18px;
    }
    .info-role.client { background: #d1fae5; color: #065f46; }
    .info-role.partenaire { background: #fff7e0; color: #7a5600; }

    .password-wrapper { position: relative; }
    .password-wrapper .form-control { padding-right: 45px; }
    .password-toggle {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: rgba(30, 26, 18, 0.45);
        cursor: pointer;
        font-size: 0.85rem;
    }

    .btn-register {
        width: 100%;
        background-color: var(--laterite);
        color: var(--creme);
        border: none;
        border-radius: 9px;
        padding: 12px;
        font-weight: 600;
        font-size: 0.95rem;
        margin-top: 8px;
        transition: all 0.2s ease;
    }
    .btn-register:hover { background-color: var(--laterite-dark); box-shadow: 0 4px 14px rgba(184, 68, 31, 0.3); color: var(--creme); }
    .btn-register:disabled { opacity: .7; cursor: not-allowed; }

    .login-link {
        text-align: center;
        margin-top: 20px;
        padding-top: 18px;
        border-top: 1px solid var(--line);
        font-size: 0.85rem;
        color: rgba(30, 26, 18, 0.6);
    }
    .login-link a { color: var(--laterite); font-weight: 700; text-decoration: none; margin-left: 4px; }
    .login-link a:hover { color: var(--laterite-dark); text-decoration: underline; }

    .alert { border-radius: 9px; font-size: 0.85rem; padding: 12px 14px; margin-bottom: 18px; }
    .alert ul { margin: 0; padding-left: 18px; }
    .required { color: var(--laterite); }

    @media (max-width: 576px) {
        .register-card { padding: 28px 20px; }
        .role-choix { grid-template-columns: 1fr; }
    }
    </style>
</head>

<body>

    <div class="register-wrapper">
        <div class="register-card">

            <h1>Créer votre compte</h1>
            <p class="subtitle">Inscrivez-vous pour accéder à votre espace AJAMAT IMMOBILIER.</p>

            <!-- MESSAGE ERREUR -->
            <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger" role="alert">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
            <?php endif; ?>

            <!-- MESSAGE SUCCÈS -->
            <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success" role="status">
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
            <?php endif; ?>

            <!-- ERREURS DE VALIDATION -->
            <?php if (!empty($erreurs)): ?>
            <div class="alert alert-danger" role="alert">
                <ul>
                    <?php foreach ((array) $erreurs as $e): ?>
                        <li><?= esc($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (isset($validation)): ?>
            <div class="alert alert-danger" role="alert">
                <?= $validation->listErrors() ?>
            </div>
            <?php endif; ?>

            <div id="msg-client" class="alert alert-danger d-none" role="alert"></div>

            <!-- FORMULAIRE -->
            <form id="form-inscription" action="<?= base_url('inscription/store') ?>" method="POST" novalidate>

                <?= csrf_field() ?>
                <input type="hidden" name="retour" value="<?= esc($retour) ?>">

                <!-- TYPE DE COMPTE -->
                <div class="form-label">Je m'inscris comme</div>
                <div class="role-choix">
                    <div>
                        <input type="radio" name="role" id="role-client" value="client" <?= $roleChoisi === 'client' ? 'checked' : '' ?>>
                        <label class="role-carte" for="role-client">
                            <span class="titre">👤 Client</span>
                            <span class="desc">Réserver un bien et suivre mes demandes</span>
                        </label>
                    </div>
                    <div>
                        <input type="radio" name="role" id="role-partenaire" value="partenaire" <?= $roleChoisi === 'partenaire' ? 'checked' : '' ?>>
                        <label class="role-carte" for="role-partenaire">
                            <span class="titre">🏢 Partenaire</span>
                            <span class="desc">Publier mes biens (agence)</span>
                        </label>
                    </div>
                </div>

                <div id="info-role" class="info-role client"></div>

                <!-- NOM + PRÉNOM -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nom" class="form-label">Nom <span class="required">*</span></label>
                        <input type="text" name="nom" id="nom" class="form-control" placeholder="Votre nom"
                            value="<?= esc((string) old('nom')) ?>" required minlength="2" maxlength="100" autocomplete="family-name">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="prenom" class="form-label">Prénom <span class="required">*</span></label>
                        <input type="text" name="prenom" id="prenom" class="form-control" placeholder="Votre prénom"
                            value="<?= esc((string) old('prenom')) ?>" required minlength="2" maxlength="100" autocomplete="given-name">
                    </div>
                </div>

                <!-- EMAIL + TELEPHONE -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Adresse email <span class="required">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="vous@exemple.com"
                            value="<?= esc((string) old('email')) ?>" required maxlength="255" autocomplete="email">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="telephone" class="form-label">Téléphone <span class="required">*</span></label>
                        <input type="tel" name="telephone" id="telephone" class="form-control" placeholder="77 123 45 67"
                            value="<?= esc((string) old('telephone')) ?>" required minlength="9" maxlength="30" autocomplete="tel">
                    </div>
                </div>

                <!-- MOT DE PASSE -->
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" class="form-control"
                            placeholder="8 caractères minimum" required minlength="8" autocomplete="new-password">
                        <button type="button" class="password-toggle" data-cible="password" aria-label="Afficher le mot de passe">👁</button>
                    </div>
                </div>

                <!-- CONFIRMATION MOT DE PASSE -->
                <div class="mb-3">
                    <label for="password_confirm" class="form-label">Confirmer le mot de passe <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input type="password" name="password_confirm" id="password_confirm" class="form-control"
                            placeholder="Répétez le mot de passe" required minlength="8" autocomplete="new-password">
                        <button type="button" class="password-toggle" data-cible="password_confirm" aria-label="Afficher la confirmation">👁</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-register" id="btn-inscrire">Créer mon compte</button>
            </form>

            <!-- RETOUR CONNEXION -->
            <div class="login-link">
                <span>Vous avez déjà un compte ?</span>
                <a href="<?= base_url('login') . ($retour !== '' ? '?retour=' . rawurlencode($retour) : '') ?>">Se connecter</a>
            </div>

        </div>
    </div>

    <script>
    const form = document.getElementById('form-inscription');
    const msg  = document.getElementById('msg-client');
    const btn  = document.getElementById('btn-inscrire');
    const info = document.getElementById('info-role');

    const INFOS_ROLE = {
        client: '✅ Votre compte client est activé immédiatement : vous pouvez réserver tout de suite.',
        partenaire: '⏳ Un compte partenaire doit être validé par l\u2019administrateur avant de pouvoir se connecter.'
    };

    function majRole() {
        const role = form.role.value || 'client';
        info.textContent = INFOS_ROLE[role];
        info.className = 'info-role ' + role;
    }
    form.querySelectorAll('input[name="role"]').forEach(r => r.addEventListener('change', majRole));
    majRole();

    // Afficher / masquer les mots de passe
    document.querySelectorAll('.password-toggle').forEach(b => {
        b.addEventListener('click', () => {
            const champ = document.getElementById(b.dataset.cible);
            champ.type = champ.type === 'password' ? 'text' : 'password';
        });
    });

    // Vérifications rapides avant envoi (le serveur revalide toujours)
    form.addEventListener('submit', e => {
        const erreurs = [];
        const tel = form.telephone.value.replace(/\D/g, '');

        if (form.nom.value.trim().length < 2) erreurs.push('Le nom est obligatoire.');
        if (form.prenom.value.trim().length < 2) erreurs.push('Le prénom est obligatoire.');
        if (!/^\S+@\S+\.\S+$/.test(form.email.value.trim())) erreurs.push('Adresse email invalide.');
        if (tel.length < 9) erreurs.push('Numéro de téléphone invalide.');
        if (form.password.value.length < 8) erreurs.push('Le mot de passe doit contenir au moins 8 caractères.');
        if (form.password.value !== form.password_confirm.value) erreurs.push('Les mots de passe ne correspondent pas.');

        if (erreurs.length) {
            e.preventDefault();
            msg.innerHTML = '<ul>' + erreurs.map(t => '<li>' + t + '</li>').join('') + '</ul>';
            msg.classList.remove('d-none');
            msg.scrollIntoView({behavior: 'smooth', block: 'center'});
            return;
        }
        msg.classList.add('d-none');
        btn.disabled = true;
        btn.textContent = 'Création en cours…';
    });

    window.addEventListener('pageshow', e => {
        if (e.persisted) { btn.disabled = false; btn.textContent = 'Créer mon compte'; }
    });
    </script>

</body>

</html>