<?php

namespace App\Controllers;

use App\Models\M_Agence;
use App\Models\M_Property;

class C_AdminAgence extends BaseController
{
    protected $agenceModel;
    protected $propertyModel;

    private const RULES = [
        'nom'       => 'required|min_length[2]|max_length[255]',
        'email'     => 'required|valid_email',
        'telephone' => 'required|min_length[8]|max_length[20]',
        'ville'     => 'required',
        'statut'    => 'required|in_list[active,inactive,bloque]',
    ];

    public function __construct()
    {
        $this->agenceModel   = new M_Agence();
        $this->propertyModel = new M_Property();
    }

    /** La vue one-page boucle sur $properties ET $agences : on charge toujours les deux */
    private function sharedData(array $extra = []): array
    {
        return array_merge([
            'properties' => $this->propertyModel->orderBy('id', 'DESC')->findAll(),
            'agences'    => $this->agenceModel->orderBy('id', 'DESC')->findAll(),
            'activeTab'  => 'agences',
        ], $extra);
    }

    private function champs(): array
    {
        $g = fn (string $k) => $this->request->getPost($k);
        return [
            'nom'         => trim((string) $g('nom')),
            'email'       => strtolower(trim((string) $g('email'))),
            'telephone'   => trim((string) $g('telephone')),
            'ville'       => trim((string) $g('ville')),
            'quartier'    => trim((string) $g('quartier')),
            'adresse'     => trim((string) $g('adresse')),
            'responsable' => trim((string) $g('responsable')),
            'description' => trim((string) $g('description')),
        ];
    }

    /**
     * Valide et enregistre le logo envoyé (s'il y en a un).
     * @return array{0:?string,1:?array} [nom du fichier|null, erreurs|null]
     */
    private function traiterLogo(?string $ancienLogo = null): array
    {
        $fichier = $this->request->getFile('logo');
        if (! $fichier || $fichier->getError() === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }

        $ok = $this->validate(['logo' => [
            'label' => 'Logo',
            'rules' => 'uploaded[logo]|is_image[logo]|mime_in[logo,image/jpg,image/jpeg,image/png,image/webp]|max_size[logo,2048]',
        ]]);
        if (! $ok) {
            return [null, $this->validator->getErrors()];
        }

        $dossier = FCPATH . 'uploads/agences/';
        if (! is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }
        $nom = $fichier->getRandomName();
        $fichier->move($dossier, $nom);

        if ($ancienLogo && is_file($dossier . $ancienLogo)) {
            unlink($dossier . $ancienLogo);
        }
        return [$nom, null];
    }

    /* ===================== ADMIN ===================== */

    public function index()
    {
        if ($r = $this->exigerAdmin()) {
            return $r;
        }
        return view('V_agence', $this->sharedData());
    }

    public function store()
    {
        if ($r = $this->exigerAdmin()) {
            return $r;
        }

        $data           = $this->champs();
        $data['statut'] = $this->request->getPost('statut') ?: 'active';

        if (! $this->validate(self::RULES)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        [$logo, $erreurs] = $this->traiterLogo();
        if ($erreurs) {
            return redirect()->back()->withInput()->with('errors', $erreurs);
        }
        if ($logo) {
            $data['logo'] = $logo;
        }

        if (! $this->agenceModel->insert($data)) {
            return redirect()->back()->withInput()->with('error', "Impossible d'ajouter l'agence.");
        }
        return redirect()->to(base_url('auth'))->with('success', "L'agence partenaire a été ajoutée avec succès.");
    }

    public function edit($id)
    {
        if ($r = $this->exigerAdmin()) {
            return $r;
        }
        $agence = $this->agenceModel->find($id);
        if (! $agence) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }
        return view('V_accueil', $this->sharedData(['editAgence' => $agence]));
    }

    public function update($id)
    {
        if ($r = $this->exigerAdmin()) {
            return $r;
        }
        $agence = $this->agenceModel->find($id);
        if (! $agence) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }
        if (! $this->validate(self::RULES)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data           = $this->champs();
        $data['statut'] = $this->request->getPost('statut');

        [$logo, $erreurs] = $this->traiterLogo($agence['logo'] ?? null);
        if ($erreurs) {
            return redirect()->back()->withInput()->with('errors', $erreurs);
        }
        if ($logo) {
            $data['logo'] = $logo;
        }

        $this->agenceModel->update($id, $data);
        return redirect()->to(base_url('admin/agences'))->with('success', "L'agence a été mise à jour.");
    }

    public function toggle($id)
    {
        if ($r = $this->exigerAdmin()) {
            return $r;
        }
        $agence = $this->agenceModel->find($id);
        if (! $agence) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }
        $this->agenceModel->update($id, ['statut' => $agence['statut'] === 'active' ? 'inactive' : 'active']);
        return redirect()->back()->with('success', "Le statut de l'agence a été modifié.");
    }

    public function bloquer($id)
    {
        if ($r = $this->exigerAdmin()) {
            return $r;
        }
        if (! $this->agenceModel->find($id)) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }
        $this->agenceModel->update($id, ['statut' => 'bloque']);
        return redirect()->back()->with('success', "L'agence a été bloquée avec succès.");
    }

    public function delete($id)
    {
        if ($r = $this->exigerAdmin()) {
            return $r;
        }
        $agence = $this->agenceModel->find($id);
        if (! $agence) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }

        // Garde-fou : on ne supprime pas une agence qui possède encore des biens
        if ($this->propertyModel->where('agence_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', "Cette agence a encore des biens. Bloquez-la plutôt que de la supprimer.");
        }

        if (! empty($agence['logo'])) {
            $logo = FCPATH . 'uploads/agences/' . $agence['logo'];
            if (is_file($logo)) {
                unlink($logo);
            }
        }
        $this->agenceModel->delete($id);
        return redirect()->to(base_url('admin/agences'))->with('success', "L'agence a été supprimée avec succès.");
    }

    /* ===================== PARTENAIRE CONNECTÉ ===================== */

    public function updateProfil()
    {
        if ($r = $this->exigerConnexion()) {
            return $r;
        }

        $agenceId = (int) session()->get('agence_id');
        if ((int) $this->request->getPost('agence_id') !== $agenceId) {
            return redirect()->back()->with('error', 'Action non autorisée.');
        }

        $rules = array_diff_key(self::RULES, ['statut' => 1]);
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $agence = $this->agenceModel->find($agenceId);
        if (! $agence) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }

        // Un partenaire ne modifie ni son statut ni son responsable
        $data = array_intersect_key($this->champs(), array_flip(['nom', 'ville', 'quartier', 'telephone', 'email', 'description']));

        [$logo, $erreurs] = $this->traiterLogo($agence['logo'] ?? null);
        if ($erreurs) {
            return redirect()->back()->withInput()->with('errors', $erreurs);
        }
        if ($logo) {
            $data['logo'] = $logo;
        }

        $this->agenceModel->update($agenceId, $data);
        return redirect()->back()->with('success', 'Profil mis à jour avec succès.');
    }
    
}