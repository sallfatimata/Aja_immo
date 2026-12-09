<?php
namespace App\Controllers;

use App\Models\M_Property;
use App\Models\M_reservations;
use App\Models\M_notification;
use App\Models\M_paiement;

use App\Libraries\PayDunyaClient;
use Dompdf\Dompdf;
use CodeIgniter\Exceptions\PageNotFoundException;

class C_abonnement extends BaseController
{

 // ⚠️ À ADAPTER : tes vrais tarifs en FCFA
    private const TARIFS = [
        'mensuel' => ['montant' => 10000,  'mois' => 1,  'label' => 'Abonnement mensuel'],
        'annuel'  => ['montant' => 100000, 'mois' => 12, 'label' => 'Abonnement annuel'],
    ];

    public function choisir($formule)
{
    if (!in_array($formule, ['mensuel', 'annuel'], true)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Vérifier que l'utilisateur est connecté.
    // Vérifier sa période d'essai gratuite.
    // Afficher la page de souscription.

    return view('V_abonnement', [
        'formule' => $formule
    ]);
}
//  public function payer()
//     {
//         $typeAbonnement = $this->request->getPost('type_abonnement');
//         $nom             = $this->request->getPost('nom');
//         $email           = $this->request->getPost('email');
//         $operateur       = $this->request->getPost('operateur');

//         // Vérification des champs
//         if (
//             empty($typeAbonnement) ||
//             empty($nom) ||
//             empty($email) ||
//             empty($operateur)
//         ) {
//             return redirect()->back()
//                 ->with('error', 'Veuillez remplir tous les champs.');
//         }

//         // Vérifier le type d'abonnement
//         if (!in_array($typeAbonnement, ['mensuel', 'annuel'], true)) {
//             return redirect()->back()
//                 ->with('error', 'Type d’abonnement invalide.');
//         }

//         // À compléter : enregistrer l'abonnement et initier le paiement.

//         return redirect()->back()
//             ->with('success', 'Votre demande d’abonnement a été reçue.');
//     }



   
    /* ---------------------------------------------------------
       1. Formulaire du modal → création facture → redirection
    ---------------------------------------------------------- */
    public function payer()
    {
        $type  = (string) $this->request->getPost('type_abonnement');
        $nom   = trim((string) $this->request->getPost('nom'));
        $email = trim((string) $this->request->getPost('email'));
        $op    = (string) $this->request->getPost('operateur') ?: 'paydunya';

        if (!isset(self::TARIFS[$type]) || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to(base_url('#paiement'))->with('error', 'Formulaire invalide.');
        }

        $tarif     = self::TARIFS[$type];
        $db        = db_connect();
        $reference = 'AJ' . date('ymdHis') . random_int(100, 999);

        // L'agence est retrouvée par son e-mail (agences.email est unique) ; null si inconnue
        $agence = $db->table('agences')->select('id')->where('email', $email)->where('deleted_at', null)->get()->getRowArray();

        $db->table('abonnements')->insert([
            'agence_id'          => $agence['id'] ?? null,
            'nom'                => $nom,
            'email'              => $email,
            'type_abonnement'    => $type,
            'montant'            => $tarif['montant'],
            'operateur'          => $op,
            'statut'             => 'en_attente',
            'reference_paiement' => $reference,
            'cle_acces'          => bin2hex(random_bytes(16)),
            'date_creation'      => date('Y-m-d H:i:s'),
        ]);

        $res = (new PayDunyaClient())->createInvoice(
            $tarif['montant'],
            $tarif['label'] . ' - ' . $nom,
            $reference,
            [
                'ipn'    => base_url('abonnement/ipn'),
                'return' => base_url('abonnement/retour'),
                'cancel' => base_url('abonnement/annule'),
            ]
        );

        if (($res['response_code'] ?? '') !== '00') {
            log_message('error', 'PayDunya create : ' . json_encode($res));
            $db->table('abonnements')->where('reference_paiement', $reference)
               ->update(['statut' => 'echec', 'reponse_brute' => json_encode($res)]);
            return redirect()->to(base_url('#paiement'))->with('error', 'Paiement indisponible, réessayez.');
        }

        $db->table('abonnements')->where('reference_paiement', $reference)->update(['token' => $res['token']]);

        return redirect()->to($res['response_text']);   // page de paiement PayDunya
    }

    /* ---------------------------------------------------------
       2. Retour client (return_url) : PayDunya ajoute ?token=...
    ---------------------------------------------------------- */
    public function retour()
    {
        $token = (string) $this->request->getGet('token');
        if ($token === '') {
            return redirect()->to(base_url())->with('error', 'Retour de paiement invalide.');
        }

        $etat = $this->finaliser($token);
        $abo  = db_connect()->table('abonnements')->where('token', $token)->get()->getRowArray();

        if ($etat === 'paye' && $abo) {
            return redirect()->to(base_url())->with(
                'success',
                'Paiement confirmé. Votre quittance : ' . base_url('abonnement/quittance/' . $abo['cle_acces'])
            );
        }
        if ($etat === 'pending') {
            return redirect()->to(base_url())->with('error', 'Paiement en cours de validation. La quittance sera disponible dès confirmation.');
        }
        return redirect()->to(base_url())->with('error', 'Le paiement n\'a pas abouti.');
    }

    public function annule()
    {
        $token = (string) $this->request->getGet('token');
        if ($token !== '') {
            db_connect()->table('abonnements')->where('token', $token)->where('statut', 'en_attente')->update(['statut' => 'echec']);
        }
        return redirect()->to(base_url('#paiement'))->with('error', 'Paiement annulé.');
    }

    /* ---------------------------------------------------------
       3. IPN (serveur → serveur). Route à exclure du CSRF.
    ---------------------------------------------------------- */
    public function ipn()
    {
        $data  = $this->request->getPost('data');
        $hash  = $data['hash'] ?? null;
        $token = $data['invoice']['token'] ?? null;

        if (!$token || !(new PayDunyaClient())->hashValide($hash)) {
            log_message('warning', 'IPN PayDunya rejeté (hash invalide).');
            return $this->response->setStatusCode(403)->setBody('forbidden');
        }

        $this->finaliser($token);   // re-vérifie via l'API avant d'activer quoi que ce soit
        return $this->response->setStatusCode(200)->setBody('ok');
    }

    /* ---------------------------------------------------------
       4. Cœur : confirme, active l'abonnement, génère la quittance
          (idempotent : retour + IPN peuvent arriver tous les deux)
    ---------------------------------------------------------- */
    private function finaliser(string $token): string
    {
        $db  = db_connect();
        $abo = $db->table('abonnements')->where('token', $token)->get()->getRowArray();
        if (!$abo) {
            return 'inconnu';
        }
        if ($abo['statut'] === 'paye') {
            return 'paye';
        }

        $conf   = (new PayDunyaClient())->confirm($token);
        $status = $conf['status'] ?? 'pending';

        if ($status === 'completed' && (int) ($conf['invoice']['total_amount'] ?? 0) === (int) $abo['montant']) {
            // Si l'agence a déjà un abonnement en cours, on prolonge à la suite
            $fin0 = $db->query(
                "SELECT MAX(date_fin) AS f FROM abonnements WHERE email = ? AND statut = 'paye' AND id_abonnement <> ?",
                [$abo['email'], $abo['id_abonnement']]
            )->getRow()->f ?? null;

            $debut = new \DateTimeImmutable('now');
            if ($fin0 && strtotime($fin0) > time()) {
                $debut = new \DateTimeImmutable($fin0);
            }
            $fin = $debut->modify('+' . self::TARIFS[$abo['type_abonnement']]['mois'] . ' month');

            $db->transStart();
            // verrou : on ne traite qu'une seule fois
            $db->query(
                "UPDATE abonnements SET statut='paye', paye_le=?, receipt_url=?, reponse_brute=?, date_debut=?, date_fin=?
                 WHERE id_abonnement=? AND statut <> 'paye'",
                [date('Y-m-d H:i:s'), $conf['receipt_url'] ?? null, json_encode($conf),
                 $debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), $abo['id_abonnement']]
            );
            if ($db->affectedRows() === 1) {
                $this->genererQuittance((int) $abo['id_abonnement']);
            }
            $db->transComplete();
            return 'paye';
        }

        if (in_array($status, ['cancelled', 'failed'], true)) {
            $db->table('abonnements')->where('id_abonnement', $abo['id_abonnement'])
               ->update(['statut' => 'echec', 'reponse_brute' => json_encode($conf)]);
            return $status;
        }
        return 'pending';
    }

    /* ---------------------------------------------------------
       5. Quittance PDF (Dompdf) : composer require dompdf/dompdf
    ---------------------------------------------------------- */
    private function genererQuittance(int $aboId): void
    {
        $db  = db_connect();
        $row = $db->table('abonnements')->where('id_abonnement', $aboId)->get()->getRowArray();

        $numero = sprintf('Q-%s-%06d', date('Y'), $aboId);

        $pdf = new Dompdf();
        $pdf->loadHtml(view('quittance_pdf', [
            'q' => $row, 'numero' => $numero, 'label' => self::TARIFS[$row['type_abonnement']]['label'],
        ]));
        $pdf->setPaper('A5', 'landscape');
        $pdf->render();

        $dir = WRITEPATH . 'quittances/';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $fichier = $dir . $numero . '.pdf';
        file_put_contents($fichier, $pdf->output());

        $db->table('quittances')->insert([
            'abonnement_id' => $aboId, 'numero' => $numero, 'fichier' => $fichier, 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /* Téléchargement protégé par la clé aléatoire de l'abonnement */
    public function quittance(string $cle)
    {
        $q = db_connect()->table('quittances q')
            ->select('q.numero, q.fichier')
            ->join('abonnements a', 'a.id_abonnement = q.abonnement_id')
            ->where('a.cle_acces', $cle)->get()->getRowArray();

        if (!$q || !is_file($q['fichier'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $this->response->download($q['fichier'], null)->setFileName($q['numero'] . '.pdf');
    }
}
