<?php
namespace App\Controllers;

use App\Models\M_Property;
use App\Models\M_reservations;
use App\Models\M_notification;
use App\Models\M_paiement;
use CodeIgniter\Exceptions\PageNotFoundException;

class C_paiement extends BaseController
{
    private const METHODES        = ['Wave', 'Orange Money', 'Free Money'];
    private const VALIDITE_HEURES = 48;

    /** Page où le client choisit son moyen de paiement */
    public function afficher(string $token)
    {
        [$p, $res, $bien] = $this->charger($token);
        return view('V_paiement', ['p' => $p, 'res' => $res, 'bien' => $bien, 'etat' => $this->etat($p, $res)]);
    }

    /** Création de la demande chez PayTech puis redirection */
    public function payer(string $token)
    {
        [$p, $res, $bien] = $this->charger($token);

        $methode = $this->request->getPost('methode');
        if (! in_array($methode, self::METHODES, true)) {
            return redirect()->back()->with('error', 'Choisissez un moyen de paiement.');
        }
        if ($this->etat($p, $res) !== 'choix') {
            return redirect()->back()->with('error', "Ce lien de paiement n'est plus valide.");
        }

        $ref = 'AJM-' . $p['id'] . '-' . time();

        $payload = [
            'item_name'      => 'Réservation : ' . $bien['titre'],
            'item_price'     => (int) $p['montant'],
            'currency'       => 'XOF',
            'ref_command'    => $ref,
            'command_name'   => 'Réservation #' . $res['id'] . ' - ' . $bien['titre'],
            'env'            => env('paytech.env', 'test'),
            'target_payment' => $methode,
            'ipn_url'        => base_url('paiement/ipn'),
            'success_url'    => base_url('paiement/succes/' . $token),
            'cancel_url'     => base_url('paiement/annule/' . $token),
            'custom_field'   => json_encode(['paiement_id' => (int) $p['id']]),
        ];

        try {
            $response = \Config\Services::curlrequest()->post('https://paytech.sn/api/payment/request-payment', [
                'headers'     => [
                    'API_KEY'    => env('paytech.apiKey'),
                    'API_SECRET' => env('paytech.apiSecret'),
                    'Accept'     => 'application/json',
                ],
                'json'        => $payload,
                'timeout'     => 20,
                'http_errors' => false,
            ]);
            $json = json_decode($response->getBody(), true);
        } catch (\Throwable $e) {
            log_message('error', 'PayTech: ' . $e->getMessage());
            $json = null;
        }

        if (($json['success'] ?? 0) !== 1 || empty($json['redirect_url'])) {
            log_message('error', 'PayTech réponse: ' . json_encode($json));
            return redirect()->back()->with('error', 'Le service de paiement est indisponible. Réessayez dans un instant.');
        }

        (new M_paiement())->update($p['id'], [
            'ref_command'   => $ref,
            'paytech_token' => $json['token'] ?? null,
            'mode_paiement' => $methode,
        ]);

        return redirect()->to($json['redirect_url']);
    }

    /** Retour navigateur : informatif seulement, le statut réel vient de l'IPN */
    public function succes(string $token)
    {
        [$p, $res, $bien] = $this->charger($token);
        return view('V_paiement', ['p' => $p, 'res' => $res, 'bien' => $bien, 'etat' => 'succes']);
    }

    public function annule(string $token)
    {
        [$p, $res, $bien] = $this->charger($token);
        return view('V_paiement', ['p' => $p, 'res' => $res, 'bien' => $bien, 'etat' => 'annule']);
    }

    /** Notification serveur à serveur envoyée par PayTech */
    public function ipn()
    {
        $post      = $this->request->getPost() ?: (array) $this->request->getJSON(true);
        $apiKey    = (string) env('paytech.apiKey');
        $apiSecret = (string) env('paytech.apiSecret');

        // Authenticité : HMAC si présent, sinon empreintes SHA256 des clés
        if (! empty($post['hmac_compute'])) {
            $montant = $post['final_item_price'] ?? $post['item_price'] ?? '';
            $attendu = hash_hmac('sha256', $montant . '|' . ($post['ref_command'] ?? '') . '|' . $apiKey, $apiSecret);
            $ok      = hash_equals($attendu, (string) $post['hmac_compute']);
        } else {
            $ok = hash_equals(hash('sha256', $apiKey), (string) ($post['api_key_sha256'] ?? ''))
               && hash_equals(hash('sha256', $apiSecret), (string) ($post['api_secret_sha256'] ?? ''));
        }
        if (! $ok) {
            return $this->response->setStatusCode(403)->setBody('IPN KO');
        }

        $paiements = new M_paiement();
        $p = $paiements->where('ref_command', $post['ref_command'] ?? '')->first();
        if (! $p) {
            return $this->response->setStatusCode(404)->setBody('Paiement inconnu');
        }
        if ($p['statut'] === 'paye') {
            return $this->response->setBody('IPN OK'); // PayTech peut renvoyer la notification
        }

        $event = $post['type_event'] ?? '';

        if ($event === 'sale_complete') {
            $recu = (int) ($post['final_item_price'] ?? $post['item_price'] ?? 0);
            if ($recu !== (int) $p['montant']) {
                log_message('error', "IPN montant incohérent: reçu {$recu}, attendu {$p['montant']}");
                if (env('paytech.env', 'test') === 'prod') {
                    return $this->response->setStatusCode(400)->setBody('Montant incohérent');
                }
            }

            $res  = (new M_reservations())->find($p['reservation_id']);
            $bien = $res ? (new M_Property())->find($res['offre_id']) : null;
            $mode = $post['payment_method'] ?? $p['mode_paiement'];

            $db = \Config\Database::connect();
            $db->transStart();

            // Mise à jour conditionnelle : si deux IPN arrivent en même temps, une seule passe
            $paiements->where('id', $p['id'])->where('statut !=', 'paye')->set([
                'statut'        => 'paye',
                'mode_paiement' => $mode,
                'paye_le'       => date('Y-m-d H:i:s'),
            ])->update();

            if ($db->affectedRows() > 0) {
                (new M_notification())->insert([
                    'agence_id'      => $p['agence_id'],
                    'reservation_id' => $p['reservation_id'],
                    'titre'          => 'Paiement reçu',
                    'message'        => sprintf('%s a payé %s FCFA via %s pour « %s ».',
                                        $res['nom_client'] ?? 'Le client',
                                        number_format((float) $p['montant'], 0, ',', ' '),
                                        $mode, $bien['titre'] ?? 'le bien'),
                    'type'           => 'paiement',
                    'lu'             => 0,
                ]);
            }
            $db->transComplete();

        } elseif ($event === 'sale_canceled') {
            $paiements->where('id', $p['id'])->where('statut', 'en_attente')->set(['statut' => 'annule'])->update();
        }

        return $this->response->setBody('IPN OK');
    }

    /* ===================== PRIVÉ ===================== */

    /** choix | succes | annule | expire | invalide */
    private function etat(array $p, array $res): string
    {
        if ($p['statut'] === 'paye') {
            return 'succes';
        }
        if ($p['statut'] === 'annule' || $res['statut'] !== 'acceptee') {
            return 'invalide';
        }
        if (! empty($p['created_at']) && strtotime($p['created_at'] . ' +' . self::VALIDITE_HEURES . ' hours') < time()) {
            return 'expire';
        }
        return 'choix';
    }

    private function charger(string $token): array
    {
        // Un token est une chaîne hexadécimale de 48 caractères : on rejette tout le reste
        if (! preg_match('/^[a-f0-9]{48}$/', $token)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $p = (new M_paiement())->where('token', $token)->first();
        if (! $p) {
            throw PageNotFoundException::forPageNotFound();
        }
        $res  = (new M_reservations())->find($p['reservation_id']);
        $bien = $res ? (new M_Property())->find($res['offre_id']) : null;
        if (! $res || ! $bien) {
            throw PageNotFoundException::forPageNotFound();
        }
        return [$p, $res, $bien];
    }
}