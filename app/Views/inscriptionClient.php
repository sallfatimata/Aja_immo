<?php
// Page de retour après inscription (ex. proprietes?bien=12) : on garde le bien choisi
$retour = (string) (service('request')->getGet('retour') ?? old('retour') ?? '');
$erreurs = session()->getFlashdata('errors') ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Créer un compte - AJAMAT IMMOBILIER</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
:root{--ink:#1E1A12;--nuit:#14213A;--nuit-2:#1E3358;--laterite:#B8441F;--laterite-dark:#8F3417;--lagon:#0C6B62;--sable:#ECDFC4;--creme:#FAF6EE;--line:rgba(30,26,18,.12);--line-soft:rgba(250,246,238,.18);--transition-base:all .25s cubic-bezier(.4,0,.2,1)}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--creme);color:var(--ink);font-family:'Inter',sans-serif;min-height:100vh;display:flex;flex-direction:column}
h1,h2,h3,h4{font-family:'Fraunces',serif;font-weight:600;letter-spacing:-.01em}
.mono{font-family:'IBM Plex Mono',monospace;letter-spacing:.06em;text-transform:uppercase}
a{text-decoration:none}
:focus-visible{outline:3px solid rgba(184,68,31,.55);outline-offset:2px}

header{background:var(--nuit);color:var(--creme);border-bottom:1px solid var(--line-soft)}
.header-inner{max-width:1180px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;padding:16px 24px;gap:16px}
.logo{display:flex;align-items:center;gap:12px;color:var(--creme)}
.logo .mark{width:38px;height:38px;border-radius:8px;background:linear-gradient(155deg,var(--laterite),var(--laterite-dark));display:flex;align-items:center;justify-content:center;font-family:'Fraunces',serif;font-weight:700;font-size:18px}
.logo .word{font-family:'Fraunces',serif;font-size:19px;font-weight:600;line-height:1.1;display:block}
.logo .tag{font-size:10px;color:var(--sable);opacity:.8;display:block;margin-top:2px}
.header-inner a.retour{color:var(--sable);font-size:14px;padding:8px 16px;border-radius:20px;border:1px solid var(--line-soft);transition:var(--transition-base)}
.header-inner a.retour:hover{background:rgba(250,246,238,.1);color:var(--creme)}

main{flex:1;display:flex;align-items:center;justify-content:center;padding:36px 16px}
.auth-card{width:100%;max-width:520px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:32px 30px;box-shadow:0 16px 40px rgba(20,33,58,.08)}
.auth-card h2{color:var(--nuit);font-size:1.6rem;margin-bottom:6px}
.auth-card .sous-titre{color:rgba(30,26,18,.65);font-size:.9rem;margin-bottom:22px}

.form-label{font-size:.82rem;font-weight:600}
.form-control{border-radius:8px;border-color:var(--line);padding:10px 14px}
.form-control:focus{border-color:var(--laterite);box-shadow:0 0 0 .25rem rgba(184,68,31,.18)}
.form-text{font-size:.74rem}

.btn-ajamat{background:var(--laterite);color:var(--creme);border:none;border-radius:8px;padding:11px 20px;font-weight:600;transition:var(--transition-base);width:100%}
.btn-ajamat:hover{background:var(--laterite-dark);color:var(--creme);transform:translateY(-2px)}
.btn-ajamat:disabled{opacity:.7;cursor:not-allowed;transform:none}

.alert-erreur{background:#fee2e2;color:#991b1b;border:1px solid #ef4444;border-radius:10px;padding:12px 16px;font-size:.85rem;margin-bottom:18px}
.alert-erreur ul{margin:0;padding-left:18px}
.lien-bas{text-align:center;margin-top:18px;font-size:.88rem;color:rgba(30,26,18,.7)}
.lien-bas a{color:var(--laterite);font-weight:600}

.pwd-wrap{position:relative}
.pwd-wrap .voir{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;font-size:1rem;color:rgba(30,26,18,.55)}

footer{border-top:1px solid var(--line);padding:20px 0;text-align:center;background:var(--creme)}
footer .mono{font-size:10.5px;color:rgba(30,26,18,.45)}
</style>
</head>
<body>

<header>
    <div class="header-inner">
        <a href="<?= base_url('accueil') ?>" class="logo">
            <div class="mark">A</div>
            <div>
                <span class="word">AJAMAT</span>
                <span class="tag mono">Immobilier · Sénégal</span>
            </div>
        </a>
        <a href="<?= base_url('proprietes') ?>" class="retour">← Retour aux biens</a>
    </div>
</header>

<main>
    <div class="auth-card">
        <h2>Créer mon compte</h2>
        <p class="sous-titre">
            Un compte vous permet de réserver un bien, suivre vos demandes et payer en ligne depuis votre espace.
        </p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert-erreur" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (!empty($erreurs)): ?>
            <div class="alert-erreur" role="alert">
                <ul>
                    <?php foreach ((array) $erreurs as $e): ?>
                        <li><?= esc($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="form-inscription" action="<?= base_url('client/inscription/store') ?>" method="POST" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="retour" value="<?= esc($retour) ?>">

            <div class="row">
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="prenom">Prénom</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" required minlength="2" maxlength="100"
                           autocomplete="given-name" placeholder="Moussa" value="<?= esc((string) old('prenom')) ?>">
                </div>
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="nom">Nom</label>
                    <input type="text" class="form-control" id="nom" name="nom" required minlength="2" maxlength="100"
                           autocomplete="family-name" placeholder="Diop" value="<?= esc((string) old('nom')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" required maxlength="255"
                       autocomplete="email" placeholder="moussa@example.com" value="<?= esc((string) old('email')) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label" for="telephone">Numéro de téléphone</label>
                <input type="tel" class="form-control" id="telephone" name="telephone" required minlength="9" maxlength="30"
                       autocomplete="tel" placeholder="+221 77 000 00 00" value="<?= esc((string) old('telephone')) ?>">
                <div class="form-text">L'agence vous contactera sur ce numéro.</div>
            </div>

            <div class="row">
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="pwd-wrap">
                        <input type="password" class="form-control" id="password" name="password" required minlength="8"
                               autocomplete="new-password" placeholder="8 caractères minimum">
                        <button type="button" class="voir" data-cible="password" aria-label="Afficher le mot de passe">👁</button>
                    </div>
                </div>
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="password_confirm">Confirmer</label>
                    <div class="pwd-wrap">
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" required minlength="8"
                               autocomplete="new-password" placeholder="Répétez le mot de passe">
                        <button type="button" class="voir" data-cible="password_confirm" aria-label="Afficher la confirmation">👁</button>
                    </div>
                </div>
            </div>

            <div id="msg-client" class="alert-erreur d-none" role="alert"></div>

            <button type="submit" class="btn btn-ajamat" id="btn-inscrire">Créer mon compte</button>
        </form>

        <p class="lien-bas">
            Vous avez déjà un compte ?
            <a href="<?= base_url('login') . ($retour !== '' ? '?retour=' . rawurlencode($retour) : '') ?>">Se connecter</a>
        </p>
    </div>
</main>

<footer>
    <div class="mono">&copy; 2026 AJAMAT IMMOBILIER — Tous droits réservés.</div>
</footer>

<script>
const form = document.getElementById('form-inscription');
const msg  = document.getElementById('msg-client');
const btn  = document.getElementById('btn-inscrire');

// Afficher / masquer les mots de passe
document.querySelectorAll('.voir').forEach(b => {
    b.addEventListener('click', () => {
        const champ = document.getElementById(b.dataset.cible);
        champ.type = champ.type === 'password' ? 'text' : 'password';
    });
});

// Vérifications rapides avant envoi (le serveur revalide toujours)
form.addEventListener('submit', e => {
    const erreurs = [];
    const tel = form.telephone.value.replace(/\D/g, '');

    if (form.prenom.value.trim().length < 2) erreurs.push('Le prénom est obligatoire.');
    if (form.nom.value.trim().length < 2) erreurs.push('Le nom est obligatoire.');
    if (!/^\S+@\S+\.\S+$/.test(form.email.value.trim())) erreurs.push('Adresse email invalide.');
    if (tel.length < 9) erreurs.push('Numéro de téléphone invalide.');
    if (form.password.value.length < 8) erreurs.push('Le mot de passe doit contenir au moins 8 caractères.');
    if (form.password.value !== form.password_confirm.value) erreurs.push('Les mots de passe ne correspondent pas.');

    if (erreurs.length) {
        e.preventDefault();
        msg.innerHTML = '<ul>' + erreurs.map(t => '<li>' + t + '</li>').join('') + '</ul>';
        msg.classList.remove('d-none');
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