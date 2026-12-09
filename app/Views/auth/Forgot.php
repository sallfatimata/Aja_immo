<?= $this->extend('auth/layout') ?>

<?= $this->section('content') ?>

<h1> Change votre Mot de passe </h1>
<p class="subtitle">
    Saisissez l'adresse email de votre compte. Nous vous enverrons  pour choisir un nouveau mot de passe.
</p>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="alert"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php if (session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach (session()->getFlashdata('errors') as $err): ?>
            <div><?= esc($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form action="<?= base_url('mot-de-passe-oublie') ?>" method="POST" novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label for="email" class="form-label">Adresse email</label>
        <input type="email" name="email" id="email" class="form-control"
               value="<?= esc(old('email')) ?>" placeholder="vous@exemple.com" required autofocus>
    </div>

    <button type="submit" class="btn btn-login">Envoyer</button>
</form>

<a class="back-link" href="<?= base_url('login') ?>">Retour à la connexion</a>

<?= $this->endSection() ?>