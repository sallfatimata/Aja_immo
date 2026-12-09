<?php

namespace App\Controllers;

use App\Models\M_agence;
use App\Models\M_user;
use App\Models\M_Property;
use App\Models\M_reservations;   
use App\Models\M_notification;
class C_auth extends BaseController
{
public function index()
{
    // Si déjà connecté, direction le dashboard admin
    // if (session()->get('isLoggedIn')) {
    //     return redirect()->to(base_url('admin'));
    // }
    return view('V_agence');

}

// public function index()
// {
//     $db = \Config\Database::connect();

//     $properties = $db->table('offres')
//         ->where('deleted_at', null)
//         ->where('archive', 0)
//         ->orderBy('created_at', 'DESC')
//         ->get()
//         ->getResultArray();

//     $agences = (new \App\Models\M_agence())->findAll();

//     return view('V_accueil', [
//         'properties' => $properties,
//         'agences'    => $agences,
//         'activeTab'  => 'accueil',
//     ]);
// }

// public function auth()
// {
//     $agenceModel   = new M_agence();
//     $propertyModel = new M_Property();

//     $agenceConnecteeId = session()->get('agence_id');

//     $data = [
//         'agences'       => $agenceModel->findAll(),
//         'properties'    => $propertyModel->findAll(),
//         'activeTab'     => 'agences',
//         'notifications' => [],
//         'nbNonLues'     => 0,
//         'reservations'  => [],
//         'premiereConnexion' => session()->get('premiereConnexion') // <-- Transmis à la vue
//     ];

//     // Données réservées à l'agence connectée
//     if ($agenceConnecteeId) {
//         $notifModel = new M_notification();

//         $data['notifications'] = $notifModel
//             ->where('agence_id', $agenceConnecteeId)
//             ->orderBy('created_at', 'DESC')
//             ->findAll(10);

//         $data['nbNonLues'] = $notifModel
//             ->where('agence_id', $agenceConnecteeId)
//             ->where('lu', 0)
//             ->countAllResults();

//         $data['reservations'] = (new M_reservations())
//             ->select('reservations.*,
//                       offres.titre AS bien_titre,
//                       offres.prix  AS bien_prix,
//                       paiements.token         AS pay_token,
//                       paiements.statut        AS pay_statut,
//                       paiements.montant       AS pay_montant,
//                       paiements.mode_paiement AS pay_mode')
//             ->join('offres', 'offres.id = reservations.offre_id')
//             ->join('paiements', 'paiements.reservation_id = reservations.id', 'left')
//             ->where('reservations.agence_id', $agenceConnecteeId)
//             ->orderBy('reservations.created_at', 'DESC')
//             ->findAll();
//     }

//     return view('auth', $data);
// }

public function auth()
{
    $agenceModel   = new M_agence();
    $propertyModel = new M_Property();
    $userModel     = new M_user();

    $agenceConnecteeId = session()->get('agence_id');
    $userId            = session()->get('user_id');

    // Récupérer l'utilisateur connecté
    $userConnecte = null;

    if ($userId) {
        $userConnecte = $userModel->find($userId);
    }

    // Récupérer l'agence de l'utilisateur connecté
    $agenceConnectee = null;

    if ($userId) {
        $agenceConnectee = $agenceModel
            ->where('id_user', $userId)
            ->first();
    }

    // $data = [
    //     'agences'           => $agenceModel->findAll(),
    //     'properties'        => $propertyModel->findAll(),
    //     'activeTab'         => 'agences',
    //     'notifications'    => [],
    //     'nbNonLues'         => 0,
    //     'reservations'      => [],

    //     // Utilisateur connecté
    //     'userConnecte'      => $userConnecte,

    //     // Agence de l'utilisateur connecté
    //     'agenceConnectee'  => $agenceConnectee,

    //     // Permet de savoir s'il doit créer son agence
    //     'doitCreerAgence'  => ($userConnecte && !$agenceConnectee),

    //     'premiereConnexion' => session()->get('premiereConnexion')
    // ];
    // Si votre table users possède les champs 'nom', 'prenom', 'email', 'telephone' :
    $data = [
        'agences'           => $agenceModel->findAll(),
        'properties'        => $propertyModel->findAll(),
        'activeTab'         => 'agences',
        'notifications'     => [],
        'nbNonLues'         => 0,
        'reservations'      => [],

        // Utilisateur connecté
        'userConnecte'      => $userConnecte,
        
        // Raccourcis pratiques pour votre vue (évite les erreurs si $userConnecte est null)
        'nomCompte'         => $userConnecte['nom'] ?? '',
        'prenomCompte'      => $userConnecte['prenom'] ?? '',
        'emailCompte'       => $userConnecte['email'] ?? '',
        'telephoneCompte'   => $userConnecte['telephone'] ?? '',

        // Agence de l'utilisateur connecté
        'agenceConnectee'   => $agenceConnectee,
        'doitCreerAgence'   => ($userConnecte && !$agenceConnectee),
        'premiereConnexion' => session()->get('premiereConnexion')
    ];

    // Données réservées à l'agence connectée
    if ($agenceConnecteeId) {

        $notifModel = new M_notification();

        $data['notifications'] = $notifModel
            ->where('agence_id', $agenceConnecteeId)
            ->orderBy('created_at', 'DESC')
            ->findAll(10);

        $data['nbNonLues'] = $notifModel
            ->where('agence_id', $agenceConnecteeId)
            ->where('lu', 0)
            ->countAllResults();

        $data['reservations'] = (new M_reservations())
            ->select('reservations.*, 
                      offres.titre AS bien_titre, 
                      offres.prix AS bien_prix, 
                      paiements.token AS pay_token, 
                      paiements.statut AS pay_statut, 
                      paiements.montant AS pay_montant, 
                      paiements.mode_paiement AS pay_mode')
            ->join(
                'offres',
                'offres.id = reservations.offre_id'
            )
            ->join(
                'paiements',
                'paiements.reservation_id = reservations.id',
                'left'
            )
            ->where(
                'reservations.agence_id',
                $agenceConnecteeId
            )
            ->orderBy(
                'reservations.created_at',
                'DESC'
            )
            ->findAll();
    }

    return view('auth', $data);
}


public function accepter($id)
{
    $userModel = new M_user();
    $user = $userModel->find($id);

    if (! $user) {
        return redirect()->back()->with('error', 'Utilisateur introuvable.');
    }

    // ✅ On active seulement le compte. Le mot de passe reste celui choisi à l'inscription.
    $userModel->update($id, ['statut' => 'actif']);

    $this->envoyerSms($user['telephone'], "AJAMAT : votre compte est validé. Connectez-vous avec le mot de passe choisi lors de l'inscription : " . base_url('login'));

    return redirect()->back()->with('success', 'Compte activé pour ' . $user['telephone']);
}

public function refuser($id)
{
    $userModel = new M_user();
    if (! $userModel->find($id)) {
        return redirect()->back()->with('error', 'Utilisateur introuvable.');
    }
    $userModel->delete($id);
    return redirect()->back()->with('success', 'Demande refusée et supprimée.');
}

public function bloquer($id)
{
    $userModel = new M_user();
    $userModel->update($id, ['statut' => 'bloque']);
    return redirect()->back()->with('success', 'Compte bloqué.');
}

public function debloquer($id)
{
    $userModel = new M_user();
    $userModel->update($id, ['statut' => 'actif']);
    return redirect()->back()->with('success', 'Compte débloqué.');
}
    public function inscription(){

        return view('inscrire');
    }
    // public function store()
    // {
    //     $userModel = new M_user();
    //      $password = $this->request->getPost('password');
    //     $email = trim($this->request->getPost('email'));

    //     // 1. Vérifier si l'email existe déjà en base de données
    //     $existingUser = $userModel->where('email', $email)->first();
    //     if ($existingUser) {
    //         return redirect()
    //             ->back()
    //             ->withInput()
    //             ->with('error', 'Cette adresse email est déjà associée à un compte existant.');
    //     }

    //     $data = [
    //         'nom'       => trim($this->request->getPost('nom')),
    //         'prenom'    => trim($this->request->getPost('prenom')),
    //         'email'     => $email,
    //         'telephone' => trim($this->request->getPost('telephone')),
    //         'password'  => $password,
    //         'role'      => 'partenaire',
    //         'statut'    => 'inactif', // en attente de validation admin
    //     ];

    //     if ($userModel->insert($data)) {
    //         return redirect()
    //             ->to(base_url('login'))
    //            ->with('success', 'Votre inscription a été effectuée avec succès. Votre demande est en attente de validation par l’administrateur.');        }

    //     return redirect()->back()->withInput()->with('error', 'Une erreur est survenue lors de l\'inscription.');
    // }
    /** URL de retour sécurisée après inscription client (ou repli vers l'espace client). */
private function urlRetour(): string
{
    $redirect = (string) ($this->request->getPost('redirect') ?? session()->get('redirect_after_login') ?? '');
    session()->remove('redirect_after_login');

    if ($redirect !== '') {
        // Autorise uniquement les URLs internes à l'application (évite les open redirects)
        $baseUrl = rtrim(base_url(), '/');
        if (str_starts_with($redirect, $baseUrl . '/') || $redirect === $baseUrl) {
            return $redirect;
        }
        if (str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            return site_url(ltrim($redirect, '/'));
        }
    }

    $previous = (string) previous_url();
    $current  = (string) current_url();
    if ($previous !== '' && $previous !== $current && ! str_contains($previous, 'inscription')) {
        return $previous;
    }

    return $this->urlEspace('client');
}
public function store()
{
    $userModel = new M_user();

    // Si inscription depuis le parcours client uniquement, on force 'client'
    $clientSeul = trim((string) $this->request->getPost('client_seul')) === '1';
    $rolePost   = strtolower(trim((string) $this->request->getPost('role')));
    $role       = $clientSeul
        ? 'client'
        : (in_array($rolePost, ['client', 'partenaire'], true) ? $rolePost : 'client');

    $nom       = trim((string) $this->request->getPost('nom'));
    $prenom    = trim((string) $this->request->getPost('prenom'));
    $email     = strtolower(trim((string) $this->request->getPost('email')));
    $telephone = trim((string) $this->request->getPost('telephone'));
    $password  = (string) $this->request->getPost('password');
    $confirm   = (string) $this->request->getPost('password_confirm');

    // ---------- Validations ----------
    $erreurs = [];
    if (mb_strlen($nom) < 2) {
        $erreurs[] = 'Le nom est obligatoire.';
    }
    if (mb_strlen($prenom) < 2) {
        $erreurs[] = 'Le prénom est obligatoire.';
    }
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Adresse email invalide.';
    }
    if (strlen(preg_replace('/\D/', '', $telephone)) < 9) {
        $erreurs[] = 'Numéro de téléphone invalide.';
    }
    if (mb_strlen($password) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($password !== $confirm) {
        $erreurs[] = 'Les mots de passe ne correspondent pas.';
    }

    if (! $erreurs && $userModel->where('email', $email)->first()) {
        $erreurs[] = 'Cette adresse email est déjà associée à un compte existant.';
    }

    if ($erreurs) {
        return redirect()->back()->withInput()->with('errors', $erreurs);
    }

    // ---------- Création ----------
    $id = $userModel->insert([
        'nom'       => $nom,
        'prenom'    => $prenom,
        'email'     => $email,
        'telephone' => $telephone,
        'password'  => password_hash($password, PASSWORD_DEFAULT),
        'role'      => $role,
        // client : activé automatiquement ; partenaire : validation par l'admin
        'statut'    => $role === 'client' ? 'actif' : 'inactif',
    ]);

    if (! $id) {
        return redirect()->back()->withInput()
            ->with('error', 'Une erreur est survenue lors de l\'inscription.');
    }

    // Partenaire : pas de connexion automatique, on attend l'admin
    if ($role === 'partenaire') {
        return redirect()->to(base_url('login'))
            ->with('success', 'Inscription effectuée. Votre demande est en attente de validation par l’administrateur.');
    }

    // Client : connexion automatique puis retour au bien choisi
    session()->regenerate();
    session()->remove('client');
    session()->set([
        'user_id'    => $id,
        'agence_id'  => null,
        'nom'        => $nom,
        'prenom'     => $prenom,
        'email'      => $email,
        'telephone'  => $telephone,
        'role'       => 'client',
        'isLoggedIn' => true,
        'client'     => [
            'id'        => $id,
            'nom'       => $nom,
            'prenom'    => $prenom,
            'email'     => $email,
            'telephone' => $telephone,
        ],
    ]);

    return redirect()->to($this->urlRetour())
        ->with('success', 'Compte créé. Bienvenue, ' . $prenom . ' !');
}

public function login()
{
    $email    = strtolower(trim((string) $this->request->getPost('email')));
    $password = (string) $this->request->getPost('password');
    $type     = strtolower(trim((string) $this->request->getPost('type')));

    $userModel   = new M_user();
    $agenceModel = new \App\Models\M_agence();

    // 1. Utilisateur + mot de passe
    $user = $userModel->where('email', $email)->first();

    if (! $user || ! password_verify($password, $user['password'])) {
        return redirect()->back()->withInput()
            ->with('error', 'Email ou mot de passe incorrect.');
    }

    // 2. Compte activé ?
    if (($user['statut'] ?? '') !== 'actif') {
        return redirect()->back()->withInput()
            ->with('error', 'Votre compte n’est pas encore activé.');
    }

    // 3. Rôle valide et vérification de l'accès "client uniquement" si demandé
    $role = strtolower(trim((string) ($user['role'] ?? '')));
    if (! in_array($role, ['admin', 'partenaire', 'client'], true)) {
        return redirect()->back()->withInput()
            ->with('error', 'Rôle utilisateur invalide.');
    }

    if ($type === 'client' && $role !== 'client') {
        return redirect()->back()->withInput()
            ->with(
                'error',
                'Cet accès est réservé aux clients. Les comptes partenaire et admin doivent passer par la connexion standard.'
            );
    }

    // 4. Nouvelle session (protège contre la fixation de session)
    session()->regenerate();

    // 5. Agence si partenaire
    $agence = null;
    if ($role === 'partenaire') {
        $agence = $agenceModel->where('id_user', $user['id'])->first();
    }

    // 6. Session
    $sessionData = [
        'user_id'    => $user['id'],
        'agence_id'  => $agence['id'] ?? null,
        'nom'        => $user['nom'],
        'prenom'     => $user['prenom'],
        'email'      => $user['email'],
        'telephone'  => $user['telephone'] ?? '',
        'role'       => $role,
        'isLoggedIn' => true,
    ];

    if ($role === 'client') {
        $sessionData['client'] = [
            'id'        => $user['id'],
            'nom'       => $user['nom'],
            'prenom'    => $user['prenom'],
            'email'     => $user['email'],
            'telephone' => $user['telephone'] ?? '',
        ];
    } else {
        session()->remove('client');
    }

    session()->set($sessionData);

    // 7. Dernière connexion
    $userModel->update($user['id'], ['derniere_connexion' => date('Y-m-d H:i:s')]);

    $bienvenue = 'Bienvenue, ' . $user['prenom'] . ' ' . $user['nom'] . ' !';

    // 8. Redirection directe vers l'espace du rôle
    return redirect()->to($this->urlEspace($role))
        ->with('success', $bienvenue);
}

/** Espace de chaque rôle (utilisé après connexion et après inscription). */
private function urlEspace(string $role): string
{
    switch (strtolower(trim($role))) {
        case 'admin':
            return base_url('admin');
        case 'client':
            return base_url('client/espace');   // vue V_espace_client
        case 'partenaire':
        default:
            return base_url('auth');
    }
}
//     public function store()
// {
//     $userModel = new M_user();
//     $email     = trim($this->request->getPost('email'));
//     $password  = (string) $this->request->getPost('password');

//     if (strlen($password) < 6) {
//         return redirect()->back()->withInput()
//             ->with('error', 'Le mot de passe doit contenir au moins 6 caractères.');
//     }

//     if ($userModel->where('email', $email)->first()) {
//         return redirect()->back()->withInput()
//             ->with('error', 'Cette adresse email est déjà associée à un compte existant.');
//     }

//     $data = [
//         'nom'       => trim($this->request->getPost('nom')),
//         'prenom'    => trim($this->request->getPost('prenom')),
//         'email'     => $email,
//         'telephone' => trim($this->request->getPost('telephone')),
//         'password'  => password_hash($password, PASSWORD_DEFAULT), // ✅ haché ici
//         'role'      => 'partenaire',
//         'statut'    => 'inactif',
//     ];

//     if ($userModel->insert($data)) {
//         return redirect()->to(base_url('login'))
//             ->with('success', 'Inscription effectuée. Votre demande est en attente de validation par l’administrateur.');
//     }

//     return redirect()->back()->withInput()
//         ->with('error', 'Une erreur est survenue lors de l\'inscription.');
// }
   

//         public function login()
//         {
//             $email    = trim($this->request->getPost('email'));
//             $password = $this->request->getPost('password');

//             $userModel   = new \App\Models\M_user();
//             $agenceModel = new \App\Models\M_agence();

//             // -------------------------------------------------
//             // 1. Chercher l'utilisateur
//             // -------------------------------------------------

//            $user = $userModel->where('email', $email)->first();

//                 if (! $user || ! password_verify($password, $user['password'])) {
//                     return redirect()->back()->withInput()
//                         ->with('error', 'Email ou mot de passe incorrect.');
//                 }

//                 if (($user['statut'] ?? '') !== 'actif') {
//                     return redirect()->back()->withInput()
//                         ->with('error', 'Votre compte n’est pas encore activé.');
//                 }

//                 session()->regenerate();
//            // -------------------------------------------------
//             // 2. Vérifier le mot de passe
//             // -------------------------------------------------
//             if (!password_verify($password, $user['password'])) {
//                 return redirect()->back()
//                     ->withInput()
//                     ->with('error', 'Email ou mot de passe incorrect.');
//             }

           
//             // -------------------------------------------------
//             // 4. Chercher l'agence si partenaire
//             // -------------------------------------------------

//             $agence = null;

//             if (($user['role'] ?? '') === 'partenaire') {

//                 $agence = $agenceModel
//                     ->where('id_user', $user['id'])
//                     ->first();

//                 /*
//                 * IMPORTANT :
//                 * Si aucune agence n'existe, on ne bloque PAS la connexion.
//                 *
//                 * Le partenaire sera envoyé vers /auth et verra
//                 * le bouton "Créer mon agence".
//                 */
//             }

//             // -------------------------------------------------
//             // 5. Créer la session
//             // -------------------------------------------------

//             session()->set([
//                 'user_id'    => $user['id'],
//                 'agence_id'  => $agence['id'] ?? null,
//                 'nom'        => $user['nom'],
//                 'prenom'     => $user['prenom'],
//                 'email'       => $user['email'],
//                 'role'       => $user['role'],
//                 'isLoggedIn' => true,
//             ]);

//             // -------------------------------------------------
//             // 6. Dernière connexion
//             // -------------------------------------------------

//             $userModel->update($user['id'], [
//                 'derniere_connexion' => date('Y-m-d H:i:s')
//             ]);

//             // -------------------------------------------------
//             // 7. ADMIN
//             // -------------------------------------------------

//             if (($user['role'] ?? '') === 'admin') {

//                 return redirect()
//                     ->to(base_url('admin'))
//                     ->with(
//                         'success',
//                         'Bienvenue, ' . $user['prenom'] .'  '.  $user['nom'] . ' !'
//                     );
//             }

//             // -------------------------------------------------
//             // 8. PARTENAIRE
//             // -------------------------------------------------

//             return redirect()
//                 ->to(base_url('auth'))
//                 ->with(
//                     'success',
//                     'Bienvenue, ' . $user['prenom'] .'  '.  $user['nom'] . ' !'
//                 );
//         }



        // public function login()
        // {
        //     $email    = trim($this->request->getPost('email'));
        //     $password = $this->request->getPost('password');

        //     $userModel   = new \App\Models\M_user();
        //     $agenceModel = new \App\Models\M_agence();

        //     // Rechercher l'utilisateur
        //     $user = $userModel
        //         ->where('email', $email)
        //         ->first();

        //     if (!$user) {
        //         return redirect()->back()
        //             ->withInput()
        //             ->with('error', 'Aucun utilisateur trouvé avec cet email.');
        //     }

        //     // Vérifier le mot de passe
        //     if (!password_verify($password, $user['password'])) {
        //         return redirect()->back()
        //             ->withInput()
        //             ->with('error', 'Email ou mot de passe incorrect.');
        //     }

        //     // Vérifier le compte utilisateur
        //     if (($user['statut'] ?? '') !== 'actif') {
        //         return redirect()->back()
        //             ->withInput()
        //         ->with('error', 'Votre compte n’est pas encore activé. Il sera activé sous 24 heures.');            }

        //     /*
        //     * Si l'utilisateur est un partenaire,
        //     * chercher son agence grâce à agences.id_user
        //     */
        //     $agence = null;

        //     if (($user['role'] ?? '') === 'partenaire') {

        //         $agence = $agenceModel
        //             ->where('id_user', $user['id'])
        //             ->first();

        //         // Aucune agence associée
        //         // if (!$agence) {
        //         //     return redirect()->back()
        //         //         ->withInput()
        //         //         ->with('error', 'Aucune agence associée à votre compte.');
        //         // }

        //         // Agence bloquée
        //         if (($agence['statut'] ?? '') !== 'active') {
        //             return redirect()->back()
        //                 ->withInput()
        //                 ->with(
        //                     'error',
        //                     'Votre agence est actuellement bloquée par l’administrateur.'
        //                 );
        //         }
        //     }

        //     // Créer la session
        //     session()->set([
        //         'user_id'    => $user['id'],
        //         'agence_id'  => $agence['id'] ?? null,
        //         'nom'        => $user['nom'],
        //         'prenom'     => $user['prenom'],
        //         'role'       => $user['role'],
        //         'isLoggedIn' => true,
        //     ]);

        //     // Dernière connexion
        //     $userModel->update($user['id'], [
        //         'derniere_connexion' => date('Y-m-d H:i:s')
        //     ]);

        //     // Administrateur
        //     if (($user['role'] ?? '') === 'admin') {
        //         return redirect()
        //             ->to(base_url('admin'))
        //             ->with('success', 'Bienvenue, ' . $user['prenom'] . ' !');
        //     }

        //     // Partenaire
        //     return redirect()
        //         ->to(base_url('auth'))
        //         ->with('success', 'Bienvenue, ' . $user['prenom'] . ' !');
        // }



 
    // Dans ton contrôleur admin (ex: C_admin), l'action "Accepter"
public function accepterUtilisateur($id)
{
    $userModel = new M_user();
    $user = $userModel->find($id);

    if (! $user) {
        return redirect()->back()->with('error', 'Utilisateur introuvable.');
    }

    // On active seulement le compte. Le mot de passe choisi à l'inscription reste inchangé.
    $userModel->update($id, ['statut' => 'actif']);

    $this->envoyerSms(
        $user['telephone'],
        "AJAMAT : votre compte est validé. Connectez-vous avec le mot de passe choisi lors de votre inscription : " . base_url('login')
    );

    return redirect()->back()->with('success', 'Compte activé pour ' . $user['telephone']);
}
private function envoyerEmailActivation(array $user, string $mdp): array
{
    $cfg   = config('Email');
    $email = \Config\Services::email();

    $email->setFrom($cfg->fromEmail, $cfg->fromName);
    $email->setTo($user['email']);
    $email->setSubject('Votre compte AJAMAT est activé');

    $prenom = esc($user['prenom'] ?? '');
    $lien   = base_url('login');
    $mdpH   = esc($mdp);
    $mailH  = esc($user['email']);

    $email->setMessage("
        <div style='font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#1E1A12'>
          <h2 style='color:#14213A'>Bienvenue sur AJAMAT Immobilier</h2>
          <p>Bonjour {$prenom},</p>
          <p>Votre compte a été <strong>validé</strong>. Voici vos identifiants de connexion :</p>
          <p style='background:#FAF6EE;padding:12px 16px;border-radius:8px'>
            E-mail : <strong>{$mailH}</strong><br>
            Mot de passe temporaire : <strong>{$mdpH}</strong>
          </p>
          <p><a href='{$lien}' style='background:#B8441F;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none'>Me connecter</a></p>
          <p style='font-size:12px;color:#666'>Pensez à changer ce mot de passe après votre première connexion.</p>
        </div>
    ");

    if ($email->send()) {
        return ['ok' => true, 'erreur' => null];
    }

    $detail = strip_tags($email->printDebugger(['headers']));
    log_message('error', '[EMAIL] Échec vers ' . $user['email'] . ' : ' . $detail);
    return ['ok' => false, 'erreur' => $detail];
}
public function testEmail()
{
    if (ENVIRONMENT === 'production') {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    $cfg   = config('Email');
    $email = \Config\Services::email();
    $email->setFrom($cfg->fromEmail, $cfg->fromName);
    $email->setTo($this->request->getGet('to'));        // /test-email?to=vous@gmail.com
    $email->setSubject('Test AJAMAT');
    $email->setMessage('<p>Si vous lisez ceci, la configuration e-mail fonctionne ✅</p>');

    return $email->send()
        ? 'Envoyé ✅'
        : '<pre>' . $email->printDebugger(['headers']) . '</pre>';
}
    private function envoyerSms(string $telephone, string $message): bool
    {
        // En mode développement / local : on enregistre le SMS dans les logs de CodeIgniter (writable/logs)
        // Vous pourrez ainsi récupérer le mot de passe généré sans avoir besoin d'une vraie API SMS.
        log_message('info', "=== SIMULATION SMS vers {$telephone} ===");
        log_message('info', "Message : {$message}");

        // Retourne true pour que le code continue sans erreur
        return true;
    }
  public function logout()
{
    session()->destroy();
    return redirect()->to(base_url('login'))->with('success', 'Vous êtes déconnecté.');
}

public function store_Image()
{
    $propertyModel = new \App\Models\M_Property();
    $imageModel    = new \App\Models\M_PropertyImage();

    // ... vos validations existantes ...

    $data = [
        'agence_id'   => $this->request->getPost('agence_id'),
        'titre'       => $this->request->getPost('titre'),
        'categorie'   => $this->request->getPost('categorie'),
        'type_offre'  => $this->request->getPost('type_offre'),
        'prix'        => $this->request->getPost('prix'),
        'ville'       => $this->request->getPost('ville'),
        'adresse'     => $this->request->getPost('adresse'),
        'description' => $this->request->getPost('description'),
        'chambres'    => $this->request->getPost('chambres') ?? 0,
        'salles_bain' => $this->request->getPost('salles_bain') ?? 0,
        'salon'       => $this->request->getPost('salon') ?? 0,
        'toilettes'   => $this->request->getPost('toilettes') ?? 0,
        'cuisine'     => $this->request->getPost('cuisine') ?? 0,
        'garage'      => $this->request->getPost('garage') ?? 0,
    ];

    $photoPrincipale = $this->request->getFile('image');
    if ($photoPrincipale && $photoPrincipale->isValid()) {
        $nom = $photoPrincipale->getRandomName();
        $photoPrincipale->move(FCPATH . 'public/uploads/properties/', $nom);
        $data['image'] = $nom;
    }

    $propertyId = $propertyModel->insert($data);

    // Photos par pièce (facultatif)
    $fichiersParPiece = $this->request->getFiles()['photos_piece'] ?? [];
    if ($propertyId && !empty($fichiersParPiece)) {
        $imageModel->enregistrerPhotos((int) $propertyId, $fichiersParPiece);
    }

    return redirect()->to(base_url('admin/proprietes'))
        ->with('success', 'Le bien a été ajouté avec succès.');
}
public function accepterReservation($reservationId = null)
{
    $reservationModel = new \App\Models\M_reservations();
    $propertyModel    = new \App\Models\M_Property();
    $db               = \Config\Database::connect();

    if (!$reservationId) {
        return $this->response->setJSON(['success' => false, 'message' => 'Aucune demande de réservation trouvée.', 'csrf' => csrf_hash()]);
    }

    $reservation = $reservationModel->find($reservationId);
    if (!$reservation) {
        return $this->response->setJSON(['success' => false, 'message' => 'Aucune demande de réservation correspondante.', 'csrf' => csrf_hash()]);
    }

    // Sécurité : la réservation doit appartenir à l'agence connectée
    $agenceId = session()->get('agence_id');
    if ($agenceId && (int) $reservation['agence_id'] !== (int) $agenceId) {
        return $this->response->setJSON(['success' => false, 'message' => 'Action non autorisée.', 'csrf' => csrf_hash()]);
    }

    $offre = $propertyModel->find($reservation['offre_id']);
    if (!$offre) {
        return $this->response->setJSON(['success' => false, 'message' => 'Offre introuvable.', 'csrf' => csrf_hash()]);
    }

    // Montant : même règle que la vue publique (location = 1 mois, sinon 10 % avec minimum)
    $prix = (float) $offre['prix'];
    if (strtolower(trim((string) ($offre['type_offre'] ?? ''))) === 'location') {
        $montant = (int) round($prix);
    } else {
        $montant = (int) round(max($prix * 0.10, min(5000, $prix)));
    }

    // Réutiliser le paiement s'il existe déjà, sinon le créer
    $paiements = $db->table('paiements');
    $paiement  = $paiements->where('reservation_id', $reservationId)->get()->getRowArray();

    if (!$paiement) {
        $token = bin2hex(random_bytes(16));
        $paiements->insert([
            'reservation_id' => $reservationId,
            'token'          => $token,
            'montant'        => $montant,
            'statut'         => 'en_attente',
            'created_at'     => date('Y-m-d H:i:s'),
            // 'expire_at'   => date('Y-m-d H:i:s', strtotime('+48 hours')), // si cette colonne existe
        ]);
    } else {
        $token   = $paiement['token'];
        $montant = (int) $paiement['montant'];
    }

    // Réservation acceptée, en attente de paiement. Le bien reste « reserve » (pas « occupe »)
    $reservationModel->update($reservationId, ['statut' => 'acceptee', 'montant' => $montant]);
    $propertyModel->update($reservation['offre_id'], ['statut' => 'reserve']);

    return $this->response->setJSON([
        'success' => true,
        'message' => 'Demande acceptée. Le lien de paiement est prêt.',
        'lien'    => base_url('paiement/' . $token),
        'montant' => number_format($montant, 0, ',', ' '),
        'csrf'    => csrf_hash(),
    ]);
}

public function refuserReservation($reservationId = null)
{
    $reservationModel = new \App\Models\M_reservations();
    
    // Vérifier si la réservation existe
    if (!$reservationId) {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Aucune demande de réservation trouvée.'
        ]);
    }

    $reservation = $reservationModel->find($reservationId);

    if (!$reservation) {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Aucune demande' // <-- S'assure d'afficher ce message si la réservation n'existe pas
        ]);
    }

    // Remettre le bien à l'état disponible
    $propertyModel = new \App\Models\M_Property();
    $propertyModel->update($reservation['offre_id'], ['statut' => 'disponible']);

    $reservationModel->delete($reservationId);

    return $this->response->setJSON([
        'success' => true,
        'message' => 'Réservation refusée.',
        'csrf'    => csrf_hash()
    ]);
}
}