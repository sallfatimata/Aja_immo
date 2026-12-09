<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivre ma réservation - AJAMAT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    :root { --nuit:#14213A; --nuit-2:#1E3358; --laterite:#B8441F; --laterite-dark:#8F3417; --sable:#ECDFC4; --creme:#FAF6EE; --ink:#1E1A12; --line:rgba(30,26,18,.12); }
    body { background:var(--creme); color:var(--ink); font-family:'Inter',system-ui,sans-serif; -webkit-font-smoothing:antialiased; min-height:100vh; }
    h1,h2,h3,h4 { font-family:'Fraunces',serif; font-weight:600; color:var(--nuit); }
    header { background:var(--nuit); }
    .brand { display:flex; align-items:center; gap:10px; padding:14px 0; color:#fff; text-decoration:none; }
    .brand .mark { width:34px; height:34px; border-radius:8px; background:linear-gradient(155deg,var(--laterite),var(--laterite-dark)); display:flex; align-items:center; justify-content:center; font-family:'Fraunces',serif; font-weight:700; }
    .brand .word { font-family:'Fraunces',serif; font-size:20px; font-weight:600; }
    .card-suivi { background:#fff; border:1px solid var(--line); border-radius:16px; padding:22px; }
    .btn-primary { background:var(--laterite); border-color:var(--laterite); font-weight:600; border-radius:8px; }
    .btn-primary:hover, .btn-primary:focus { background:var(--laterite-dark); border-color:var(--laterite-dark); }
    .form-control { border-radius:8px; }
    :focus-visible { outline:3px solid rgba(184,68,31,.55); outline-offset:2px; }
    .etape { border-left:4px solid var(--line); padding:4px 0 4px 14px; }
    .etape.ok { border-color:#10b981; }
    .etape.alerte { border-color:var(--laterite); }
    .etape.ko { border-color:#ef4444; }
    .dates { color:var(--laterite-dark); font-weight:600; }
    .btn-payer { background:#10b981; color:#fff; font-weight:700; border-radius:10px; padding:12px 20px; display:inline-block; text-decoration:none; }
    .btn-payer:hover { background:#0ea371; color:#fff; }
    </style>
</head>

<body>
    <?php
    /*
     * Variables envoyées par le contrôleur :
     *   $resultats : null (avant recherche) ou tableau de réservations, chacune avec
     *                ['bien' => ligne de l'offre ou null, 'paiement' => ligne du paiement ou null]
     *   $erreur    : message d'erreur éventuel
     */
    $resultats = $resultats ?? null;
    $erreur    = $erreur ?? session()->getFlashdata('error');
    $fcfa      = fn($n) => number_format((float) $n, 0, ',', ' ') . ' FCFA';

    $payes = ['paye', 'payee', 'confirme', 'confirmee'];
    $acceptes = ['accepte', 'acceptee', 'attente_paiement'];
    ?>

    <header>
        <div class="container">
            <a class="brand" href="<?= base_url('accueil') ?>">
                <span class="mark" aria-hidden="true">A</span>
                <span class="word">AJAMAT</span>
            </a>
        </div>
    </header>

    <main class="container my-4 my-md-5" style="max-width: 760px;">
        <h1 class="h2 mb-2">Suivre ma réservation</h1>
        <p class="text-muted">Entrez le téléphone et l'e-mail utilisés lors de votre demande pour voir la réponse de l'agence.</p>

        <?php if (!empty($erreur)): ?>
        <div class="alert alert-danger" role="alert"><?= esc(is_array($erreur) ? implode(' · ', $erreur) : $erreur) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('reservation/suivi') ?>" class="card-suivi mb-4">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" class="form-control" inputmode="tel" autocomplete="tel" placeholder="77 123 45 67" required
                           value="<?= esc(service('request')->getPost('telephone') ?? '') ?>">
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="email">E-mail</label>
                    <input type="email" id="email" name="email" class="form-control" autocomplete="email" placeholder="vous@exemple.com" required
                           value="<?= esc(service('request')->getPost('email') ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Voir mes demandes</button>
        </form>

        <?php if ($resultats !== null): ?>
            <?php if (empty($resultats)): ?>
                <div class="alert alert-light border text-center py-4">Aucune demande trouvée avec ces informations. Vérifiez votre numéro et votre e-mail.</div>
            <?php else: foreach ($resultats as $r):
                $st    = strtolower(trim($r['statut'] ?? 'en_attente'));
                $bien  = $r['bien'] ?? null;
                $pay   = $r['paiement'] ?? null;
                $titre = $bien['titre'] ?? ('Offre n° ' . ($r['offre_id'] ?? ''));

                if (in_array($st, $payes, true)) { $classe = 'ok'; }
                elseif (in_array($st, $acceptes, true)) { $classe = 'alerte'; }
                elseif (in_array($st, ['refuse', 'refusee', 'annule', 'annulee'], true)) { $classe = 'ko'; }
                else { $classe = ''; }

                $expire = null;
                if ($pay && !empty($pay['created_at'])) {
                    try { $expire = (new DateTime($pay['created_at']))->modify('+48 hours'); } catch (Throwable $e) {}
                }
                $lienValide = $pay && ($pay['statut'] ?? '') === 'en_attente' && (!$expire || $expire > new DateTime());
            ?>
            <div class="card-suivi mb-3">
                <h2 class="h5 mb-1"><?= esc($titre) ?></h2>
                <div class="dates mb-3">📅 Du <?= esc($r['date_debut']) ?> au <?= esc($r['date_fin']) ?></div>

                <div class="etape <?= $classe ?>">
                    <?php if (in_array($st, $payes, true)): ?>
                        <strong>✅ Réservation confirmée</strong>
                        <p class="mb-0 text-muted">Votre paiement est enregistré. L'agence vous contactera pour la suite.</p>

                    <?php elseif (in_array($st, $acceptes, true)): ?>
                        <strong>🎉 Votre demande est acceptée</strong>
                        <p class="text-muted mb-2">
                            Pour confirmer, payez <?= $pay ? '<strong>' . $fcfa($pay['montant'] ?? 0) . '</strong>' : 'le montant demandé' ?>
                            par Wave ou Orange Money.
                        </p>
                        <?php if ($lienValide): ?>
                            <a class="btn-payer" href="<?= base_url('paiement/' . $pay['token']) ?>">Payer maintenant</a>
                            <?php if ($expire): ?><p class="small text-muted mt-2 mb-0">Lien valable jusqu'au <?= $expire->format('d/m/Y à H:i') ?>.</p><?php endif; ?>
                        <?php else: ?>
                            <p class="small text-danger mb-0">Le lien de paiement a expiré ou n'est plus disponible. Contactez l'agence pour en recevoir un nouveau.</p>
                        <?php endif; ?>

                    <?php elseif (in_array($st, ['refuse', 'refusee'], true)): ?>
                        <strong>❌ Demande refusée</strong>
                        <p class="mb-0 text-muted">L'agence ne peut pas répondre favorablement à cette demande. Vous pouvez choisir une autre offre ou d'autres dates.</p>

                    <?php elseif (in_array($st, ['annule', 'annulee'], true)): ?>
                        <strong>Réservation annulée</strong>

                    <?php else: ?>
                        <strong>⏳ Demande envoyée</strong>
                        <p class="mb-0 text-muted">L'agence étudie votre demande. Revenez sur cette page pour voir sa réponse.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>