<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =====================================================================
// PUBLIC
// =====================================================================
$routes->get('/', 'Home::index');
$routes->get('accueil', 'C_AdminProperty::accueil');
$routes->get('proprietes', 'C_AdminProperty::index');
$routes->get('agences', 'C_AdminAgence::index');
$routes->get('contact', 'C_AdminProperty::contact');
$routes->get('propos', 'C_AdminProperty::propos');
$routes->get('admin/properties/detail/(:num)', 'C_AdminProperty::detail/$1');
$routes->post('admin/properties/archiver/(:num)',  'C_AdminProperty::archiver/$1');
$routes->post('admin/properties/restaurer/(:num)', 'C_AdminProperty::restaurer/$1');
// Formulaires publics : limités en fréquence (anti-spam / anti-bruteforce)
$routes->post('contact/envoyer', 'C_AdminProperty::envoyer');
$routes->post('admin/properties/reserver', 'C_AdminProperty::reserver');

// ---------- Authentification ----------
$routes->get('login', 'C_auth::index');
$routes->post('login', 'C_auth::login');
$routes->get('logout', 'C_auth::logout');                      // idéalement POST
$routes->get('inscription', 'C_auth::inscription');
$routes->post('inscription/store', 'C_auth::store');

// Mot de passe oublié (sans connexion)
$routes->get('mot-de-passe-oublie', 'Password::forgot');
$routes->post('mot-de-passe-oublie', 'Password::sendLink');
$routes->get('password/reset/(:segment)', 'Password::reset/$1');
$routes->post('password/reset', 'Password::updateReset');

// ---------- Paiement ----------
// L'IPN est appelé par le prestataire : exclu du CSRF (voir Filters.php), vérifié par HMAC
$routes->post('paiement/ipn', 'C_paiement::ipn');
// succes / annule : affichage seulement. Le statut "payé" ne doit venir que de l'IPN.
$routes->get('paiement/succes/(:segment)', 'C_paiement::succes/$1');
$routes->get('paiement/annule/(:segment)', 'C_paiement::annule/$1');
$routes->post('paiement/payer/(:segment)', 'C_paiement::payer/$1');
$routes->get('paiement/(:segment)', 'C_paiement::afficher/$1');
$routes->get('paiement/(:any)', 'C_paiement::index/$1');
$routes->post('paiement/payer/(:any)', 'C_paiement::payer/$1');

// ❌ Route "corriger-images" supprimée : elle écrivait sur le disque sans aucune protection.


// =====================================================================
// UTILISATEUR CONNECTÉ (partenaire ou admin) : changer son mot de passe
// =====================================================================
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('password/change', 'Password::change');
    $routes->post('password/store', 'Password::store');
     // Gestion des réservations par l'agence
    $routes->post('reservations/accepter/(:num)', 'C_reservations::accepter/$1');
    $routes->post('reservations/refuser/(:num)', 'C_reservations::refuser/$1');


// Route publique pour le paiement client après validation

});


// =====================================================================
// PARTENAIRE CONNECTÉ
// =====================================================================
$routes->group('', ['filter' => 'partner'], static function ($routes) {
    $routes->get('auth', 'C_auth::auth');
    $routes->get('admin/agences', 'C_AdminAgence::index');

    // Réservations
    $routes->post('agence/reservations/accepter/(:num)', 'C_reservations::accepter/$1');
    $routes->post('agence/reservations/refuser/(:num)', 'C_reservations::refuser/$1');
    $routes->post('agence/reservations/liberer/(:num)', 'C_reservations::liberer/$1');
    $routes->post('agence/notifications/lues', 'C_reservations::notificationsLues');

    // Propriétés
    $routes->post('admin/properties/store', 'C_AdminProperty::store');
    $routes->post('admin/properties/update/(:num)', 'C_AdminProperty::update/$1');
    $routes->post('admin/properties/statut/(:num)', 'C_AdminProperty::changerStatut/$1');
    $routes->post('admin/properties/delete/(:num)', 'C_AdminProperty::delete/$1');   // ✅ GET → POST

    // Agences
    $routes->post('admin/agences/store', 'C_AdminAgence::store');
    $routes->post('admin/agences/update/(:num)', 'C_AdminAgence::update/$1');
    $routes->post('agence/store', 'C_AdminAgence::store');   // ✅ était hors groupe (donc public). À supprimer si inutilisée.
});


// =====================================================================
// ADMINISTRATEUR
// =====================================================================
$routes->group('admin', ['filter' => 'admin'], static function ($routes) {
    $routes->get('', 'C_AdminProperty::admin');
    $routes->get('agence/proprietes/(:num)', 'C_AdminProperty::voirProprietesAgence/$1');

    // ✅ Actions qui modifient des données : GET → POST
    $routes->post('agences/accepter/(:num)', 'C_auth::accepterUtilisateur/$1');
    $routes->post('agences/refuser/(:num)', 'C_auth::refuser/$1');
    $routes->post('agences/bloquer/(:num)', 'C_auth::bloquer/$1');
    $routes->post('agences/debloquer/(:num)', 'C_auth::debloquer/$1');
    $routes->post('agences/toggle-statut/(:num)', 'C_AdminProperty::toggleStatutAgence/$1');
});


$routes->post('reservation/demander', 'C_reservation::demander');
$routes->post('paiement/ipn',         'C_reservations::ipn');
$routes->get('paiement/succes',       'C_reservations::succes');
$routes->get('paiement/annule',       'C_reservations::annule');
$routes->get('paiement/(:segment)',   'C_reservations::payer/$1');
$routes->get('reservation/annuler/(:num)', 'C_reservations::annuler/$1');
$routes->post('admin/reservations/accepter/(:num)', 'C_auth::accepterReservation/$1');
$routes->post('admin/reservations/refuser/(:num)',  'C_auth::refuserReservation/$1');
// Routes.php
$routes->post('reservation/statut', 'C_reservations::statut');

$routes->get('abonnement/choisir/(:segment)', 'C_abonnement::choisir/$1');
$routes->post('abonnement/payer', 'C_abonnement::payer');

$routes->post('abonnement/payer', 'C_abonnement::payer');
$routes->get('abonnement/retour', 'C_abonnement::retour');
$routes->get('abonnement/annule', 'C_abonnement::annule');
$routes->post('abonnement/ipn',   'C_abonnement::ipn');
$routes->get('abonnement/quittance/(:segment)', 'C_abonnement::quittance/$1');
// client
// $routes->get('client/espace', 'C_client::espace');
// $routes->get('client/reservations', 'C_client::reservations');
// $routes->get('client/notifications', 'C_client::notifications');

// $routes->post('client/profil/modifier', 'C_client::modifierProfil');
// $routes->post('client/signalement/creer', 'C_client::creer');

$routes->group('client', function($routes) {

    $routes->get('espace', 'C_client::espace');

    $routes->get('reserver/(:num)', 'C_client::reserver/$1');

    $routes->get('profil', 'C_client::profil');
    $routes->post('signalement/creer', 'C_client::creer');
    $routes->post('demande/enregistrer', 'C_client::enregistrerDemande');
});

