<?php
namespace App\Controllers;

use App\Models\M_Property;
use App\Models\M_reservations;
use App\Models\M_notification;
use App\Models\M_paiement;

class C_reservations extends BaseController
{
    /* ===================== CÔTÉ CLIENT (page publique) ===================== */

    public function demander(int $offreId)
    {
        // Champ piège invisible : seuls les robots le remplissent
        if ($this->request->getPost('website')) {
            return redirect()->back()->with('success', "Demande envoyée. L'agence vous répondra bientôt.");
        }

        // 3 demandes maximum par adresse IP toutes les 10 minutes
        if (service('throttler')->check('resa_' . md5($this->request->getIPAddress()), 3, 10 * MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Trop de demandes. Réessayez dans quelques minutes.');
        }

        $rules = [
            'nom_client' => 'required|min_length[2]|max_length[100]',
            'email'      => 'required|valid_email|max_length[150]',
            'telephone'  => 'required|regex_match[/^\+?[0-9 ]{7,16}$/]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $propertyModel = new M_Property();
        $bien          = $propertyModel->find($offreId);
        if (! $bien || strtolower($bien['statut'] ?? '') !== 'disponible') {
            return redirect()->back()->with('error', "Ce bien n'est plus disponible.");
        }

        $nom   = trim($this->request->getPost('nom_client'));
        $email = strtolower(trim($this->request->getPost('email')));

        $db = \Config\Database::connect();
        $db->transStart();

        $reservations = new M_reservations();
        $reservations->insert([
            'offre_id'   => $offreId,
            'agence_id'  => $bien['agence_id'],
            'nom_client' => $nom,
            'email'      => $email,
            'telephone'  => preg_replace('/\s+/', '', $this->request->getPost('telephone')),
            'statut'     => 'en_attente',
        ]);
        $reservationId = $reservations->getInsertID();

        $propertyModel->update($offreId, ['statut' => 'reserve']);

        (new M_notification())->insert([
            'agence_id'      => $bien['agence_id'],
            'reservation_id' => $reservationId,
            'titre'          => 'Nouvelle demande de réservation',
            'message'        => $nom . ' souhaite réserver « ' . $bien['titre'] . ' ».',
            'type'           => 'reservation',
            'lu'             => 0,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', "Erreur lors de l'envoi de la demande.");
        }
        return redirect()->back()->with('success', "Demande envoyée. L'agence vous répondra bientôt.");
    }

    /* ===================== CÔTÉ AGENCE ===================== */

    /** L'agence accepte : bien occupé + lien de paiement pour le client */
    public function accepter(int $id)
    {
        $res = $this->reservationDeMonAgence($id);
        if (! $res || $res['statut'] !== 'en_attente') {
            return redirect()->back()->with('error', 'Réservation introuvable ou déjà traitée.');
        }

        $bien = (new M_Property())->find($res['offre_id']);
        if (! $bien) {
            return redirect()->back()->with('error', 'Le bien associé est introuvable.');
        }

        $montant = (int) $this->request->getPost('montant');
        if ($montant < 100 || $montant > 100000000) {
            return redirect()->back()->with('error', 'Indiquez un montant valide (entre 100 et 100 000 000 FCFA).');
        }

        $token = bin2hex(random_bytes(24)); // 48 caractères hexadécimaux, valable 48 h
        $db    = \Config\Database::connect();
        $db->transStart();

        (new M_reservations())->update($id, ['statut' => 'acceptee']);
        (new M_Property())->update($res['offre_id'], ['statut' => 'occupe']);

        // Les autres demandes en attente sur ce bien sont refusées
        (new M_reservations())->where('offre_id', $res['offre_id'])
            ->where('statut', 'en_attente')->where('id !=', $id)
            ->set(['statut' => 'refusee'])->update();

        (new M_paiement())->insert([
            'reservation_id' => $id,
            'agence_id'      => $res['agence_id'],
            'token'          => $token,
            'montant'        => $montant,
            'statut'         => 'en_attente',
        ]);

        (new M_notification())->where('reservation_id', $id)->set(['lu' => 1])->update();
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', "Erreur lors de l'acceptation.");
        }

        $lien   = base_url('paiement/' . $token);
        $envoye = $this->envoyerLien($res, $bien['titre'], $montant, $lien);

        return redirect()->back()->with('success', $envoye
            ? 'Réservation acceptée. Le lien de paiement a été envoyé au client par email.'
            : "Réservation acceptée. L'email n'a pas pu partir : envoyez ce lien au client (valable 48 h) : " . $lien);
    }

    /** L'agence refuse : le bien "reserve" redevient disponible s'il n'y a plus de demande en attente */
    public function refuser(int $id)
    {
        $res = $this->reservationDeMonAgence($id);
        if (! $res || $res['statut'] !== 'en_attente') {
            return redirect()->back()->with('error', 'Réservation introuvable ou déjà traitée.');
        }

        (new M_reservations())->update($id, ['statut' => 'refusee']);
        (new M_notification())->where('reservation_id', $id)->set(['lu' => 1])->update();

        $autresEnAttente = (new M_reservations())
            ->where('offre_id', $res['offre_id'])
            ->where('statut', 'en_attente')
            ->where('id !=', $id)
            ->countAllResults();

        $propertyModel = new M_Property();
        $bien          = $propertyModel->find($res['offre_id']);
        $libere        = false;

        if ($autresEnAttente === 0 && $bien && strtolower($bien['statut'] ?? '') === 'reserve') {
            $propertyModel->update($res['offre_id'], ['statut' => 'disponible']);
            $libere = true;
        }

        return redirect()->back()->with('success', $libere
            ? 'Demande refusée. Le bien est de nouveau disponible.'
            : "Demande refusée. D'autres demandes restent en attente sur ce bien.");
    }
public function statut()
{
    $propertyId = (int) $this->request->getPost('property_id');
    $tel = substr(preg_replace('/\D+/', '', (string) $this->request->getPost('telephone')), -9);

    $liste = $this->reservationModel->where('offre_id', $propertyId)->orderBy('id', 'desc')->findAll();
    $trouve = null;
    foreach ($liste as $r) {
        if ($tel !== '' && substr(preg_replace('/\D+/', '', (string) $r['telephone']), -9) === $tel) { $trouve = $r; break; }
    }
    if (!$trouve) {
        return $this->response->setJSON(['etat' => 'introuvable', 'csrf' => csrf_hash()]);
    }

    $st = strtolower($trouve['statut']);
    $etat = in_array($st, ['acceptee', 'accepte', 'attente_paiement'], true) ? 'acceptee'
          : (in_array($st, ['refusee', 'refuse'], true) ? 'refusee'
          : (in_array($st, ['payee', 'paye', 'confirmee', 'confirme'], true) ? 'payee' : 'en_attente'));

    $out = ['etat' => $etat, 'csrf' => csrf_hash()];
    if ($etat === 'acceptee') {
        $pay = $this->paiementModel->where('reservation_id', $trouve['id'])->orderBy('id', 'desc')->first();
        if ($pay) { $out['lien'] = base_url('paiement/' . $pay['token']); $out['montant'] = (float) $pay['montant']; }
    }
    return $this->response->setJSON($out);
}
    /** Fin de location (ou paiement jamais reçu) : le bien redevient disponible */
    public function liberer(int $id)
    {
        $res = $this->reservationDeMonAgence($id);
        if (! $res || $res['statut'] !== 'acceptee') {
            return redirect()->back()->with('error', 'Réservation introuvable.');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        (new M_reservations())->update($id, ['statut' => 'terminee']);
        (new M_Property())->update($res['offre_id'], ['statut' => 'disponible']);
        // Le lien de paiement devient inutilisable s'il n'a pas été payé
        (new M_paiement())->where('reservation_id', $id)->where('statut', 'en_attente')->set(['statut' => 'annule'])->update();
        $db->transComplete();

        return redirect()->back()->with($db->transStatus() ? 'success' : 'error',
            $db->transStatus() ? 'Le bien est de nouveau disponible.' : 'Erreur lors de la libération du bien.');
    }

    public function notificationsLues()
    {
        if ($agenceId = session()->get('agence_id')) {
            (new M_notification())->where('agence_id', $agenceId)->where('lu', 0)->set(['lu' => 1])->update();
        }
        return redirect()->back();
    }

    /* ===================== PRIVÉ ===================== */

    private function envoyerLien(array $res, string $titreBien, int $montant, string $lien): bool
    {
        $email = \Config\Services::email();
        $email->setTo($res['email']);
        $email->setSubject('Votre réservation est acceptée - paiement');
        $email->setMailType('html');
        $email->setMessage(
            '<p>Bonjour ' . esc($res['nom_client']) . ',</p>'
            . '<p>Votre demande pour <strong>' . esc($titreBien) . '</strong> a été acceptée.</p>'
            . '<p>Montant à régler : <strong>' . number_format($montant, 0, ',', ' ') . ' FCFA</strong></p>'
            . '<p><a href="' . $lien . '">Payer par Wave, Orange Money ou Free Money</a> (lien valable 48 h)</p>'
            . '<p style="font-size:12px;color:#666">AJAMAT ne vous demandera jamais votre code secret ou PIN.</p>'
        );
        return $email->send(false);
    }

    /** Une agence ne gère que ses propres réservations */
    private function reservationDeMonAgence(int $id): ?array
    {
        $agenceId = session()->get('agence_id');
        if (! $agenceId) {
            return null;
        }
        return (new M_reservations())->where('id', $id)->where('agence_id', $agenceId)->first();
    }
}