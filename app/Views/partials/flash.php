<?php
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashErrors  = session()->getFlashdata('errors'); // erreurs de validation (tableau)
?>
<?php if ($flashSuccess): ?>
<div class="alert alert-success"><?= esc($flashSuccess) ?></div>
<?php endif; ?>

<?php if ($flashError): ?>
<div class="alert alert-error"><?= esc($flashError) ?></div>
<?php endif; ?>

<?php if (! empty($flashErrors)): ?>
<div class="alert alert-error">
    <ul style="margin:0;padding-left:18px;">
        <?php foreach ((array) $flashErrors as $err): ?>
        <li><?= esc($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>
