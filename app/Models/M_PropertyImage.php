<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Gère les photos détaillées d'un bien (table property_images),
 * classées par pièce : cuisine, chambre, salon, salle_bain, toilette,
 * exterieur, reception, piscine, restaurant, interieur, moteur,
 * tableau_bord, general (selon la catégorie du bien).
 *
 * CORRECTION APPLIQUÉE :
 * - $dossierUpload par défaut passe de 'public/uploads/properties/'
 *   à 'uploads/properties/'.
 *   FCPATH pointe déjà vers le dossier /public (c'est là que se trouve
 *   index.php). Garder "public/" dans le chemin créait un dossier
 *   /public/public/uploads/properties/ qui ne correspond à aucune URL
 *   générée par base_url('uploads/properties/...') dans les vues.
 *   C'est ce qui empêchait l'affichage des photos par pièce.
 */
class M_PropertyImage extends Model
{
    protected $table            = 'property_images';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false; // created_at est géré manuellement (voir enregistrerPhotos)

    protected $allowedFields = [
        'property_id',
        'image',
        'piece',
        'ordre',
        'created_at',
    ];

    /**
     * Toutes les photos d'un bien, triées par pièce puis par ordre d'affichage.
     */
    public function getImagesForProperty(int $propertyId): array
    {
        return $this->where('property_id', $propertyId)
                     ->orderBy('piece', 'asc')
                     ->orderBy('ordre', 'asc')
                     ->orderBy('id', 'asc')
                     ->findAll();
    }

    /**
     * Les photos de plusieurs biens en une seule requête, regroupées par property_id.
     * Pratique pour construire $properties[$i]['images'] avant de les envoyer à la vue.
     *
     * @return array<int, array> ex: [12 => [['image'=>'x.jpg','piece'=>'cuisine'], ...], ...]
     */
    public function getImagesForProperties(array $propertyIds): array
    {
        if (empty($propertyIds)) {
            return [];
        }

        $rows = $this->whereIn('property_id', $propertyIds)
                     ->orderBy('piece', 'asc')
                     ->orderBy('ordre', 'asc')
                     ->orderBy('id', 'asc')
                     ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['property_id']][] = $row;
        }

        return $grouped;
    }


    /**
     * Déplace et enregistre plusieurs photos pour un bien, à partir d'un tableau
     * de fichiers uploadés groupés par pièce :
     *   ['cuisine' => [UploadedFile, UploadedFile], 'salon' => [UploadedFile], ...]
     * (c'est exactement la forme que renvoie $this->request->getFiles()['photos_piece']
     * quand le formulaire utilise des champs name="photos_piece[cuisine][]" etc.)
     *
     * IMPORTANT : $dossierUpload est relatif à FCPATH, qui pointe déjà vers
     * le dossier /public. Ne pas préfixer par "public/" ici.
     *
     * @return array Liste des noms de fichiers effectivement enregistrés.
     */
    public function enregistrerPhotos(int $propertyId, array $fichiersParPiece, string $dossierUpload = 'uploads/properties/'): array
    {
        $cheminAbsolu = rtrim(FCPATH . $dossierUpload, '/') . '/';
        if (!is_dir($cheminAbsolu)) {
            mkdir($cheminAbsolu, 0755, true);
        }

        $imagesInserees = [];
        $ordre = 0;

        foreach ($fichiersParPiece as $piece => $fichiers) {
            if (!is_array($fichiers)) {
                $fichiers = [$fichiers];
            }

            $piece = preg_replace('/[^a-z_]/', '', strtolower((string) $piece)) ?: 'general';

            foreach ($fichiers as $fichier) {
                if (!$fichier || !$fichier->isValid() || $fichier->hasMoved()) {
                    continue;
                }

                $nomFichier = $fichier->getRandomName();
                $fichier->move($cheminAbsolu, $nomFichier);

                $this->insert([
                    'property_id' => $propertyId,
                    'image'       => $nomFichier,
                    'piece'       => $piece,
                    'ordre'       => $ordre++,
                    'created_at'  => date('Y-m-d H:i:s'),
                ]);

                $imagesInserees[] = $nomFichier;
            }
        }

        return $imagesInserees;
    }

    /**
     * Supprime toutes les photos détaillées d'un bien (fichiers + lignes en base).
     * À appeler si vous permettez de "remplacer" toutes les photos lors d'une édition.
     *
     * IMPORTANT : même correctif que ci-dessus (pas de "public/" en préfixe).
     */
    public function supprimerPhotosDuBien(int $propertyId, string $dossierUpload = 'uploads/properties/'): void
    {
        $cheminAbsolu = rtrim(FCPATH . $dossierUpload, '/') . '/';
        $images = $this->where('property_id', $propertyId)->findAll();

        foreach ($images as $img) {
            $chemin = $cheminAbsolu . $img['image'];
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }

        $this->where('property_id', $propertyId)->delete();
    }
}