<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\M_user;
use App\Models\M_signalements;
/**
 * Espace client AJAMAT.
 *
 * Parcours :
 *  1. Le visiteur ouvre la fiche d'un bien (publique) : proprietes/detail/{id}
 *  2. Il clique sur « Réserver » -> client/reserver/{id}
 *       - pas connecté : création de compte (ou connexion), puis retour sur la fiche
 *       - connecté     : retour sur le formulaire de la fiche
 *  3. Il envoie sa demande -> client/demande/enregistrer
 *  4. Il suit sa demande (acceptée, refusée, paiement) dans client/espace
 */
class C_client extends BaseController
{
    /** URL de la fiche publique d'un bien. */
    private function urlDetail(int $id): string
    {
        return base_url('proprietes/detail/' . $id);
    }

    /**
     * Vérifie qu'un client est connecté.
     * Si non : mémorise l'adresse de retour et envoie vers la création de compte.
     */
    private function verifierConnexion(?string $retour = null)
    {
        $session = session();

        if (!$session->get('isLoggedIn')) {
            if ($retour) {
                $session->set('redirect_after_login', $retour);
            }
            $session->set('inscription_client', true);

            return redirect()->to(base_url('inscription'))
                ->with('error', 'Créez votre compte client (ou connectez-vous) pour réserver et suivre vos demandes.');
        }

        if ($session->get('role') !== 'client') {
            return redirect()->to(base_url($session->get('role') === 'admin' ? 'admin' : 'auth'))
                ->with('error', 'Cette page est réservée aux clients.');
        }

        return null;
    }

    /** Annonces visibles (table `offres`, hors archivées). */
    private function chargerAnnonces(): array
    {
        return \Config\Database::connect()->table('offres')
            ->select('offres.*, agences.nom AS agence_nom')
            ->join('agences', 'agences.id = offres.agence_id', 'left')
            ->where('offres.archive', 0)
            ->where('offres.deleted_at', null)
            ->orderBy('offres.id', 'DESC')
            ->get()
            ->getResultArray();
            return array_map([\App\Libraries\GeoSenegal::class, 'completer'], $annonces);
    }

    /** Messages du client, déduits de l'état de ses demandes. */
    private function notificationsDepuis(array $reservations): array
    {
        $liste = [];

        foreach ($reservations as $r) {
            $bien   = $r['titre_bien'] ?? 'votre demande';
            $statut = $r['statut'] ?? 'en_attente';
            $date   = $r['updated_at'] ?? $r['created_at'] ?? null;

            if ($statut === 'acceptee') {
                $paye = ($r['pay_statut'] ?? '') === 'paye';
                $liste[] = [
                    'titre'      => $paye ? 'Paiement confirmé' : 'Demande acceptée',
                    'message'    => $paye
                        ? 'Votre paiement pour « ' . $bien . ' » est confirmé.'
                        : 'L\'agence a accepté votre demande pour « ' . $bien . ' ». Vous pouvez maintenant payer.',
                    'lu'         => $paye ? 1 : 0,
                    'created_at' => $date,
                ];
            } elseif ($statut === 'refusee') {
                $liste[] = [
                    'titre'      => 'Demande refusée',
                    'message'    => 'L\'agence ne peut pas donner suite à votre demande pour « ' . $bien . ' ».',
                    'lu'         => 0,
                    'created_at' => $date,
                ];
            } else {
                $liste[] = [
                    'titre'      => 'Demande envoyée',
                    'message'    => 'Votre demande pour « ' . $bien . ' » est en attente de réponse de l\'agence.',
                    'lu'         => 1,
                    'created_at' => $date,
                ];
            }
        }

        return $liste;
    }

    /* =====================================================================
     *  ESPACE CLIENT
     * ===================================================================== */

    public function espace()
    {
        if ($redirection = $this->verifierConnexion(base_url('client/espace'))) {
            return $redirection;
        }

        $userId = (int) session()->get('user_id');
        $client = (new M_user())->find($userId);

        if (!$client) {
            session()->destroy();

            return redirect()->to(base_url('login'))->with('error', 'Votre compte est introuvable.');
        }

        $db = \Config\Database::connect();

        // Demandes du client connecté (colonne reservations.client_id)
        $reservations = $db->table('reservations r')
            ->select('r.*, o.titre AS titre_bien, o.categorie, o.ville, o.adresse, o.prix, o.type_offre, r.created_at AS date_demande')
            ->join('offres o', 'o.id = r.offre_id', 'left')
            ->where('r.client_id', $userId)
            ->where('r.deleted_at', null)
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        // Paiement lié à chaque demande acceptée
        if ($reservations) {
            $paiements = $db->table('paiements')
                ->whereIn('reservation_id', array_column($reservations, 'id'))
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            $parReservation = [];
            foreach ($paiements as $p) {
                $parReservation[(int) $p['reservation_id']] = $p;
            }

            foreach ($reservations as &$r) {
                $p = $parReservation[(int) $r['id']] ?? null;
                $r['pay_token']   = (!empty($p['token'])) ? $p['token'] : null;
                $r['pay_statut']  = $p['statut'] ?? null;
                $r['pay_montant'] = $p['montant'] ?? null;
            }
            unset($r);
        }

        $signalements = $db->table('signalements')
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return view('V_espace_client', [
            'client'        => $client,
            'reservations'  => $reservations,
            'annonces'      => $this->chargerAnnonces(),
            'notifications' => $this->notificationsDepuis($reservations),
            'signalements'  => $signalements,
        ]);
    }

    /* =====================================================================
     *  RÉSERVER : point d'entrée du bouton « Réserver » de la fiche
     * ===================================================================== */

    public function reserver($idBien = 0)
    {
        $idBien  = (int) $idBien;
        // $retour  = $this->urlDetail($idBien) . '#reservation';
        $retour = base_url('client/espace') . '?bien=' . $idBien;   // à la place de urlDetail(...)#reservation
        $session = session();

        if ($idBien <= 0) {
            return redirect()->to(base_url('proprietes'))->with('error', 'Bien introuvable.');
        }

        if (!$session->get('isLoggedIn')) {
            $session->set('redirect_after_login', $retour);
            $session->set('inscription_client', true);

            // ?action=login : le visiteur a déjà un compte
            $cible = $this->request->getGet('action') === 'login' ? 'login' : 'inscription';

            return redirect()->to(base_url($cible))
                ->with('success', 'Connectez-vous ou créez votre compte pour réserver ce bien.');
        }

        if ($session->get('role') !== 'client') {
            return redirect()->to($this->urlDetail($idBien))
                ->with('error', 'Seuls les comptes clients peuvent réserver. Connectez-vous avec un compte client.');
        }

        return redirect()->to($retour);
        
    }

    /* =====================================================================
     *  ENREGISTRER UNE DEMANDE (réservation ou visite)
     * ===================================================================== */

    public function enregistrerDemande()
    {
        $propertyId = (int) $this->request->getPost('property_id');
        $retourBien = $propertyId > 0 ? $this->urlDetail($propertyId) . '#reservation' : null;

        if ($redirection = $this->verifierConnexion($retourBien)) {
            return $redirection;
        }

        $userId = (int) session()->get('user_id');
        $type   = $this->request->getPost('type_demande') === 'visite' ? 'visite' : 'reservation';
        $debut  = trim((string) ($this->request->getPost('date_debut') ?: $this->request->getPost('date_visite')));
        $fin    = trim((string) $this->request->getPost('date_fin'));
        $message = trim((string) $this->request->getPost('message'));
        $retourErreur = $retourBien ?? base_url('client/espace');

        if ($propertyId <= 0) {
            return redirect()->to(base_url('client/espace'))->with('error', 'Veuillez sélectionner une annonce valide.');
        }

        $db    = \Config\Database::connect();
        $offre = $db->table('offres')
            ->where('id', $propertyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!$offre || !empty($offre['archive'])) {
            return redirect()->to(base_url('proprietes'))->with('error', 'Ce bien n\'est plus disponible.');
        }

        $statutBien = strtolower((string) ($offre['statut'] ?? 'disponible'));
        if ($statutBien === 'occupe') {
            return redirect()->to($retourErreur)->with('error', 'Ce bien est déjà occupé.');
        }
        if ($type === 'reservation' && $statutBien === 'reserve') {
            return redirect()->to($retourErreur)->with('error', 'Ce bien est déjà réservé. Vous pouvez demander une visite.');
        }
        if (empty($offre['agence_id'])) {
            return redirect()->to($retourErreur)->with('error', 'Ce bien n\'accepte pas de demande en ligne.');
        }

        // Dates
        $d = \DateTime::createFromFormat('Y-m-d', $debut);
        if (!$d || $d->format('Y-m-d') !== $debut) {
            return redirect()->to($retourErreur)->withInput()->with('error', 'Veuillez choisir une date valide.');
        }
        if ($debut < date('Y-m-d')) {
            return redirect()->to($retourErreur)->withInput()->with('error', 'La date ne peut pas être dans le passé.');
        }
        if ($fin !== '' && $fin < $debut) {
            return redirect()->to($retourErreur)->withInput()->with('error', 'La date de fin doit être après la date de début.');
        }

        // Informations du client (compte connecté)
        $client = (new M_user())->find($userId);
        if (!$client) {
            session()->destroy();

            return redirect()->to(base_url('login'))->with('error', 'Votre compte est introuvable.');
        }

        $telephone = trim((string) ($this->request->getPost('telephone') ?: ($client['telephone'] ?? '')));
        if ($telephone === '') {
            return redirect()->to($retourErreur)->withInput()->with('error', 'Veuillez indiquer un numéro de téléphone.');
        }

        // Une seule demande en attente par bien
        $doublon = $db->table('reservations')
            ->where('client_id', $userId)
            ->where('offre_id', $propertyId)
            ->where('statut', 'en_attente')
            ->where('deleted_at', null)
            ->countAllResults();
        if ($doublon > 0) {
            return redirect()->to(base_url('client/espace'))
                ->with('error', 'Vous avez déjà une demande en attente pour ce bien.');
        }

        $nomClient = trim(($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? ''));
        $maintenant = date('Y-m-d H:i:s');
        $prefixe    = $type === 'visite' ? '[Demande de visite] ' : '[Réservation] ';

        $db->transStart();

        $db->table('reservations')->insert([
            'offre_id'   => $propertyId,
            'agence_id'  => (int) $offre['agence_id'],
            'client_id'  => $userId,
            'nom_client' => $nomClient,
            'telephone'  => $telephone,
            'email'      => $client['email'],
            'date_debut' => $debut,
            'date_fin'   => $fin !== '' ? $fin : null,
            'message'    => $prefixe . $message,
            'statut'     => 'en_attente',
            'montant'    => 0, // calculé par l'agence à l'acceptation
            'created_at' => $maintenant,
            'updated_at' => $maintenant,
        ]);
        $reservationId = $db->insertID();

        // Notification pour l'agence
        $db->table('notifications')->insert([
            'agence_id'      => (int) $offre['agence_id'],
            'reservation_id' => $reservationId,
            'titre'          => $type === 'visite' ? 'Nouvelle demande de visite' : 'Nouvelle demande de réservation',
            'message'        => sprintf(
                '%s (%s) souhaite %s « %s » à partir du %s.',
                $nomClient,
                $telephone,
                $type === 'visite' ? 'visiter' : 'réserver',
                $offre['titre'],
                date('d/m/Y', strtotime($debut))
            ),
            'type'           => 'reservation',
            'lu'             => 0,
            'created_at'     => $maintenant,
            'updated_at'     => $maintenant,
        ]);

        // Une réservation bloque le bien ; une simple visite non
        if ($type === 'reservation') {
            $db->table('offres')->where('id', $propertyId)->update(['statut' => 'reserve', 'updated_at' => $maintenant]);
        }

        $db->transComplete();

        if (!$db->transStatus() || !$reservationId) {
            log_message('error', 'Demande client échouée : ' . json_encode($db->error()));

            return redirect()->to($retourErreur)->withInput()
                ->with('error', 'Une erreur est survenue. Veuillez réessayer.');
        }

        return redirect()->to(base_url('client/espace') . '#reservations')
            ->with('success', 'Votre demande a bien été envoyée. Suivez sa réponse ci-dessous.');
    }

    /* =====================================================================
     *  SIGNALEMENT
     * ===================================================================== */

    public function creerSignalement()
    {
        if ($redirection = $this->verifierConnexion()) {
            return $redirection;
        }

        $userId     = (int) session()->get('user_id');
        $propertyId = (int) $this->request->getPost('property_id');
        $objet      = trim((string) $this->request->getPost('objet'));
        $message    = trim((string) $this->request->getPost('message'));

        if ($objet === '' || $message === '') {
            return redirect()->to(base_url('client/espace') . '#signalements')
                ->with('error', 'Veuillez renseigner l\'objet et le détail de votre signalement.');
        }

        \Config\Database::connect()->table('signalements')->insert([
            'user_id'     => $userId,
            'property_id' => $propertyId > 0 ? $propertyId : null,
            'objet'       => mb_substr($objet, 0, 150),
            'message'     => $message,
            'statut'      => 'nouveau',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('client/espace') . '#signalements')
            ->with('success', 'Votre signalement a bien été transmis.');
    }

    /* =====================================================================
     *  PROFIL
     * ===================================================================== */

    public function profil()
    {
        if ($redirection = $this->verifierConnexion()) {
            return $redirection;
        }

        $client = (new M_user())->find((int) session()->get('user_id'));

        return view('client/profil', ['client' => $client]);
    }
        public function creer()
    {
        $session = session();

        // Vérifier si le client est connecté
        if (!$session->has('user_id')) {
            return redirect()->to('/auth')
                ->with('error', 'Veuillez vous connecter.');
        }

        $model = new M_signalements();

        $data = [
            'user_id'     => $session->get('user_id'),
            'property_id' => $this->request->getPost('property_id'),
            'objet'       => trim($this->request->getPost('objet')),
            'message'     => trim($this->request->getPost('message')),
            'statut'      => 'en_attente',
        ];

        // Validation
        $rules = [
            'property_id' => 'required|integer',
            'objet'       => 'required|min_length[3]|max_length[255]',
            'message'     => 'required|min_length[10]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        // Enregistrement
        if ($model->insert($data)) {
            return redirect()->back()
                ->with('success', 'Votre signalement a été envoyé avec succès.');
        }

        return redirect()->back()
            ->withInput()
            ->with('error', 'Une erreur est survenue lors de l’enregistrement.');
    }
}