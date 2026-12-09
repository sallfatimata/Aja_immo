<?php
/**
 * partials/modal_bien.php
 * Fiche détail d'un bien + formulaire de réservation.
 * Les champs sont remplis par public/assets/js/proprietes.js (ouvrirDetail).
 */
?>
<div class="modal fade" id="modalDetailBien" tabindex="-1" aria-labelledby="modalDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bien-modal">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title font-monospace" id="modalDetailLabel">Détails du bien</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>

            <div class="modal-body p-0">
                <div class="row g-0">

                    <!-- Colonne gauche : image et informations -->
                    <div class="col-md-6 bg-light p-3">
                        <div id="modal-bien-img" class="bien-modal__img">
                            <span id="modal-bien-badge"
                                class="badge bg-dark position-absolute top-0 start-0 m-2 px-2 py-1">IMMOBILIER</span>
                        </div>

                        <h4 id="modal-bien-titre" class="fw-bold mb-1 bien-modal__titre"></h4>
                        <p id="modal-bien-adresse" class="text-muted mb-2 small">📍 --</p>

                        <div class="d-flex gap-2 mb-2 flex-wrap" id="modal-bien-specs"></div>

                        <h5 id="modal-bien-prix" class="text-danger fw-bold mb-2">-- FCFA</h5>

                        <p id="modal-bien-description" class="bien-modal__desc"></p>
                    </div>

                    <!-- Colonne droite : réservation -->
                    <div class="col-md-6 p-4 bg-white">
                        <h5 class="fw-bold mb-3 bien-modal__titre">📅 Réserver ce bien</h5>

                        <!-- Affiché à la place du formulaire quand le bien est occupé -->
                        <div id="msg-occupe" class="alert alert-warning d-none small">
                            ⛔ Ce bien est actuellement occupé. Contactez l'agence pour connaître ses disponibilités.
                        </div>

                        <form id="form-reservation" action="<?= base_url('admin/properties/reserver') ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="property_id" id="modal-bien-id">

                            <div class="mb-3">
                                <label class="form-label small fw-bold" for="res-nom">Nom complet</label>
                                <input type="text" class="form-control form-control-sm" id="res-nom" name="nom_client"
                                    required placeholder="Ex: Moussa Diop">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold" for="res-tel">Numéro de téléphone</label>
                                <input type="tel" class="form-control form-control-sm" id="res-tel" name="telephone"
                                    required placeholder="Ex: +221 77 000 00 00">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold" for="res-email">Email</label>
                                <input type="email" class="form-control form-control-sm" id="res-email" name="email"
                                    required placeholder="Ex: moussa@example.com">
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label small fw-bold" for="res-debut">Date de début</label>
                                    <input type="date" class="form-control form-control-sm" id="res-debut"
                                        name="date_debut" required>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label small fw-bold" for="res-fin">Date de fin</label>
                                    <input type="date" class="form-control form-control-sm" id="res-fin" name="date_fin">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold" for="res-message">Message ou commentaires</label>
                                <textarea class="form-control form-control-sm" id="res-message" name="message" rows="2"
                                    placeholder="Précisions sur votre demande..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-ajamat w-100 py-2">Confirmer la demande de
                                réservation</button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
