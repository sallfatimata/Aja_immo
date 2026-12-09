<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Mot de passe') ?> - AJAMAT IMMOBILIER</title>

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
            --creme: #FAF6EE;
            --ink: #1E1A12;
            --line: rgba(30, 26, 18, 0.12);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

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

        .login-wrapper { width: 100%; max-width: 420px; position: relative; z-index: 2; }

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

        .login-card p.subtitle { color: rgba(30, 26, 18, 0.6); font-size: 0.88rem; margin-bottom: 26px; }

        .form-label { font-weight: 600; font-size: 0.85rem; color: var(--nuit); margin-bottom: 6px; }

        .form-control {
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 11px 14px;
            font-size: 0.92rem;
            background: #fff;
        }

        .form-control:focus {
            border-color: var(--laterite);
            box-shadow: 0 0 0 0.2rem rgba(184, 68, 31, 0.15);
        }

        .password-wrapper { position: relative; }
        .password-wrapper .form-control { padding-right: 44px; }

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

        .back-link { display: block; text-align: center; margin-top: 18px; font-size: 0.85rem; color: var(--nuit); }
        .back-link:hover { color: var(--laterite); }

        .alert { border-radius: 9px; font-size: 0.85rem; padding: 12px 14px; margin-bottom: 18px; }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="login-card">

            <div class="login-eyebrow">AJAMAT IMMOBILIER</div>

            <?= $this->renderSection('content') ?>

        </div>
    </div>

    <script>
        function togglePassword(fieldId) {
            const input = document.getElementById(fieldId);
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>

</html>