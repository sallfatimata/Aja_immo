<?php

namespace App\Models;

use CodeIgniter\Model;

class M_paiement extends Model
{
    protected $table         = 'paiements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'reservation_id', 'token', 'montant', 'mode_paiement', 'statut',
        'reference_externe', 'expire_le', 'paye_le',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Paiement reçu : paiement "paye", réservation "confirmee", bien "reserve",
     * notification à l'agence. Sans danger si appelée deux fois (l'IPN peut être rejoué).
     */
    public function marquerPaye(array $paiement, string $mode, ?string $reference = null): bool
    {
        if ($paiement['statut'] === 'paye') {
            return true;
        }
        if ($paiement['statut'] === 'expire') {
            log_message('warning', 'Paiement reçu après expiration : ' . $paiement['token']);
        }

        $reservations = new M_reservations();
        $reservation  = $reservations->find($paiement['reservation_id']);
        if (! $reservation) {
            return false;
        }
        $bien = (new M_Property())->find($reservation['offre_id']);

        $db = db_connect();
        $db->transStart();

        $this->update($paiement['id'], [
            'statut'            => 'paye',
            'mode_paiement'     => $mode,
            'reference_externe' => $reference,
            'paye_le'           => date('Y-m-d H:i:s'),
        ]);
        $reservations->update($reservation['id'], ['statut' => 'confirmee']);
        (new M_Property())->update($reservation['offre_id'], ['statut' => 'reserve']);

        (new M_notification())->insert([
            'agence_id'      => $reservation['agence_id'],
            'reservation_id' => $reservation['id'],
            'titre'          => 'Paiement reçu',
            'message'        => sprintf(
                '%s a payé %s FCFA par %s pour « %s ».',
                $reservation['nom_client'],
                number_format((float) $paiement['montant'], 0, ',', ' '),
                $mode === 'wave' ? 'Wave' : ($mode === 'orange_money' ? 'Orange Money' : $mode),
                $bien['titre'] ?? 'votre bien'
            ),
            'type' => 'paiement',
            'lu'   => 0,
        ]);

        $db->transComplete();

        return $db->transStatus();
    }

    /** Délai dépassé : réservation "expiree" et bien de nouveau disponible. */
    public function expirer(array $paiement): void
    {
        $reservations = new M_reservations();
        $reservation  = $reservations->find($paiement['reservation_id']);

        $db = db_connect();
        $db->transStart();

        $this->update($paiement['id'], ['statut' => 'expire']);

        if ($reservation && $reservation['statut'] === 'acceptee') {
            $reservations->update($reservation['id'], ['statut' => 'expiree']);
            (new M_Property())->update($reservation['offre_id'], ['statut' => 'disponible']);
        }

        $db->transComplete();
    }

    /** Pour la commande planifiée. Retourne le nombre de paiements expirés. */
    public function expirerEnRetard(): int
    {
        $liste = $this->where('statut', 'en_attente')
            ->where('expire_le <', date('Y-m-d H:i:s'))
            ->findAll();

        foreach ($liste as $paiement) {
            $this->expirer($paiement);
        }

        return count($liste);
    }
}