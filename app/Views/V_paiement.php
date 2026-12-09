<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Paiement - AJAMAT Immobilier</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --nuit:#14213A; --laterite:#B8441F; --laterite-dark:#8F3417; --creme:#FAF6EE; --ink:#1E1A12; }
        body { font-family:'Inter',system-ui,sans-serif; background:var(--creme); color:var(--ink); min-height:100vh; }
        .brand { font-family:'Fraunces',serif; color:var(--nuit); font-weight:700; }
        .card { border-radius:16px; }
        .montant { background:var(--creme); border-radius:12px; padding:16px; }
        .btn-pay { background:var(--nuit); color:#fff; font-weight:600; padding:13px; border-radius:10px; }
        .btn-pay:hover, .btn-pay:focus-visible { background:var(--laterite); color:#fff; }
        .btn-pay:disabled { opacity:.6; }
        .secure { font-size:.8rem; color:rgba(30,26,18,.65); }
    </style>
</head>
<body>
<div class="container py-5" style="max-width:520px;">
  <div class="card border-0 shadow-sm"><div class="card-body p-4">
    <h1 class="brand h4 mb-3">AJAMAT Immobilier</h1>

    <?php if (session()->getFlashdata('error')): ?>
      <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php if ($etat === 'choix'): ?>
      <p class="mb-1">Bonjour <strong><?= esc($res['nom_client']) ?></strong>,</p>
      <p class="text-muted">Votre demande pour <strong><?= esc($bien['titre']) ?></strong> a été acceptée par l'agence.</p>

      <div class="montant mb-3">
        <span class="small text-muted">Montant à payer</span><br>
        <span class="fs-3 fw-bold"><?= number_format((float) $p['montant'], 0, ',', ' ') ?> FCFA</span>
        <?php if (! empty($p['created_at'])): ?>
          <div class="small text-muted mt-1">Lien valable jusqu'au <?= date('d/m/Y à H\hi', strtotime($p['created_at'] . ' +48 hours')) ?></div>
        <?php endif; ?>
      </div>

      <form method="POST" action="<?= base_url('paiement/payer/' . $p['token']) ?>" class="d-grid gap-2" id="formPay">
        <?= csrf_field() ?>
        <button name="methode" value="Wave" class="btn btn-pay">🌊 Payer avec Wave</button>
        <button name="methode" value="Orange Money" class="btn btn-pay">🟠 Payer avec Orange Money</button>
        <button name="methode" value="Free Money" class="btn btn-pay">🔴 Payer avec Free Money</button>
      </form>
      <p class="secure mt-3 mb-0">🔒 Vous serez redirigé vers la page sécurisée de l'opérateur. AJAMAT ne vous demandera jamais votre code secret ou PIN.</p>

    <?php elseif ($etat === 'succes'): ?>
      <?php if ($p['statut'] === 'paye'): ?>
        <div class="alert alert-success mb-0" role="status">✅ Paiement confirmé. L'agence vous contactera très bientôt.</div>
      <?php else: ?>
        <div class="alert alert-info mb-2" role="status">⏳ Paiement en cours de confirmation…</div>
        <p class="text-muted small mb-3">Cela prend en général quelques secondes. Vous ne serez débité qu'une seule fois.</p>
        <a class="btn btn-pay w-100" href="<?= base_url('paiement/' . $p['token']) ?>">Actualiser le statut</a>
      <?php endif; ?>

    <?php elseif ($etat === 'annule'): ?>
      <div class="alert alert-warning" role="status">Paiement annulé. Aucun montant n'a été débité.</div>
      <a class="btn btn-pay w-100" href="<?= base_url('paiement/' . $p['token']) ?>">Réessayer</a>

    <?php elseif ($etat === 'expire'): ?>
      <div class="alert alert-warning mb-2" role="alert">Ce lien de paiement a expiré.</div>
      <p class="text-muted small mb-0">Contactez l'agence pour recevoir un nouveau lien.</p>

    <?php else: ?>
      <div class="alert alert-secondary mb-0" role="alert">Ce lien de paiement n'est plus valide.</div>
    <?php endif; ?>
  </div></div>
</div>

<script>
// Évite le double clic : un seul départ vers l'opérateur
document.getElementById('formPay')?.addEventListener('submit', function (e) {
    const b = e.submitter;
    setTimeout(() => this.querySelectorAll('button').forEach(x => x.disabled = true));
    if (b) b.textContent = 'Redirection…';
});
</script>
</body>
</html>