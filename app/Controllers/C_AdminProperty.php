<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\M_Property;
use App\Models\M_Agence;
use App\Models\M_contact;
use App\Models\M_user;
use App\Models\M_reservations;
use App\Models\M_notification;
use App\Models\M_PropertyImage;
use App\Libraries\GeoSenegal;
class C_AdminProperty extends BaseController
{

    /** Ancre : rouvre la liste des propriétés dans le dashboard après une action. */
    private const ANCRE_LISTE = '#section-toutes-proprietes';

    protected $propertyModel;
    protected $agenceModel;
    protected string $uploadPath;

    public function __construct()
    {
        $this->propertyModel = new M_Property();
        $this->agenceModel   = new M_Agence();
        $this->uploadPath    = FCPATH . 'uploads/properties/';

        // Crée le dossier d'upload automatiquement
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0775, true);
        }
    }

    /* =====================================================================
     *  OUTILS
     * ===================================================================== */

    /** Nouveau modèle propre (évite que les where() d'une requête polluent la suivante). */
    private function biensActifs(): M_Property
    {
        return (new M_Property())->where('archive', 0);
    }

    /** Vrai si le bien est archivé. */
    private function estArchive(?array $bien): bool
    {
        return !empty($bien['archive']);
    }

    /** Redirection vers le dashboard, liste des propriétés ouverte. */
    private function versDashboard()
    {
        return redirect()->to(base_url('auth') . self::ANCRE_LISTE);
    }

    private function sharedData(array $extra = []): array
    {
        return array_merge([
            'properties' => $this->biensActifs()->orderBy('id', 'DESC')->findAll(),
            'agences'    => $this->agenceModel->orderBy('id', 'DESC')->findAll(),
            'activeTab'  => 'admin',
        ], $extra);
    }

    /** Biens non archivés, avec leurs images. */
    // private function proprietesAvecImages(): array
    // {
    //     $properties = $this->biensActifs()
    //         ->orderBy('id', 'DESC')
    //         ->findAll();

    //     $imageModel    = new M_PropertyImage();
    //     $idsProprietes = array_column($properties, 'id');

    //     $imagesParBien = !empty($idsProprietes)
    //         ? $imageModel->getImagesForProperties($idsProprietes)
    //         : [];

    //     foreach ($properties as &$property) {
    //         $propertyId = (int) ($property['id'] ?? 0);

    //         $property['images'] = $imagesParBien[$propertyId] ?? [];

    //         // Image principale de secours : première photo de la galerie
    //         if (empty($property['image']) && !empty($property['images'][0]['image'])) {
    //             $property['image'] = $property['images'][0]['image'];
    //         }
    //     }
    //     unset($property);

    //     return $properties;
    // }
/**
 * Offres visibles publiquement, avec nom d'agence et images.
 */
private function proprietesAvecImages(): array
{
    $db = \Config\Database::connect();

    $properties = $db->table('offres')
        ->select('offres.*, agences.nom AS agence_nom')
        ->join('agences', 'agences.id = offres.agence_id', 'left')
        ->where('offres.archive', 0)
        ->where('offres.deleted_at', null)
        ->orderBy('offres.id', 'DESC')
        ->get()
        ->getResultArray();

    if (empty($properties)) {
        return [];
    }

    // Galerie : une seule requête pour toutes les offres
    $ids  = array_column($properties, 'id');
    $imgs = $db->table('property_images')
        ->whereIn('property_id', $ids)
        ->orderBy('ordre', 'ASC')
        ->get()
        ->getResultArray();

    $parOffre = [];
    foreach ($imgs as $img) {
        $parOffre[$img['property_id']][] = $img;
    }

    foreach ($properties as &$p) {
        $p['images'] = $parOffre[$p['id']] ?? [];
        // Image de couverture : celle de l'offre, sinon la première de la galerie
        if (empty($p['image']) && !empty($p['images'])) {
            $p['image'] = $p['images'][0]['image'];
             $p = GeoSenegal::completer($p);
        }
    }
    unset($p);

    return $properties;
}
    /* =====================================================================
     *  PAGES PUBLIQUES
     * ===================================================================== */

    public function detail($id = null)
    {
        if (!$id) {
            return redirect()->to(base_url('proprietes'))->with('error', 'Bien introuvable.');
        }

        $property = $this->propertyModel->find($id);

        // Un bien archivé n'est plus visible, sauf pour l'agence propriétaire
        $proprietaire = $property
            && (int) ($property['agence_id'] ?? 0) === (int) session()->get('agence_id');

        if (!$property || ($this->estArchive($property) && !$proprietaire)) {
            return redirect()->to(base_url('proprietes'))
                ->with('error', "Ce bien n'existe pas ou n'est plus disponible.");
        }

        $agence = null;
        if (!empty($property['agence_id'])) {
            $agence = $this->agenceModel->find($property['agence_id']);
        }

        $imageModel = new M_PropertyImage();

        $images = $imageModel
            ->where('property_id', $id)
            ->orderBy('ordre', 'ASC')
            ->findAll();

        $imagesParPiece = [];
        foreach ($images as $image) {
            $piece = $image['piece'] ?? 'general';
            $imagesParPiece[$piece][] = $image;
        }

        return view('V_detail', [
            'property'       => $property,
            'agence'         => $agence,
            'images'         => $images,
            'imagesParPiece' => $imagesParPiece,
            'activeTab'      => 'detail',
        ]);
    }

    public function reserver()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->to(base_url('proprietes'));
        }

        $propertyId = (int) $this->request->getPost('property_id');
        $bien       = $propertyId ? $this->propertyModel->find($propertyId) : null;

        if (!$bien) {
            return redirect()->back()->withInput()->with('error', "Ce bien n'existe pas.");
        }

        if ($this->estArchive($bien)) {
            return redirect()->back()->withInput()->with('error', "Ce bien n'est plus disponible.");
        }

        $statutBien = strtolower($bien['statut'] ?? 'disponible');
        if ($statutBien === 'occupe') {
            return redirect()->back()->withInput()->with('error', 'Ce bien est déjà occupé.');
        }
        if ($statutBien === 'reserve') {
            return redirect()->back()->withInput()->with('error', 'Ce bien est déjà réservé.');
        }

        $agenceId = (int) ($bien['agence_id'] ?? 0);
        if (!$agenceId) {
            return redirect()->back()->withInput()->with('error', "Ce bien n'accepte pas de réservation en ligne.");
        }

        $nomClient = trim((string) $this->request->getPost('nom_client'));
        $telephone = trim((string) $this->request->getPost('telephone'));
        $email     = trim((string) $this->request->getPost('email'));
        $dateDebut = $this->request->getPost('date_debut');
        $dateFin   = $this->request->getPost('date_fin');

        if (!$nomClient || !$telephone || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$dateDebut) {
            return redirect()->back()->withInput()->with('error', 'Veuillez remplir tous les champs obligatoires.');
        }
        if ($dateFin && $dateFin < $dateDebut) {
            return redirect()->back()->withInput()->with('error', 'La date de fin doit être après la date de début.');
        }

        $reservations = new M_reservations();
        $notifs       = new M_notification();
        $db           = \Config\Database::connect();
        $erreur       = null;

        $db->transStart();

        $reservationId = $reservations->insert([
            'offre_id'   => $propertyId,
            'agence_id'  => $agenceId,
            'nom_client' => $nomClient,
            'telephone'  => $telephone,
            'email'      => $email,
            'date_debut' => $dateDebut,
            'date_fin'   => $dateFin ?: null,
            'message'    => trim((string) $this->request->getPost('message')),
            'statut'     => 'en_attente',
        ], true);

        if (!$reservationId) {
            $erreur = 'reservations : ' . json_encode($reservations->errors()) . ' | SQL : ' . json_encode($db->error());
        } else {
            $okNotif = $notifs->insert([
                'agence_id'      => $agenceId,
                'reservation_id' => $reservationId,
                'titre'          => 'Nouvelle demande de réservation',
                'message'        => sprintf(
                    '%s (%s) souhaite réserver « %s » à partir du %s.',
                    $nomClient,
                    $telephone,
                    $bien['titre'],
                    date('d/m/Y', strtotime($dateDebut))
                ),
                'type'           => 'reservation',
                'lu'             => 0,
            ]);

            if (!$okNotif) {
                $erreur = 'notifications : ' . json_encode($notifs->errors()) . ' | SQL : ' . json_encode($db->error());
            } elseif (!$this->propertyModel->update($propertyId, ['statut' => 'reserve'])) {
                $erreur = 'properties : ' . json_encode($this->propertyModel->errors()) . ' | SQL : ' . json_encode($db->error());
            }
        }

        $db->transComplete();

        if ($erreur || !$db->transStatus()) {
            log_message('error', 'Réservation échouée -> ' . ($erreur ?? 'transStatus false'));
            $msg = (ENVIRONMENT !== 'production' && $erreur)
                ? 'Erreur technique : ' . $erreur
                : "Erreur lors de l'enregistrement.";

            return redirect()->back()->withInput()->with('error', $msg);
        }

        return redirect()->to(base_url('proprietes'))
            ->with('success', "Demande envoyée. L'agence vous répondra dans les 24h.");
    }

    /** Page des propriétés (biens non archivés uniquement). */
    public function index()
    {
        $propertyImageModel = new M_PropertyImage();

        $properties = $this->biensActifs()->findAll();

        if (empty($properties)) {
            return view('V_propriter', [
                'activeTab'        => 'proprietes',
                'properties'       => [],
                'villesProprietes' => [],
            ]);
        }

        $propertyIds   = array_column($properties, 'id');
        $imagesGrouped = $propertyImageModel->getImagesForProperties($propertyIds);

        foreach ($properties as &$property) {
            $propertyId = (int) $property['id'];

            $property['images'] = $imagesGrouped[$propertyId] ?? [];

            // Aucune photo détaillée mais une image principale existe
            if (empty($property['images']) && !empty($property['image'])) {
                $property['images'] = [
                    ['image' => $property['image'], 'piece' => 'general'],
                ];
            }

            // Image principale de secours : première photo de la galerie
            if (empty($property['image']) && !empty($property['images'][0]['image'])) {
                $property['image'] = $property['images'][0]['image'];
            }
        }
        unset($property);

        $villesProprietes = array_values(array_unique(
            array_filter(array_column($properties, 'ville'))
        ));

        return view('V_propriter', [
            'activeTab'        => 'proprietes',
            'properties'       => $properties,
            'villesProprietes' => $villesProprietes,
        ]);
    }

    /** Page d'accueil (/accueil). */
    public function accueil()
    {
        $agences    = $this->agenceModel->findAll();
        $properties = $this->proprietesAvecImages();

        $villesProprietes = array_unique(
            array_filter(array_column($properties, 'ville'))
        );

        return view('V_accueil', [
            'agences'          => $agences,
            'countTotal'       => count($properties),
            'villesProprietes' => $villesProprietes,
            'properties'       => $properties,
            'activeTab'        => 'accueil',
        ]);
    }

    public function propos()
    {
        return view('V_propose', [
            'activeTab'  => 'apropos',
            'properties' => $this->biensActifs()->findAll(),
            'agences'    => $this->agenceModel->findAll(),
        ]);
    }

    public function contact()
    {
        return view('V_contact', [
            'activeTab'  => 'contact',
            'properties' => [],
            'agences'    => [],
        ]);
    }

    public function envoyer()
    {
        $contactModel = new M_contact();

        $data = [
            'nom_complet' => $this->request->getPost('nom_complet'),
            'email'       => $this->request->getPost('email'),
            'telephone'   => $this->request->getPost('telephone'),
            'objet'       => $this->request->getPost('objet'),
            'message'     => $this->request->getPost('message'),
        ];

        $errors = [];

        if (empty($data['nom_complet'])) {
            $errors[] = 'Le nom complet est obligatoire.';
        }
        if (empty($data['email'])) {
            $errors[] = "L'adresse email est obligatoire.";
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'adresse email n'est pas valide.";
        }
        if (empty($data['objet'])) {
            $errors[] = 'Veuillez sélectionner un objet.';
        }
        if (empty($data['message'])) {
            $errors[] = 'Le message est obligatoire.';
        } elseif (strlen(trim($data['message'])) < 5) {
            $errors[] = 'Le message doit contenir au moins 5 caractères.';
        }

        if (!empty($errors)) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        if (!$contactModel->insert($data)) {
            return redirect()->back()->withInput()
                ->with('error', "Une erreur est survenue lors de l'enregistrement du message.");
        }

        return redirect()->back()->with('success', 'Votre message a été envoyé avec succès.');
    }

    /* =====================================================================
     *  ADMINISTRATION
     * ===================================================================== */

    public function admin()
    {
        $userModel   = new M_user();
        $agenceModel = new M_Agence();

        $filtreCompte = $this->request->getGet('compte') ?? 'tous';

        if ($filtreCompte !== 'tous') {
            $agencesAffichees = $userModel->where('statut', $filtreCompte)->paginate(10, 'users');
        } else {
            $agencesAffichees = $userModel->paginate(10, 'users');
        }
        $pagerAgences = $userModel->pager;

        $propertyModel  = $this->biensActifs();
        $propertiesData = $propertyModel->paginate(10, 'properties');
        $pagerProps     = $propertyModel->pager;

        $listeAgencesImmo = $agenceModel->paginate(10, 'liste_agences');
        $pagerListe       = $agenceModel->pager;

        $allProperties = $this->biensActifs()->findAll();
        $allUsers      = (new M_user())->findAll();
        $allAgences    = (new M_Agence())->findAll();

        $nbDemandes = (new M_user())->where('statut', 'inactif')->countAllResults();

        // Statistiques : les biens archivés ne sont pas comptés
        $data = [
            'isAdmin'           => true,
            'activeTab'         => 'admin',
            'countTotal'        => $this->biensActifs()->countAllResults(),
            'countImmo'         => $this->biensActifs()->where('categorie', 'immobilier')->countAllResults(),
            'countHotel'        => $this->biensActifs()->where('categorie', 'hotel')->countAllResults(),
            'countVoiture'      => $this->biensActifs()->where('categorie', 'voiture')->countAllResults(),
            'properties'        => $propertiesData,
            'pagerProperties'   => $pagerProps,
            'agences'           => $allUsers,
            'agencesAffichees'  => $agencesAffichees,
            'pagerAgences'      => $pagerAgences,
            'filtreCompte'      => $filtreCompte,
            'nbDemandes'        => $nbDemandes,
            'listeAgencesImmo'  => $listeAgencesImmo,
            'pagerListeAgences' => $pagerListe,
            'villesProprietes'  => array_unique(array_column($allProperties, 'ville')),
            'villesAgences'     => array_unique(array_column($allAgences, 'ville')),
        ];

        return view('admin', $data);
    }

    public function toggleStatutAgence($id)
    {
        $agenceModel = new M_Agence();
        $agence      = $agenceModel->find($id);

        if (!$agence) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }

        $nouveauStatut = (($agence['statut'] ?? 'active') === 'active') ? 'bloque' : 'active';

        if (!$agenceModel->update($id, ['statut' => $nouveauStatut])) {
            return redirect()->back()->with('error', 'Erreur lors de la mise à jour du statut.');
        }

        return redirect()->back()->with(
            'success',
            $nouveauStatut === 'active' ? "L'agence a été activée avec succès." : "L'agence a été bloquée."
        );
    }

    public function voirProprietesAgence($agenceId)
    {
        $agence = $this->agenceModel->find($agenceId);

        if (!$agence) {
            return redirect()->back()->with('error', 'Agence introuvable.');
        }

        $propertyModel = $this->biensActifs();
        $properties    = $propertyModel->where('agence_id', $agenceId)->paginate(10, 'agence_props');

        return view('V_propriter', [
            'agence'     => $agence,
            'properties' => $properties,
            'pager'      => $propertyModel->pager,
        ]);
    }

    /* =====================================================================
     *  GESTION DES BIENS (agence connectée)
     * ===================================================================== */

    public function create()
    {
        return view('V_accueil', $this->sharedData(['activeTab' => 'admin']));
    }

    public function store()
    {
        $agenceConnecteeId = session()->get('agence_id');

        if (!$agenceConnecteeId) {
            return redirect()->to(base_url('auth'))
                ->with('error', 'Vous devez avoir une agence pour ajouter un bien.');
        }

        $categorie = $this->request->getPost('categorie');
        $typeOffre = $this->request->getPost('type_offre');

        if (!in_array($categorie, ['immobilier', 'hotel', 'voiture'], true)
            || !in_array($typeOffre, ['vente', 'location'], true)) {
            return redirect()->back()->withInput()
                ->with('error', "Secteur ou type d'offre invalide.");
        }

        // Un véhicule n'a pas de pièces
        $estVoiture = ($categorie === 'voiture');
        $nb         = static fn ($v) => $estVoiture ? 0 : (int) ($v ?: 0);

        $data = [
            'agence_id'   => $agenceConnecteeId,   // jamais pris du formulaire
            'titre'       => trim((string) $this->request->getPost('titre')),
            'categorie'   => $categorie,
            'type_offre'  => $typeOffre,
            'prix'        => $this->request->getPost('prix'),
            'ville'       => trim((string) $this->request->getPost('ville')),
            'adresse'     => trim((string) $this->request->getPost('adresse')),
            'description' => trim((string) $this->request->getPost('description')),
            'chambres'    => $nb($this->request->getPost('chambres')),
            'salles_bain' => $nb($this->request->getPost('salles_bain')),
            'salon'       => $nb($this->request->getPost('salon')),
            'toilettes'   => $nb($this->request->getPost('toilettes')),
            'cuisine'     => $nb($this->request->getPost('cuisine')),
            'garage'      => $nb($this->request->getPost('garage')),
            'image'       => null,
        ];

        $propertyId = $this->propertyModel->insert($data, true);

        if (!$propertyId) {
            return redirect()->back()->withInput()
                ->with('errors', $this->propertyModel->errors());
        }

        // Champ du formulaire => valeur de la colonne "piece"
        $champsPhotos = [
            'images_general'     => 'general',
            'images_salon'       => 'salon',
            'images_cuisine'     => 'cuisine',
            'images_chambre'     => 'chambre',
            'images_suite'       => 'suite',
            'images_salle_bain'  => 'salle_bain',
            'images_toilettes'   => 'toilette',
            'images_equipements' => 'equipements',
            'images_garage'      => 'garage',
            'images_exterieur'   => 'exterieur',
            'images_interieur'   => 'interieur',
        ];

        $tousLesFichiers  = $this->request->getFiles();
        $fichiersParPiece = [];

        foreach ($champsPhotos as $champForm => $piece) {
            if (!empty($tousLesFichiers[$champForm])) {
                $fichiersParPiece[$piece] = $tousLesFichiers[$champForm];
            }
        }

        if (!empty($fichiersParPiece)) {
            $imageModel = new M_PropertyImage();
            $imageModel->enregistrerPhotos((int) $propertyId, $fichiersParPiece);

            // Photo principale = première photo enregistrée
            $premiere = $imageModel
                ->where('property_id', $propertyId)
                ->orderBy('ordre', 'ASC')
                ->first();

            if (!empty($premiere['image'])) {
                $this->propertyModel->update($propertyId, ['image' => $premiere['image']]);
            }
        }

        return $this->versDashboard()->with('success', 'Annonce ajoutée avec succès.');
    }

    public function edit($id)
    {
        $bien = $this->propertyModel->find($id);

        if (!$bien) {
            return redirect()->to(base_url('admin/agences'))->with('error', 'Bien introuvable.');
        }

        $agenceId = session()->get('agence_id');
        if ($agenceId !== null && (int) $bien['agence_id'] !== (int) $agenceId) {
            return redirect()->back()->with('error', 'Action non autorisée.');
        }

        return view('admin/properties/edit', [
            'activeTab' => 'proprietes',
            'property'  => $bien,
        ]);
    }

    public function update($id)
    {
        $agenceId = session()->get('agence_id');
        $bien     = $this->propertyModel->find($id);

        if (!$bien) {
            return redirect()->back()->with('error', 'Bien introuvable.');
        }

        // Seul le propriétaire peut modifier
        if (!$agenceId || (int) $bien['agence_id'] !== (int) $agenceId) {
            return redirect()->to(base_url('auth'))->with('error', 'Action non autorisée.');
        }

        // Un bien archivé doit d'abord être restauré
        if ($this->estArchive($bien)) {
            return $this->versDashboard()->with('error', 'Restaurez ce bien avant de le modifier.');
        }

        $categorie = $this->request->getPost('categorie');
        $typeOffre = $this->request->getPost('type_offre');

        if (!in_array($categorie, ['immobilier', 'hotel', 'voiture'], true)
            || !in_array($typeOffre, ['vente', 'location'], true)) {
            return redirect()->back()->with('error', "Secteur ou type d'offre invalide.");
        }

        $estVoiture = ($categorie === 'voiture');

        $data = [
            'titre'       => trim((string) $this->request->getPost('titre')),
            'categorie'   => $categorie,
            'type_offre'  => $typeOffre,
            'prix'        => $this->request->getPost('prix'),
            'ville'       => trim((string) $this->request->getPost('ville')),
            'adresse'     => trim((string) $this->request->getPost('adresse')),
            'chambres'    => $estVoiture ? 0 : (int) $this->request->getPost('chambres'),
            'salles_bain' => $estVoiture ? 0 : (int) $this->request->getPost('salles_bain'),
            'description' => trim((string) $this->request->getPost('description')),
        ];

        $fichierImage = $this->request->getFile('image');
        if ($fichierImage && $fichierImage->isValid() && !$fichierImage->hasMoved()) {
            $data['image'] = $this->uploadPropertyImage($fichierImage);
        }

        $this->propertyModel->update($id, $data);

        return $this->versDashboard()->with('success', 'Bien mis à jour avec succès.');
    }

    public function changerStatut(int $id)
    {
        $agenceId = session()->get('agence_id');
        if (!$agenceId) {
            return redirect()->back()->with('error', "Vous devez être connecté en tant qu'agence.");
        }

        $statut = $this->request->getPost('statut');
        if (!in_array($statut, ['disponible', 'reserve', 'occupe'], true)) {
            return redirect()->back()->with('error', 'Statut invalide.');
        }

        $bien = $this->propertyModel->find($id);

        if (!$bien || (int) $bien['agence_id'] !== (int) $agenceId) {
            return redirect()->back()->with('error', 'Vous ne pouvez modifier que les biens de votre agence.');
        }

        $this->propertyModel->update($id, ['statut' => $statut]);

        $libelles = ['disponible' => 'Disponible', 'reserve' => 'Réservé', 'occupe' => 'Occupé'];

        return redirect()->back()->with(
            'success',
            'Le bien « ' . $bien['titre'] . ' » est maintenant : ' . $libelles[$statut] . '.'
        );
    }

    /* =====================================================================
     *  ARCHIVAGE (remplace la suppression)
     * ===================================================================== */

    /** Ancienne route de suppression : redirige vers l'archivage. */
    public function delete($id)
    {
        return $this->changerArchive((int) $id, 1);
    }

    /** Archive un bien (agence propriétaire uniquement). */
    public function archiver($id)
    {
        return $this->changerArchive((int) $id, 1);
    }

    /** Restaure un bien archivé. */
    public function restaurer($id)
    {
        return $this->changerArchive((int) $id, 0);
    }

    private function changerArchive(int $id, int $valeur)
    {
        $back = $this->versDashboard();
        $bien = $this->propertyModel->find($id);

        if (!$bien) {
            return $back->with('error', 'Bien introuvable.');
        }

        // Seule l'agence propriétaire peut archiver / restaurer
        $agenceId = session()->get('agence_id');
        if (!$agenceId || (int) $bien['agence_id'] !== (int) $agenceId) {
            return $back->with('error', 'Action non autorisée.');
        }

        // Pas d'archivage tant qu'une réservation attend une réponse
        if ($valeur === 1 && strtolower(trim($bien['statut'] ?? '')) === 'reserve') {
            return $back->with('error', "Traitez d'abord la réservation en attente avant d'archiver ce bien.");
        }

        // Le builder contourne $allowedFields : la mise à jour fonctionne
        // même si 'archive' n'a pas été ajouté au modèle.
        $this->propertyModel->builder()
            ->where('id', $id)
            ->update([
                'archive'    => $valeur,
                'archive_le' => $valeur ? date('Y-m-d H:i:s') : null,
            ]);

        return $back->with('success', $valeur ? 'Bien archivé. Retrouvez-le dans le filtre « Archivés » pour le restaurer.' : 'Bien restauré.');
    }

    /* =====================================================================
     *  IMAGES
     * ===================================================================== */

    /** Affiche une image de propriété (recherche dans plusieurs dossiers). */
    public function show($filename = null)
    {
        if (!$filename) {
            return $this->response->setStatusCode(404)->setBody('Image introuvable');
        }

        // Sécurité : interdit les chemins du type ../../app/Config
        $filename = basename(urldecode($filename));

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return $this->response->setStatusCode(404)->setBody('Image introuvable');
        }

        $extension            = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $extensionsAutorisees = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];

        if (!in_array($extension, $extensionsAutorisees, true)) {
            return $this->response->setStatusCode(403)->setBody('Type de fichier non autorisé');
        }

        $paths = array_unique([
            FCPATH . 'uploads/properties/' . $filename,
            ROOTPATH . 'public/uploads/properties/' . $filename,
            ROOTPATH . 'uploads/properties/' . $filename,
            WRITEPATH . 'uploads/properties/' . $filename,
            WRITEPATH . 'uploads/' . $filename,
            ROOTPATH . 'writable/uploads/properties/' . $filename,
        ]);

        foreach ($paths as $path) {
            if (is_file($path)) {
                return $this->sendFile($path);
            }
        }

        // Recherche supplémentaire (anciens uploads dans d'autres sous-dossiers)
        $directories = array_unique([
            FCPATH . 'uploads',
            ROOTPATH . 'uploads',
            WRITEPATH . 'uploads',
            ROOTPATH . 'writable/uploads',
            ROOTPATH . 'public/uploads',
        ]);

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            $found = $this->findFileRecursive($directory, $filename);

            if ($found !== null && is_file($found)) {
                return $this->sendFile($found);
            }
        }

        log_message('error', 'Image propriété introuvable : ' . $filename);

        return $this->response->setStatusCode(404)->setBody('Image introuvable : ' . esc($filename));
    }

    /** Envoie le fichier au navigateur (avec cache). */
    private function sendFile(string $path)
    {
        $this->response
            ->setHeader('Content-Type', $this->getMimeType($path))
            ->setHeader('Content-Length', (string) filesize($path))
            ->setHeader('Cache-Control', 'public, max-age=604800')
            ->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + 604800) . ' GMT');

        return $this->response->setBody(file_get_contents($path));
    }

    private function getMimeType(string $path): string
    {
        if (function_exists('mime_content_type')) {
            $mime = mime_content_type($path);
            if ($mime) {
                return $mime;
            }
        }

        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'bmp'         => 'image/bmp',
            'svg'         => 'image/svg+xml',
            default       => 'application/octet-stream',
        };
    }

    private function findFileRecursive(string $directory, string $filename): ?string
    {
        $items = @scandir($directory);

        if ($items === false) {
            return null;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;

            if (is_file($path)) {
                if (strcasecmp($item, $filename) === 0) {
                    return $path;
                }
                continue;
            }

            if (is_dir($path)) {
                $found = $this->findFileRecursive($path, $filename);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    /** Upload d'une image (nom aléatoire sécurisé). */
    private function uploadPropertyImage($file): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }

        $newName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $file->getExtension();

        $file->move($this->uploadPath, $newName);

        return $newName;
    }


    /** Biens actifs + biens ARCHIVÉS de MON agence, avec image principale. */
protected function proprietesDashboard(?int $agenceId = null): array
{
    $model = new M_Property();

    $model->groupStart()->where('archive', 0);
    if ($agenceId) {
        $model->orGroupStart()
                ->where('archive', 1)
                ->where('agence_id', $agenceId)
              ->groupEnd();
    }
    $model->groupEnd();

    $properties = $model->orderBy('id', 'DESC')->findAll();

    $ids    = array_column($properties, 'id');
    $images = $ids ? (new M_PropertyImage())->getImagesForProperties($ids) : [];

    foreach ($properties as &$p) {
        $p['images'] = $images[(int) $p['id']] ?? [];
        if (empty($p['image']) && !empty($p['images'][0]['image'])) {
            $p['image'] = $p['images'][0]['image'];
        }
    }
    unset($p);

    return $properties;
}

public function accepter($id)
{
    $res = $this->reservationModel->find($id);
    if (!$res || (int) $res['agence_id'] !== (int) session()->get('agence_id')) {
        return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Action non autorisée.', 'csrf' => csrf_hash()]);
    }

    $montant = $this->calculerMontant($res);
    $token   = bin2hex(random_bytes(16));

    $db = \Config\Database::connect();
    $db->transStart();
    $this->reservationModel->update($id, ['statut' => 'acceptee', 'montant' => $montant]);
    $this->paiementModel->insert([
        'reservation_id' => $id,
        'token'          => $token,
        'montant'        => $montant,
        'statut'         => 'en_attente',
        'expire_at'      => date('Y-m-d H:i:s', strtotime('+48 hours')),
    ]);
    $this->propertyModel->update($res['offre_id'], ['statut' => 'reserve']);
    $db->transComplete();

    return $this->response->setJSON([
        'success' => true,
        'message' => 'Demande acceptée. Le client peut maintenant payer.',
        'lien'    => base_url('paiement/' . $token),
        'csrf'    => csrf_hash(),
    ]);
}

public function refuser($id)
{
    $res = $this->reservationModel->find($id);
    if (!$res || (int) $res['agence_id'] !== (int) session()->get('agence_id')) {
        return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Action non autorisée.', 'csrf' => csrf_hash()]);
    }

    $this->reservationModel->update($id, ['statut' => 'refusee']);

    // Le bien redevient disponible (seulement s'il n'y a pas une autre demande active)
    $autres = $this->reservationModel->where('offre_id', $res['offre_id'])
        ->whereIn('statut', ['en_attente', 'reserve', 'acceptee', 'attente_paiement'])->countAllResults();
    if ($autres === 0) {
        $this->propertyModel->update($res['offre_id'], ['statut' => 'disponible']);
    }

    return $this->response->setJSON(['success' => true, 'message' => 'Demande refusée. Le bien est de nouveau disponible.', 'csrf' => csrf_hash()]);
}
}
