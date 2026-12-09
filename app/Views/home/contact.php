<?php $activeTab = $activeTab ?? 'accueil'; ?>
<section class="page <?= $activeTab === 'contact' ? 'active' : '' ?>" id="page-contact">
    <div class="sec-head">
        <div>
            <h2>Contactez-nous</h2>
            <p>Une question ou un projet immobilier ? Nos équipes sont à votre écoute.</p>
        </div>
    </div>

    <div class="contact-wrap">
        <form class="contact" method="post" action="<?= base_url('contact/envoyer') ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="c-nom">Nom complet</label>
                <input type="text" name="nom_complet" id="c-nom" required placeholder="Ex: Mamadou Ndiaye">
            </div>
            <div class="field">
                <label for="c-email">Adresse e-mail</label>
                <input type="email" name="email" id="c-email" required placeholder="nom@exemple.com">
            </div>
            <div class="field">
                <label for="c-sujet">Sujet</label>
                <select name="objet" id="c-sujet">
                    <option value="information">Demande d'information</option>
                    <option value="partenariat">Devenir agence partenaire</option>
                    <option value="support">Support technique</option>
                </select>
            </div>
            <div class="field">
                <label for="c-telephone">Téléphone</label>
                <input type="text" name="telephone" id="c-telephone" placeholder="+221 7X XXX XX XX">
            </div>
            <div class="field">
                <label for="c-message">Message</label>
                <textarea name="message" id="c-message" required placeholder="Votre message..."></textarea>
            </div>
            <button type="submit" class="btn-nuit">Envoyer le message</button>
        </form>

        <div class="contact-info">
            <h3>AJAMAT IMMOBILIER</h3>
            <p>Le carrefour de l'immobilier connecté au Sénégal.</p>
            <div class="contact-row">
                <div class="ic">📍</div>
                <div>Avenue Léopold Sédar Senghor, Dakar, Sénégal</div>
            </div>
            <div class="contact-row">
                <div class="ic">📞</div>
                <div>+221 33 800 00 00 / +221 77 000 00 00</div>
            </div>
            <div class="contact-row">
                <div class="ic">✉️</div>
                <div>contact@ajamat-immobilier.sn</div>
            </div>
        </div>
    </div>
</section>
