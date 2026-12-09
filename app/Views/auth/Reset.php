<?= $this->extend('auth/layout') ?>

<?= $this->section('content') ?>

<h1>Nouveau mot de passe</h1>
<p class="subtitle">Choisissez un mot de passe d'au moins 8 caractères.</p>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach (session()->getFlashdata('errors') as $err): ?>
            <div><?= esc($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form action="<?= base_url('password/reset') ?>" method="POST" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">

    <div class="mb-3">
        <label for="password" class="form-label">Nouveau mot de passe</label>
        <div class="password-wrapper">
            <input type="password" name="password" id="password" class="form-control"
                   placeholder="••••••••" autocomplete="new-password" required autofocus>
            <button type="button" class="password-toggle" aria-label="Afficher le mot de passe"
                    onclick="togglePassword('password')">👁</button>
        </div>
    </div>

    <div class="mb-3">
        <label for="password_confirm" class="form-label">Confirmer le mot de passe</label>
        <div class="password-wrapper">
            <input type="password" name="password_confirm" id="password_confirm" class="form-control"
                   placeholder="••••••••" autocomplete="new-password" required>
            <button type="button" class="password-toggle" aria-label="Afficher le mot de passe"
                    onclick="togglePassword('password_confirm')">👁</button>
        </div>
    </div>

    <button type="submit" class="btn btn-login">Enregistrer le mot de passe</button>
</form>

<?= $this->endSection() ?>