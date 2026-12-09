<?php

namespace App\Libraries;

/**
 * GeoSenegal — complète la position d'un bien.
 *
 *  1. Si `latitude` / `longitude` sont renseignées en base : position exacte.
 *  2. Sinon : position approximative déduite du quartier (adresse) puis de la ville.
 *
 * Aucune API externe n'est nécessaire : la carte s'affiche même sans « Geocoding API ».
 */
class GeoSenegal
{
    /** Quartiers connus (recherchés dans l'adresse). [lat, lng] */
    private const QUARTIERS = [
        'sacre coeur'         => [14.7240, -17.4660],
        'sacra coeur'         => [14.7240, -17.4660],
        'ouakam'              => [14.7189, -17.4940],
        'almadies'            => [14.7447, -17.5150],
        'ngor'                => [14.7500, -17.5150],
        'yoff'                => [14.7500, -17.4833],
        'mermoz'              => [14.7080, -17.4710],
        'point e'             => [14.6930, -17.4620],
        'fann'                => [14.6910, -17.4640],
        'plateau'             => [14.6710, -17.4380],
        'medina'              => [14.6830, -17.4500],
        'hann'                => [14.7140, -17.4360],
        'liberte'             => [14.7250, -17.4580],
        'parcelles assainies' => [14.7600, -17.4400],
        'grand yoff'          => [14.7380, -17.4560],
        'sicap'               => [14.7160, -17.4590],
        'sindia'              => [14.4850, -17.0100],
        'saly'                => [14.4500, -17.0167],
        'somone'              => [14.4900, -17.0600],
        'ngaparou'            => [14.4600, -17.0200],
        'diamniadio'          => [14.7200, -17.1800],
    ];

    /** Villes et régions (recherchées dans le champ ville, puis dans l'adresse). */
    private const VILLES = [
        'dakar'        => [14.6937, -17.4441],
        'pikine'       => [14.7549, -17.3908],
        'guediawaye'   => [14.7692, -17.4044],
        'rufisque'     => [14.7167, -17.2667],
        'keur massar'  => [14.7833, -17.3167],
        'bargny'       => [14.7000, -17.2300],
        'thies'        => [14.7910, -16.9360],
        'mbour'        => [14.4167, -16.9667],
        'joal'         => [14.1667, -16.8333],
        'tivaouane'    => [14.9500, -16.8167],
        'saint louis'  => [16.0179, -16.4896],
        'richard toll' => [16.4625, -15.7000],
        'touba'        => [14.8500, -15.8833],
        'diourbel'     => [14.6550, -16.2310],
        'kaolack'      => [14.1500, -16.0833],
        'kaffrine'     => [14.1050, -15.5500],
        'fatick'       => [14.3390, -16.4110],
        'louga'        => [15.6144, -16.2240],
        'matam'        => [15.6559, -13.2554],
        'tambacounda'  => [13.7707, -13.6673],
        'kedougou'     => [12.5605, -12.1747],
        'kolda'        => [12.8833, -14.9500],
        'sedhiou'      => [12.7081, -15.5569],
        'ziguinchor'   => [12.5833, -16.2719],
        'cap skirring' => [12.3939, -16.7461],
    ];

    private static ?array $quartiersTries = null;
    private static ?array $villesTriees   = null;

    /** minuscules, sans accents, sans chiffres ni ponctuation : « Mbour1 » → « mbour ». */
    public static function normaliser(?string $texte): string
    {
        $t = mb_strtolower((string) $texte, 'UTF-8');
        $t = strtr($t, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'œ' => 'oe',
        ]);
        $t = preg_replace('/[^a-z\s]/', ' ', $t);

        return trim((string) preg_replace('/\s+/', ' ', $t));
    }

    private static function contientMot(string $texte, string $cle): bool
    {
        return $texte !== '' && (bool) preg_match('/(^| )' . preg_quote($cle, '/') . '( |$)/', $texte);
    }

    /** Les clés les plus longues d'abord (« grand yoff » avant « yoff »). */
    private static function trier(array $liste): array
    {
        uksort($liste, static fn ($a, $b) => strlen($b) <=> strlen($a));

        return $liste;
    }

    /** Position approximative, ou null si rien n'est reconnu. */
    public static function approx(?string $ville, ?string $adresse, int $graine = 0): ?array
    {
        self::$quartiersTries ??= self::trier(self::QUARTIERS);
        self::$villesTriees   ??= self::trier(self::VILLES);

        $v = self::normaliser($ville);
        $a = self::normaliser($adresse);
        $point = null;

        // 1) Quartier cité dans l'adresse (ou dans la ville)
        foreach (self::$quartiersTries as $cle => $coord) {
            if (self::contientMot($a, $cle) || self::contientMot($v, $cle)) {
                $point = $coord;
                break;
            }
        }
        // 2) Ville
        if ($point === null) {
            foreach (self::$villesTriees as $cle => $coord) {
                if (self::contientMot($v, $cle)) {
                    $point = $coord;
                    break;
                }
            }
        }
        // 3) Ville citée dans l'adresse
        if ($point === null) {
            foreach (self::$villesTriees as $cle => $coord) {
                if (self::contientMot($a, $cle)) {
                    $point = $coord;
                    break;
                }
            }
        }
        if ($point === null) {
            return null;
        }

        // Petit décalage pour que deux biens du même quartier ne se superposent pas
        $dLat = (($graine % 9) - 4) * 0.0009;
        $dLng = ((intdiv($graine, 9) % 9) - 4) * 0.0009;

        return ['lat' => $point[0] + $dLat, 'lng' => $point[1] + $dLng];
    }

    /**
     * Ajoute latitude / longitude / position_approx à un bien (ligne de la table `offres`).
     */
    public static function completer(array $bien): array
    {
        $lat = $bien['latitude'] ?? null;
        $lng = $bien['longitude'] ?? null;

        if ($lat !== null && $lat !== '' && $lng !== null && $lng !== '') {
            $bien['latitude']        = (float) $lat;
            $bien['longitude']       = (float) $lng;
            $bien['position_approx'] = false;

            return $bien;
        }

        $pt = self::approx($bien['ville'] ?? '', $bien['adresse'] ?? '', (int) ($bien['id'] ?? 0));

        $bien['latitude']        = $pt['lat'] ?? null;
        $bien['longitude']       = $pt['lng'] ?? null;
        $bien['position_approx'] = $pt !== null;

        return $bien;
    }
}