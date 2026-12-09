<?php

namespace App\Controllers;

use App\Controllers\BaseController;

/**
 * Côté client (public) : envoi d'une DEMANDE de réservation, sans paiement.
 * Le paiement se fait plus tard, par lien, après acceptation de l'agence
 * (voir C_reservations::accepter() et C_reservations::payer()).
 */
class C_reservation extends BaseController
{
    /** Doit rester identique à C_reservations::TAUX_ACOMPTE */
    private const TAUX_ACOMPTE = 0.10;

    public function demander()
    {
        $db      = db_connect();
        $request = $this->request;

        $propertyId = (int) $request->getPost('property_id');
        $nomClient  = trim((string) $request->getPost('nom_client'));
        $telephone  = trim((string) $request->getPost('telephone'));
        $email      = trim((string) $request->getPost('email'));
        $dateDebut  = (string) $request->getPost('date_debut');
        $dateFin    = (string) $request->getPost('date_fin');
        $message    = trim((string) $request->getPost('message'));

        // --- Validation ---
        if (mb_strlen($nomClient) < 3
            || strlen(preg_replace('/\D+/', '', $telephone)) < 9
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Veuillez vérifier vos informations.');
        }

        if ($dateDebut === '' || $dateDebut < date('Y-m-d') || ($dateFin !== '' && $dateFin < $dateDebut)) {
            return redirect()->back()->withInput()->with('error', 'Dates invalides.');
        }

        $now = date('Y-m-d H:i:s');

        $db->transStart();

        // Verrou sur le bien : deux clients ne peuvent pas le demander en même temps
        $offre = $db->query('SELECT * FROM offres WHERE id = ? FOR UPDATE', [$propertyId])->getRowArray();

        if (! $offre || strtolower((string) $offre['statut']) !== 'disponible') {
            $db->transComplete();
            return redirect()->back()->with('error', $offre ? 'Ce bien n\'est plus disponible.' : 'Bien introuvable.');
        }

        $prix    = (float) $offre['prix'];
        $montant = (int) round(
            strtolower((string) ($offre['type_offre'] ?? '')) === 'location'
                ? $prix                      // location : un mois
                : $prix * self::TAUX_ACOMPTE // vente : acompte
        );

        $ligne = [
            'offre_id'   => $offre['id'],
            'agence_id'  => $offre['agence_id'] ?? null,
            'nom_client' => $nomClient,
            'telephone'  => $telephone,
            'email'      => $email,
            'date_debut' => $dateDebut,
            'date_fin'   => $dateFin !== '' ? $dateFin : null,
            'message'    => $message,
            'montant'    => $montant,
            'statut'     => 'en_attente',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        // Colonne `token` UNIQUE éventuelle : valeur aléatoire pour éviter les doublons ''
        if ($db->fieldExists('token', 'reservations')) {
            $ligne['token'] = bin2hex(random_bytes(16));
        }

        $db->table('reservations')->insert($ligne);

        // Le bien est mis en attente le temps que l'agence réponde (remis "disponible" si refus / expiration)
        $db->table('offres')->where('id', $offre['id'])->update([
            'statut' => 'reserve', 'updated_at' => $now,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Une erreur est survenue. Veuillez réessayer.');
        }

        return redirect()->to(base_url('proprietes'))->with(
            'success',
            'Votre demande a bien été envoyée. L\'agence va l\'examiner ; si elle l\'accepte, vous recevrez un lien de paiement valable 48 h.'
        );
    }
}