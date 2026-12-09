<?php

namespace App\Libraries;

/**
 * Client minimal PayDunya (PAR : redirection vers la page de paiement).
 * Mode test  : https://app.paydunya.com/sandbox-api/v1
 * Mode live  : https://app.paydunya.com/api/v1
 */
class PayDunyaClient
{
    private string $base;
    private array $headers;

    public function __construct()
    {
        $this->base = env('paydunya.mode', 'test') === 'live'
            ? 'https://app.paydunya.com/api/v1'
            : 'https://app.paydunya.com/sandbox-api/v1';

        $this->headers = [
            'Content-Type: application/json',
            'PAYDUNYA-MASTER-KEY: '  . env('paydunya.masterKey'),
            'PAYDUNYA-PRIVATE-KEY: ' . env('paydunya.privateKey'),
            'PAYDUNYA-TOKEN: '       . env('paydunya.token'),
        ];
    }

    private function call(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $this->headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            log_message('error', 'PayDunya cURL : ' . $err);
            return ['response_code' => 'ERR', 'response_text' => $err];
        }
        return json_decode($raw, true) ?? ['response_code' => 'ERR', 'response_text' => $raw];
    }

    /** Crée une facture. Succès : response_code "00", response_text = URL de paiement, token. */
    public function createInvoice(int $montant, string $description, string $reference, array $urls): array
    {
        return $this->call('POST', '/checkout-invoice/create', [
            'invoice'     => ['total_amount' => $montant, 'description' => $description],
            'store'       => ['name' => 'AJAMAT IMMOBILIER'],
            'custom_data' => ['reference' => $reference],
            'actions'     => [
                'callback_url' => $urls['ipn'],      // IPN
                'return_url'   => $urls['return'],
                'cancel_url'   => $urls['cancel'],
            ],
        ]);
    }

    /** Vérifie l'état réel d'une facture auprès de PayDunya (status : completed / pending / cancelled / failed). */
    public function confirm(string $token): array
    {
        return $this->call('GET', '/checkout-invoice/confirm/' . rawurlencode($token));
    }

    /** L'IPN envoie hash = SHA-512 de ta Master Key. */
    public function hashValide(?string $hash): bool
    {
        return $hash && hash_equals(hash('sha512', (string) env('paydunya.masterKey')), $hash);
    }
}