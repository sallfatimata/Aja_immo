<?php
// Mode « client » : activé par ?type=client (bouton « Se connecter » de la réservation)
$type       = (string) (service('request')->getGet('type') ?? old('type') ?? '');
$clientSeul = ($type === 'client');   // venu du bouton « Se connecter » de la réservation
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - AJAMAT IMMOBILIER</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,700;1,9..144,600&family=IBM+Plex+Mono:wght@500;600&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet">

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
            --line-soft: rgba(250, 246, 238, 0.18);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, var(--nuit) 0%, var(--nuit-2) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--ink);
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 85% 15%, rgba(184, 68, 31, 0.25), transparent 55%);
            pointer-events: none;
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 2;
        }

        .login-card {
            background: var(--creme);
            border-radius: 18px;
            padding: 36px 32px;
            box-shadow: 0 20px 50px rgba(20, 33, 58, 0.35);
        }

        .login-eyebrow {
            font-family: 'IBM Plex Mono', monospace;
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--laterite);
            font-weight: 600;
            margin-bottom: 6px;
        }

        .login-card h1 {
            font-family: 'Fraunces', serif;
            font-weight: 600;
            font-size: 1.6rem;
            color: var(--nuit);
            margin-bottom: 6px;
        }

        .login-card p.subtitle {
            color: rgba(30, 26, 18, 0.6);
            font-size: 0.88rem;
            margin-bottom: 22px;
        }

        .info-retour {
            background: #fff7e0;
            color: #7a5600;
            border-radius: 9px;
            font-size: .82rem;
            padding: 10px 12px;
            margin-bottom: 18px;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--nuit);
            margin-bottom: 6px;
        }

        .form-control {
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 11px 14px;
            font-size: 0.92rem;
            background: #ffffff;
        }

        .form-control:focus {
            border-color: var(--laterite);
            box-shadow: 0 0 0 0.2rem rgba(184, 68, 31, 0.15);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper .form-control {
            padding-right: 45px;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(30, 26, 18, 0.45);
            font-size: 0.85rem;
            cursor: pointer;
            padding: 4px;
        }

        .btn-login {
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

        .btn-login:hover {
            background-color: var(--laterite-dark);
            box-shadow: 0 4px 14px rgba(184, 68, 31, 0.3);
            color: var(--creme);
        }

        .btn-login:disabled {
            opacity: .7;
            cursor: not-allowed;
        }

        .lien-oublie {
            font-size: 0.85rem;
            color: var(--laterite);
            font-weight: 600;
            text-decoration: none;
        }

        .lien-oublie:hover {
            color: var(--laterite-dark);
            text-decoration: underline;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid var(--line);
            font-size: 0.85rem;
            color: rgba(30, 26, 18, 0.6);
        }

        .register-link a {
            color: var(--laterite);
            font-weight: 700;
            text-decoration: none;
            margin-left: 4px;
        }

        .register-link a:hover {
            color: var(--laterite-dark);
            text-decoration: underline;
        }

        .alert {
            border-radius: 9px;
            font-size: 0.85rem;
            padding: 12px 14px;
            margin-bottom: 18px;
        }
    </style>
</head>

<body>

    <div class="login-wrapper">

        <div class="login-card">

            <div class="login-eyebrow">
                AJAMAT IMMOBILIER
            </div>

            <h1><?= $clientSeul ? 'CONNEXION CLIENT' : 'CONNEXION' ?></h1>

            <p class="subtitle">
                <?= $clientSeul
                    ? 'Connectez-vous avec votre compte client pour réserver un bien.'
                    : 'Connectez-vous pour accéder à votre espace.' ?>
            </p>

            <?php if ($clientSeul): ?>
                <div class="info-retour" role="status">
                    🔐 Accès réservé aux clients. Vous serez redirigé vers votre espace client.
                </div>
            <?php endif; ?>

            <!-- Message d'erreur -->
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger" role="alert">
                    <?= esc(session()->getFlashdata('error')) ?>
                </div>
            <?php endif; ?>

            <!-- Message de succès -->
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success" role="status">
                    <?= esc(session()->getFlashdata('success')) ?>
                </div>
            <?php endif; ?>

            <!-- Erreurs de validation -->
            <?php if (isset($validation)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= $validation->listErrors() ?>
                </div>
            <?php endif; ?>

            <!-- FORMULAIRE CONNEXION -->
            <form id="form-login" action="<?= base_url('login') ?>" method="POST" novalidate>

                <?= csrf_field() ?>
                <input type="hidden" name="type" value="<?= esc($type) ?>">

                <!-- EMAIL -->
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse email</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="form-control"
                        placeholder="vous@exemple.com"
                        value="<?= esc((string) old('email')) ?>"
                        autocomplete="email"
                        required
                        autofocus>
                </div>

                <!-- MOT DE PASSE -->
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe</label>
                    <div class="password-wrapper">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required>
                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword()"
                            aria-label="Afficher le mot de passe">
                            👁
                        </button>
                    </div>
                </div>

                <!-- MOT DE PASSE OUBLIE -->
                <div class="text-end mb-2">
                    <a href="<?= base_url('mot-de-passe-oublie') ?>" class="lien-oublie">
                        Mot de passe oublié ?
                    </a>
                </div>

                <!-- BOUTON CONNEXION -->
                <button type="submit" class="btn btn-login" id="btn-login">
                    Se connecter
                </button>

            </form>

            <!-- INSCRIPTION -->
            <div class="register-link">
                <span>Vous n'avez pas de compte ?</span>
                <a href="<?= base_url('inscription') . ($clientSeul ? '?role=client' : '') ?>">
                    Inscrivez-vous
                </a>
            </div>

        </div>

    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        // Évite le double envoi
        document.getElementById('form-login').addEventListener('submit', function () {
            const btn = document.getElementById('btn-login');
            btn.disabled = true;
            btn.textContent = 'Connexion…';
        });

        window.addEventListener('pageshow', function (e) {
            if (e.persisted) {
                const btn = document.getElementById('btn-login');
                btn.disabled = false;
                btn.textContent = 'Se connecter';
            }
        });
    </script>

</body>

</html>